/// <reference types="node" />
import type { Flash } from '@/types';
import type { PlacementPrice } from '@/types/promo/PlacementPrice';
import type { PromoPage } from '@/types/promo/PromoPage';
import type { TariffPriceModel } from '@/types/tariff/TariffPriceModel';
import { http, router } from '@inertiajs/vue3';

interface Visit {
    url: string;
    data: Record<string, unknown>;
    succeed: (flash?: Flash) => Promise<void>;
    refuse: (errors: Record<string, string>) => Promise<void>;
    loseAnswer: () => Promise<void>;
}

interface Question {
    query: URLSearchParams;
    answer: (price: Partial<PlacementPrice>) => Promise<void>;
    answerTariff: (price: Partial<TariffPriceModel>) => Promise<void>;
    fail: (status: number, body?: object) => Promise<void>;
}

interface Preview {
    url: string;
    data: Record<string, unknown>;
    show: (page: Partial<PromoPage>) => Promise<void>;
    fail: (status: number, body?: object) => Promise<void>;
}

/**
 * The submitted forms, the questions about the price and the asked previews in the order of sending. Nothing is
 * answered by itself.
 */
export const visits: Visit[] = [];
export const questions: Question[] = [];
export const previews: Preview[] = [];

const freePrice: PlacementPrice = {
    total: null,
    is_fixed: false,
    payment: null,
    shortage: null,
    explanation: '',
    terms: null,
    note: null,
    balance: '0,00 ₽',
    reserved_balance: null,
    available_bonuses: 0,
    expected_money: 0,
    expected_bonuses: 0,
};

export const tariffPrice: TariffPriceModel = {
    total: '200,00 ₽',
    full_total: null,
    promo_code: null,
    discount_percent: null,
    expected_total: 20000,
};

/** Lets the pending promises and the watchers of Vue finish. */
export function settle(): Promise<void> {
    return new Promise((resolve) => setImmediate(resolve));
}

/** Calls the same events in the same order as the router of Inertia. */
router.post = (url, data, options = {}) => {
    type Events = Record<'onBefore' | 'onStart' | 'onSuccess' | 'onError' | 'onNetworkError' | 'onFinish', (detail?: unknown) => unknown>;

    const events = options as unknown as Events;
    const finishAfter = async (event: unknown) => {
        await event;
        events.onFinish();
    };

    events.onBefore();
    events.onStart();
    visits.push({
        url: String(url),
        data: data as Record<string, unknown>,
        succeed: (flash = {}) => finishAfter(events.onSuccess({ props: { flash } })),
        refuse: (errors) => finishAfter(events.onError(errors)),
        loseAnswer: () => finishAfter(events.onNetworkError(new Error('No connection'))),
    });
};

/** There is no opened page whose props could be replaced. */
router.replaceProp = () => {};

http.setClient({
    request: ({ method, url, data, signal }) =>
        new Promise((resolve, reject) => {
            const respond = (status: number, body: object) => {
                resolve({ status, data: JSON.stringify(body), headers: {} });

                return settle();
            };

            signal?.addEventListener('abort', () => reject(new DOMException('The request is cancelled', 'AbortError')));

            if (method === 'post') {
                previews.push({
                    url,
                    data: JSON.parse(data as string),
                    show: (page) => respond(200, page),
                    fail: (status, body = {}) => respond(status, body),
                });
            } else {
                questions.push({
                    query: new URL(url, 'https://gmcard.test').searchParams,
                    answer: (price) => respond(200, { ...freePrice, ...price }),
                    answerTariff: (price) => respond(200, { ...tariffPrice, ...price }),
                    fail: (status, body = {}) => respond(status, body),
                });
            }
        }),
});
