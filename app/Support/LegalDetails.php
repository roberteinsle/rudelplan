<?php

namespace App\Support;

/**
 * What the operator entered, escaped for the Markdown templates: an asterisk in a name must not format anything.
 */
final readonly class LegalDetails
{
    /** @param  array<string, mixed>  $values */
    public function __construct(private array $values) {}

    public function has(string $key): bool
    {
        return $this->raw($key) !== '';
    }

    public function bool(string $key): bool
    {
        return (bool) ($this->values[$key] ?? false);
    }

    public function get(string $key): string
    {
        return str_replace("\n", "\\\n", $this->escape($this->raw($key)));
    }

    /** Several values below each other, empty ones are left out */
    public function lines(string ...$keys): string
    {
        return implode("\\\n", array_map($this->get(...), array_filter($keys, $this->has(...))));
    }

    /** The operator's own Markdown. HTML in it is escaped when the page is shown. */
    public function markdown(string $key): string
    {
        return $this->raw($key);
    }

    public function email(): string
    {
        return '['.$this->get('email').'](<mailto:'.str_replace(['<', '>', ' '], '', $this->raw('email')).'>)';
    }

    /** Linked if the international number is known: written with "+", or a German one */
    public function phone(): string
    {
        $digits = (string) preg_replace('/\D/', '', str_replace('(0)', '', $this->raw('phone')));
        $german = in_array(mb_strtolower($this->raw('country')), ['', 'de', 'deutschland', 'germany'], true);

        $number = match (true) {
            str_starts_with($this->raw('phone'), '+') => '+'.$digits,
            str_starts_with($digits, '00') => '+'.substr($digits, 2),
            $german && str_starts_with($digits, '0') => '+49'.substr($digits, 1),
            default => null,
        };

        return $number === null ? $this->get('phone') : '['.$this->get('phone').'](tel:'.$number.')';
    }

    private function raw(string $key): string
    {
        $value = $this->values[$key] ?? '';

        return is_scalar($value) ? trim(str_replace(["\r\n", "\r"], "\n", (string) $value)) : '';
    }

    private function escape(string $value): string
    {
        return (string) preg_replace('/([\\\\`*_{}\[\]()#+\-.!|<>~&])/', '\\\\$1', $value);
    }
}
