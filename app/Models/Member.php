<?php

namespace App\Models;

use App\Enums\DietOption;
use App\Models\Concerns\HasPublicId;
use App\Support\Names;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * A person on a trip. Without a user it is a name somebody else entered, for example a child.
 */
#[Fillable(['name', 'is_child', 'shares_costs'])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    use HasPublicId;

    protected function casts(): array
    {
        return [
            'is_organizer' => 'boolean',
            'is_child' => 'boolean',
            'shares_costs' => 'boolean',
            // May be health data
            'diet' => 'encrypted:array',
            'diet_note' => 'encrypted',
            'joined_at' => 'immutable_datetime',
            'removed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Trip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The adults of the own couple or family including this person, otherwise just this person.
     *
     * @return Collection<int, Member>
     */
    public function adultsOfGroup(): Collection
    {
        if ($this->party_id === null) {
            return $this->trip->activeMembers->toBase()->where('id', $this->id)->values();
        }

        return $this->trip->activeMembers->toBase()
            ->where('party_id', $this->party_id)
            ->where('is_child', false)
            ->values();
    }

    /**
     * At most one style, followed by the single foods.
     *
     * @return list<DietOption>
     */
    public function dietOptions(): array
    {
        $options = array_values(array_filter(array_map(
            fn (string $value) => DietOption::tryFrom($value),
            $this->diet ?? [],
        )));

        return array_values(array_filter([
            DietOption::styleOf($options),
            ...array_filter(DietOption::exclusions(), fn (DietOption $option) => in_array($option, $options, true)),
        ]));
    }

    public function displayName(): string
    {
        return $this->removed_at === null ? $this->name : __('members.former', ['name' => $this->name]);
    }

    public function initials(): string
    {
        return Names::initials($this->name);
    }
}
