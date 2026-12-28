<?php

namespace App\Support;

use Illuminate\Support\Str;

final class Names
{
    /**
     * Splits "Lena, Tom" or "Lena & Tom" or "Lena und Tom" into single names.
     *
     * @return list<string>
     */
    public static function split(?string $input): array
    {
        $parts = preg_split('/\s*[,;&+\n]\s*|\s+und\s+/u', (string) $input) ?: [];

        return array_values(array_filter(array_map(fn (string $name) => Str::squish($name), $parts), fn (string $name) => $name !== ''));
    }

    /**
     * @param  iterable<string>  $names
     */
    public static function join(iterable $names): string
    {
        return collect($names)->join(', ', ' & ');
    }

    public static function initials(string $name): string
    {
        $words = preg_split('/[\s\-]+/u', trim($name)) ?: [];
        $first = Str::substr($words[0] ?? '', 0, 1);
        $second = count($words) > 1 ? Str::substr((string) end($words), 0, 1) : Str::substr($words[0] ?? '', 1, 1);

        return Str::upper($first).(count($words) > 1 ? Str::upper($second) : $second);
    }
}
