<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PromoType as PromoTypeEnum;
use App\Enums\PromoTypeField;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;
use Override;

/**
 * @property int $id
 * @property string $code Links the row with App\Enums\PromoType, any other code is a type without own fields
 * @property string $name
 * @property string|null $icon Path on the public disk
 */
class PromoType extends Model
{
    /** @use HasFactory<\Database\Factories\PromoTypeFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
        'sort_order',
        'icon',
    ];

    #[Override]
    protected static function booted(): void
    {
        static::updating(static function (PromoType $type): void {
            if ($type->isSystem() && $type->isDirty('code')) {
                throw new LogicException('The code of a system promo type cannot be changed.');
            }
        });

        static::deleting(static function (PromoType $type): void {
            if ($type->isSystem()) {
                throw new LogicException('A system promo type cannot be deleted.');
            }
        });
    }

    /**
     * @return HasMany<Promo, $this>
     */
    public function promos(): HasMany
    {
        return $this->hasMany(Promo::class, 'promo_type_id');
    }

    public function systemType(): ?PromoTypeEnum
    {
        return PromoTypeEnum::tryFrom($this->code);
    }

    /**
     * Whether the stored row is a system type, whatever code is assigned to the model.
     */
    public function isSystem(): bool
    {
        $code = $this->getOriginal('code');

        return is_string($code) && PromoTypeEnum::tryFrom($code) !== null;
    }

    /**
     * @return list<PromoTypeField>
     */
    public function fields(): array
    {
        return $this->systemType()?->fields() ?? [];
    }

    public function hasField(PromoTypeField $field): bool
    {
        return $this->systemType()?->hasField($field) ?? false;
    }

    public function iconUrl(): ?string
    {
        return $this->icon === null ? null : '/storage/' . mb_ltrim($this->icon, '/');
    }

    /**
     * Types to choose from. An edited promo keeps its type even when the type is switched off.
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
