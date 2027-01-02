<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Akun awal. Password diambil dari .env (SEED_*_PASSWORD); kalau kosong dibuat acak
 * dan ditulis ke AKUN-LOGIN.txt (file ini di-.gitignore, jangan diupload ke hosting).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Owner Kopi Senja', 'owner@kopisenja.test', User::ROLE_OWNER, 'SEED_OWNER_PASSWORD', null],
            ['Barista Satu', 'barista1@kopisenja.test', User::ROLE_EMPLOYEE, 'SEED_EMPLOYEE_PASSWORD', ['Barista', '07:00', '15:00', 2500000]],
            ['Kasir Satu', 'kasir1@kopisenja.test', User::ROLE_EMPLOYEE, 'SEED_EMPLOYEE_PASSWORD', ['Kasir', '14:00', '22:00', 2300000]],
            ['Customer Demo', 'customer@kopisenja.test', User::ROLE_CUSTOMER, 'SEED_CUSTOMER_PASSWORD', null],
        ];

        $lines = ['Akun login Kopi Senja (dibuat '.now()->format('d-m-Y H:i').')', ''];

        foreach ($accounts as [$name, $email, $role, $envKey, $employee]) {
            $password = env($envKey) ?: Str::password(12, symbols: false);

            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $password,
                'role' => $role,
                'is_active' => true,
            ]);

            if ($employee) {
                [$position, $start, $end, $salary] = $employee;
                $user->employee()->updateOrCreate([], [
                    'position' => $position,
                    'shift_start' => $start,
                    'shift_end' => $end,
                    'base_salary' => $salary,
                    'joined_at' => now()->subMonths(3)->toDateString(),
                ]);
            }

            $lines[] = str_pad(User::ROLES[$role], 10).$email.'  /  '.$password;
        }

        // Tes juga menjalankan seeder ini; jangan timpa daftar akun yang asli.
        if (app()->runningUnitTests()) {
            return;
        }

        File::put(base_path('AKUN-LOGIN.txt'), implode(PHP_EOL, $lines).PHP_EOL);
        $this->command?->info('Akun dibuat. Lihat AKUN-LOGIN.txt untuk password.');
    }
}
