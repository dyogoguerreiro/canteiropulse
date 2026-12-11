<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Valida o login e aplica o limite de tentativas (RF-002, UC-002, CA-001 a CA-003). */
class LoginRequest extends FormRequest
{
    /** 5 tentativas por minuto para cada combinação de e-mail e IP (OWASP A07). */
    public const MAX_ATTEMPTS = 5;

    /** Teto por IP, contra quem testa muitos e-mails diferentes do mesmo endereço (credential stuffing). */
    public const MAX_ATTEMPTS_PER_IP = 20;

    public function authorize(): bool
    {
        return true;
    }

    /** O e-mail é gravado em minúsculas no cadastro; o login precisa comparar do mesmo jeito. */
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = $this->only('email', 'password');

        // Só entra quem está ativo (RF-009, CA-003)
        if (! Auth::attemptWhen($credentials, fn ($user) => $user->is_active, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 60);
            RateLimiter::hit($this->ipThrottleKey(), 60);

            $user = Auth::getLastAttempted();
            // A mensagem de conta desativada só aparece com a senha correta, para não revelar contas a terceiros
            $inactive = $user && ! $user->is_active && Hash::check($credentials['password'], $user->password);

            throw ValidationException::withMessages([
                'email' => $inactive ? __('auth_pages.inactive') : __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    private function ensureIsNotRateLimited(): void
    {
        $limits = [$this->throttleKey() => self::MAX_ATTEMPTS, $this->ipThrottleKey() => self::MAX_ATTEMPTS_PER_IP];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                event(new Lockout($this));

                throw ValidationException::withMessages([
                    'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }
    }

    private function throttleKey(): string
    {
        return Str::transliterate($this->string('email').'|'.$this->ip());
    }

    private function ipThrottleKey(): string
    {
        return 'login-ip|'.$this->ip();
    }
}
