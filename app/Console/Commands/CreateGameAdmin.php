<?php

namespace App\Console\Commands;

use App\Models\GameAdmin;
use Illuminate\Console\Command;

class CreateGameAdmin extends Command
{
    protected $signature = 'mediclash:create-admin';

    protected $description = 'Create a MediClash administrator account';

    public function handle(): int
    {
        $this->info('MediClash - Create Administrator');

        $username = strtolower(
            trim((string) $this->ask('Username admin'))
        );

        if (! preg_match('/\A[a-z0-9_]{3,30}\z/', $username)) {

            $this->error(
                'Username harus 3-30 karakter: huruf, angka, atau underscore.'
            );

            return self::FAILURE;
        }

        if (GameAdmin::where('username', $username)->exists()) {

            $this->error('Username sudah digunakan.');

            return self::FAILURE;
        }

        $password = (string) $this->secret(
            'Password admin'
        );

        if (
            mb_strlen($password) < 12 ||
            strlen($password) > 72
        ) {
            $this->error(
                'Password minimal 12 karakter dan maksimal 72 byte.'
            );

            return self::FAILURE;
        }

        $confirmation = (string) $this->secret(
            'Konfirmasi password'
        );

        if ($password !== $confirmation) {

            $this->error('Konfirmasi password tidak cocok.');

            return self::FAILURE;
        }

        GameAdmin::create([
            'username' => $username,
            'password' => $password,
        ]);

        $this->info('Akun admin berhasil dibuat!');
        $this->line('Username: '.$username);

        return self::SUCCESS;
    }
}
