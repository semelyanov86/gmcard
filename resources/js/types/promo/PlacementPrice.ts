/** The price of a placement as the server counts it, see App\Data\PlacementPriceData. */
export interface PlacementPrice {
    /** Null when the owner pays nothing. */
    total: string | null;
    /** The placement is already paid or runs, only its content can be changed. */
    is_fixed: boolean;
    /** How the total is divided between money and bonuses. */
    payment: string | null;
    /** The money that is missing. */
    shortage: string | null;
    explanation: string;
    terms: string | null;
    note: string | null;
    balance: string;
    reserved_balance: string | null;
    available_bonuses: number;
    expected_money: number;
    expected_bonuses: number;
}
