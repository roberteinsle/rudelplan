<x-field name="name" :label="__('trips.name')" :value="$trip->name ?? null" :placeholder="__('trips.name_example')" maxlength="80" autocomplete="off" required/>
<x-field name="location" :label="__('trips.location')" :value="$trip->location ?? null" optional maxlength="120" autocomplete="off"/>
<div class="grid gap-5 sm:grid-cols-2">
    <x-field name="starts_on" type="date" :label="__('trips.starts_on')" :value="isset($trip) ? $trip->starts_on->toDateString() : null" required/>
    <x-field name="ends_on" type="date" :label="__('trips.ends_on')" :hint="__('trips.ends_on_hint')" :value="isset($trip) ? $trip->ends_on->toDateString() : null"/>
</div>
