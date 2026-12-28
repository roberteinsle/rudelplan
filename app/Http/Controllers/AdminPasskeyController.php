<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Services\AdminAccountService;
use Filament\Facades\Filament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Http\Requests\PasskeyRegistrationRequest;
use Laravel\Passkeys\Http\Requests\PasskeyVerificationRequest;
use Laravel\Passkeys\Support\WebAuthn;

/**
 * Uses the actions of laravel/passkeys, but not its routes: everything about the admin stays below /verwaltung.
 */
class AdminPasskeyController extends Controller
{
    public function __construct(private readonly AdminAccountService $accounts) {}

    public function loginOptions(Request $request, GenerateVerificationOptions $generate): JsonResponse
    {
        $options = $generate();
        $request->session()->put('passkey.verification_options', WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function login(PasskeyVerificationRequest $request, VerifyPasskey $verify): JsonResponse
    {
        $admin = $verify($request->credential(), $request->verificationOptions())->user;

        if (! $admin instanceof Admin || ! $admin->canAccessPanel(Filament::getPanel('admin'))) {
            throw InvalidPasskeyException::make(__('admin.passkeys.failed'));
        }

        $this->accounts->signIn($admin, $request->session(), 'passkey');

        return response()->json(['redirect' => Filament::getPanel('admin')->getUrl()]);
    }

    public function registrationOptions(Request $request, GenerateRegistrationOptions $generate): JsonResponse
    {
        $options = $generate($this->admin($request));
        $request->session()->put('passkey.registration_options', WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function register(PasskeyRegistrationRequest $request, StorePasskey $store): JsonResponse
    {
        $admin = $this->admin($request);
        $passkey = $store($admin, $request->string('name')->trim()->limit(60, '')->value(), $request->credential(), $request->registrationOptions());
        $this->accounts->passkeyAdded($admin);

        return response()->json(['id' => (string) $passkey->id, 'name' => $passkey->name]);
    }

    private function admin(Request $request): Admin
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->canAccessPanel(Filament::getPanel('admin')), 403);

        return $admin;
    }
}
