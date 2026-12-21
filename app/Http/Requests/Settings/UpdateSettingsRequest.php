<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\CyberIndicator;
use App\Enums\SettingKey;
use App\Models\KpiPeriod;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateSettingsRequest extends FormRequest
{
    /**
     * Otorisasi sebelum validasi, agar user tanpa izin mendapat 403, bukan error validasi.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manageSettings', KpiPeriod::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $sumsToOne = static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_array($value) && abs(array_sum(array_map('floatval', $value)) - 1) > 0.001) {
                $fail('Total bobot harus 100%.');
            }
        };

        $cyberWeightsSumTo100 = static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_array($value) && abs(array_sum(array_map(
                static fn (mixed $entry): float => is_array($entry) ? (float) ($entry['weight'] ?? 0) : 0.0,
                $value,
            )) - 100) > 0.001) {
                $fail('Total bobot indikator Cyber Security harus 100 poin.');
            }
        };
        $indicatorKeys = implode(',', array_map(static fn (CyberIndicator $indicator): string => $indicator->value, CyberIndicator::cases()));
        $severities = 'array:critical,high,medium,low';

        return [
            'difficulty_points' => ['required', 'array:1,2,3,4,5'],
            'difficulty_points.*' => ['required', 'integer', 'min:0', 'max:100'],
            'reopen_window_days' => ['required', 'integer', 'min:0', 'max:365'],
            'self_assign_enabled' => ['required', 'boolean'],
            'daily_target_points' => ['required', 'numeric', 'min:0.5', 'max:100'],
            'programmer_weights' => ['required', 'array:productivity,timeliness,quality', $sumsToOne],
            'programmer_weights.*' => ['required', 'numeric', 'min:0', 'max:1'],
            'quality_scores' => ['required', 'array:none,minor,major,critical'],
            'quality_scores.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'qa_monthly_throughput_target' => ['required', 'numeric', 'min:1', 'max:10000'],
            'qa_review_target_hours' => ['required', 'numeric', 'min:0.5', 'max:200'],
            'qa_weights' => ['required', 'array:throughput,speed,accuracy', $sumsToOne],
            'qa_weights.*' => ['required', 'numeric', 'min:0', 'max:1'],
            'work_start' => ['required', 'date_format:H:i'],
            'work_end' => ['required', 'date_format:H:i', 'after:work_start'],
            'work_start_saturday' => ['required', 'date_format:H:i'],
            'work_end_saturday' => ['required', 'date_format:H:i', 'after:work_start_saturday'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['integer', 'between:1,7', 'distinct'],
            'cyber_indicators' => ['required', "array:{$indicatorKeys}", 'size:'.count(CyberIndicator::cases()), $cyberWeightsSumTo100],
            'cyber_indicators.*' => ['required', 'array:weight,target'],
            'cyber_indicators.*.weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'cyber_indicators.*.target' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'cyber_response_hours' => ['required', $severities],
            'cyber_response_hours.*' => ['required', 'numeric', 'min:0.1', 'max:500'],
            'cyber_fix_days' => ['required', $severities],
            'cyber_fix_days.*' => ['required', 'numeric', 'min:0.1', 'max:365'],
            'cyber_retest_hours' => ['required', 'numeric', 'min:0.5', 'max:500'],
        ];
    }

    /**
     * Nilai siap simpan, dengan tipe yang konsisten.
     *
     * @return array<string, mixed>
     */
    public function values(): array
    {
        $data = $this->validated();

        return [
            SettingKey::DifficultyPoints->value => array_map('intval', $data['difficulty_points']),
            SettingKey::ReopenWindowDays->value => (int) $data['reopen_window_days'],
            SettingKey::SelfAssignEnabled->value => (bool) $data['self_assign_enabled'],
            SettingKey::DailyTargetPoints->value => (float) $data['daily_target_points'],
            SettingKey::ProgrammerWeights->value => array_map('floatval', $data['programmer_weights']),
            SettingKey::QualityScores->value => array_map('floatval', $data['quality_scores']),
            SettingKey::QaMonthlyThroughputTarget->value => (float) $data['qa_monthly_throughput_target'],
            SettingKey::QaReviewTargetHours->value => (float) $data['qa_review_target_hours'],
            SettingKey::QaWeights->value => array_map('floatval', $data['qa_weights']),
            SettingKey::WorkStart->value => $data['work_start'],
            SettingKey::WorkEnd->value => $data['work_end'],
            SettingKey::WorkStartSaturday->value => $data['work_start_saturday'],
            SettingKey::WorkEndSaturday->value => $data['work_end_saturday'],
            SettingKey::WorkDays->value => array_values(array_map('intval', $data['work_days'])),
            SettingKey::CyberIndicators->value => array_map(
                static fn (array $entry): array => ['weight' => (float) $entry['weight'], 'target' => (float) $entry['target']],
                $data['cyber_indicators'],
            ),
            SettingKey::CyberResponseHours->value => array_map('floatval', $data['cyber_response_hours']),
            SettingKey::CyberFixDays->value => array_map('floatval', $data['cyber_fix_days']),
            SettingKey::CyberRetestHours->value => (float) $data['cyber_retest_hours'],
        ];
    }
}
