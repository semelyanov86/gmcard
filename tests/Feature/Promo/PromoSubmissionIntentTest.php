<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

/**
 * A form of a promo is either kept as a draft or sent to moderation. The owner agrees to the terms only for the second.
 */
class PromoSubmissionIntentTest extends PromoDatabaseTestCase
{
    /**
     * @return array<string, array{bool}>
     */
    public static function forms(): array
    {
        return ['new promo' => [false], 'edited promo' => [true]];
    }

    /**
     * Browsers send a form with photos as text, so its flags arrive as "0" and "1".
     *
     * @return array<string, array{bool, array<string, mixed>, bool}>
     */
    public static function formsWithoutConsent(): array
    {
        $consents = [
            'no field' => [[], false],
            'false' => [['agree_to_terms' => false], false],
            'sent as text' => [['agree_to_terms' => '0'], true],
        ];
        $cases = [];

        foreach (self::forms() as $form => [$isEdited]) {
            foreach ($consents as $name => [$consent, $asText]) {
                $cases["{$form}, {$name}"] = [$isEdited, $consent, $asText];
            }
        }

        return $cases;
    }

    /**
     * @param  array<string, mixed>  $consent
     */
    #[DataProvider('formsWithoutConsent')]
    public function test_draft_is_saved_without_consent(bool $isEdited, array $consent, bool $asText): void
    {
        $owner = $this->createOwner();
        $promo = $isEdited ? $this->createDraft($owner) : null;

        $this->submit($owner, $promo, ['title' => 'Черновик', 'is_draft' => $asText ? '1' : true], $consent)->assertSessionHasNoErrors();

        $saved = Promo::query()->sole();
        $this->assertSame('Черновик', $saved->name);
        $this->assertSame(PromoModerationStatus::DRAFT, $saved->moderation_status);
    }

    /**
     * @param  array<string, mixed>  $consent
     */
    #[DataProvider('formsWithoutConsent')]
    public function test_promo_is_not_sent_to_moderation_without_consent(bool $isEdited, array $consent, bool $asText): void
    {
        $owner = $this->createOwner();
        $promo = $isEdited ? $this->createDraft($owner) : null;
        $stored = $promo?->getAttributes();

        $this->submit($owner, $promo, ['title' => 'Запуск', 'is_draft' => $asText ? '0' : false], $consent)
            ->assertSessionHasErrors(['agree_to_terms' => 'Нужно принять условия размещения акции.']);

        $this->assertSame($stored, Promo::query()->first()?->getAttributes());
        $this->assertDatabaseCount('promo_placements', 0);
    }

    public function test_changes_of_a_promo_on_moderation_need_consent(): void
    {
        $owner = $this->createOwner();
        $this->submit($owner, null, ['title' => 'Первая версия', 'is_draft' => false])->assertSessionHasNoErrors();
        $promo = Promo::query()->sole();

        $this->submit($owner, $promo, ['title' => 'Вторая версия', 'is_draft' => false], ['agree_to_terms' => false])
            ->assertSessionHasErrors('agree_to_terms');

        $this->assertSame('Первая версия', $promo->refresh()->name);
        $this->assertSame(1, $promo->moderationRevision());
    }

    #[DataProvider('forms')]
    public function test_draft_refused_and_corrected_form_is_sent_to_moderation(bool $isEdited): void
    {
        $owner = $this->createOwner();
        $this->submit($owner, null, ['is_draft' => true], ['agree_to_terms' => false])->assertSessionHasNoErrors();
        $promo = $isEdited ? Promo::query()->sole() : null;

        $this->submit($owner, $promo, ['title' => '', 'is_draft' => false])->assertSessionHasErrors('title');
        $this->submit($owner, $promo, ['title' => 'Исправлено', 'is_draft' => false])->assertSessionHasNoErrors();

        $sent = Promo::query()->where('moderation_status', PromoModerationStatus::PENDING)->sole();
        $this->assertSame('Исправлено', $sent->name);
        $this->assertDatabaseCount('promos', $isEdited ? 1 : 2);
    }

    public function test_message_tells_whether_the_edited_promo_is_a_draft(): void
    {
        $owner = $this->createOwner();
        $promo = $this->createDraft($owner);

        $this->submit($owner, $promo, ['is_draft' => true])->assertSessionHas('success', 'Черновик обновлён');
        $this->submit($owner, $promo, ['is_draft' => false])->assertSessionHas('success', 'Акция обновлена');
    }

    /**
     * The owner agrees again every time, because the consent is not stored.
     */
    public function test_edit_form_does_not_claim_the_consent(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)->get(route('promos.edit', $this->createDraft($owner)))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('promo.title')->missing('promo.agree_to_terms'));
    }

    private function createDraft(User $owner): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create(['user_id' => $owner->id]);

        return $promo->refresh();
    }

    /**
     * @param  array<string, mixed>  $changes
     * @param  array<string, mixed>  $consent
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function submit(User $owner, ?Promo $promo, array $changes, array $consent = ['agree_to_terms' => true]): TestResponse
    {
        $input = $this->validInput();
        unset($input['agree_to_terms']);
        $input = [...$input, ...$changes, ...$consent];
        $this->actingAs($owner);

        return $promo === null
            ? $this->post(route('promos.store'), $input)
            : $this->put(route('promos.update', $promo), $input);
    }
}
