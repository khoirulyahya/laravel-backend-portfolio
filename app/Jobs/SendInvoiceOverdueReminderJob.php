<?php

namespace App\Jobs;

use App\Mail\InvoiceOverdueReminderMail;
use App\Models\Invoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendInvoiceOverdueReminderJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $invoiceId) {}

    public function handle(): void
    {
        $invoice = Invoice::query()->with('customer')->find($this->invoiceId);

        if (! $invoice || ! $invoice->customer?->email) {
            return;
        }

        Mail::to($invoice->customer->email)->send(new InvoiceOverdueReminderMail($invoice));
    }
}
