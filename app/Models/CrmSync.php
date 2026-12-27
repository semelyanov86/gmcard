<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CrmSyncStatus;
use Carbon\CarbonImmutable;
use Database\Factories\CrmSyncFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Override;

/**
 * How far the registration of a user has got into the CRM. Changed only by App\Services\CRM\CrmSyncLifecycle.
 *
 * @property int $id
 * @property int $user_id
 * @property CrmSyncStatus $status
 * @property string $operation_key Marks the contact and the deal in the CRM
 * @property string|null $contact_id Confirmed by the CRM, the same as users.crmid
 * @property CarbonImmutable|null $contact_requested_at When the CRM was last asked to create the contact
 * @property string|null $deal_id Confirmed by the CRM
 * @property CarbonImmutable|null $deal_requested_at When the CRM was last asked to create the deal
 * @property bool $from_previous_release The contact was saved by a release that did not record the deals
 * @property int $attempts
 * @property CarbonImmutable|null $leased_until Until then the sync belongs to the job that works on it
 * @property string|null $last_error A code without personal data
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
class CrmSync extends Model
{
    /** @use HasFactory<CrmSyncFactory> */
    use HasFactory;

    private static bool $isTableReady = false;

    protected $fillable = [
        'user_id',
        'status',
        'operation_key',
        'contact_id',
        'contact_requested_at',
        'deal_id',
        'deal_requested_at',
        'from_previous_release',
        'attempts',
        'leased_until',
        'last_error',
    ];

    /**
     * A deploy replaces the code before it migrates the database, and nobody must lose a registration in these
     * minutes. The check can be removed in the next release.
     */
    public static function isTableReady(): bool
    {
        return self::$isTableReady = self::$isTableReady || Schema::hasTable('crm_syncs');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isFailed(): bool
    {
        return $this->status === CrmSyncStatus::FAILED;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => CrmSyncStatus::class,
            'contact_requested_at' => 'immutable_datetime',
            'deal_requested_at' => 'immutable_datetime',
            'from_previous_release' => 'boolean',
            'attempts' => 'integer',
            'leased_until' => 'immutable_datetime',
        ];
    }
}
