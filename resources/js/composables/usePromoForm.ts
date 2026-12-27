import { usePlacementQuote } from '@/composables/usePlacementQuote';
import { usePromoPreview } from '@/composables/usePromoPreview';
import { usePromoTypeFields } from '@/composables/usePromoTypeFields';
import { useSubmissionKey } from '@/composables/useSubmissionKey';
import { withoutHiddenMoney } from '@/lib/promoForm';
import { notify, showFlashOnce } from '@/services/notifications';
import type { AppPageProps, PromoTypeModel } from '@/types';
import type { PromoFormTarget, PromoFormValues } from '@/types/promo/PromoForm';
import { useForm } from '@inertiajs/vue3';

interface PromoFormSetup {
    initialValues: PromoFormValues;
    promoTypes: () => PromoTypeModel[];
    target: PromoFormTarget;
    launchFailure: () => string;
    onSaved: () => void;
    /** The errors are in the form by then */
    onRefused: () => void;
}

/** The state of the form of a new or an edited promo and the two ways to send it. */
export function usePromoForm({ initialValues, promoTypes, target, launchFailure, onSaved, onRefused }: PromoFormSetup) {
    const form = useForm<PromoFormValues>(initialValues);
    const { hasField } = usePromoTypeFields(promoTypes, () => form.promo_type_id);
    const quote = usePlacementQuote(target.quoteUrl, () => ({
        duration_days: form.duration_days,
        show_in_banner: form.show_in_banner,
        use_bonus_balance: form.use_bonus_balance,
    }));
    const preview = usePromoPreview(target.previewUrl, form);
    const { keyFor, forgetKey } = useSubmissionKey();

    /** Keeps the promo for later. It needs neither the consent nor money. */
    function saveDraft(): void {
        submit(true, 'Не удалось сохранить черновик');
    }

    /** Sends the promo to moderation. The server checks the consent and the shown price. */
    function launch(): void {
        submit(false, launchFailure());
    }

    function submit(isDraft: boolean, failure: string): void {
        // A second click would cancel the first request, although the server may already process it.
        if (form.processing) {
            return;
        }

        form.transform(({ photos, ...values }) => {
            const content = { ...withoutHiddenMoney(values, hasField), ...target.requestFields(photos), is_draft: isDraft };

            return {
                ...content,
                expected_money: quote.price.value?.expected_money,
                expected_bonuses: quote.price.value?.expected_bonuses,
                submission_key: keyFor(content),
            };
        }).post(target.submitUrl, {
            // Going back must not open the form with the values it had before they were saved.
            replace: true,
            onSuccess: ({ props }) => {
                const { flash } = props as AppPageProps;

                showFlashOnce(flash);

                // The server also answers with another page when the promo cannot be changed any more.
                if (!flash.error) {
                    forgetKey();
                    onSaved();
                }
            },
            onError: (errors) => {
                quote.refresh(errors.placement ?? errors.balance);
                const reason = Object.values(errors)[0];
                notify.error(reason ? `${failure}: ${reason}` : failure);
                onRefused();
            },
            onNetworkError: () => {
                notify.error('Нет ответа от сервера. Отправьте форму ещё раз, не меняя её: если заявка уже принята, вторая не появится.');
            },
        });
    }

    return { form, hasField, quote, preview, saveDraft, launch };
}
