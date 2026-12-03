<?php

namespace Webkul\Shop\Listeners;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Webkul\Sales\Contracts\Invoice as InvoiceContract;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Shop\Mail\Order\InvoicedNotification;

class Invoice extends Base
{
    /**
     * Queue the customer notification for this invoice.
     */
    public function afterCreated(InvoiceContract $invoice, ?string $duplicateInvoiceEmail = null): void
    {
        if (! core()->getConfigData('emails.general.notifications.emails.general.notifications.new_invoice')) {
            return;
        }

        DB::afterCommit(function () use ($invoice, $duplicateInvoiceEmail) {
            try {
                Mail::queue((new InvoicedNotification($invoice, $duplicateInvoiceEmail))->locale($this->getLocale($invoice)));

                app(InvoiceRepository::class)->update(['email_sent' => 1], $invoice->id);
            } catch (\Exception $e) {
                report($e);
            }
        });
    }
}
