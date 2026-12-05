<?php

declare(strict_types=1);

use App\Modules\Progress\Services\ProgressCalculator;

it('computes the course percentage consistently', function (): void {
    $calc = new ProgressCalculator;

    expect($calc->percent(0, 0))->toBe(0)->and($calc->percent(0, 5))->toBe(0)->and($calc->percent(1, 3))->toBe(33)
        ->and($calc->percent(2, 3))->toBe(67)->and($calc->percent(5, 5))->toBe(100)->and($calc->percent(9, 5))->toBe(100);
});

it('derives the status: not started, in progress, completed', function (): void {
    $calc = new ProgressCalculator;

    expect($calc->status(0, 4))->toBe('not_started')->and($calc->status(1, 4))->toBe('in_progress')
        ->and($calc->status(4, 4))->toBe('completed')->and($calc->status(0, 0))->toBe('not_started')
        ->and($calc->label('completed'))->toBe('Selesai')->and($calc->label('in_progress'))->toBe('Sedang belajar');
});
