<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\RoleType;
use App\Filament\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Override;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * The site and the admin panel follow one set of rules for the second step of a sign-in.
 */
final class PanelSignInTest extends TestCase
{
    use RefreshDatabase;

    private const string PANEL_CODE_PAGE = 'filament.admin.auth.two-factor';

    private const string SECRET = 'JBSWY3DPEHPK3PXP';

    private const string RECOVERY_CODE = 'first-recovery-code';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_code_of_the_site_finishes_the_sign_in_to_the_panel(): void
    {
        $admin = $this->adminWithSiteCode();

        $this->signInToPanel($admin)->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        $this->enterSiteCode()->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk();
    }

    public function test_form_of_the_code_opens_the_panel_as_a_whole_page(): void
    {
        $this->signInToPanel($this->adminWithSiteCode());

        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => (string) Inertia::getVersion()])
            ->post(route('two-factor.login.store'), ['recovery_code' => self::RECOVERY_CODE])
            ->assertConflict()
            ->assertHeader('X-Inertia-Location', url('/admin'));
    }

    public function test_wrong_code_signs_nobody_in(): void
    {
        $this->signInToPanel($this->adminWithSiteCode());

        $this->post(route('two-factor.login.store'), ['code' => '000000'])->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_recovery_code_of_the_site_opens_the_panel(): void
    {
        $this->signInToPanel($this->adminWithSiteCode());

        $this->post(route('two-factor.login.store'), ['recovery_code' => self::RECOVERY_CODE])->assertRedirect('/admin');

        $this->get('/admin')->assertOk();
    }

    public function test_page_of_the_panel_opens_after_the_code_of_the_site(): void
    {
        $admin = $this->adminWithSiteCode();
        $this->actingAs($admin);

        $this->get('/admin/payments?page=2')->assertRedirectToRoute('two-factor.login');
        $this->assertGuest();

        $this->enterSiteCode()->assertRedirect('/admin/payments?page=2');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/payments?page=2')->assertOk();
    }

    public function test_code_entered_on_the_site_is_enough_for_the_panel(): void
    {
        $admin = $this->adminWithSiteCode();

        $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])->assertRedirectToRoute('two-factor.login');
        $this->enterSiteCode()->assertRedirect(route('dashboard', absolute: false));

        $this->get('/admin')->assertOk();
    }

    public function test_actions_of_an_open_page_wait_for_the_code_of_the_site(): void
    {
        $admin = $this->admin();
        $page = (string) $this->actingAs($admin)->get('/admin/payments')->assertOk()->getContent();
        $snapshot = html_entity_decode(Str::match('/wire:snapshot="([^"]+)"/', $page), ENT_QUOTES);
        $this->turnOnSiteCode($admin);

        // Octane does the same before every request, otherwise Livewire remembers that the route was allowed.
        Livewire::flushState();
        $this->postJson(
            Livewire::getUpdateUri(),
            ['components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => []]]],
            ['X-Livewire' => '1'],
        )->assertRedirectToRoute('two-factor.login');

        $this->assertGuest();
        $this->enterSiteCode()->assertRedirect('/admin/payments');
    }

    public function test_remembered_device_stays_remembered_after_the_code(): void
    {
        $admin = $this->adminWithSiteCode();
        $this->signInToPanel($admin, remember: true);

        $this->enterSiteCode()->assertCookie(Auth::getRecallerName());
    }

    public function test_protection_of_the_panel_alone_works_as_before(): void
    {
        $admin = $this->admin();
        $this->turnOnPanelCode($admin);

        $this->signInToPanel($admin)->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertRedirectToRoute(self::PANEL_CODE_PAGE, ['next' => '/admin']);
    }

    public function test_protection_in_both_places_asks_for_both_codes(): void
    {
        $admin = $this->adminWithSiteCode();
        $this->turnOnPanelCode($admin);

        $this->signInToPanel($admin)->assertRedirect(route('two-factor.login'));
        $this->enterSiteCode()->assertRedirect('/admin');

        $this->get('/admin')->assertRedirectToRoute(self::PANEL_CODE_PAGE, ['next' => '/admin']);
    }

    public function test_admin_without_protection_enters_by_the_password(): void
    {
        $admin = $this->admin();

        $this->signInToPanel($admin)->assertRedirect('/admin');

        $this->get('/admin')->assertOk();
    }

    public function test_unfinished_setup_on_the_site_does_not_close_the_panel(): void
    {
        $admin = $this->adminWithSiteCode();
        $admin->forceFill(['two_factor_confirmed_at' => null])->save();

        $this->signInToPanel($admin)->assertRedirect('/admin');

        $this->get('/admin')->assertOk();
    }

    public function test_sign_out_of_the_panel_needs_no_code(): void
    {
        $this->actingAs($this->adminWithSiteCode());

        $this->post('/admin/logout')->assertRedirect('/admin/login');

        $this->assertGuest();
    }

    public function test_user_without_access_is_refused_before_the_code(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $this->turnOnSiteCode($user);

        $this->actingAs($user)->get('/admin')->assertForbidden();

        $this->assertAuthenticatedAs($user);
    }

    public function test_code_form_limits_the_attempts_of_an_account(): void
    {
        $this->freezeTime();
        $this->signInToPanel($this->adminWithSiteCode());

        foreach (range(1, 5) as $attempt) {
            $this->post(route('two-factor.login.store'), ['code' => '000000'])
                ->assertSessionHasErrors(['code' => 'Введённый код неверный.']);
        }

        $this->enterSiteCode()->assertSessionHasErrors([
            'code' => 'Слишком много попыток авторизации. Попробуйте ещё раз через 60 секунд.',
        ]);
        $this->assertGuest();
    }

    private function admin(): User
    {
        /** @var User $admin */
        $admin = User::factory()->create();

        return $admin->assignRole(Role::findOrCreate(RoleType::ADMIN->value, 'web'));
    }

    private function adminWithSiteCode(): User
    {
        $admin = $this->admin();
        $this->turnOnSiteCode($admin);

        return $admin;
    }

    private function turnOnSiteCode(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt(self::SECRET),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt((string) json_encode([self::RECOVERY_CODE])),
            'two_factor_confirmed_at' => now(),
        ])->save();
    }

    private function turnOnPanelCode(User $admin): void
    {
        $admin->enableTwoFactorAuthentication();
        $admin->confirmTwoFactorAuthentication();
        $this->flushSession();
    }

    /**
     * @return Testable<Login>
     */
    private function signInToPanel(User $user, bool $remember = false): Testable
    {
        return Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'password', 'remember' => $remember])
            ->call('authenticate')
            ->assertHasNoErrors();
    }

    /**
     * @return TestResponse<Response>
     */
    private function enterSiteCode(): TestResponse
    {
        return $this->post(route('two-factor.login.store'), ['code' => resolve(Google2FA::class)->getCurrentOtp(self::SECRET)]);
    }
}
