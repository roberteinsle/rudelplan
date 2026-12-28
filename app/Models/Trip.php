<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Carbon\CarbonImmutable;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property string $invite_token
 */
#[Fillable(['name', 'location', 'starts_on', 'ends_on'])]
#[Hidden(['invite_token', 'invite_token_hash'])]
class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory;

    use HasPublicId;

    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'invite_token' => 'encrypted',
            'invite_enabled' => 'boolean',
        ];
    }

    /**
     * Everyone, including people who have left but still appear in the costs.
     *
     * @return HasMany<Member, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class)->orderBy('id')->chaperone('trip');
    }

    /**
     * @return HasMany<Member, $this>
     */
    public function activeMembers(): HasMany
    {
        return $this->members()->whereNull('removed_at');
    }

    /**
     * @return HasMany<Meal, $this>
     */
    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class);
    }

    /**
     * @return HasMany<ShoppingItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ShoppingItem::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * @return HasMany<Settlement, $this>
     */
    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    /**
     * @return HasMany<Activity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /**
     * Active members grouped by couple or family, people travelling alone on their own.
     *
     * @return Collection<int, Collection<int, Member>>
     */
    public function groups(): Collection
    {
        return $this->activeMembers->toBase()
            ->groupBy(fn (Member $member) => $member->party_id === null ? 'm'.$member->id : 'p'.$member->party_id)
            ->map(fn (Collection $members) => $members->sortBy('is_child')->values())
            ->values();
    }

    /**
     * The host always comes from APP_URL, never from the request.
     */
    public function inviteUrl(): string
    {
        return rtrim((string) config('app.url'), '/').route('invite.show', ['token' => $this->invite_token], false);
    }

    public function organizer(): ?Member
    {
        return $this->activeMembers->firstWhere('is_organizer', true);
    }
}
