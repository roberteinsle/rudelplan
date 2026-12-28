<?php

namespace App\Models;

use Laravel\Passkeys\Passkey;

class AdminPasskey extends Passkey
{
    protected $table = 'admin_passkeys';
}
