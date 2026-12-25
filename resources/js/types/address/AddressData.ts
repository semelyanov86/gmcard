export interface AddressData {
    id?: number;
    address: string | null;
    schedule: string | null;
    phone: string | null;
    /** The second phone input is hidden while the value is null or undefined. */
    phone2?: string | null;
}
