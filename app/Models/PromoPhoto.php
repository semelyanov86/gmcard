<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $path
 * @property int $sort_order
 */
class PromoPhoto extends Model
{
    /** Folder of the uploaded photos on the public disk. */
    public const string DIRECTORY = 'promos';

    public const int MAX_PER_PROMO = 10;

    /** Form id of a cover that is stored in promos.img only and has no row here. */
    public const int COVER_FORM_ID = 0;

    protected $fillable = [
        'promo_id',
        'path',
        'sort_order',
    ];

    /**
     * @return BelongsTo<Promo, $this>
     */
    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    public function formId(): int
    {
        return $this->exists ? $this->id : self::COVER_FORM_ID;
    }
}
