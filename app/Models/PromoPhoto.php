<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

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
     * A cover from an import may be an address on another site.
     */
    public static function url(string $path): string
    {
        return preg_match('#^(https?:|/)#', $path) === 1 ? $path : Storage::disk('public')->url($path);
    }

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
