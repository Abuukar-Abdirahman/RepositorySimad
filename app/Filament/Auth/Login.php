<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/**
 * Custom panel login page — same auth logic as Filament's default,
 * but with the SIMAD copy/labels used by the modern split-screen layout
 * (styling lives in AdminPanelProvider's render hooks).
 */
class Login extends BaseLogin
{
    /**
     * A single login page for staff. The rector has valid credentials but no
     * access to the operational /admin panel, so Filament would normally reject
     * them with "credentials do not match". Instead, detect that case and route
     * the rector to their own executive panel (/rector).
     */
    public function authenticate(): ?LoginResponse
    {
        try {
            return parent::authenticate();
        } catch (ValidationException $exception) {
            // Only intervene on the admin panel; the rector panel is unchanged.
            if (Filament::getCurrentOrDefaultPanel()->getId() !== 'admin') {
                throw $exception;
            }

            $data = $this->form->getState();
            $credentials = $this->getCredentialsFromFormData($data);

            $guard = Filament::auth();
            $provider = $guard->getProvider();
            $user = $provider->retrieveByCredentials($credentials);

            // Valid, active rector → sign in and send to the rector panel.
            if (
                $user instanceof User
                && $provider->validateCredentials($user, $credentials)
                && $user->isRector()
                && $user->is_active
            ) {
                $guard->login($user, $data['remember'] ?? false);
                session()->regenerate();

                return new class implements LoginResponse {
                    public function toResponse($request)
                    {
                        return redirect()->to(Filament::getPanel('rector')->getUrl());
                    }
                };
            }

            // Anything else (wrong password, inactive, etc.) → the real error.
            throw $exception;
        }
    }

    public function getHeading(): string | Htmlable
    {
        return 'Welcome back';
    }

    public function getSubheading(): string | Htmlable | null
    {
        return 'Sign in to access the thesis repository.';
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Email')
            ->placeholder('you@simad.edu.so')
            ->email()
            ->required()
            ->autocomplete()
            ->autofocus();
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Password')
            ->hint(filament()->hasPasswordReset() ? new HtmlString(Blade::render('<x-filament::link :href="filament()->getRequestPasswordResetUrl()" tabindex="-1"> {{ __(\'filament-panels::auth/pages/login.actions.request_password_reset.label\') }}</x-filament::link>')) : null)
            ->password()
            ->revealable()
            ->autocomplete('current-password')
            ->required();
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')
            ->label('Keep me signed in');
    }
}
