import { useTariffQuote } from '@/composables/useTariffQuote';
import { comparisonValue, formatRubles, planLook, planStateOf } from '@/lib/tariffPlans';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import type { TariffRequestModel } from '@/types/tariff/TariffViewerModel';
import assert from 'node:assert/strict';
import { afterEach, beforeEach, test } from 'node:test';
import { effectScope, type EffectScope } from 'vue';
import { questions, settle, tariffPrice } from './support/server';

const CODE_REFUSED = { errors: { promo_code: ['Такого промокода нет или он уже не действует.'] } };
const DISCOUNT = { total: '160,00 ₽', full_total: '200,00 ₽', promo_code: 'SALE', discount_percent: 20, expected_total: 16000 };

let scope: EffectScope;

beforeEach(() => {
    scope = effectScope();
});

afterEach(() => {
    scope.stop();
    questions.length = 0;
});

function createPlan(attributes: Partial<TariffPlanModel> = {}): TariffPlanModel {
    return {
        id: 7,
        slug: 'pro',
        is_current: false,
        name: 'Pro',
        description: null,
        subscription: { is_free: false, can_buy_online: false, offers: [] },
        ads_count: 5,
        banner_price: 20,
        extra_ad_price: 1.5,
        banner_slots_total: 5,
        own_banner_slots_total: 1,
        cashback_bonus_percent: 0.5,
        auto_schedule_enabled: true,
        auto_restart_enabled: false,
        auto_bump_enabled: true,
        features: [],
        ...attributes,
    };
}

function createRequest(attributes: Partial<TariffRequestModel> = {}): TariffRequestModel {
    return {
        id: 1,
        plan_id: 7,
        plan_name: 'Pro',
        period: 'month',
        total: '200,00 ₽',
        promo_code: null,
        status: 'pending',
        rejection_reason: null,
        ...attributes,
    };
}

function openQuote() {
    return scope.run(() => useTariffQuote({ url: '/tariff/plans/pro/quote', period: 'month', price: tariffPrice }))!;
}

test('a guest, a user without a plan and a user with a plan see different states', () => {
    const current = createPlan({ is_current: true });

    assert.equal(planStateOf(current, null), 'guest');
    assert.equal(planStateOf(current, { has_plan: false, request: null }), 'default');
    assert.equal(planStateOf(current, { has_plan: true, request: null }), 'active');
    assert.equal(planStateOf(createPlan(), { has_plan: true, request: null }), 'available');
});

test('only the plan of a waiting request is shown as requested', () => {
    const stateFor = (request: Partial<TariffRequestModel>) => planStateOf(createPlan(), { has_plan: true, request: createRequest(request) });

    assert.equal(stateFor({}), 'requested');
    assert.equal(stateFor({ plan_id: 8 }), 'available');
    assert.equal(stateFor({ plan_id: null }), 'available');
    assert.equal(stateFor({ status: 'rejected' }), 'available');
});

test('the comparison takes the values from the plan and unknown rows from its features', () => {
    const feature = { id: 1, display_name: '', description: null, category: 'detailed' as const };
    const plan = createPlan({
        banner_price: null,
        features: [
            { ...feature, system_name: 'new_feature', is_included: true },
            { ...feature, system_name: 'other_feature', is_included: false },
        ],
    });

    assert.equal(comparisonValue(plan, 'free_promos_limit'), '5');
    assert.equal(comparisonValue(plan, 'extra_ad_price'), '1,50 ₽ в день');
    assert.equal(comparisonValue(plan, 'banner_price'), 'не указана');
    assert.equal(comparisonValue(plan, 'cashback_bonus'), '0,5%');
    assert.equal(comparisonValue(plan, 'auto_restart_enabled'), false);
    assert.equal(comparisonValue(plan, 'auto_bump_enabled'), true);
    assert.equal(comparisonValue(plan, 'new_feature'), true);
    assert.equal(comparisonValue(plan, 'other_feature'), false);
    assert.equal(comparisonValue(plan, 'constructor'), false);
});

test('a plan added in the admin panel has a look of its own', () => {
    assert.equal(planLook(createPlan()).isPopular, true);
    assert.equal(planLook(createPlan({ slug: 'business' })).isPopular, false);
    assert.equal(planLook(createPlan({ slug: 'business' })).tagline, null);
});

test('rubles are shown without needless kopecks', () => {
    assert.equal(formatRubles(200), '200 ₽');
    assert.equal(formatRubles(199.5), '199,50 ₽');
});

test('another period is priced by the server before the request can be sent', async () => {
    const quote = openQuote();
    assert.equal(quote.canBeSent.value, true);

    quote.period.value = 'year';
    await settle();
    assert.equal(quote.canBeSent.value, false);
    assert.equal(questions[0].query.get('period'), 'year');

    await questions[0].answerTariff({ total: '1 800,00 ₽', expected_total: 180000 });
    assert.equal(quote.canBeSent.value, true);
    assert.equal(quote.price.value?.expected_total, 180000);
});

test('a typed promo code has to be applied before the request can be sent', async () => {
    const quote = openQuote();

    quote.promoCode.value = ' sale ';
    await settle();
    assert.equal(quote.canBeSent.value, false);
    assert.equal(questions.length, 0);

    void quote.applyPromoCode();
    assert.equal(questions[0].query.get('promo_code'), 'sale');
    await questions[0].answerTariff(DISCOUNT);
    assert.equal(quote.canBeSent.value, true);

    quote.period.value = 'year';
    await settle();
    assert.equal(questions[1].query.get('promo_code'), 'sale');
});

test('a refused promo code leaves the price without a discount', async () => {
    const quote = openQuote();
    quote.promoCode.value = 'WRONG';
    void quote.applyPromoCode();

    await questions[0].fail(422, CODE_REFUSED);
    assert.equal(quote.promoCodeError.value, 'Такого промокода нет или он уже не действует.');
    assert.equal(questions[1].query.get('promo_code') ?? '', '');
    await questions[1].answerTariff({});

    assert.equal(quote.promoCodeError.value, 'Такого промокода нет или он уже не действует.');
    assert.equal(quote.price.value?.expected_total, 20000);
    assert.equal(quote.canBeSent.value, false);

    quote.promoCode.value = '';
    await settle();
    assert.equal(quote.promoCodeError.value, null);
    assert.equal(quote.canBeSent.value, true);
});

test('an emptied field removes the accepted promo code', async () => {
    const quote = openQuote();
    quote.promoCode.value = 'SALE';
    void quote.applyPromoCode();
    await questions[0].answerTariff(DISCOUNT);

    quote.promoCode.value = '';
    await settle();
    await questions[1].answerTariff({});

    assert.equal(quote.price.value?.promo_code, null);
    assert.equal(quote.canBeSent.value, true);
});

test('a promo code removed during its calculation gives no discount', async () => {
    const quote = openQuote();
    quote.promoCode.value = 'SALE';
    void quote.applyPromoCode();
    await settle();
    quote.promoCode.value = '';
    await settle();

    await questions[0].answerTariff(DISCOUNT);
    await questions[1].fail(500);
    void quote.retry();
    assert.equal(questions[2].query.get('promo_code') ?? '', '');
    await questions[2].answerTariff({});

    assert.equal(quote.price.value?.promo_code, null);
    assert.equal(quote.canBeSent.value, true);
});

test('a refused period does not blame the promo code', async () => {
    const quote = openQuote();
    quote.promoCode.value = 'SALE';
    void quote.applyPromoCode();
    await questions[0].fail(422, { errors: { period: ['На этот срок тариф не подключается.'] } });

    assert.equal(quote.promoCodeError.value, null);
    assert.equal(quote.error.value, 'На этот срок тариф не подключается.');
    assert.equal(questions.length, 1);
});

test('a failed calculation blocks the request until it is repeated', async () => {
    const quote = openQuote();
    quote.period.value = 'year';
    await settle();
    await questions[0].fail(429);

    assert.equal(quote.error.value, 'Слишком много запросов. Подождите минуту и повторите расчёт.');
    assert.equal(quote.canBeSent.value, false);

    void quote.retry();
    await questions[1].answerTariff({ expected_total: 180000 });
    assert.equal(quote.error.value, null);
    assert.equal(quote.canBeSent.value, true);
});

test('a late answer about the previous period does not replace the price', async () => {
    const quote = openQuote();
    quote.period.value = 'year';
    await settle();
    quote.period.value = 'month';
    await settle();

    // The question about the year is cancelled by now, and it must not look like a failure of the new one.
    assert.equal(quote.error.value, null);
    assert.equal(quote.isLoading.value, true);
    assert.equal(quote.canBeSent.value, false);

    await questions[1].answerTariff({ expected_total: 20000 });
    await questions[0].answerTariff({ expected_total: 180000 });

    assert.equal(quote.price.value?.expected_total, 20000);
});
