<?php

declare(strict_types=1);

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\SecurityActivityStatus;
use App\Enums\SecurityFindingStatus;
use App\Enums\SecurityIncidentStatus;
use App\Enums\SecurityReviewStatus;
use App\Enums\SecuritySeverity;
use App\Models\Item;
use App\Models\ItemStatusLog;
use App\Models\Project;
use App\Models\SecurityActivity;
use App\Models\SecurityFinding;
use App\Models\SecurityIncident;
use App\Models\SecurityReview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-03 10:00', 'Asia/Jakarta'));
    Storage::fake('local');
});

/** Tandai item perbaikan selesai (Done) pada $at untuk menyiapkan retest. */
function securityMarkItemDone(Item $item, string $at): void
{
    $item->forceFill(['status' => ItemStatus::Done, 'approved_at' => $at])->save();

    $log = new ItemStatusLog([
        'item_id' => $item->id,
        'from_status' => ItemStatus::QaPassed,
        'to_status' => ItemStatus::Done,
        'user_id' => manager()->id,
    ]);
    $log->created_at = CarbonImmutable::parse($at, 'Asia/Jakarta');
    $log->save();
}

it('cyber melihat semua project & item tanpa menjadi anggota', function (): void {
    $cyber = User::factory()->cyber()->create();
    $project = Project::factory()->create();
    $item = Item::factory()->create(['project_id' => $project->id]);

    $this->actingAs($cyber)->get("/projects/{$project->id}")->assertOk();
    $this->actingAs($cyber)->get("/items/{$item->id}")->assertOk();
    $this->actingAs($cyber)
        ->post("/items/{$item->id}/notes", ['body' => 'Endpoint ini perlu rate limit.'])
        ->assertSessionHasNoErrors();
});

it('cyber mencatat temuan dengan evidence dan batas perbaikan sesuai SLA', function (): void {
    $cyber = User::factory()->cyber()->create();
    $project = Project::factory()->create();

    $this->actingAs($cyber)->post('/security/findings', [
        'project_id' => $project->id,
        'title' => 'IDOR pada endpoint order',
        'severity' => 'critical',
        'recommendation' => 'Validasi kepemilikan order di server.',
        'found_at' => '2026-11-03 09:30',
        'evidence' => [UploadedFile::fake()->image('bukti.png')],
    ])->assertSessionHasNoErrors();

    $finding = SecurityFinding::query()->sole();

    expect($finding->status)->toBe(SecurityFindingStatus::Pending)
        ->and($finding->severity)->toBe(SecuritySeverity::Critical)
        ->and($finding->evidence_paths)->toHaveCount(1)
        ->and($finding->fix_due_at->toDateTimeString())->toBe('2026-11-06 09:30:00');

    Storage::disk('local')->assertExists($finding->evidence_paths[0]);
    $this->actingAs($cyber)->get('/security/evidence/findings/'.$finding->id.'/0')->assertOk();
});

it('programmer dan QA tidak bisa melihat atau mencatat temuan kerentanan', function (): void {
    $finding = SecurityFinding::factory()->create();

    foreach ([User::factory()->programmer()->create(), User::factory()->qa()->create()] as $user) {
        $this->actingAs($user)->get('/security/findings')->assertForbidden();
        $this->actingAs($user)->get("/security/findings/{$finding->id}")->assertForbidden();
        $this->actingAs($user)->get("/security/evidence/findings/{$finding->id}/0")->assertForbidden();
        $this->actingAs($user)->post('/security/findings', ['title' => 'x'])->assertForbidden();
    }
});

it('manager menyetujui temuan menjadi item bug dengan rekomendasi perbaikan', function (): void {
    $finding = SecurityFinding::factory()->create(['severity' => SecuritySeverity::Critical]);

    $this->actingAs(manager())->post("/security/findings/{$finding->id}/approve", ['note' => 'Prioritaskan.'])
        ->assertSessionHasNoErrors();

    $finding->refresh()->load('item');

    expect($finding->status)->toBe(SecurityFindingStatus::InProgress)
        ->and($finding->item)->not->toBeNull()
        ->and($finding->item->type)->toBe(ItemType::Bug)
        ->and($finding->item->title)->toStartWith('[Security] ')
        ->and($finding->item->description)->toContain($finding->recommendation)
        ->and($finding->item->created_by)->toBe($finding->reported_by);
});

it('cyber tidak bisa menyetujui temuannya sendiri dan temuan hanya diproses sekali', function (): void {
    $finding = SecurityFinding::factory()->create()->load('reporter');

    $this->actingAs($finding->reporter)->post("/security/findings/{$finding->id}/approve")->assertForbidden();

    $this->actingAs(manager())->post("/security/findings/{$finding->id}/reject", ['note' => 'False positive.'])
        ->assertSessionHasNoErrors();
    $this->actingAs(manager())->post("/security/findings/{$finding->id}/approve")->assertSessionHasErrors('finding');

    expect($finding->refresh()->status)->toBe(SecurityFindingStatus::Rejected);
});

it('menolak temuan wajib disertai alasan', function (): void {
    $finding = SecurityFinding::factory()->create();

    $this->actingAs(manager())->post("/security/findings/{$finding->id}/reject", ['note' => ''])
        ->assertSessionHasErrors('note');

    expect($finding->refresh()->status)->toBe(SecurityFindingStatus::Pending);
});

it('retest hanya bisa setelah item perbaikan selesai; lulus menutup temuan', function (): void {
    $finding = SecurityFinding::factory()->create();
    $this->actingAs(manager())->post("/security/findings/{$finding->id}/approve");
    $finding->refresh()->load(['item', 'reporter']);

    $this->actingAs($finding->reporter)
        ->post("/security/findings/{$finding->id}/retest", ['result' => 'passed', 'notes' => 'Aman.'])
        ->assertSessionHasErrors('finding');

    securityMarkItemDone($finding->item, '2026-11-03 09:00');

    $this->actingAs($finding->reporter)
        ->post("/security/findings/{$finding->id}/retest", ['result' => 'passed', 'notes' => 'Endpoint sudah menolak akses.'])
        ->assertSessionHasNoErrors();

    $finding->refresh();

    expect($finding->status)->toBe(SecurityFindingStatus::Closed)
        ->and($finding->retest_count)->toBe(1)
        ->and($finding->closed_at)->not->toBeNull();
});

it('retest gagal membuat item bug lanjutan dan temuan tetap open', function (): void {
    $finding = SecurityFinding::factory()->create();
    $this->actingAs(manager())->post("/security/findings/{$finding->id}/approve");
    $finding->refresh()->load(['item', 'reporter']);
    $firstItemId = $finding->item_id;
    securityMarkItemDone($finding->item, '2026-11-03 09:00');

    $this->actingAs($finding->reporter)
        ->post("/security/findings/{$finding->id}/retest", ['result' => 'failed', 'notes' => 'Masih bisa diakses lewat API v1.'])
        ->assertSessionHasNoErrors();

    $finding->refresh()->load('item');

    expect($finding->status)->toBe(SecurityFindingStatus::InProgress)
        ->and($finding->item_id)->not->toBe($firstItemId)
        ->and($finding->item->status)->toBe(ItemStatus::Backlog)
        ->and($finding->item->title)->toContain('Retest gagal')
        ->and($finding->item->description)->toContain('Masih bisa diakses lewat API v1.');
});

it('insiden maju bertahap dan penutupan wajib akar masalah & pencegahan', function (): void {
    $incident = SecurityIncident::factory()->create();
    $cyber = User::query()->findOrFail($incident->reported_by);

    foreach (['escalated', 'contained', 'recovered'] as $expected) {
        $this->actingAs($cyber)->post("/security/incidents/{$incident->id}/advance", ['note' => "Tahap {$expected}"])
            ->assertSessionHasNoErrors();
        expect($incident->refresh()->status->value)->toBe($expected);
    }

    $this->actingAs($cyber)->post("/security/incidents/{$incident->id}/advance", ['note' => 'Selesai'])
        ->assertSessionHasErrors(['root_cause', 'prevention']);

    $this->actingAs($cyber)->post("/security/incidents/{$incident->id}/advance", [
        'note' => 'Selesai',
        'root_cause' => 'Password admin lemah.',
        'prevention' => 'Wajib MFA untuk akun admin.',
    ])->assertSessionHasNoErrors();

    $incident->refresh();

    expect($incident->status)->toBe(SecurityIncidentStatus::Closed)
        ->and($incident->escalated_at)->not->toBeNull()
        ->and($incident->closed_at)->not->toBeNull()
        ->and($incident->updates()->count())->toBe(4);
});

it('programmer mengajukan clearance; cyber memberi rekomendasi dengan catatan', function (): void {
    $programmer = User::factory()->programmer()->create();
    $project = Project::factory()->create();
    $project->members()->attach($programmer);

    $this->actingAs($programmer)->post('/security/reviews', [
        'project_id' => $project->id,
        'title' => 'Checkout v2',
        'go_live_date' => '2026-11-10',
        'is_risky' => true,
    ])->assertSessionHasNoErrors();

    $review = SecurityReview::query()->sole();
    $cyber = User::factory()->cyber()->create();

    $this->actingAs($programmer)->post("/security/reviews/{$review->id}/decide", ['decision' => 'cleared'])
        ->assertForbidden();
    $this->actingAs($cyber)->post("/security/reviews/{$review->id}/decide", ['decision' => 'blocked', 'note' => ''])
        ->assertSessionHasErrors('note');
    $this->actingAs($cyber)->post("/security/reviews/{$review->id}/decide", [
        'decision' => 'blocked',
        'note' => 'Critical IDOR belum ditutup.',
    ])->assertSessionHasNoErrors();

    $review->refresh();

    expect($review->status)->toBe(SecurityReviewStatus::Blocked)
        ->and($review->reviewer_id)->toBe($cyber->id)
        ->and($review->decided_at)->not->toBeNull();
});

it('aktivitas rutin wajib hasil & bukti; N/A hanya oleh manager', function (): void {
    $activity = SecurityActivity::factory()->create();
    $cyber = User::query()->findOrFail($activity->assignee_id);

    $this->actingAs($cyber)->post("/security/activities/{$activity->id}/complete", ['result' => 'Tidak ada akun aktif ex-karyawan.'])
        ->assertSessionHasErrors('evidence');
    $this->actingAs($cyber)->post("/security/activities/{$activity->id}/cancel", ['note' => 'Tidak perlu.'])
        ->assertForbidden();

    $this->actingAs($cyber)->post("/security/activities/{$activity->id}/complete", [
        'result' => 'Tidak ada akun aktif ex-karyawan.',
        'evidence' => [UploadedFile::fake()->create('review.pdf', 100, 'application/pdf')],
    ])->assertSessionHasNoErrors();

    $activity->refresh();

    expect($activity->status)->toBe(SecurityActivityStatus::Done)
        ->and($activity->completed_at)->not->toBeNull()
        ->and($activity->evidence_paths)->toHaveCount(1);

    $other = SecurityActivity::factory()->create();
    $this->actingAs(manager())->post("/security/activities/{$other->id}/cancel", ['note' => 'Tidak ada backup bulan ini.'])
        ->assertSessionHasNoErrors();

    expect($other->refresh()->status)->toBe(SecurityActivityStatus::Cancelled);
});

it('halaman modul keamanan dapat dibuka oleh cyber dan manager', function (): void {
    $finding = SecurityFinding::factory()->create();
    $incident = SecurityIncident::factory()->create();
    $review = SecurityReview::factory()->create();
    SecurityActivity::factory()->create();

    foreach ([User::factory()->cyber()->create(), manager()] as $user) {
        foreach ([
            '/security/findings', "/security/findings/{$finding->id}",
            '/security/incidents', "/security/incidents/{$incident->id}",
            '/security/reviews', "/security/reviews/{$review->id}",
            '/security/activities', '/security/activities/create',
        ] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }
});
