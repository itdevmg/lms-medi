<?php

declare(strict_types=1);

use App\Modules\Learning\Services\VideoEmbed;
use Tests\TestCase;

uses(TestCase::class);

it('turns trusted video links into embed urls', function (string $url, ?string $expected): void {
    expect((new VideoEmbed)->resolve($url))->toBe($expected);
})->with([
    'youtube watch' => ['https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'https://www.youtube.com/embed/aqz-KE-bpKQ'],
    'youtube short' => ['https://youtu.be/aqz-KE-bpKQ', 'https://www.youtube.com/embed/aqz-KE-bpKQ'],
    'youtube embed' => ['https://www.youtube.com/embed/aqz-KE-bpKQ', 'https://www.youtube.com/embed/aqz-KE-bpKQ'],
    'youtube mobile' => ['https://m.youtube.com/watch?v=aqz-KE-bpKQ', 'https://www.youtube.com/embed/aqz-KE-bpKQ'],
    'vimeo no longer allowed' => ['https://vimeo.com/123456789', null],
    'drive no longer allowed' => ['https://drive.google.com/file/d/1AbC-dEf_gH/view', null],
    'untrusted host' => ['https://evil.example/watch?v=aqz-KE-bpKQ', null],
    'lookalike host' => ['https://youtube.com.evil.example/watch?v=aqz-KE-bpKQ', null],
    'http scheme' => ['http://www.youtube.com/watch?v=aqz-KE-bpKQ', null],
    'bad id' => ['https://www.youtube.com/watch?v=<script>', null],
    'no id' => ['https://www.youtube.com/', null],
]);
