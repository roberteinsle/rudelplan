<?php

namespace App\Models;

use App\Enums\LegalKind;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A published legal page as Markdown
 *
 * @property LegalKind $kind
 * @property string $body
 * @property string $fingerprint
 * @property CarbonImmutable $updated_at
 */
#[Fillable(['kind', 'body', 'fingerprint'])]
class LegalPage extends Model
{
    protected $primaryKey = 'kind';

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['kind' => LegalKind::class, 'updated_at' => 'immutable_datetime'];
    }
}
