<?php

namespace App\Support;

use InvalidArgumentException;
use Stringable;

/**
 * An amount of money in a single currency, held as integer minor units (cents).
 *
 * Nothing in this class ever touches a float: amounts arrive as integers or as
 * decimal strings, arithmetic is integer-only, and rounding is explicit.
 */
final readonly class Money implements Stringable
{
    /** Currencies this project supports all have two decimal places. */
    private const MINOR_UNITS = 2;

    public function __construct(
        public int $amount,
        public string $currency,
    ) {
        if ($amount < 0) {
            throw new InvalidArgumentException('Money cannot be negative.');
        }

        if (strlen($currency) !== 3) {
            throw new InvalidArgumentException('A currency must be a three-letter ISO 4217 code.');
        }
    }

    public static function zero(string $currency = 'USD'): self
    {
        return new self(0, strtoupper($currency));
    }

    /**
     * Build from a decimal string such as "129.99" without going through a float.
     */
    public static function fromDecimalString(string $amount, string $currency): self
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', trim($amount), $matches)) {
            throw new InvalidArgumentException("[$amount] is not a valid decimal amount.");
        }

        $minor = $matches[2] ?? '';

        return new self(
            (int) $matches[1] * 100 + (int) str_pad($minor, self::MINOR_UNITS, '0'),
            strtoupper($currency),
        );
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount + $other->amount, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount - $other->amount, $this->currency);
    }

    public function multiply(int $quantity): self
    {
        return new self($this->amount * $quantity, $this->currency);
    }

    /**
     * Apply a rate given in basis points (1% = 100 bps), rounding half up.
     */
    public function percentage(int $basisPoints): self
    {
        return new self(intdiv($this->amount * $basisPoints + 5_000, 10_000), $this->currency);
    }

    public function toDecimalString(): string
    {
        $units = intdiv($this->amount, 100);
        $cents = $this->amount % 100;

        return sprintf('%d.%02d', $units, $cents);
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    public function __toString(): string
    {
        return $this->toDecimalString().' '.$this->currency;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException(
                "Cannot combine {$this->currency} and {$other->currency} amounts."
            );
        }
    }
}
