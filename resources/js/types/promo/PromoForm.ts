import type {
    CategoryModel,
    CityModel,
    ContactModel,
    MenuData,
    PromoActionButtonModel,
    PromoTypeModel,
    ScheduleModel,
    SocialNetworkModel,
    WeekdayModel,
} from '@/types';
import type { AddressData } from '@/types/address/AddressData';
import type { MoneyValueInput } from '@/types/MoneyValueObject';
import type { PremiumOptionsAccessModel, PremiumOptionsModel } from '@/types/promo/PremiumOptions';
import type { PromoPhoto, StoredPromoPhoto } from '@/types/promo/PromoPhoto';

/** What the owner enters. Whether it is a draft is not a part of it, every submission tells that itself. */
export interface PromoFormValues {
    /** Null when the stored type is unknown and has to be chosen again. */
    promo_type_id: number | null;
    discount: MoneyValueInput;
    cashback: MoneyValueInput;
    category_ids: string[];
    city_ids: number[];
    title: string;
    description: string;
    conditions: string | null;
    minimum_order_amount: number | null;
    promo_code: string;
    simple_action_button_id: number | null;
    free_delivery: boolean;
    free_delivery_from: number | null;
    duration_days: number;
    show_in_banner: boolean;
    use_bonus_balance: boolean;
    /** Null when the page does not know them. Then the server keeps the stored ones. */
    premium_options: PremiumOptionsModel | null;
    addresses: AddressData[];
    schedule: ScheduleModel;
    youtube_url: string;
    social_links: Record<string, string[]>;
    photos: PromoPhoto[];
    agree_to_terms: boolean;
}

/** A stored promo as the server gives it to the form, see App\Data\PromoFormData. */
export interface EditedPromo extends Omit<
    PromoFormValues,
    'discount' | 'cashback' | 'promo_code' | 'premium_options' | 'youtube_url' | 'social_links' | 'photos' | 'agree_to_terms'
> {
    id: number;
    discount: MoneyValueInput | null;
    cashback: MoneyValueInput | null;
    promo_code: string | null;
    /** Absent for the seconds of a deploy when the previous PHP code serves the new assets */
    premium_options?: PremiumOptionsModel | null;
    youtube_url: string | null;
    social_links: Record<string, string[]> | null;
    gallery: StoredPromoPhoto[];
    /** Neither the days nor the banner can be changed. */
    placement_is_fixed: boolean;
    placement_hint: string | null;
    is_draft: boolean;
}

/** What the owner chooses from. */
export interface PromoFormOptions {
    promoTypes: PromoTypeModel[];
    simpleActionButtons: PromoActionButtonModel[];
    categories: CategoryModel[];
    cities: CityModel[];
    weekdays: WeekdayModel[];
    socialNetworks: SocialNetworkModel[];
    /** Absent for the seconds of a deploy when the previous PHP code serves the new assets */
    premiumOptionsAccess?: PremiumOptionsAccessModel;
}

/** The props that both pages with the form have. */
export interface PromoFormPageProps extends PromoFormOptions {
    contact: ContactModel;
    navbarMenu: MenuData[];
    sidebarMenu: MenuData[];
}

/** Where the form is sent and the fields in which the requests of the two pages differ. */
export interface PromoFormTarget {
    submitUrl: string;
    quoteUrl: string;
    /** Asked for on a click, because the route is absent for the seconds of a deploy when the previous PHP code serves the new assets. */
    previewUrl: () => string;
    /** Lists the photos and, for an edited promo, names the method. */
    requestFields: (photos: PromoPhoto[]) => object;
}

export interface PromoFormTexts {
    title: string;
    durationQuestion: string;
    durationHint: string;
    bannerQuestion: string;
    consent: string;
    launch: string;
    launchFailure: string;
}
