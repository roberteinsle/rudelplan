<?php

namespace App\Models;

use App\Enums\MealSlot;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property CarbonImmutable $date
 * @property MealSlot $slot
 */
#[Fillable(['date', 'slot', 'dish'])]
class Meal extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date:Y-m-d',
            'slot' => MealSlot::class,
        ];
    }

    /**
     * @return BelongsToMany<Member, $this>
     */
    public function cooks(): BelongsToMany
    {
        return $this->belongsToMany(Member::class)->orderBy('members.id');
    }

    public function title(): string
    {
        return __('meals.title_for', [
            'slot' => $this->slot->label(),
            'date' => $this->date->translatedFormat(__('app.date.weekday_short')),
        ]);
    }
}
