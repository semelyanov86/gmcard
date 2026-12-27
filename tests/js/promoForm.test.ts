import { usePromoForm } from '@/composables/usePromoForm';
import { editedPromoValues, firstErrorOf, missingForLaunch, newPromoValues } from '@/lib/promoForm';
import type { PromoTypeModel } from '@/types';
import type { EditedPromo } from '@/types/promo/PromoForm';
import assert from 'node:assert/strict';
import { afterEach, beforeEach, mock, test } from 'node:test';
import { effectScope, type EffectScope } from 'vue';
import { previews, questions, settle, visits } from './support/server';
import { toasts } from './support/toasts';

const SIMPLE = 11;
const CASHBACK = 12;
const GIFT = 13;

const promoTypes: PromoTypeModel[] = [
    { id: GIFT, code: 'gift', title: 'Подарок', description: '', size: 'large', fields: [], icon: null },
    { id: SIMPLE, code: 'simple', title: 'Простая акция', description: '', size: 'large', fields: ['discount', 'action_button'], icon: null },
    { id: CASHBACK, code: 'cashback', title: 'Кэшбэк', description: '', size: 'small', fields: ['cashback'], icon: null },
];

let scope: EffectScope;

beforeEach(() => {
    scope = effectScope();
});

afterEach(() => {
    scope.stop();
    mock.timers.reset();
    visits.length = 0;
    questions.length = 0;
    previews.length = 0;
    toasts.length = 0;
});

function openForm(initialValues = { ...newPromoValues(promoTypes), description: '<p>Описание</p>' }) {
    const onSaved = mock.fn();
    const onRefused = mock.fn();
    const promoForm = scope.run(() =>
        usePromoForm({
            initialValues,
            promoTypes: () => promoTypes,
            target: {
                submitUrl: '/promos',
                quoteUrl: '/promos/placement-quote',
                previewUrl: () => '/promos/preview',
                requestFields: (photos) => ({ photos }),
            },
            launchFailure: () => 'Не удалось запустить акцию',
            onSaved,
            onRefused,
        }),
    )!;

    return { ...promoForm, onSaved, onRefused };
}

test('one form saves a draft, is refused, is corrected and launches the promo', async () => {
    const { form, quote, saveDraft, launch, onSaved, onRefused } = openForm();
    await questions[0].answer({ total: '30,00 ₽', expected_money: 3000 });
    form.title = 'Черновик';

    saveDraft();
    assert.equal(visits[0].data.is_draft, true);
    assert.equal(visits[0].data.agree_to_terms, false);
    await visits[0].succeed({ success: 'Черновик обновлён' });
    assert.equal(onSaved.mock.callCount(), 1);

    form.title = '';
    form.agree_to_terms = true;
    launch();
    assert.equal(visits[1].data.is_draft, false);
    await visits[1].refuse({ title: 'Введите заголовок.' });
    assert.equal(form.errors.title, 'Введите заголовок.');
    assert.equal(form.description, '<p>Описание</p>');
    assert.equal(form.agree_to_terms, true);
    assert.deepEqual(toasts, ['Черновик обновлён', 'Не удалось запустить акцию: Введите заголовок.']);
    assert.equal(onSaved.mock.callCount(), 1);
    assert.equal(onRefused.mock.callCount(), 1);

    await questions[1].answer({ total: '30,00 ₽', expected_money: 3000 });
    assert.equal(quote.canBeOrdered.value, true);
    form.title = 'Исправлено';
    launch();
    assert.equal(visits[2].data.title, 'Исправлено');
    assert.equal(visits[2].data.is_draft, false);
    assert.equal(visits[2].data.agree_to_terms, true);
    assert.equal(visits[2].data.expected_money, 3000);
    await visits[2].succeed();
    assert.deepEqual(form.errors, {});
    assert.equal(onSaved.mock.callCount(), 2);
});

test('a draft can be saved after a refused launch', async () => {
    const { saveDraft, launch } = openForm();

    launch();
    await visits[0].refuse({ agree_to_terms: 'Нужно принять условия размещения акции.' });
    saveDraft();

    assert.deepEqual(
        visits.map(({ data }) => data.is_draft),
        [false, true],
    );
});

test('a promo that cannot be changed any more is not reported as saved', async () => {
    const { launch, onSaved } = openForm();

    launch();
    await visits[0].succeed({ error: 'Эта заявка уже обработана.' });

    assert.deepEqual(toasts, ['Эта заявка уже обработана.']);
    assert.equal(onSaved.mock.callCount(), 0);
});

test('a repeated click does not send the form again until the answer', async () => {
    const { saveDraft, launch } = openForm();

    saveDraft();
    saveDraft();
    launch();
    assert.equal(visits.length, 1);

    await visits[0].refuse({ title: 'Введите заголовок.' });
    launch();
    assert.equal(visits.length, 2);
});

test('the form repeats a request without an answer under the same key, and the next request gets another one', async () => {
    const { form, launch, saveDraft } = openForm();
    const keys = () => visits.map(({ data }) => data.submission_key);

    launch();
    await visits[0].loseAnswer();
    launch();
    assert.equal(keys()[1], keys()[0]);
    await visits[1].succeed();

    launch();
    await visits[2].loseAnswer();
    form.title = 'Другая акция';
    launch();
    await visits[3].loseAnswer();
    saveDraft();
    assert.equal(new Set(keys()).size, 4);
});

test('only the money of the chosen type is sent, and the form remembers the other one', async () => {
    const { form, saveDraft } = openForm();
    const save = async () => {
        saveDraft();
        const { data, succeed } = visits.at(-1)!;
        await succeed();

        return { discount: data.discount, cashback: data.cashback };
    };
    form.discount = { amount: -5, currency: '%' };

    form.promo_type_id = CASHBACK;
    form.cashback = { amount: 7, currency: '₽' };
    assert.deepEqual(await save(), { discount: null, cashback: { amount: 7, currency: '₽' } });

    form.promo_type_id = GIFT;
    assert.deepEqual(await save(), { discount: null, cashback: null });

    form.promo_type_id = SIMPLE;
    assert.deepEqual(await save(), { discount: { amount: -5, currency: '%' }, cashback: null });
});

test('only the price of the current order is shown', async () => {
    mock.timers.enable({ apis: ['setTimeout'] });
    const { form, quote } = openForm();
    const changeDays = async (days: number) => {
        form.duration_days = days;
        await settle();
    };
    const stopTyping = async () => {
        mock.timers.tick(300);
        await settle();
    };

    // The first answer comes when the days are already changed, but the next question is not sent yet.
    await changeDays(10);
    await questions[0].answer({ total: '3,00 ₽' });
    assert.equal(quote.price.value, null);
    assert.equal(quote.canBeOrdered.value, false);

    // The second question is cancelled by the third one.
    await stopTyping();
    await changeDays(20);
    await stopTyping();
    assert.deepEqual(
        questions.map(({ query }) => query.get('duration_days')),
        ['1', '10', '20'],
    );
    assert.equal(quote.error.value, null);
    assert.equal(quote.isLoading.value, true);

    await questions[2].answer({ total: '60,00 ₽' });
    assert.partialDeepStrictEqual(quote.price.value, { total: '60,00 ₽' });
    assert.equal(quote.canBeOrdered.value, true);
    assert.equal(visits.length, 0);
});

test('a changed price is shown with the reason of the refusal', async () => {
    const { quote, launch } = openForm();
    await questions[0].answer({ total: '30,00 ₽', expected_money: 3000 });

    launch();
    await visits[0].refuse({ placement: 'Стоимость изменилась.' });
    assert.equal(quote.refusal.value, 'Стоимость изменилась.');
    assert.equal(quote.canBeOrdered.value, false);

    await questions[1].answer({ total: '40,00 ₽', expected_money: 4000 });
    launch();
    assert.equal(visits[1].data.expected_money, 4000);
});

test('a new promo starts with the simple type and without the consent', () => {
    const values = newPromoValues(promoTypes);

    assert.equal(values.promo_type_id, SIMPLE);
    assert.equal(values.description, '');
    assert.equal(values.agree_to_terms, false);
    assert.equal(newPromoValues([promoTypes[2]]).promo_type_id, CASHBACK);
});

test('the owner sees what the launch still needs', () => {
    const { form, hasField } = openForm(newPromoValues(promoTypes));
    form.description = '<p>&nbsp;</p>';

    assert.deepEqual(missingForLaunch(form, hasField), [
        'текст кнопки',
        'заголовок',
        'описание',
        'город',
        'категория',
        'согласие с условиями',
    ]);

    form.promo_type_id = GIFT;
    Object.assign(form, { title: 'Подарок', description: '<p>Подарок</p>', city_ids: [1], category_ids: ['3'], agree_to_terms: true });
    assert.deepEqual(missingForLaunch(form, hasField), []);
});

test('an edited promo keeps what is stored, but not the consent', () => {
    const gallery = [
        { id: 0, path: 'promos/cover.jpg' },
        { id: 5, path: 'promos/second.jpg' },
    ];
    const stored = {
        ...newPromoValues(promoTypes),
        description: '<p>Сохранено</p>',
        title: 'Сохранённая акция',
        cashback: { amount: 7, currency: '%' },
        category_ids: ['3'],
        city_ids: [4],
        addresses: [{ id: 1, address: 'Тестовая, 1', schedule: null, phone: '+7 (900) 000-00-01', phone2: '+7 (900) 000-00-02' }],
        schedule: { enabled: true, days: ['mon'], timeRange: { enabled: true, start: '10:00', end: '18:00' } },
        show_in_banner: true,
        premium_options: { raise_every_hours: 24, restart_for_days: null },
    };
    const promo: EditedPromo = {
        ...stored,
        id: 1,
        discount: null,
        promo_code: null,
        social_links: null,
        gallery,
        placement_is_fixed: false,
        placement_hint: null,
        is_draft: true,
    };

    assert.deepEqual(editedPromoValues(promo), { ...stored, photos: gallery, agree_to_terms: false });
    // Options that the server did not tell must not be sent back as switched off.
    assert.equal(editedPromoValues({ ...promo, premium_options: undefined }).premium_options, null);
});

test('an error of a nested field belongs to its block', () => {
    const errors = { title: 'Введите заголовок.', 'gallery.1.file': 'Файл слишком большой.' };

    assert.equal(firstErrorOf(errors, 'photos', 'gallery'), 'Файл слишком большой.');
    assert.equal(firstErrorOf(errors, 'social_links'), undefined);
    assert.equal(firstErrorOf({ photos_hint: 'Другое поле.' }, 'photos'), undefined);
});

test('a preview shows the current values, submits nothing and keeps the form', async () => {
    const { form, preview } = openForm();
    const photo = { file: new File(['photo'], 'photo.jpg', { type: 'image/jpeg' }) };
    form.title = 'Ещё не сохранено';
    form.photos = [photo];

    void preview.open();
    void preview.open();
    assert.equal(previews.length, 1);
    assert.equal(previews[0].url, '/promos/preview');
    assert.equal(previews[0].data.title, 'Ещё не сохранено');
    assert.deepEqual(previews[0].data.photos, []);
    assert.equal(preview.isLoading.value, true);
    await previews[0].show({ name: 'Ещё не сохранено' });
    assert.equal(preview.promo.value?.name, 'Ещё не сохранено');
    assert.equal(preview.isLoading.value, false);

    preview.close();
    assert.equal(preview.promo.value, null);
    assert.equal(form.title, 'Ещё не сохранено');
    assert.equal(form.photos.length, 1);
    assert.equal(visits.length, 0);
});

test('a refused preview marks the fields and forgets only its own errors', async () => {
    const { form, preview, launch } = openForm();
    launch();
    await visits[0].refuse({ city_ids: 'Выберите город.' });

    void preview.open();
    await previews[0].fail(422, { errors: { title: ['Слишком длинный заголовок.'] } });
    assert.equal(preview.promo.value, null);
    assert.deepEqual(form.errors, { city_ids: 'Выберите город.', title: 'Слишком длинный заголовок.' });
    assert.equal(toasts.at(-1), 'Не удалось открыть предпросмотр: Слишком длинный заголовок.');

    void preview.open();
    await previews[1].show({ name: 'Акция' });
    assert.deepEqual(form.errors, { city_ids: 'Выберите город.' });
});

test('a preview that fails can be opened again', async () => {
    const { preview } = openForm();

    void preview.open();
    await previews[0].fail(419);
    assert.match(toasts.at(-1) ?? '', /сессия истекла/);
    void preview.open();
    await previews[1].fail(500);
    assert.match(toasts.at(-1) ?? '', /Попробуйте ещё раз/);
    void preview.open();
    await previews[2].show({ name: 'Акция' });
    assert.equal(preview.promo.value?.name, 'Акция');
});

test('a preview that was not ready before leaving the page says nothing', async () => {
    const { preview } = openForm();

    void preview.open();
    scope.stop();
    await settle();

    assert.equal(preview.promo.value, null);
    assert.deepEqual(toasts, []);
});
