<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Jobs\SendInvoiceOverdueReminderJob;
use App\Models\Invoice;
use Illuminate\Console\Command;

class SendOverdueInvoiceRemindersCommand extends Command
{
    protected $signature = 'opsledger:send-overdue-invoice-reminders';

    protected $description = 'Queue overdue invoice reminder emails';

    public function handle(): int
    {
        $count = 0;

        Invoice::query()
            ->where('status', InvoiceStatus::Sent)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->each(function (Invoice $invoice) use (&$count) {
                $invoice->update(['status' => InvoiceStatus::Overdue]);
                SendInvoiceOverdueReminderJob::dispatch($invoice->id);
                $count++;
            });

        $this->info("Queued {$count} overdue invoice reminders.");

        return self::SUCCESS;
    }
}
