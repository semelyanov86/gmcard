<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Pages;

use App\Actions\Promo\DeletePromoAction;
use App\Actions\Promo\LoadPromoTypesAction;
use App\Actions\Promo\SavePromoInPanelAction;
use App\Enums\PromoTypeField;
use App\Filament\Components\Actions\PromoApproveAction;
use App\Filament\Components\Actions\PromoRejectAction;
use App\Filament\Resources\Promos\Concerns\RemembersShownPromo;
use App\Filament\Resources\Promos\Concerns\SavesPromoAttachments;
use App\Filament\Resources\Promos\PromoResource;
use App\Filament\Resources\Promos\Schemas\PromoForm;
use App\Filament\Resources\Promos\Schemas\PromoTerm;
use App\Models\Promo;
use App\Models\PromoPlacement;
use App\Models\PromoType;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Override;

class EditPromo extends EditRecord
{
    use RemembersShownPromo;
    use SavesPromoAttachments;

    protected static string $resource = PromoResource::class;

    /**
     * The term of the placement that the administrator sees in the form. While the form is open, the owner
     * can complete the promo and a moderator can start it.
     *
     * @var array<string, int|string|null>
     */
    #[Locked]
    public array $shownTerm = [];

    /** The lock of the promo has to last until the form is saved. */
    protected ?bool $hasDatabaseTransactions = true;

    #[Exposed]
    #[Override]
    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        $this->authorizeAccess();
        $this->storePhotosDuring(fn () => parent::save($shouldRedirect, $shouldSendSavedNotification));
    }

    /**
     * The same order of the locks as in App\Services\Promo\PromoTransaction. They are taken before anything is read,
     * so the changes are compared with what the owner has saved last.
     */
    #[Override]
    protected function beginDatabaseTransaction(): void
    {
        parent::beginDatabaseTransaction();
        User::query()->lockForUpdate()->findOrFail($this->getPromo()->user_id);
        Promo::query()->lockForUpdate()->findOrFail($this->getPromo()->id);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $schedule = $this->getPromo()->schedule();
        $this->shownTerm = $this->getTerm($this->getPromo());

        return [
            ...$data,
            'promo_type_id' => $this->getStoredTypeId(),
            'daily_start_time' => $schedule->start,
            'daily_end_time' => $schedule->end,
            ...$this->shownTerm,
            ...$this->showAttachments($this->getPromo()),
        ];
    }

    /**
     * @param  array{promo_type_id: int|string, discount?: string|null, daily_start_time: string|null, daily_end_time: string|null, ...}  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $type = PromoType::query()->findOrFail($data['promo_type_id']);

        return [
            ...Arr::except($data, ['daily_start_time', 'daily_end_time']),
            'type' => $type->systemType(),
            ...PromoForm::getDiscountColumns($data),
            ...$this->getHiddenFieldChanges($type),
            ...$this->getPromo()->schedule()->hourChanges($data['daily_start_time'], $data['daily_end_time']),
        ];
    }

    /**
     * The term is saved only when the administrator changed it, other changes must not bring back the old one.
     *
     * @param  array<string, mixed>  $data
     */
    #[Override]
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof Promo);
        $attachments = $this->getAttachments($data);
        $data = Arr::except($data, self::ATTACHMENT_FIELDS);
        $term = array_intersect_key($data, $this->shownTerm);
        $changes = array_filter(
            $term,
            fn (mixed $value, string $field): bool => $value !== $this->shownTerm[$field],
            ARRAY_FILTER_USE_BOTH,
        );

        $this->ensureReservedTermsAreKept($record, [...array_diff_key($data, $term), ...$changes]);

        if ($changes !== []) {
            $this->ensureTermIsStillShown($record, array_key_first($changes));
        }

        $changes += $this->getEndByNewDays($record, $changes);

        // Saving moves "updated_at", which may be the only source of the days in a promo of the previous release.
        if ($record->placement_days === null) {
            $changes += ['placement_days' => $this->shownTerm['placement_days']];
        }

        return SavePromoInPanelAction::run($record, [...array_diff_key($data, $term), ...$changes], $attachments);
    }

    /**
     * The next save is compared with the term, the addresses and the photos that are stored now.
     */
    protected function afterSave(): void
    {
        $this->showTerm($this->getPromo());
        $attachments = $this->showAttachments($this->getPromo());
        $this->form->fillPartially($attachments, array_keys($attachments));
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            PromoApproveAction::make(),
            PromoRejectAction::make(),
            DeleteAction::make()
                ->using(static fn (Promo $record): bool => DeletePromoAction::run($record)),
        ];
    }

    /**
     * The form hides the fields that a type does not have, so a change to such a type clears them.
     *
     * @return array<string, mixed>
     */
    private function getHiddenFieldChanges(PromoType $type): array
    {
        if ($type->id === $this->getStoredTypeId()) {
            return [];
        }

        $hasDiscount = $type->hasField(PromoTypeField::DISCOUNT) || $type->hasField(PromoTypeField::CASHBACK);

        return [
            ...($hasDiscount ? [] : ['discount' => null, 'discount_amount' => null, 'discount_currency' => null]),
            ...($type->hasField(PromoTypeField::PROMO_CODE) ? [] : ['code' => null]),
            ...($type->hasField(PromoTypeField::ACTION_BUTTON) ? [] : ['simple_action_button_id' => null]),
            ...($type->hasField(PromoTypeField::FREE_DELIVERY)
                ? []
                : ['free_delivery' => false, 'free_delivery_from' => MoneyValueObject::fromCents(0)]),
        ];
    }

    /**
     * The money and the place of the owner are reserved for exactly these terms until the decision of a moderator.
     *
     * @param  array<string, mixed>  $changes
     *
     * @throws ValidationException
     */
    private function ensureReservedTermsAreKept(Promo $promo, array $changes): void
    {
        // The same order of the locks as in App\Services\Promo\PromoTransaction. A plain read could miss a new
        // reserve, because the transaction of the page has already read something.
        User::query()->lockForUpdate()->findOrFail($promo->user_id);
        $current = Promo::query()->lockForUpdate()->findOrFail($promo->id);
        $placement = $current->placement_id === null ? null : PromoPlacement::query()->whereKey($current->placement_id)->lockForUpdate()->first();

        if (! $placement?->isReserved()) {
            return;
        }

        $current->forceFill(Arr::only($changes, ['user_id', 'placement_days', 'started_at', 'show_on_home']));

        if ($current->isDirty()) {
            throw ValidationException::withMessages([
                'data.' . array_key_first($current->getDirty()) => 'За акцию зарезервировано место или оплата. До решения модератора нельзя менять владельца, срок размещения, начало и показ на главной.',
            ]);
        }
    }

    /**
     * The end of a started term is counted from its start, unless the administrator has set the end as well. Before the
     * first approval there is no start, and the approval counts the end. A promo that is over comes back only by a new
     * end. Nothing is charged or returned for the days.
     *
     * @param  array<string, mixed>  $changes  Changed fields of the term
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function getEndByNewDays(Promo $promo, array $changes): array
    {
        $days = $changes['placement_days'] ?? null;
        $start = array_key_exists('started_at', $changes) ? $changes['started_at'] : $promo->started_at?->toDateTimeString();

        if (! is_numeric($days) || ! is_string($start) || array_key_exists('available_till', $changes) || $promo->isPlacementOver()) {
            return [];
        }

        $end = Date::parse($start)->addDays((int) $days);

        if (! $end->isFuture()) {
            throw ValidationException::withMessages([
                'data.placement_days' => 'С таким сроком акция закончилась бы ' . PromoTerm::toDay($end) . '. Укажите больше дней или измените дату «Доступно до».',
            ]);
        }

        return ['available_till' => $end->toDateTimeString()];
    }

    /**
     * @throws ValidationException
     */
    private function ensureTermIsStillShown(Promo $promo, string $changedField): void
    {
        $current = Promo::query()->lockForUpdate()->findOrFail($promo->id);

        if ($this->getTerm($current) === $this->shownTerm) {
            return;
        }

        // Now the administrator sees the current term, so the next save is a deliberate one.
        $this->showTerm($current);

        throw ValidationException::withMessages([
            "data.{$changedField}" => 'Срок акции изменился, пока форма была открыта. Проверьте новые значения и сохраните ещё раз.',
        ]);
    }

    private function showTerm(Promo $promo): void
    {
        $this->shownTerm = $this->getTerm($promo);
        // The fields turn the stored moments into the time of Moscow, so they have to be filled as a form.
        $this->form->fillPartially($this->shownTerm, array_keys($this->shownTerm));
    }

    /**
     * @return array<string, int|string|null>
     */
    private function getTerm(Promo $promo): array
    {
        return [
            'placement_days' => $promo->placementDays(),
            'started_at' => $promo->started_at?->toDateTimeString(),
            'available_till' => $promo->available_till?->toDateTimeString(),
        ];
    }

    private function getStoredTypeId(): ?int
    {
        $promo = $this->getPromo();
        LoadPromoTypesAction::run(new Collection([$promo]));

        return $promo->promoType?->id;
    }

    private function getPromo(): Promo
    {
        $promo = $this->getRecord();
        assert($promo instanceof Promo);

        return $promo;
    }
}
