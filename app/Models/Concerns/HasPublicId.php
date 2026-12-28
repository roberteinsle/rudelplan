<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A random id for addresses. The primary key counts up and would tell how many trips or expenses exist.
 *
 * @mixin Model
 */
trait HasPublicId
{
    /** Route constraint, checked before any query runs */
    public const string PUBLIC_ID_PATTERN = '[0-9a-z]{12}';

    public static function newPublicId(): string
    {
        return Str::lower(Str::random(12));
    }

    protected static function bootHasPublicId(): void
    {
        static::creating(function (self $model) {
            $model->setAttribute('public_id', static::newPublicId());
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
