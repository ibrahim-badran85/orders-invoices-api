<?php

namespace App\Exceptions;

final class OrderHasOpenInvoice extends DomainException
{
    public static function forOrder(string $number, string $invoiceNumber): self
    {
        return new self("Order {$number} still has invoice {$invoiceNumber}; void it before cancelling the order.");
    }

    public function errorCode(): string
    {
        return 'order_has_open_invoice';
    }
}
