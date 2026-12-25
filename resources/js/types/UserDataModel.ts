export interface UserDataModel {
    id: number | null;
    name: string;
    email: string;
    last_name: string | null;
    age: number | null;
    balance: number | null;
    /** A part of the balance that waits for the moderation of promos. */
    reserved_balance: number | null;
    virtual_balance: number | null;
    job: string | null;
    job_status: string | null;
    city: number | null;
    country: string | null;
    birth_date: string | null;
    role: string | null;
    gender: string | null;
    code: string | null;
}
