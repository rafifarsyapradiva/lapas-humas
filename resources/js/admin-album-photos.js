import {
    convertHeicFileIfNeeded,
    isAllowedImageFile,
    isHeicByMetadata,
} from './heic-converter';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

function readManagerConfig() {
    const scriptEl = document.getElementById('album-photo-manager-data');
    if (!scriptEl || !scriptEl.textContent) {
        return null;
    }

    try {
        return JSON.parse(scriptEl.textContent);
    } catch {
        return null;
    }
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function formatFileSize(bytes) {
    if (!Number.isFinite(bytes) || bytes <= 0) {
        return '0 KB';
    }
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function dispatchToast(message, type = 'success', title = '') {
    window.dispatchEvent(
        new CustomEvent('toast', {
            detail: { message, type, title },
        }),
    );
}

function createAlbumPhotoManager() {
    const config = readManagerConfig() || {};
    const maxUploadKb = Number(config.maxUploadKb) > 0 ? Number(config.maxUploadKb) : 10240;
    const maxUploadBytes = maxUploadKb * 1024;

    return {
        albumId: config.albumId ?? null,
        albumTitle: config.albumTitle || '',
        uploadUrl: config.uploadUrl || '',
        reorderUrl: config.reorderUrl || '',
        bulkDeleteUrl: config.bulkDeleteUrl || '',
        maxUploadKb,
        maxUploadMb: Math.round(maxUploadKb / 1024),

        coverPhotoPath: config.coverPhotoPath || null,
        coverPhotoUrl: config.coverPhotoUrl || null,
        photos: Array.isArray(config.photos) ? config.photos : [],

        // Multi-upload queue state
        queue: [],
        nextQueueUid: 1,
        heicConvertingActive: false,
        isDraggingFiles: false,
        dragFileDepth: 0,
        uploading: false,
        uploadCompleted: 0,
        uploadTotal: 0,
        uploadFailed: 0,
        liveStatus: '',

        // Grid management state
        selectedIds: [],
        reordering: false,
        busyPhotoId: null,
        dragPhotoId: null,
        dragOverPhotoId: null,

        // Accessible edit photo modal
        editModal: {
            open: false,
            saving: false,
            photoId: null,
            updateUrl: '',
            thumbUrl: '',
            caption: '',
            alt_text: '',
            sort_order: 1,
            errors: {},
            previousFocus: null,
        },

        // Accessible delete confirmation modal (single & bulk)
        deleteModal: {
            open: false,
            deleting: false,
            mode: 'single',
            photo: null,
            title: '',
            message: '',
            confirmText: 'Ya, Hapus',
            previousFocus: null,
        },

        init() {
            this.$watch('editModal.open', () => this.syncBodyScrollLock());
            this.$watch('deleteModal.open', () => this.syncBodyScrollLock());
            window.addEventListener('beforeunload', () => this.revokeAllQueuePreviews(), { once: true });
        },

        syncBodyScrollLock() {
            const anyOpen = this.editModal.open || this.deleteModal.open;
            document.body.classList.toggle('overflow-hidden', anyOpen);
        },

        get readyQueueCount() {
            return this.queue.filter((item) => item.status === 'ready').length;
        },

        get convertingQueueCount() {
            return this.queue.filter((item) => item.status === 'converting').length;
        },

        get failedQueueCount() {
            return this.queue.filter((item) => item.status === 'error').length;
        },

        get uploadPercent() {
            if (this.uploadTotal <= 0) {
                return 0;
            }

            return Math.min(100, Math.round((this.uploadCompleted / this.uploadTotal) * 100));
        },

        get allSelected() {
            return this.photos.length > 0 && this.selectedIds.length === this.photos.length;
        },

        get hasSelection() {
            return this.selectedIds.length > 0;
        },

        announce(message) {
            this.liveStatus = '';
            this.$nextTick(() => {
                this.liveStatus = message;
            });
        },

        openFilePicker() {
            if (this.uploading) {
                return;
            }
            this.$refs.fileInput?.click();
        },

        onDropzoneDragEnter(event) {
            if (this.uploading) {
                return;
            }
            event.preventDefault();
            this.dragFileDepth += 1;
            this.isDraggingFiles = true;
        },

        onDropzoneDragOver(event) {
            if (this.uploading) {
                return;
            }
            event.preventDefault();
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'copy';
            }
        },

        onDropzoneDragLeave(event) {
            event.preventDefault();
            this.dragFileDepth = Math.max(0, this.dragFileDepth - 1);
            if (this.dragFileDepth === 0) {
                this.isDraggingFiles = false;
            }
        },

        onDropzoneDrop(event) {
            event.preventDefault();
            this.dragFileDepth = 0;
            this.isDraggingFiles = false;

            if (this.uploading) {
                return;
            }

            const files = event.dataTransfer?.files;
            if (files && files.length > 0) {
                this.enqueueFiles(files);
            }
        },

        onFileInputChange(event) {
            const input = event.target;
            if (input?.files && input.files.length > 0) {
                this.enqueueFiles(input.files);
                input.value = '';
            }
        },

        validateClientFile(file) {
            if (!isAllowedImageFile(file)) {
                return 'Format tidak didukung (gunakan JPG, PNG, WebP, atau HEIC).';
            }

            if (file.size <= 0) {
                return 'File kosong dan tidak dapat diunggah.';
            }

            if (file.size > maxUploadBytes) {
                return `Ukuran file melebihi batas maksimal ${this.maxUploadMb} MB.`;
            }

            return '';
        },

        enqueueFiles(fileList) {
            const files = Array.from(fileList);
            let addedValid = 0;
            let addedHeic = 0;
            let addedInvalid = 0;

            files.forEach((file) => {
                const error = this.validateClientFile(file);
                const isInvalid = error !== '';
                const isHeic = !isInvalid && isHeicByMetadata(file);
                const previewUrl = !isInvalid && !isHeic ? URL.createObjectURL(file) : null;

                this.queue.push({
                    uid: this.nextQueueUid++,
                    file,
                    name: file.name,
                    sizeLabel: isHeic
                        ? `${formatFileSize(file.size)} · menyiapkan HEIC`
                        : formatFileSize(file.size),
                    previewUrl,
                    status: isInvalid ? 'invalid' : isHeic ? 'converting' : 'ready',
                    error,
                });

                if (isInvalid) {
                    addedInvalid += 1;
                } else {
                    addedValid += 1;
                    if (isHeic) {
                        addedHeic += 1;
                    }
                }
            });

            if (addedHeic > 0) {
                void this.processHeicQueue();
            }

            if (addedValid > 0 && addedInvalid > 0) {
                this.announce(`${addedValid} foto ditambahkan ke antrean, ${addedInvalid} file ditolak karena format atau ukuran.`);
            } else if (addedHeic > 0) {
                this.announce(`${addedValid} foto ditambahkan (${addedHeic} file HEIC sedang dikonversi di browser).`);
            } else if (addedValid > 0) {
                this.announce(`${addedValid} foto ditambahkan ke antrean unggah.`);
            } else if (addedInvalid > 0) {
                this.announce(`${addedInvalid} file ditolak. Gunakan JPG, PNG, WebP, atau HEIC maksimal ${this.maxUploadMb} MB.`);
            }
        },

        async processHeicQueue() {
            if (this.heicConvertingActive) {
                return;
            }

            this.heicConvertingActive = true;

            try {
                while (true) {
                    const target = this.queue.find((item) => item.status === 'converting');
                    if (!target) {
                        break;
                    }

                    const targetUid = target.uid;
                    const sourceFile = target.file;

                    try {
                        const { file: convertedFile } = await convertHeicFileIfNeeded(sourceFile, {
                            maxBytes: maxUploadBytes,
                        });

                        const current = this.queue.find((item) => item.uid === targetUid);
                        if (!current) {
                            continue;
                        }

                        if (current.previewUrl) {
                            URL.revokeObjectURL(current.previewUrl);
                        }

                        current.file = convertedFile;
                        current.name = convertedFile.name;
                        current.sizeLabel = `${formatFileSize(convertedFile.size)} · dari HEIC`;
                        current.previewUrl = URL.createObjectURL(convertedFile);
                        current.status = 'ready';
                        current.error = '';
                    } catch (err) {
                        const current = this.queue.find((item) => item.uid === targetUid);
                        if (!current) {
                            continue;
                        }

                        current.status = 'invalid';
                        current.error = err instanceof Error
                            ? err.message
                            : 'Gagal mengonversi foto HEIC di browser.';
                    }
                }
            } finally {
                this.heicConvertingActive = false;
            }
        },

        removeQueueItem(uid) {
            if (this.uploading) {
                return;
            }
            const index = this.queue.findIndex((item) => item.uid === uid);
            if (index === -1) {
                return;
            }
            const [removed] = this.queue.splice(index, 1);
            if (removed?.previewUrl) {
                URL.revokeObjectURL(removed.previewUrl);
            }
        },

        clearQueue() {
            if (this.uploading) {
                return;
            }
            this.revokeAllQueuePreviews();
            this.queue = [];
            this.uploadCompleted = 0;
            this.uploadTotal = 0;
            this.uploadFailed = 0;
            this.announce('Antrean unggah dibersihkan.');
        },

        revokeAllQueuePreviews() {
            this.queue.forEach((item) => {
                if (item.previewUrl) {
                    URL.revokeObjectURL(item.previewUrl);
                }
            });
        },

        async startUpload(retryFailed = false) {
            if (this.uploading || this.convertingQueueCount > 0 || !this.uploadUrl) {
                return;
            }

            const targets = this.queue.filter((item) =>
                retryFailed ? item.status === 'error' : item.status === 'ready',
            );

            if (targets.length === 0) {
                return;
            }

            this.uploading = true;
            this.uploadCompleted = 0;
            this.uploadTotal = targets.length;
            this.uploadFailed = 0;
            let uploadedCount = 0;

            this.announce(`Memulai unggah ${targets.length} foto ke WebP bebas EXIF.`);

            for (const item of targets) {
                item.status = 'uploading';
                item.error = '';

                const formData = new FormData();
                formData.append('photos[]', item.file, item.name);

                try {
                    const response = await fetch(this.uploadUrl, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    });

                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        const firstValidationError = data?.errors
                            ? Object.values(data.errors).flat()[0]
                            : null;
                        throw new Error(
                            firstValidationError || data?.message || 'Gagal mengunggah foto ke server.',
                        );
                    }

                    item.status = 'done';
                    uploadedCount += 1;

                    if (Array.isArray(data.photos) && data.photos.length > 0) {
                        this.photos.push(...data.photos);
                    }

                    this.applyAlbumCoverState(data.album_cover_path, data.album_cover_url);
                } catch (err) {
                    item.status = 'error';
                    item.error = err instanceof Error ? err.message : 'Gagal mengunggah foto.';
                    this.uploadFailed += 1;
                } finally {
                    this.uploadCompleted += 1;
                    this.announce(
                        `Memproses ${this.uploadCompleted} dari ${this.uploadTotal} foto (${uploadedCount} berhasil).`,
                    );
                }
            }

            this.uploading = false;

            // Bersihkan item yang sudah selesai dari antrean agar fokus ke item gagal bila ada.
            this.queue = this.queue.filter((item) => {
                if (item.status === 'done') {
                    if (item.previewUrl) {
                        URL.revokeObjectURL(item.previewUrl);
                    }
                    return false;
                }
                return true;
            });

            if (uploadedCount > 0 && this.uploadFailed === 0) {
                const msg = `${uploadedCount} foto berhasil diunggah dan dikonversi ke WebP bebas EXIF.`;
                this.announce(msg);
                dispatchToast(msg, 'success');
            } else if (uploadedCount > 0 && this.uploadFailed > 0) {
                const msg = `${uploadedCount} foto berhasil diunggah, ${this.uploadFailed} foto gagal. Periksa daftar antrean di bawah.`;
                this.announce(msg);
                dispatchToast(msg, 'warning');
            } else if (this.uploadFailed > 0) {
                const msg = `Unggah gagal untuk ${this.uploadFailed} foto. Periksa pesan error pada antrean.`;
                this.announce(msg);
                dispatchToast(msg, 'error');
            }
        },

        applyAlbumCoverState(coverPath, coverUrl) {
            this.coverPhotoPath = coverPath || null;
            this.coverPhotoUrl = coverUrl || null;

            this.photos.forEach((photo) => {
                photo.is_cover = Boolean(
                    this.coverPhotoPath &&
                        (photo.thumb_path === this.coverPhotoPath ||
                            photo.large_path === this.coverPhotoPath),
                );
            });

            window.dispatchEvent(
                new CustomEvent('album-meta-updated', {
                    detail: {
                        coverUrl: this.coverPhotoUrl,
                        photoCount: this.photos.length,
                    },
                }),
            );
        },

        // Selection for Bulk Delete
        isSelected(photoId) {
            return this.selectedIds.includes(photoId);
        },

        toggleSelect(photoId) {
            const idx = this.selectedIds.indexOf(photoId);
            if (idx === -1) {
                this.selectedIds.push(photoId);
            } else {
                this.selectedIds.splice(idx, 1);
            }
        },

        toggleSelectAll() {
            if (this.allSelected) {
                this.selectedIds = [];
            } else {
                this.selectedIds = this.photos.map((photo) => photo.id);
            }
        },

        // Set Cover Photo
        async setAsCover(photo) {
            if (photo.is_cover || this.busyPhotoId !== null) {
                return;
            }

            this.busyPhotoId = photo.id;

            try {
                const response = await fetch(photo.set_cover_url, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(data?.message || 'Gagal menetapkan foto sampul.');
                }

                this.applyAlbumCoverState(data.album_cover_path, data.album_cover_url);
                const msg = data.message || 'Foto sampul album berhasil diperbarui.';
                this.announce(msg);
                dispatchToast(msg, 'success');
            } catch (err) {
                const msg = err instanceof Error ? err.message : 'Gagal menetapkan foto sampul.';
                dispatchToast(msg, 'error');
            } finally {
                this.busyPhotoId = null;
            }
        },

        // Reorder via Keyboard Buttons & HTML5 Drag-and-Drop
        async movePhoto(index, delta) {
            const targetIndex = index + delta;
            if (
                this.reordering ||
                targetIndex < 0 ||
                targetIndex >= this.photos.length ||
                targetIndex === index
            ) {
                return;
            }

            const previousSnapshot = [...this.photos];
            const [moved] = this.photos.splice(index, 1);
            this.photos.splice(targetIndex, 0, moved);

            const ok = await this.persistOrder();
            if (!ok) {
                this.photos = previousSnapshot;
            }
        },

        onPhotoDragStart(event, photoId) {
            if (this.reordering) {
                event.preventDefault();
                return;
            }
            this.dragPhotoId = photoId;
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', String(photoId));
            }
        },

        onPhotoDragOver(event, targetPhotoId) {
            if (this.dragPhotoId === null || this.dragPhotoId === targetPhotoId) {
                return;
            }
            event.preventDefault();
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }
            this.dragOverPhotoId = targetPhotoId;
        },

        async onPhotoDrop(event, targetPhotoId) {
            event.preventDefault();
            const sourceId = this.dragPhotoId;
            this.dragPhotoId = null;
            this.dragOverPhotoId = null;

            if (sourceId === null || sourceId === targetPhotoId || this.reordering) {
                return;
            }

            const fromIndex = this.photos.findIndex((p) => p.id === sourceId);
            const toIndex = this.photos.findIndex((p) => p.id === targetPhotoId);
            if (fromIndex === -1 || toIndex === -1) {
                return;
            }

            const previousSnapshot = [...this.photos];
            const [moved] = this.photos.splice(fromIndex, 1);
            this.photos.splice(toIndex, 0, moved);

            const ok = await this.persistOrder();
            if (!ok) {
                this.photos = previousSnapshot;
            }
        },

        onPhotoDragEnd() {
            this.dragPhotoId = null;
            this.dragOverPhotoId = null;
        },

        async persistOrder() {
            if (!this.reorderUrl || this.photos.length === 0) {
                return true;
            }

            this.reordering = true;
            const photoIds = this.photos.map((photo) => photo.id);

            try {
                const response = await fetch(this.reorderUrl, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ photo_ids: photoIds }),
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(data?.message || 'Gagal menyimpan urutan foto.');
                }

                if (Array.isArray(data.photos)) {
                    this.photos = data.photos;
                } else {
                    this.photos.forEach((photo, idx) => {
                        photo.sort_order = idx + 1;
                    });
                }

                this.announce('Urutan foto dalam album berhasil diperbarui.');
                dispatchToast(data.message || 'Urutan foto berhasil disimpan.', 'success');
                return true;
            } catch (err) {
                const msg = err instanceof Error ? err.message : 'Gagal menyimpan urutan foto.';
                dispatchToast(msg, 'error');
                return false;
            } finally {
                this.reordering = false;
            }
        },

        // Edit Photo Metadata Modal
        openEditModal(photo) {
            this.editModal.previousFocus =
                document.activeElement instanceof HTMLElement ? document.activeElement : null;
            this.editModal.photoId = photo.id;
            this.editModal.updateUrl = photo.update_url;
            this.editModal.thumbUrl = photo.thumb_url;
            this.editModal.caption = photo.caption || '';
            this.editModal.alt_text = photo.alt_text || '';
            this.editModal.sort_order = Number(photo.sort_order ?? 1);
            this.editModal.errors = {};
            this.editModal.saving = false;
            this.editModal.open = true;

            this.$nextTick(() => {
                this.$refs.editCaptionInput?.focus();
            });
        },

        closeEditModal() {
            if (!this.editModal.open || this.editModal.saving) {
                return;
            }
            const prev = this.editModal.previousFocus;
            this.editModal.open = false;
            this.editModal.previousFocus = null;
            this.$nextTick(() => {
                if (prev && document.contains(prev)) {
                    prev.focus();
                }
            });
        },

        async savePhotoEdit() {
            if (this.editModal.saving || !this.editModal.updateUrl) {
                return;
            }

            this.editModal.saving = true;
            this.editModal.errors = {};

            try {
                const response = await fetch(this.editModal.updateUrl, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        caption: this.editModal.caption,
                        alt_text: this.editModal.alt_text,
                        sort_order: Number(this.editModal.sort_order),
                    }),
                });

                const data = await response.json().catch(() => ({}));

                if (response.status === 422 && data?.errors) {
                    this.editModal.errors = data.errors;
                    return;
                }

                if (!response.ok) {
                    throw new Error(data?.message || 'Gagal memperbarui metadata foto.');
                }

                if (data.photo) {
                    const idx = this.photos.findIndex((p) => p.id === data.photo.id);
                    if (idx !== -1) {
                        this.photos.splice(idx, 1, data.photo);
                    }
                    this.photos.sort((a, b) => a.sort_order - b.sort_order || a.id - b.id);
                }

                const msg = data.message || 'Metadata foto berhasil diperbarui.';
                this.editModal.saving = false;
                this.closeEditModal();
                this.announce(msg);
                dispatchToast(msg, 'success');
            } catch (err) {
                const msg = err instanceof Error ? err.message : 'Gagal memperbarui metadata foto.';
                dispatchToast(msg, 'error');
            } finally {
                this.editModal.saving = false;
            }
        },

        // Delete Single & Bulk Confirmation Modal
        confirmDeleteSingle(photo) {
            this.deleteModal.previousFocus =
                document.activeElement instanceof HTMLElement ? document.activeElement : null;
            this.deleteModal.mode = 'single';
            this.deleteModal.photo = photo;
            this.deleteModal.title = 'Hapus Foto Ini?';
            this.deleteModal.message = photo.is_cover
                ? 'Foto ini sedang menjadi sampul album. Jika dihapus, file WebP akan hilang permanen dan foto pertama tersisa akan otomatis menggantikan sampul.'
                : 'File gambar WebP (thumbnail & lightbox) akan dihapus permanen dari penyimpanan dan tidak dapat dikembalikan.';
            this.deleteModal.confirmText = 'Ya, Hapus Foto';
            this.deleteModal.deleting = false;
            this.deleteModal.open = true;

            this.$nextTick(() => {
                this.$refs.cancelDeleteButton?.focus();
            });
        },

        confirmBulkDelete() {
            if (!this.hasSelection) {
                return;
            }

            const count = this.selectedIds.length;
            this.deleteModal.previousFocus =
                document.activeElement instanceof HTMLElement ? document.activeElement : null;
            this.deleteModal.mode = 'bulk';
            this.deleteModal.photo = null;
            this.deleteModal.title = `Hapus ${count} Foto Terpilih?`;
            this.deleteModal.message = `Sebanyak ${count} foto terpilih beserta seluruh file WebP fisiknya akan dihapus permanen. Jika sampul album ikut terhapus, foto tersisa pertama akan dijadikan sampul baru.`;
            this.deleteModal.confirmText = `Ya, Hapus ${count} Foto`;
            this.deleteModal.deleting = false;
            this.deleteModal.open = true;

            this.$nextTick(() => {
                this.$refs.cancelDeleteButton?.focus();
            });
        },

        closeDeleteModal() {
            if (!this.deleteModal.open || this.deleteModal.deleting) {
                return;
            }
            const prev = this.deleteModal.previousFocus;
            this.deleteModal.open = false;
            this.deleteModal.previousFocus = null;
            this.$nextTick(() => {
                if (prev && document.contains(prev)) {
                    prev.focus();
                }
            });
        },

        async executeDelete() {
            if (this.deleteModal.deleting) {
                return;
            }

            this.deleteModal.deleting = true;

            try {
                let response;
                if (this.deleteModal.mode === 'single' && this.deleteModal.photo) {
                    response = await fetch(this.deleteModal.photo.delete_url, {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                } else {
                    response = await fetch(this.bulkDeleteUrl, {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ photo_ids: [...this.selectedIds] }),
                    });
                }

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(data?.message || 'Gagal menghapus foto.');
                }

                if (this.deleteModal.mode === 'single' && this.deleteModal.photo) {
                    const removedId = this.deleteModal.photo.id;
                    this.photos = this.photos.filter((p) => p.id !== removedId);
                    this.selectedIds = this.selectedIds.filter((id) => id !== removedId);
                } else {
                    const removedSet = new Set(Array.isArray(data.deleted_ids) ? data.deleted_ids : this.selectedIds);
                    this.photos = this.photos.filter((p) => !removedSet.has(p.id));
                    this.selectedIds = this.selectedIds.filter((id) => !removedSet.has(id));
                }

                this.applyAlbumCoverState(data.album_cover_path, data.album_cover_url);

                const msg = data.message || 'Foto berhasil dihapus.';
                this.deleteModal.deleting = false;
                this.closeDeleteModal();
                this.announce(msg);
                dispatchToast(msg, 'success');
            } catch (err) {
                const msg = err instanceof Error ? err.message : 'Gagal menghapus foto.';
                dispatchToast(msg, 'error');
            } finally {
                this.deleteModal.deleting = false;
            }
        },

        // Focus Trap & Escape Handling for Internal Modals
        handleModalKeydown(event) {
            const activeDialogRef = this.deleteModal.open
                ? this.$refs.deleteDialog
                : this.editModal.open
                  ? this.$refs.editDialog
                  : null;

            if (!activeDialogRef) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                if (this.deleteModal.open) {
                    this.closeDeleteModal();
                } else if (this.editModal.open) {
                    this.closeEditModal();
                }
                return;
            }

            if (event.key !== 'Tab') {
                return;
            }

            const focusables = Array.from(activeDialogRef.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
                (el) => el.offsetParent !== null,
            );
            if (focusables.length === 0) {
                return;
            }

            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    };
}

function registerAlbumPhotoManager() {
    if (window.Alpine) {
        window.Alpine.data('editorialAlbumPhotoManager', createAlbumPhotoManager);
    }
}

document.addEventListener('alpine:init', registerAlbumPhotoManager, { once: true });
if (window.Alpine && window.__editorialAlpineStarted) {
    registerAlbumPhotoManager();
}
