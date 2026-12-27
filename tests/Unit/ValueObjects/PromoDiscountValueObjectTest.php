<?php

declare(strict_types=1);

namespace Tests\Unit\ValueObjects;

use App\ValueObjects\PromoDiscountValueObject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PromoDiscountValueObjectTest extends TestCase
{
    /**
     * @return array<string, array{string, float, string}>
     */
    public static function textsOfAdministrators(): array
    {
        return [
            'percent' => ['25%', 25.0, 'PCT'],
            'roubles' => ['500₽', 500.0, 'RUB'],
            'number without a unit' => ['15', 15.0, 'PCT'],
            'fraction with a comma' => ['12,5 %', 12.5, 'PCT'],
            'words around the number' => ['до 50% на всё', 50.0, 'PCT'],
            'groups of digits' => ["1 000 000\u{A0}₽", 1000000.0, 'RUB'],
            'number before a longer one' => ['1 1000₽', 1.0, 'PCT'],
        ];
    }

    #[DataProvider('textsOfAdministrators')]
    public function test_reads_the_first_number_and_its_unit(string $text, float $amount, string $currency): void
    {
        $this->assertSame(
            ['discount_amount' => $amount, 'discount_currency' => $currency],
            PromoDiscountValueObject::fromStored($text)?->filterAttributes(),
        );
    }

    public function test_text_without_a_number_has_no_amount(): void
    {
        $this->assertNull(PromoDiscountValueObject::fromStored('скидка по карте'));
    }
}
