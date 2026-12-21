<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\SettingKey;
use App\Models\Setting;
use App\Models\User;
use App\Services\SettingRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Menambahkan role & akun Cyber Security ke database yang sudah berjalan, beserta nilai awal
 * pengaturan KPI Cyber yang belum ada. Aman dijalankan berulang dan tidak memakai factory:
 *
 *   php artisan db:seed --class=CyberUserSeeder --force
 *
 * Password diambil dari env CYBER_PASSWORD; bila kosong dibuatkan acak dan ditampilkan sekali.
 * Akun yang sudah ada tidak diubah password-nya; pengaturan yang sudah ada tidak ditimpa.
 */
class CyberUserSeeder extends Seeder
{
    public const EMAIL = 'cyber@devscore.test';

    /** @var list<string> */
    public const PERMISSIONS = ['menu-project', 'menu-item'];

    public function run(SettingRepository $settings): void
    {
        foreach ([SettingKey::CyberIndicators, SettingKey::CyberResponseHours, SettingKey::CyberFixDays, SettingKey::CyberRetestHours] as $key) {
            if (! Setting::query()->where('key', $key->value)->exists()) {
                $settings->set($key, $key->defaultValue());
            }
        }

        $role = SpatieRole::firstOrCreate(['name' => Role::Cyber->value]);
        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
        $role->syncPermissions(self::PERMISSIONS);

        if (User::query()->where('email', self::EMAIL)->exists()) {
            $this->command->info('Akun Cyber Security sudah ada: '.self::EMAIL);

            return;
        }

        $password = (string) getenv('CYBER_PASSWORD');
        $generated = $password === '';
        $password = $generated ? Str::password(14, symbols: false) : $password;

        $user = User::query()->create([
            'name' => 'Cyber Security',
            'email' => self::EMAIL,
            'password' => $password,
            'role' => Role::Cyber,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        $this->command->info('Akun Cyber Security dibuat: '.self::EMAIL
            .($generated ? " (password: {$password})" : ''));
    }
}
