<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonImmutable $spent_on
 */
#[Fillable(['title', 'amount_cents', 'spent_on', 'paid_by_member_id'])]
class Expense extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return ['spent_on' => 'immutable_date', 'amount_cents' => 'integer'];
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'paid_by_member_id');
    }
}
