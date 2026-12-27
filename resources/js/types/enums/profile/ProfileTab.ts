export enum ProfileTab {
    Profile = 'profile',
    /** Requests of all users that wait for a moderator */
    Moderation = 'moderation',
    /** Own promos that wait for a moderator */
    Pending = 'pending',
    Active = 'active',
    Completed = 'completed',
    Rejected = 'rejected',
    Drafts = 'drafts',
}

/** The names of the tabs in the menu and in their headings. The titles of the pages repeat them, see App\Data\PageMetaData. */
export const PROFILE_TAB_TITLES: Record<ProfileTab, string> = {
    [ProfileTab.Profile]: 'Личный кабинет',
    [ProfileTab.Active]: 'Мои активные акции',
    [ProfileTab.Completed]: 'Мои завершённые акции',
    [ProfileTab.Pending]: 'Мои акции на модерации',
    [ProfileTab.Rejected]: 'Мои отклонённые акции',
    [ProfileTab.Drafts]: 'Мои черновики',
    [ProfileTab.Moderation]: 'Заявки на модерацию',
};
