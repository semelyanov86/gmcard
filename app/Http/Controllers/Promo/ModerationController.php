<?php

declare(strict_types=1);

namespace App\Http\Controllers\Promo;

use App\Actions\Promo\ApprovePromoAction;
use App\Actions\Promo\RejectPromoAction;
use App\Data\ApprovePromoData;
use App\Data\RejectPromoData;
use App\Http\Controllers\Controller;
use App\Data\Modals\RejectPromoModalData;
use App\Enums\ProfileTab;
use App\Enums\Promo\PromoState;
use App\Http\Requests\Promo\ApprovePromoRequest;
use App\Http\Requests\Promo\RejectPromoRequest;
use App\Models\Promo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InertiaUI\Modal\Modal;

class ModerationController extends Controller
{
    public function rejectForm(Promo $promo, Request $request): Modal
    {
        $revision = filter_var($request->query('revision'), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);

        return new Modal('Modals/RejectPromoModal', RejectPromoModalData::fromPromo($promo, $revision)->toArray())
            ->baseRoute('profile', ['tab' => ProfileTab::MODERATION]);
    }

    public function approve(Promo $promo, ApprovePromoRequest $request): RedirectResponse
    {
        $user = auth()->user();
        assert($user !== null);

        $promo = ApprovePromoAction::run(ApprovePromoData::from([
            'promoId' => $promo->id,
            'moderatorId' => $user->id,
            'revision' => $request->validated('revision'),
            'message' => $request->validated()['message'] ?? null,
        ]));

        return back()
            ->with('success', $promo->state() === PromoState::COMPLETED
                ? 'Акция одобрена, но срок её размещения уже закончился'
                : 'Акция одобрена');
    }

    public function reject(Promo $promo, RejectPromoRequest $request): RedirectResponse
    {
        $user = auth()->user();
        assert($user !== null);

        RejectPromoAction::run(RejectPromoData::from([
            'promoId' => $promo->id,
            'moderatorId' => $user->id,
            'revision' => $request->validated('revision'),
            'rejectionReason' => $request->validated()['rejection_reason'],
            'message' => $request->validated()['message'] ?? null,
        ]));

        return to_route('profile', ['tab' => ProfileTab::MODERATION])
            ->with('success', 'Акция отклонена');
    }
}
