/** The automatic options of a promo, null means that the option is off. Mirrors App\Data\PremiumOptionsData */
export interface PremiumOptionsModel {
    raise_every_hours: number | null;
    restart_for_days: number | null;
}

/** What the tariff plan of the owner allows, mirrors App\Data\PremiumOptionsAccessData */
export interface PremiumOptionsAccessModel {
    can_raise: boolean;
    can_restart: boolean;
    max_raise_hours: number;
    max_restart_days: number;
}
