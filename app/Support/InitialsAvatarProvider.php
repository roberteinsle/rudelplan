<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Filament would send the name to ui-avatars.com.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#0f5c5c"/>'
            .'<text x="32" y="41" fill="#fff" font-family="sans-serif" font-size="26" text-anchor="middle">'
            .e(Names::initials(Filament::getNameForDefaultAvatar($record))).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
