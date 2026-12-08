<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Login;
use App\Models\User;
use App\Services\AltchaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Mockery\MockInterface;
use Tests\TestCase;

class LoginCaptchaTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_menampilkan_widget_captcha_dan_menyiapkan_challenge(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Saya bukan robot');

        $component = Livewire::test(Login::class);
        $challenge = $component->get('captchaChallenge');

        $this->assertIsArray($challenge);
        $this->assertSame('SHA-256', $challenge['algorithm'] ?? null);
        $this->assertNotEmpty($challenge['challenge'] ?? null);
        $this->assertNotEmpty($challenge['salt'] ?? null);
        $this->assertNotEmpty($challenge['signature'] ?? null);
        $this->assertNotEmpty(session(AltchaService::SESSION_NONCE_KEY));
    }

    public function test_login_gagal_jika_kotak_saya_bukan_robot_belum_dicentang(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'senior@dinas.go.id',
        ]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->set('captchaPayload', '')
            ->call('authenticate')
            ->assertHasErrors(['captchaPayload'])
            ->assertSee("Mohon centang kotak 'Saya bukan robot' terlebih dahulu.");

        $this->assertGuest();
    }

    public function test_login_gagal_dan_captcha_direset_jika_payload_tidak_valid(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'senior@dinas.go.id',
        ]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->set('captchaPayload', base64_encode('{"invalid":true}'))
            ->call('authenticate')
            ->assertHasErrors(['captchaPayload'])
            ->assertSet('captchaPayload', '')
            ->assertDispatched('altcha-reset');

        $this->assertGuest();
    }

    public function test_login_berhasil_ketika_kredensial_dan_verifikasi_captcha_valid(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'senior@dinas.go.id',
        ]);

        $this->partialMock(AltchaService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('verifyPayload')
                ->once()
                ->with('valid-stub-payload')
                ->andReturn(true);
        });

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->set('captchaPayload', 'valid-stub-payload')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('layanan.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_captcha_direset_ketika_password_salah(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'senior@dinas.go.id',
        ]);

        $this->partialMock(AltchaService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('verifyPayload')
                ->once()
                ->with('valid-stub-payload')
                ->andReturn(true);
        });

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password-salah')
            ->set('captchaPayload', 'valid-stub-payload')
            ->call('authenticate')
            ->assertHasErrors(['email'])
            ->assertSet('captchaPayload', '')
            ->assertDispatched('altcha-reset');

        $this->assertGuest();
    }

    public function test_rate_limiter_menahan_percobaan_setelah_5_kali_gagal_login(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'senior@dinas.go.id',
        ]);

        $this->partialMock(AltchaService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('verifyPayload')
                ->times(5)
                ->andReturn(true);
        });

        $component = Livewire::test(Login::class)
            ->set('email', $user->email);

        for ($i = 0; $i < 5; $i++) {
            $component
                ->set('password', 'password-salah')
                ->set('captchaPayload', 'valid-stub-payload')
                ->call('authenticate')
                ->assertHasErrors(['email']);
        }

        // Percobaan ke-6 langsung ditahan oleh RateLimiter
        $component
            ->set('password', 'password')
            ->set('captchaPayload', 'valid-stub-payload')
            ->call('authenticate')
            ->assertHasErrors(['email'])
            ->assertSee('Terlalu banyak percobaan login gagal');

        $this->assertGuest();
        RateLimiter::clear('senior@dinas.go.id|127.0.0.1');
    }

    public function test_halaman_login_merender_toggle_icon_mata_password(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Tampilkan password', false);
        $response->assertSee('x-bind:type', false);
        $response->assertSee('type="button"', false);
    }
}
