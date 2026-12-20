<?php

namespace App\Exceptions;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;

final class InvalidStatusTransition extends DomainException
{
    public static function forOrder(string $number, OrderStatus $from, OrderStatus $to): self
    {
        return new self("Order {$number} cannot move from [{$from->value}] to [{$to->value}].");
    }

    public static function forInvoice(string $number, InvoiceStatus $from, InvoiceStatus $to): self
    {
        return new self("Invoice {$number} cannot move from [{$from->value}] to [{$to->value}].");
    }

    public static function invoiceRequiresPendingOrder(string $number, OrderStatus $status): self
    {
        return new self("Order {$number} is [{$status->value}]; only pending orders can be invoiced.");
    }

    public function errorCode(): string
    {
        return 'invalid_status_transition';
    }
}
