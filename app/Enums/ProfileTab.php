<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A tab of the personal account, the same values are in resources/js/types/enums/profile/ProfileTab.ts.
 */
enum ProfileTab: string
{
    case PROFILE = 'profile';
    /** Requests of all users that wait for a moderator. */
    case MODERATION = 'moderation';
    /** Own promos that wait for a moderator. */
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case COMPLETED = 'completed';
    case REJECTED = 'rejected';
    case DRAFTS = 'drafts';

    /** Tabs with the promos of the user. */
    public const array OWN_PROMOS = [self::PENDING, self::ACTIVE, self::COMPLETED, self::REJECTED, self::DRAFTS];
}
