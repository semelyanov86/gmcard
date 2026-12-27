<?php

declare(strict_types=1);

namespace App\Http\Controllers\Popup;

use App\Actions\Popup\PopupFormAction;
use App\Data\PopUpData;
use App\Exceptions\VtigerCrmException;
use App\Http\Requests\Popup\PopUpFormRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class FormSubmitController extends Controller
{
    public function __construct(protected PopupFormAction $service) {}

    /**
     * The request is stored nowhere else, so the person has to know that the CRM did not take it.
     */
    public function submit(PopUpFormRequest $request): RedirectResponse
    {
        $dto = PopUpData::from($request);

        try {
            $this->service->handle($dto);
        } catch (VtigerCrmException $e) {
            report($e);

            return back()->withErrors(['crm' => 'Не удалось отправить заявку. Попробуйте ещё раз через несколько минут.']);
        }

        return back()->with('success', 'Заявка отправлена!');
    }
}
