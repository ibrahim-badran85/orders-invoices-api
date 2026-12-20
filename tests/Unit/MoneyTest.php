<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_reads_decimal_strings_without_floats(): void
    {
        $this->assertSame(12999, Money::fromDecimalString('129.99', 'usd')->amount);
        $this->assertSame(500, Money::fromDecimalString('5', 'USD')->amount);
        $this->assertSame(550, Money::fromDecimalString('5.5', 'USD')->amount);
        $this->assertSame('129.99', Money::fromDecimalString('129.99', 'USD')->toDecimalString());
    }

    public function test_it_rejects_more_than_two_decimals(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::fromDecimalString('1.005', 'USD');
    }

    public function test_it_multiplies_and_adds_in_minor_units(): void
    {
        $line = Money::fromDecimalString('2500.00', 'USD')->multiply(2);

        $this->assertSame('5000.00', $line->toDecimalString());
        $this->assertSame('5099.99', $line->add(Money::fromDecimalString('99.99', 'USD'))->toDecimalString());
    }

    public function test_it_applies_basis_point_rates_rounding_half_up(): void
    {
        // 11% of 5900.00 is 649.00 exactly.
        $this->assertSame('649.00', Money::fromDecimalString('5900.00', 'USD')->percentage(1100)->toDecimalString());
        // 1% of 1.50 is 0.015, which rounds up to 0.02.
        $this->assertSame('0.02', Money::fromDecimalString('1.50', 'USD')->percentage(100)->toDecimalString());
        // 1% of 0.49 is 0.0049, which rounds down to zero.
        $this->assertSame('0.00', Money::fromDecimalString('0.49', 'USD')->percentage(100)->toDecimalString());
    }

    public function test_it_refuses_to_mix_currencies(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::fromDecimalString('10.00', 'USD')->add(Money::fromDecimalString('10.00', 'EUR'));
    }

    public function test_it_refuses_negative_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Money(-1, 'USD');
    }
}
