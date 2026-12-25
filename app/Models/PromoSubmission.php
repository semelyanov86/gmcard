<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A processed request of a promo form.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $promo_id The saved promo, empty when it was deleted later
 * @property string $submission_key
 */
class PromoSubmission extends Model
{
    protected $fillable = [
        'user_id',
        'promo_id',
        'submission_key',
    ];
}
