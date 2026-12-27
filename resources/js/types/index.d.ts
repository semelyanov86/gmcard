import type { LucideIcon } from '@lucide/vue';
import type { Config } from 'ziggy-js';
import type { CurrentUserModel } from './CurrentUserModel';

export interface Auth {
    /** Empty for a guest */
    user: CurrentUserModel | null;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface Flash {
    success?: string;
    error?: string;
}

export type AppPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    ziggy: Config & { location: string };
    sidebarOpen: boolean;
    flash: Flash;
    /** Absent for the seconds of a deploy when the new assets are served by the previous PHP code */
    hasPrivacyPolicy?: boolean;
};

export type BreadcrumbItemType = BreadcrumbItem;

export type { CategoryModel } from './CategoryModel';
export type { CityModel } from './CityModel';
export type { ContactModel } from './ContactModel';
export type { CurrentUserModel } from './CurrentUserModel';
export type { DiscountFilterOptionModel } from './DiscountFilterOptionModel';
export type { PromoFiltersModel } from './filter/PromoFiltersModel';
export type { MenuData } from './MenuData';
export type { ProfileModel } from './ProfileModel';
export type { PromoActionButtonModel } from './PromoActionButtonModel';
export type { PromoTypeCode, PromoTypeField, PromoTypeModel } from './PromoTypeModel';
export type { ScheduleModel } from './ScheduleModel';
export type { SocialNetworkModel } from './SocialNetworkModel';
export type { WeekdayModel } from './WeekdayModel';

export type UIMode = 'mobile' | 'desktop';
