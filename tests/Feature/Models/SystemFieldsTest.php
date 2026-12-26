<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Models\Payment;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The fields that only the actions made for them write. A new column gets here until it is allowed on purpose.
 */
class SystemFieldsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<Model>, list<string>}>
     */
    public static function systemFields(): array
    {
        return [
            'user' => [User::class, [
                'id', 'balance', 'reserved_balance', 'bonus_balance', 'reserved_bonuses', 'virtual_balance', 'tariff_plan_id', 'email_verified_at',
                'password', 'remember_token', 'google_id', 'yandex_id', 'crmid', 'two_factor_secret', 'two_factor_recovery_codes',
                'two_factor_confirmed_at', 'created_at', 'updated_at',
            ]],
            'promo' => [Promo::class, [
                'id', 'user_id', 'img', 'moderation_status', 'moderation_revision', 'approved_at', 'approved_by', 'approving_notes', 'rejected_at',
                'rejected_by', 'rejection_reason', 'rejection_message', 'placement_id', 'placement_days', 'daily_cost', 'payment_required',
                'started_at', 'available_till', 'show_on_home', 'raise_on_top_hours', 'raised_at', 'restart_after_finish_days', 'restart_skip_reason', 'crmid', 'adv_campaign_id',
                'organisation_id', 'created_at', 'updated_at',
            ]],
            'payment' => [Payment::class, ['id', 'created_at', 'updated_at']],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     * @param  list<string>  $fields
     */
    #[DataProvider('systemFields')]
    public function test_system_field_is_refused_among_the_entered_ones(string $model, array $fields): void
    {
        $record = new $model();
        $closed = [];

        foreach (Schema::getColumnListing($record->getTable()) as $column) {
            try {
                $record->fill([$column => null]);
            } catch (MassAssignmentException) {
                $closed[] = $column;
            }
        }

        $this->assertEqualsCanonicalizing($fields, $closed);
    }
}
