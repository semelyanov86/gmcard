<?php

declare(strict_types=1);

namespace App\Http\Requests\Popup;

use App\ValueObjects\PhoneNumberValueObject;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class PopUpFormRequest extends FormRequest
{
    /**
     * The CRM gets only the digits of a number, so anything else would be lost without a word.
     */
    private static function completePhoneNumber(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || PhoneNumberValueObject::from($value)?->isPossible() !== true) {
            $fail(__('promo.incomplete_phone'));
        }
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return ['agree.accepted' => 'Нужно согласие на обработку персональных данных.'];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, Closure|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'phone' => ['nullable', 'string', 'max:20', self::completePhoneNumber(...)],
            'region' => ['nullable', 'string', 'max:100'],
            'agree' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function attributes(): array
    {
        return ['name' => 'Имя или название компании'];
    }
}
