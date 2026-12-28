<?php

namespace App\Enums;

enum MealSlot: string
{
    case Breakfast = 'fruehstueck';
    case Dinner = 'abendessen';

    public function label(): string
    {
        return __('meals.slots.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Breakfast => 'coffee',
            self::Dinner => 'pot',
        };
    }
}
