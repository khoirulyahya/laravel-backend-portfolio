<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceOverdueReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Invoice '.$this->invoice->number.' is overdue',
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.invoice-overdue',
            with: [
                'invoiceNumber' => $this->invoice->number,
                'amountCents' => $this->invoice->amount_cents,
                'currency' => $this->invoice->currency,
            ],
        );
    }
}
