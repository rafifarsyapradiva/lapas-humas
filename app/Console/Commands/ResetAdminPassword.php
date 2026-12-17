<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ResetAdminPassword extends Command
{
    /**
     * @var string
     */
    protected $signature = 'admin:reset-password {email? : Alamat email akun admin yang kata sandinya ingin diatur ulang}';

    /**
     * @var string
     */
    protected $description = 'Atur ulang kata sandi akun admin secara interaktif via CLI (pemulihan darurat tanpa SMTP)';

    public function handle(): int
    {
        $rawEmail = $this->argument('email');
        if (! is_string($rawEmail) || trim($rawEmail) === '') {
            $rawEmail = (string) $this->ask('Masukkan alamat email admin');
        }

        $email = Str::lower(trim($rawEmail));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->components->error('Alamat email tidak valid.');

            return self::FAILURE;
        }

        /** @var User|null $user */
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($user === null) {
            $this->components->error("Akun admin dengan email [{$email}] tidak ditemukan.");

            return self::FAILURE;
        }

        $password = (string) $this->secret('Masukkan kata sandi baru (minimal 8 karakter)');
        $confirmation = (string) $this->secret('Konfirmasi kata sandi baru');

        $validator = Validator::make(
            [
                'password' => $password,
                'password_confirmation' => $confirmation,
            ],
            [
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ],
            [
                'password.required' => 'Kata sandi baru wajib diisi.',
                'password.min' => 'Kata sandi baru minimal :min karakter.',
                'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        $this->components->info("Kata sandi akun admin [{$user->email}] berhasil diperbarui.");

        return self::SUCCESS;
    }
}
