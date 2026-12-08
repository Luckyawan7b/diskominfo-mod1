<?php

namespace App\Livewire\Auth;

use App\Services\AltchaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.guest')]
class Login extends Component
{
    public const MAX_LOGIN_ATTEMPTS = 5;

    public const LOCKOUT_SECONDS = 60;

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public string $captchaPayload = '';

    /**
     * @var array{algorithm?: string, challenge?: string, maxnumber?: int, salt?: string, signature?: string}
     */
    public array $captchaChallenge = [];

    public function mount(AltchaService $altcha): void
    {
        $this->captchaChallenge = $altcha->createChallenge();
    }

    public function updatedCaptchaPayload(): void
    {
        if ($this->captchaPayload !== '') {
            $this->resetErrorBag('captchaPayload');
        }
    }

    public function refreshCaptcha(AltchaService $altcha): void
    {
        $this->captchaPayload = '';
        $this->captchaChallenge = $altcha->createChallenge();
        $this->dispatch('altcha-reset');
    }

    public function authenticate(AltchaService $altcha): void
    {
        $this->email = trim($this->email);

        $this->validate(
            rules: [
                'email' => ['required', 'email'],
                'password' => ['required'],
                'captchaPayload' => ['required', 'string'],
            ],
            messages: [
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'password.required' => 'Password wajib diisi.',
                'captchaPayload.required' => "Mohon centang kotak 'Saya bukan robot' terlebih dahulu.",
            ],
        );

        $throttleKey = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->refreshCaptcha($altcha);
            $this->addError('email', "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik.");

            return;
        }

        if (! $altcha->verifyPayload($this->captchaPayload)) {
            $this->refreshCaptcha($altcha);
            $this->addError('captchaPayload', "Verifikasi keamanan tidak valid atau sudah kedaluwarsa. Silakan centang ulang kotak 'Saya bukan robot'.");

            return;
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);
            $this->refreshCaptcha($altcha);
            $this->addError('email', 'Email atau password salah.');

            return;
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        $this->redirect(route('layanan.index'), navigate: true);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower(trim($this->email))).'|'.request()->ip();
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
