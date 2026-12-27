<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\CreatePromoData;
use App\Models\Promo;
use App\Services\Promo\PromoPhotoStorage;
use App\Services\Promo\PromoSubmissionLog;
use App\Services\Promo\PromoTransaction;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * @method static Promo run(CreatePromoData $dto)
 */
final readonly class CreatePromoAction
{
    use AsAction;

    public function __construct(
        private PromoPhotoStorage $photos,
        private PromoTransaction $transaction,
        private PromoSubmissionLog $submissions,
    ) {}

    /**
     * @throws Throwable
     */
    public function handle(CreatePromoData $dto): Promo
    {
        $fingerprint = $this->submissions->fingerprint($dto);

        return $this->photos->storeDuring($dto->photos ?? [], fn (array $photoPaths): Promo => $this->transaction->create(
            $dto->userId,
            fn (): Promo => $this->submissions->processOnce($dto, $fingerprint, $photoPaths, fn (): Promo => $this->createPromo($dto, $photoPaths)),
        ));
    }

    /**
     * @param  array<int, string>  $photoPaths
     */
    private function createPromo(CreatePromoData $dto, array $photoPaths): Promo
    {
        $promo = new Promo()->forceFill([
            'user_id' => $dto->userId,
            'raise_on_top_hours' => 0,
            'restart_after_finish_days' => 0,
        ]);

        SavePromoFormAction::run($promo, $dto);
        SyncPromoGalleryAction::run($promo, $photoPaths, []);

        return $promo;
    }
}
