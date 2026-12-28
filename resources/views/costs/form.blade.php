<x-field name="title" :label="__('costs.what')" :value="$expense->title ?? null" :placeholder="__('costs.what_example')" maxlength="80" autocomplete="off" required/>
<x-field name="amount" :label="__('costs.amount')" :value="isset($expense) ? \App\Support\Money::input($expense->amount_cents) : null" inputmode="decimal" maxlength="20" autocomplete="off" class="sm:max-w-48" required/>
<x-select name="paid_by" :label="__('costs.paid_by')">
    @php($payerId = (int) old('paid_by', $expense->paid_by_member_id ?? $me->id))
    @foreach ($trip->activeMembers->where('is_child', false) as $member)
        <option value="{{ $member->id }}" @selected($member->id === $payerId)>{{ $member->name }}@if ($member->is($me)) ({{ __('members.you') }})@endif</option>
    @endforeach
    @if (isset($expense) && $expense->payer->removed_at !== null)
        <option value="{{ $expense->payer->id }}" @selected($expense->payer->id === $payerId)>{{ $expense->payer->displayName() }}</option>
    @endif
</x-select>
<x-field name="spent_on" type="date" :label="__('costs.date')" :value="isset($expense) ? $expense->spent_on->toDateString() : \App\Support\LocalDate::today()" class="sm:max-w-48" required/>
<p class="text-sm text-muted">{{ __('costs.form_info') }}</p>
