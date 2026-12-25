<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\RoleType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Jeffgreco13\FilamentBreezy\Models\BreezySession;
use Jeffgreco13\FilamentBreezy\Pages\TwoFactorPage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Override;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class AdminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private const string CODE_PAGE = 'filament.admin.auth.two-factor';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_with_two_factor_is_asked_for_the_code(): void
    {
        $this->actingAs($this->adminWithTwoFactor());

        $this->get('/admin/payments')->assertRedirectToRoute(self::CODE_PAGE, ['next' => '/admin/payments']);
        $this->get(route(self::CODE_PAGE))->assertOk()->assertSee('Двухфакторная аутентификация');
    }

    public function test_right_code_opens_the_requested_page(): void
    {
        $admin = $this->adminWithTwoFactor();
        $this->actingAs($admin);

        Livewire::withQueryParams(['next' => '/admin/payments'])
            ->test(TwoFactorPage::class)
            ->set('data.code', resolve(Google2FA::class)->getCurrentOtp((string) $this->twoFactorOf($admin)->two_factor_secret))
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect('/admin/payments');

        $this->get('/admin/payments')->assertOk();
    }

    public function test_wrong_code_does_not_open_the_panel(): void
    {
        $this->actingAs($this->adminWithTwoFactor());

        Livewire::test(TwoFactorPage::class)
            ->set('data.code', 'wrong')
            ->call('authenticate')
            ->assertHasErrors('data.code')
            ->assertNoRedirect();

        $this->get('/admin')->assertRedirectToRoute(self::CODE_PAGE, ['next' => '/admin']);
    }

    public function test_recovery_code_opens_the_panel_only_once(): void
    {
        $admin = $this->adminWithTwoFactor();
        $this->actingAs($admin);
        $this->twoFactorOf($admin)->update(['two_factor_recovery_codes' => ['first-code', 'second-code']]);

        $this->enterRecoveryCode('first-code')->assertHasNoErrors()->assertRedirect();
        $this->get('/admin')->assertOk();

        $this->flushSession();
        $this->actingAs(User::query()->findOrFail($admin->id));

        $this->enterRecoveryCode('first-code')->assertHasErrors('data.code');
        $this->get('/admin')->assertRedirectToRoute(self::CODE_PAGE, ['next' => '/admin']);
    }

    public function test_actions_of_an_open_page_are_refused_without_the_code(): void
    {
        $admin = $this->adminWithTwoFactor();
        $this->actingAs($admin)->withSession(['breezy_session_id' => md5((string) $this->twoFactorOf($admin)->id)]);
        $page = (string) $this->get('/admin/payments')->assertOk()->getContent();
        $snapshot = html_entity_decode(Str::match('/wire:snapshot="([^"]+)"/', $page), ENT_QUOTES);

        $update = fn () => $this->postJson(
            Livewire::getUpdateUri(),
            ['components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => []]]],
            ['X-Livewire' => '1'],
        );

        $update()->assertOk();

        // Octane does the same before every request, otherwise Livewire remembers that the route was allowed.
        Livewire::flushState();
        $this->flushSession();
        $this->actingAs(User::query()->findOrFail($admin->id));
        $update()->assertRedirectToRoute(self::CODE_PAGE, ['next' => '/admin/payments']);
    }

    public function test_admin_without_two_factor_opens_the_panel_at_once(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin')->assertOk();
    }

    private function admin(): User
    {
        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate(RoleType::ADMIN->value, 'web'));

        return $admin;
    }

    /**
     * The code is confirmed in the profile, but not entered in the current session yet.
     */
    private function adminWithTwoFactor(): User
    {
        $admin = $this->admin();
        $admin->enableTwoFactorAuthentication();
        $admin->confirmTwoFactorAuthentication();
        $this->flushSession();

        return User::query()->findOrFail($admin->id);
    }

    private function twoFactorOf(User $admin): BreezySession
    {
        return BreezySession::query()->whereMorphedTo('authenticatable', $admin)->sole();
    }

    /**
     * @return Testable<TwoFactorPage>
     */
    private function enterRecoveryCode(string $code): Testable
    {
        return Livewire::test(TwoFactorPage::class)
            ->call('toggleRecoveryCode')
            ->set('data.code', $code)
            ->call('authenticate');
    }
}
