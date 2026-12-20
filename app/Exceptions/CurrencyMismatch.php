<?php

namespace App\Exceptions;

final class CurrencyMismatch extends DomainException
{
    public static function acrossItems(string $currency, string $other): self
    {
        return new self("All order items must share one currency; got {$currency} and {$other}.");
    }

    public function errorCode(): string
    {
        return 'currency_mismatch';
    }

    public function status(): int
    {
        return 422;
    }
}
