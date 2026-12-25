/** Mirrors App\Data\CurrentUserData */
export interface CurrentUserModel {
    name: string;
    email: string;
    /** Decisions of the server, absent for the seconds of a deploy when the new assets are served by the previous PHP code */
    can?: {
        moderatePromos: boolean;
    };
}
