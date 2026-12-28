<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['from_member_id', 'to_member_id', 'amount_cents'])]
class Settlement extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return ['amount_cents' => 'integer'];
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function from(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'from_member_id');
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function to(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'to_member_id');
    }
}
