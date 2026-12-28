<?php

namespace App\Enums;

enum DietOption: string
{
    case Gluten = 'gluten';
    case Milk = 'milk';
    case Dairy = 'dairy';
    case Vegetarian = 'vegetarian';
    case Vegan = 'vegan';
    case Pork = 'pork';
    case Meat = 'meat';
    case Fish = 'fish';

    public function label(): string
    {
        return __('diet.options.'.$this->value);
    }
}
