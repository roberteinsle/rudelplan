<?php

namespace App\Enums;

/** The value is also the path of the page */
enum LegalKind: string
{
    case Imprint = 'impressum';
    case Privacy = 'datenschutz';

    public function title(): string
    {
        return __("legal.$this->value.title");
    }

    public function label(): string
    {
        return __("legal.$this->value.label");
    }
}
