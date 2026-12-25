<?php

declare(strict_types=1);

namespace Tests\Unit\ValueObjects;

use App\ValueObjects\MoneyValueObject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyValueObjectTest extends TestCase
{
    /**
     * @return array<string, array{string, int}>
     */
    public static function amounts(): array
    {
        return [
            'whole rubles' => ['100', 10000],
            'a comma and spaces' => [' 7,5 ', 750],
            'a trailing dot' => ['100.', 10000],
            'a value that a float keeps inexactly' => ['1.005', 101],
            'the largest amount of the column' => ['92233720368547758.07', 9_223_372_036_854_775_807],
        ];
    }

    #[DataProvider('amounts')]
    public function test_converts_rubles_to_kopecks_exactly(string $amount, int $cents): void
    {
        $this->assertSame($cents, MoneyValueObject::fromString($amount)->toCents());
    }
}
