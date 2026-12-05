<?php

declare(strict_types=1);

namespace App\Modules\Grading\Services;

/**
 * Rumus nilai akhir (murni, tanpa I/O; diuji unit). Setiap komponen: bobot (persen), nilai, nilai maksimum.
 * Komponen tanpa nilai dihitung 0. Pembulatan 2 desimal (half-up) dan hasil dibatasi 0–100.
 */
final class FinalScoreCalculator
{
    /**
     * @param  list<array{weight: float, score: float|null, max: float}>  $components
     * @param  bool  $normalize  true = dibagi total bobot komponen yang disertakan (nilai sementara dari komponen terbit)
     */
    public function calculate(array $components, bool $normalize = false): ?float
    {
        $totalWeight = array_sum(array_column($components, 'weight'));
        if ($totalWeight <= 0) {
            return null;
        }

        $sum = 0.0;
        foreach ($components as $c) {
            $sum += $c['max'] > 0 ? $c['weight'] * (min(max($c['score'] ?? 0.0, 0.0), $c['max']) / $c['max']) : 0.0;
        }

        return $this->round(min(max($normalize ? $sum / $totalWeight * 100 : $sum, 0.0), 100.0));
    }

    /** Persentase skor terhadap maksimum (0–100), 2 desimal. */
    public function percent(float $score, float $max): float
    {
        return $max > 0 ? $this->round(min(max($score / $max * 100, 0.0), 100.0)) : 0.0;
    }

    /** Nilai tugas setelah penalti keterlambatan (persen pengurang dari nilai mentah). */
    public function withPenalty(float $raw, float $max, ?int $penaltyPercent): float
    {
        $clamped = min(max($raw, 0.0), $max);

        return $this->round($penaltyPercent === null ? $clamped : $clamped * (100 - $penaltyPercent) / 100);
    }

    private function round(float $value): float
    {
        return round($value, 2, PHP_ROUND_HALF_UP);
    }
}
