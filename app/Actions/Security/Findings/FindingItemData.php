<?php

declare(strict_types=1);

namespace App\Actions\Security\Findings;

use App\Enums\ItemType;
use App\Models\SecurityFinding;

/**
 * Data item bug perbaikan yang dibuat dari temuan. Evidence tidak disalin ke item (disk privat,
 * hanya Cyber/Manager/Chief); deadline item = batas SLA perbaikan.
 */
final class FindingItemData
{
    /**
     * @return array{type: string, title: string, description: string, steps_to_reproduce: string|null, priority: string, due_date: string}
     */
    public static function from(SecurityFinding $finding, ?string $retestNotes = null): array
    {
        $sections = array_filter([
            $retestNotes === null ? null : "Hasil retest (gagal):\n{$retestNotes}",
            $finding->description,
            $finding->business_impact === null ? null : "Dampak bisnis:\n{$finding->business_impact}",
            "Rekomendasi perbaikan:\n{$finding->recommendation}",
            "Severity {$finding->severity->label()} · Temuan keamanan #{$finding->id}"
                .($finding->system ? " · Sistem: {$finding->system}" : ''),
        ], static fn (?string $section): bool => filled($section));

        return [
            'type' => ItemType::Bug->value,
            'title' => ($retestNotes === null ? '[Security] ' : '[Security · Retest gagal] ').$finding->title,
            'description' => implode("\n\n", $sections),
            'steps_to_reproduce' => $finding->steps_to_reproduce,
            'priority' => $finding->severity->priority()->value,
            'due_date' => $finding->fix_due_at->toDateString(),
        ];
    }
}
