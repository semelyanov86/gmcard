<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class PromoActionButton extends Model
{
    /** @use HasFactory<\Database\Factories\PromoActionButtonFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'is_active',
        'sort_order',
    ];

    /**
     * @return HasMany<Promo, $this>
     */
    public function promos(): HasMany
    {
        return $this->hasMany(Promo::class, 'simple_action_button_id');
    }

    /**
     * Texts to choose from. An edited promo keeps its text even when the text is switched off.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function available(Builder $query, ?int $currentId = null): void
    {
        $query->where(static fn (Builder $query): Builder => $query
            ->where('is_active', true)
            ->when($currentId !== null, static fn (Builder $query): Builder => $query->orWhere('id', $currentId)));
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
