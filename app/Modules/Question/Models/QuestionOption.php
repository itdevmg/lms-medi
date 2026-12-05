<?php

declare(strict_types=1);

namespace App\Modules\Question\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Opsi jawaban / jawaban yang diterima. `is_correct` adalah kunci jawaban: tidak pernah dikirim ke peserta.
 *
 * @property int $id
 * @property int $question_id
 * @property string $body
 * @property bool $is_correct
 * @property int $position
 */
#[Fillable(['body', 'is_correct', 'position'])]
class QuestionOption extends Model
{
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }
}
