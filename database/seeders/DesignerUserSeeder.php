<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Menambahkan role & akun UI/UX Designer ke database yang sudah berjalan.
 * Aman dijalankan berulang dan tidak memakai factory (Faker tidak terpasang di produksi):
 *
 *   php artisan db:seed --class=DesignerUserSeeder --force
 *
 * Password diambil dari env DESIGNER_PASSWORD; bila kosong dibuatkan acak dan ditampilkan sekali.
 * Akun yang sudah ada tidak diubah password-nya.
 */
class DesignerUserSeeder extends Seeder
{
    public const EMAIL = 'designer@devscore.test';

    public function run(): void
    {
        $role = SpatieRole::firstOrCreate(['name' => Role::Designer->value]);
        $permissions = ['menu-project', 'menu-item'];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
        $role->syncPermissions($permissions);

        $user = User::query()->where('email', self::EMAIL)->first();

        if ($user !== null) {
            $this->command?->info('Akun UI/UX Designer sudah ada: '.self::EMAIL);

            return;
        }

        $password = (string) env('DESIGNER_PASSWORD', '');
        $generated = $password === '';
        $password = $generated ? Str::password(14, symbols: false) : $password;

        $user = User::query()->create([
            'name' => 'UI/UX Designer',
            'email' => self::EMAIL,
            'password' => $password,
            'role' => Role::Designer,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        $this->command?->info('Akun UI/UX Designer dibuat: '.self::EMAIL
            .($generated ? " (password: {$password})" : ''));
    }
}
