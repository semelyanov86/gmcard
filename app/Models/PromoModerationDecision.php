<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Promo\PromoModerationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * Every decision of the moderators. Records are only added.
 *
 * @property int $id
 * @property int $promo_id
 * @property int $moderation_revision
 * @property int|null $moderator_id
 * @property PromoModerationStatus $status
 * @property string|null $reason
 * @property string|null $message
 */
class PromoModerationDecision extends Model
{
    protected $fillable = [
        'promo_id',
        'moderation_revision',
        'moderator_id',
        'status',
        'reason',
        'message',
    ];

    /**
     * Empty when the account of the moderator is deleted.
     *
     * @return BelongsTo<User, $this>
     */
    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => PromoModerationStatus::class,
        ];
    }
}
