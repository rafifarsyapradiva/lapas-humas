export const HEIC_MIME_TYPES = new Set([
    'image/heic',
    'image/heif',
    'image/heic-sequence',
    'image/heif-sequence',
]);

export const HEIC_EXTENSIONS = new Set(['heic', 'heif']);

export const ALLOWED_IMAGE_MIME_TYPES = new Set([
    'image/jpeg',
    'image/png',
    'image/webp',
    ...HEIC_MIME_TYPES,
]);

export const ALLOWED_IMAGE_EXTENSIONS = new Set([
    'jpg',
    'jpeg',
    'png',
    'webp',
    ...HEIC_EXTENSIONS,
]);

const HEIC_MAJOR_BRANDS = new Set(['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis']);
const HEIF_CONTAINER_BRANDS = new Set(['mif1', 'msf1']);

let heicModulePromise = null;

function loadHeicModule() {
    if (!heicModulePromise) {
        heicModulePromise = import('heic-to/csp').catch((err) => {
            heicModulePromise = null;
            throw err;
        });
    }

    return heicModulePromise;
}

export function getFileExtension(name) {
    if (typeof name !== 'string' || !name.includes('.')) {
        return '';
    }

    return (name.split('.').pop() || '').toLowerCase();
}

export function isHeicByMetadata(file) {
    if (!file) {
        return false;
    }

    const ext = getFileExtension(file.name);
    const mime = String(file.type || '').toLowerCase();

    return HEIC_EXTENSIONS.has(ext) || HEIC_MIME_TYPES.has(mime);
}

/**
 * Validasi cepat format file gambar di sisi klien (JPG, JPEG, PNG, WebP, HEIC/HEIF).
 * Browser Windows/Linux sering melaporkan `file.type === ''` atau `application/octet-stream` untuk file .heic.
 */
export function isAllowedImageFile(file) {
    if (!file) {
        return false;
    }

    const ext = getFileExtension(file.name);
    const mime = String(file.type || '').toLowerCase();

    if (HEIC_EXTENSIONS.has(ext)) {
        return mime === '' || mime === 'application/octet-stream' || HEIC_MIME_TYPES.has(mime);
    }

    if (HEIC_MIME_TYPES.has(mime)) {
        return ext === '' || HEIC_EXTENSIONS.has(ext);
    }

    const mimeValid = mime !== '' ? ALLOWED_IMAGE_MIME_TYPES.has(mime) : ALLOWED_IMAGE_EXTENSIONS.has(ext);
    const extValid = ext === '' || ALLOWED_IMAGE_EXTENSIONS.has(ext);

    return mimeValid && extValid;
}

function readAscii(bytes, start, length) {
    let out = '';
    const end = Math.min(bytes.length, start + length);
    for (let i = start; i < end; i += 1) {
        out += String.fromCharCode(bytes[i]);
    }

    return out;
}

/**
 * Verifikasi header biner ISOBMFF `ftyp` untuk memastikan file benar-benar berformat HEIC/HEIF.
 */
export async function hasHeicBinaryHeader(file) {
    if (!file || typeof file.slice !== 'function') {
        return false;
    }

    try {
        const buffer = await file.slice(0, 64).arrayBuffer();
        const bytes = new Uint8Array(buffer);
        if (bytes.length < 12) {
            return false;
        }

        if (readAscii(bytes, 4, 4) !== 'ftyp') {
            return false;
        }

        const majorBrand = readAscii(bytes, 8, 4).toLowerCase();
        if (HEIC_MAJOR_BRANDS.has(majorBrand)) {
            return true;
        }

        if (!HEIF_CONTAINER_BRANDS.has(majorBrand)) {
            return false;
        }

        const view = new DataView(buffer);
        const declaredSize = view.getUint32(0, false);
        const boxSize = Math.min(bytes.length, Math.max(16, declaredSize));
        const compatibleBrands = [];
        for (let offset = 16; offset + 4 <= boxSize; offset += 4) {
            compatibleBrands.push(readAscii(bytes, offset, 4).toLowerCase());
        }

        if (compatibleBrands.includes('avif') || compatibleBrands.includes('avis')) {
            return false;
        }

        return (
            compatibleBrands.length === 0 ||
            compatibleBrands.some((brand) => HEIC_MAJOR_BRANDS.has(brand) || HEIF_CONTAINER_BRANDS.has(brand))
        );
    } catch {
        return false;
    }
}

function buildConvertedFilename(originalName) {
    const safeName = typeof originalName === 'string' && originalName.trim() !== ''
        ? originalName.trim()
        : 'photo.heic';

    if (/\.(heic|heif)$/i.test(safeName)) {
        return safeName.replace(/\.(heic|heif)$/i, '.jpg');
    }

    return `${safeName}.jpg`;
}

/**
 * Konversi berkas HEIC/HEIF di browser (menggunakan Web Worker libheif) menjadi JPEG berkualitas tinggi
 * agar pratinjau tampil di semua browser dan server GD/Imagick dapat langsung memprosesnya ke WebP bebas EXIF.
 *
 * @param {File} file
 * @param {{ maxBytes?: number, quality?: number }} [options]
 * @returns {Promise<{ file: File, converted: boolean, originalName: string }>}
 */
export async function convertHeicFileIfNeeded(file, options = {}) {
    const maxBytes = Number(options.maxBytes) > 0 ? Number(options.maxBytes) : 10 * 1024 * 1024;
    const baseQuality = typeof options.quality === 'number' ? options.quality : 0.92;
    const looksHeic = isHeicByMetadata(file);
    const hasHeicHeader = await hasHeicBinaryHeader(file);

    if (!looksHeic && !hasHeicHeader) {
        return {
            file,
            converted: false,
            originalName: file.name,
        };
    }

    if (!hasHeicHeader) {
        throw new Error('Berkas HEIC tidak valid atau rusak. Pastikan file asli berformat HEIC/HEIF.');
    }

    const { heicTo } = await loadHeicModule();
    const qualitySteps = [baseQuality, 0.82, 0.72];
    let convertedBlob = null;

    for (const quality of qualitySteps) {
        convertedBlob = await heicTo({
            blob: file,
            type: 'image/jpeg',
            quality,
        });

        if (convertedBlob && convertedBlob.size <= maxBytes) {
            break;
        }
    }

    if (!convertedBlob || convertedBlob.size <= 0) {
        throw new Error('Gagal mengonversi foto HEIC di browser.');
    }

    if (convertedBlob.size > maxBytes) {
        const maxMb = Math.round(maxBytes / (1024 * 1024));
        throw new Error(`Hasil konversi foto HEIC melebihi batas maksimal ${maxMb} MB.`);
    }

    const convertedFile = new File([convertedBlob], buildConvertedFilename(file.name), {
        type: 'image/jpeg',
        lastModified: file.lastModified || Date.now(),
    });

    return {
        file: convertedFile,
        converted: true,
        originalName: file.name,
    };
}
