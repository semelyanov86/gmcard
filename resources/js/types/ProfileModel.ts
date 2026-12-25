/** Mirrors App\Data\ProfileData */
export interface ProfileModel {
    age: number | null;
    job: string | null;
    country: string | null;
    city: number | null;
    /** Rubles */
    balance: number | null;
    /** A part of the balance that waits for the moderation of promos */
    reservedBalance: number;
}
