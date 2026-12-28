<?php

namespace Database\Seeders;

use App\Enums\MealSlot;
use App\Models\Member;
use App\Models\User;
use App\Services\ExpenseService;
use App\Services\InviteService;
use App\Services\MealService;
use App\Services\MemberService;
use App\Services\ShoppingService;
use App\Services\TripService;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Example trip with invented people for local development. Sign in as erika@example.com,
 * the code is in storage/logs/laravel.log.
 */
class DatabaseSeeder extends Seeder
{
    public function run(TripService $trips, MemberService $members, InviteService $invites, MealService $meals, ShoppingService $shopping, ExpenseService $expenses): void
    {
        $erika = User::factory()->create(['name' => 'Erika', 'email' => 'erika@example.com']);
        $today = CarbonImmutable::parse(LocalDate::today());

        $trip = $trips->create($erika, [
            'name' => 'Dänemark',
            'location' => 'Ferienhaus am Meer',
            'starts_on' => $today->subDay()->toDateString(),
            'ends_on' => $today->addDays(3)->toDateString(),
        ]);
        $me = Member::where('user_id', $erika->id)->firstOrFail();
        $members->addGroup($trip, ['Lena', 'Tom'], ['Ida'], $me);
        $members->addGroup($trip, ['Kim'], [], $me);
        $max = $invites->join($trip, null, null, 'Max', $me->id);
        $lena = $invites->join($trip, null, null, 'Lena', null);
        $trip->unsetRelation('activeMembers');
        $me = $trip->activeMembers->firstWhere('id', $me->id) ?? $me;
        $lena = $trip->activeMembers->firstWhere('id', $lena->id) ?? $lena;

        $members->updateDiet($trip, $lena, ['vegetarian'], null, $lena);
        $members->updateDiet($trip, $max, ['gluten', 'pork'], 'Nussallergie', $max);

        $meals->claim($trip, $today->subDay()->toDateString(), MealSlot::Dinner, $lena);
        $meals->update($trip, $today->toDateString(), MealSlot::Breakfast, 'Pancakes und Rührei', [$lena->id], $lena);
        $meals->claim($trip, $today->toDateString(), MealSlot::Dinner, $me);
        $meals->update($trip, $today->toDateString(), MealSlot::Dinner, 'Chili sin Carne', [$me->id, $max->id], $me);
        $dinner = $meals->find($trip, $today->toDateString(), MealSlot::Dinner);

        $beans = $shopping->add($trip, ['name' => 'Kidneybohnen', 'quantity' => '4 Dosen', 'meal_id' => $dinner?->id], $me);
        $shopping->setDone($trip, $beans, true, $max);
        $rice = $shopping->add($trip, ['name' => 'Reis', 'quantity' => '1 kg', 'meal_id' => $dinner?->id], $me);
        $shopping->setAssigned($trip, $rice, true, $me);
        $shopping->add($trip, ['name' => 'Baguette, glutenfrei', 'quantity' => '3 Stück', 'meal_id' => $dinner?->id], $max);
        $shopping->add($trip, ['name' => 'Kaffee', 'quantity' => '2 Packungen'], $lena);

        foreach ([['Ferienhaus', 960_00, $me], ['Supermarkt', 184_60, $lena], ['Pizza', 60_00, $max]] as [$title, $amount, $payer]) {
            $expenses->add($trip, ['title' => $title, 'amount_cents' => $amount, 'spent_on' => $today->toDateString(), 'paid_by_member_id' => $payer->id], $payer);
        }
    }
}
