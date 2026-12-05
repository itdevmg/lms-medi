<?php

declare(strict_types=1);

use App\Modules\Grading\Services\FinalScoreCalculator;

it('weights components into a final score, counting missing grades as zero', function (): void {
    $calc = new FinalScoreCalculator;

    expect($calc->calculate([['weight' => 40, 'score' => 80, 'max' => 100], ['weight' => 60, 'score' => 50, 'max' => 100]]))->toBe(62.0)
        ->and($calc->calculate([['weight' => 50, 'score' => 20, 'max' => 40], ['weight' => 50, 'score' => null, 'max' => 100]]))->toBe(25.0)
        ->and($calc->calculate([['weight' => 100, 'score' => 7, 'max' => 9]]))->toBe(77.78); // pembulatan 2 desimal
});

it('normalizes over the included weight for provisional scores', function (): void {
    $calc = new FinalScoreCalculator;

    expect($calc->calculate([['weight' => 20, 'score' => 100, 'max' => 100]], normalize: true))->toBe(100.0)
        ->and($calc->calculate([['weight' => 20, 'score' => 100, 'max' => 100]]))->toBe(20.0);
});

it('handles boundaries: no weight, zero max, out-of-range scores', function (): void {
    $calc = new FinalScoreCalculator;

    expect($calc->calculate([]))->toBeNull()
        ->and($calc->calculate([['weight' => 0, 'score' => 90, 'max' => 100]]))->toBeNull()
        ->and($calc->calculate([['weight' => 100, 'score' => 90, 'max' => 0]]))->toBe(0.0)
        ->and($calc->calculate([['weight' => 100, 'score' => 150, 'max' => 100]]))->toBe(100.0)
        ->and($calc->calculate([['weight' => 100, 'score' => -5, 'max' => 100]]))->toBe(0.0);
});

it('computes percent and late penalty with consistent rounding', function (): void {
    $calc = new FinalScoreCalculator;

    expect($calc->percent(7, 9))->toBe(77.78)->and($calc->percent(5, 0))->toBe(0.0)
        ->and($calc->withPenalty(80, 100, 10))->toBe(72.0)->and($calc->withPenalty(85.5, 100, null))->toBe(85.5)
        ->and($calc->withPenalty(120, 100, 25))->toBe(75.0)->and($calc->withPenalty(33.33, 50, 15))->toBe(28.33);
});
