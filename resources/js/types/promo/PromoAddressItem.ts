export interface PromoAddressItem {
    /** Null for an address that is not saved yet. */
    id: number | null;
    name: string;
    openHours?: Record<string, string> | null;
    phone?: string | null;
    phoneSecondary?: string | null;
    website?: string | null;
}
