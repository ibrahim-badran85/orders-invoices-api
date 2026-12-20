<?php

namespace App\Exceptions;

final class OrderAlreadyInvoiced extends DomainException
{
    public static function forOrder(string $number): self
    {
        return new self("Order {$number} already has an invoice.");
    }

    public function errorCode(): string
    {
        return 'order_already_invoiced';
    }
}
