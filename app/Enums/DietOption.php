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

    /**
     * How someone eats in general. Exactly one applies, none of them means meat and fish.
     *
     * @return list<self>
     */
    public static function styles(): array
    {
        return [self::Meat, self::Vegetarian, self::Vegan];
    }

    /**
     * Single foods someone leaves out, any number of them.
     *
     * @return list<self>
     */
    public static function exclusions(): array
    {
        return [self::Pork, self::Fish, self::Gluten, self::Milk, self::Dairy];
    }

    /**
     * Earlier versions allowed several styles at once, then the strictest one counts.
     * No meat and no fish is the same as vegetarian.
     *
     * @param  list<self>  $options
     */
    public static function styleOf(array $options): ?self
    {
        return match (true) {
            in_array(self::Vegan, $options, true) => self::Vegan,
            in_array(self::Vegetarian, $options, true) => self::Vegetarian,
            in_array(self::Meat, $options, true) => in_array(self::Fish, $options, true) ? self::Vegetarian : self::Meat,
            default => null,
        };
    }

    /** For the cooks, for example "Kein Schweinefleisch" */
    public function label(): string
    {
        return __('diet.options.'.$this->value);
    }
}
