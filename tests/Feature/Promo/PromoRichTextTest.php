<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

/**
 * The description and the extra conditions follow the same rules on every screen.
 */
class PromoRichTextTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    private const string MARKUP = '<h1>Скидка</h1><p onclick="x()">Чай &amp; <i>кофе</i></p><script>x()</script>';

    private const string NORMALIZED = '<h2>Скидка</h2><p>Чай &amp; <em>кофе</em></p>';

    private const string PANEL_TEXT = '<h2>Условия</h2><ul><li>Чай <em>и</em> <a href="https://shop.example">кофе</a></li></ul>';

    public function test_form_of_the_site_saves_the_supported_formatting(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)
            ->post(route('promos.store'), [...$this->validInput(), 'description' => self::MARKUP, 'conditions' => self::MARKUP])
            ->assertRedirect(route('promos.create'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promos', [
            'user_id' => $owner->id,
            'description' => self::NORMALIZED,
            'extra_conditions' => self::NORMALIZED,
        ]);
    }

    public function test_visitors_see_the_text_that_the_editor_showed_before_the_publication(): void
    {
        $promo = $this->createStoredPromo(self::MARKUP);

        $form = $this->actingAs($this->ownerOf($promo))->get(route('promos.edit', $promo))->assertOk();
        $this->actingAs($this->createActor('a moderator'))
            ->post(route('moderation.promos.approve', $promo), ['revision' => $promo->moderationRevision()])
            ->assertSessionHasNoErrors();
        auth()->logout();
        $page = $this->get(route('promo.show', $promo))->assertOk();

        $this->assertSame(self::NORMALIZED, $form->inertiaProps('promo.description'));
        $this->assertSame(self::NORMALIZED, $form->inertiaProps('promo.conditions'));
        $this->assertSame(self::NORMALIZED, $page->inertiaProps('promo.description'));
        $this->assertSame(self::NORMALIZED, $page->inertiaProps('promo.extraConditions'));
    }

    public function test_reading_an_old_text_does_not_change_its_row(): void
    {
        $promo = $this->createStoredPromo("Скидка < 10%\nпо будням");

        $form = $this->actingAs($this->ownerOf($promo))->get(route('promos.edit', $promo))->assertOk();
        $promo->refresh()->forceFill(['name' => 'Новое название'])->save();

        $this->assertSame('<p>Скидка &lt; 10%<br />по будням</p>', $form->inertiaProps('promo.description'));
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'name' => 'Новое название', 'description' => "Скидка < 10%\nпо будням"]);
    }

    public function test_saving_the_opened_form_again_keeps_the_text(): void
    {
        $promo = $this->createStoredPromo(self::MARKUP);
        $owner = $this->ownerOf($promo);

        foreach (['first save', 'second save'] as $save) {
            $form = $this->actingAs($owner)->get(route('promos.edit', $promo))->assertOk()->inertiaProps('promo');
            $this->assertIsArray($form);

            $this->put(route('promos.update', $promo), [
                ...$this->validInput(),
                'description' => $form['description'],
                'conditions' => $form['conditions'],
            ])->assertSessionHasNoErrors();

            $this->assertDatabaseHas('promos', ['id' => $promo->id, 'description' => self::NORMALIZED, 'extra_conditions' => self::NORMALIZED]);
        }
    }

    public function test_card_of_the_personal_account_shows_the_text_without_tags(): void
    {
        $promo = $this->createStoredPromo(self::MARKUP);

        $profile = $this->actingAs($this->ownerOf($promo))->get(route('profile', ['tab' => 'pending']))->assertOk();

        $this->assertSame('Скидка Чай & кофе', $profile->inertiaProps('promos.0.description'));
    }

    public function test_editor_of_the_panel_keeps_an_old_text_and_the_supported_formatting(): void
    {
        $promo = $this->createStoredPromo("Скидка < 10%\nпо будням");
        $this->actingAs($this->createActor('an admin'));

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['extra_conditions' => self::PANEL_TEXT])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('promos', [
            'id' => $promo->id,
            'description' => '<p>Скидка &lt; 10%<br />по будням</p>',
            'extra_conditions' => self::PANEL_TEXT,
        ]);
    }

    public function test_panel_accepts_a_change_inside_a_nested_list(): void
    {
        $promo = $this->createStoredPromo('<ul><li><p>Чай</p><ul><li><p>зелёный</p></li></ul></li></ul>');
        $this->actingAs($this->createActor('an admin'));

        // A browser sends only the changed place of the document: list, item, nested list, item, paragraph, text.
        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->set('data.description.content.0.content.0.content.1.content.0.content.0.content.0.text', 'чёрный')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('<ul><li><p>Чай</p><ul><li><p>чёрный</p></li></ul></li></ul>', $promo->refresh()->description);
    }

    public function test_text_longer_than_the_column_returns_an_error_of_the_field(): void
    {
        // Every letter takes two bytes, so the text without its tags would still fit.
        $text = '<p>' . str_repeat('я', 32765) . '</p>';

        $this->actingAs($this->createOwner())
            ->post(route('promos.store'), [...$this->validInput(), 'description' => $text, 'conditions' => $text])
            ->assertSessionHasErrors([
                'description' => 'Текст слишком длинный. Сократите его.',
                'conditions' => 'Текст слишком длинный. Сократите его.',
            ]);

        $this->assertDatabaseCount('promos', 0);
    }

    public function test_panel_returns_an_error_of_the_field_for_a_text_longer_than_the_column(): void
    {
        $promo = $this->createStoredPromo(self::NORMALIZED);
        $this->actingAs($this->createActor('an admin'));

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['description' => '<p>' . str_repeat('я', 32765) . '</p>'])
            ->call('save')
            ->assertHasFormErrors(['description' => 'Текст слишком длинный. Сократите его.'])
            ->assertHasNoFormErrors(['extra_conditions']);

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'description' => self::NORMALIZED]);
    }

    /**
     * A promo with both texts as an earlier release stored them.
     */
    private function createStoredPromo(string $text): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create(['user_id' => $this->createOwner()->id]);
        DB::table('promos')->where('id', $promo->id)->update(['description' => $text, 'extra_conditions' => $text]);

        return $promo->refresh();
    }

    private function ownerOf(Promo $promo): User
    {
        return User::query()->findOrFail($promo->user_id);
    }
}
