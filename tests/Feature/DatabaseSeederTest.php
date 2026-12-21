<?php

declare(strict_types=1);

use App\Enums\ItemStatus;
use App\Enums\Role;
use App\Models\Item;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\CyberUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DesignerUserSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('seeder menghasilkan data yang bisa dipakai di semua halaman utama', function (): void {
    $this->seed(DatabaseSeeder::class);

    $manager = User::query()->where('email', 'manager@devscore.test')->sole();
    $programmer = User::query()->where('email', 'programmer@devscore.test')->sole();

    expect(Item::query()->where('status', ItemStatus::Done)->count())->toBe(30)
        ->and(Item::query()->whereNull('assignee_id')->whereNotNull('difficulty')->count())->toBeGreaterThanOrEqual(6);

    foreach (['/', '/projects', '/items', '/approval', '/qa', '/settings'] as $url) {
        $this->actingAs($manager)->get($url)->assertOk();
    }

    $this->actingAs($programmer)->get('/items/available')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('items.meta.total', fn (int $total) => $total >= 6));

    $start = CarbonImmutable::now()->subDays(90)->toDateString();
    $end = CarbonImmutable::now()->toDateString();

    $this->actingAs($manager)->get("/kpi?start={$start}&end={$end}")
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->has('rows', 6)));
});

it('DesignerUserSeeder membuat akun UI/UX designer sekali saja dan bisa dijalankan ulang', function (): void {
    $this->seed(DesignerUserSeeder::class);
    $this->seed(DesignerUserSeeder::class);

    $designer = User::query()->where('email', DesignerUserSeeder::EMAIL)->sole();

    expect($designer->role)->toBe(Role::Designer)
        ->and($designer->is_active)->toBeTrue();

    $this->actingAs($designer)->get('/feature-requests')->assertOk();
});

it('CyberUserSeeder membuat akun Cyber Security sekali saja dan bisa dijalankan ulang', function (): void {
    $this->seed(CyberUserSeeder::class);
    $this->seed(CyberUserSeeder::class);

    $cyber = User::query()->where('email', CyberUserSeeder::EMAIL)->sole();

    expect($cyber->role)->toBe(Role::Cyber)
        ->and($cyber->is_active)->toBeTrue();

    $this->actingAs($cyber)->get('/security/findings')->assertOk();
    $this->actingAs($cyber)->get('/projects')->assertOk();
});
