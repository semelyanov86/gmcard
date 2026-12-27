<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\ProfileTab;
use App\Http\Requests\Promo\HasPromoCursor;
use App\Models\Promo;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    use HasPromoCursor;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string|Closure>>
     */
    public function rules(): array
    {
        return [
            'tab' => ['nullable', 'string'],
            'cursor' => $this->cursorRules(),
        ];
    }

    /**
     * An unknown tab opens the first one, and so does the queue of the moderators for everybody else.
     */
    public function tab(): ProfileTab
    {
        $tab = $this->enum('tab', ProfileTab::class) ?? ProfileTab::PROFILE;
        $isClosed = $tab === ProfileTab::MODERATION && $this->user()?->can('moderate', Promo::class) !== true;

        return $isClosed ? ProfileTab::PROFILE : $tab;
    }
}
