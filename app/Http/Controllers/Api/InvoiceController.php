<?php

namespace App\Http\Controllers\Api;

use App\Actions\Invoices\IssueInvoice;
use App\Actions\Invoices\RecordInvoicePayment;
use App\Actions\Invoices\VoidInvoice;
use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Http\JsonResponse;

class InvoiceController extends Controller
{
    public function store(Order $order, IssueInvoice $issueInvoice): JsonResponse
    {
        $invoice = $issueInvoice->handle($order);

        return InvoiceResource::make($invoice->load('customer'))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function show(Invoice $invoice): InvoiceResource
    {
        return InvoiceResource::make($invoice->load('customer', 'order.items'));
    }

    public function pay(Invoice $invoice, RecordInvoicePayment $recordPayment): InvoiceResource
    {
        return InvoiceResource::make($recordPayment->handle($invoice)->load('customer'));
    }

    public function void(Invoice $invoice, VoidInvoice $voidInvoice): InvoiceResource
    {
        return InvoiceResource::make($voidInvoice->handle($invoice)->load('customer'));
    }
}
