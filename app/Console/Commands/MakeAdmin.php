<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin';

    protected $description = 'Buat akun admin atau jadikan akun yang sudah ada sebagai admin.';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->ask('Email admin')));
        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']]);
        if ($validator->fails()) {
            $this->error('Alamat email belum valid.');

            return self::FAILURE;
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($user) {
            if ($user->is_admin) {
                $this->info('Akun ini sudah memiliki akses admin.');

                return self::SUCCESS;
            }
            if (! $this->confirm('Jadikan akun '.$email.' sebagai admin?', false)) {
                return self::SUCCESS;
            }
        } else {
            do {
                $name = $this->ask('Nama admin');
                $validator = Validator::make(['name' => $name], ['name' => ['required', 'string', 'max:255']], [
                    'name.required' => 'Nama admin perlu diisi.',
                    'name.string' => 'Nama admin harus berupa teks.',
                    'name.max' => 'Nama admin maksimal 255 karakter.',
                ]);
                foreach ($validator->errors()->all() as $message) {
                    $this->error($message);
                }
            } while ($validator->fails());

            $this->line('Karakter password disembunyikan saat diketik. Ketik password, lalu tekan Enter.');
            do {
                $password = $this->secret('Password admin (minimal 8 karakter)');
                $confirmation = $this->secret('Ulangi password admin');
                $validator = Validator::make(
                    ['password' => $password, 'password_confirmation' => $confirmation],
                    ['password' => ['required', 'string', 'min:8', 'confirmed']],
                    [
                        'password.required' => 'Password perlu diisi.',
                        'password.string' => 'Password harus berupa teks.',
                        'password.min' => 'Password minimal 8 karakter.',
                        'password.confirmed' => 'Pengulangan password belum sama. Ketik ulang kedua isian password.',
                    ],
                );
                foreach ($validator->errors()->all() as $message) {
                    $this->error($message);
                }
            } while ($validator->fails());

            $user = new User;
            $user->name = $name;
            $user->email = $email;
            $user->password = $password;
        }

        $user->is_admin = true;
        $user->save();
        $this->info('Akun admin siap. Masuk melalui halaman /masuk.');

        return self::SUCCESS;
    }
}
