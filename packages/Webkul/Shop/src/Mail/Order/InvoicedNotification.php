<?php

namespace Webkul\Shop\Mail\Order;

use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Webkul\Core\Traits\PDFHandler;
use Webkul\Sales\Contracts\Invoice;
use Webkul\Shop\Mail\Mailable;

class InvoicedNotification extends Mailable
{
    use PDFHandler;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(
        public Invoice $invoice,
        public ?string $duplicateInvoiceEmail = null
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            to: [
                new Address(
                    $this->duplicateInvoiceEmail ?? $this->invoice->order->customer_email,
                    $this->invoice->order->customer_full_name
                ),
            ],
            subject: trans('shop::app.emails.orders.invoiced.subject'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'shop::emails.orders.invoiced',
        );
    }

    /**
     * Get the attachments.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn () => $this->generatePdf(view('shop::customers.account.orders.pdf', [
                    'invoice' => $this->invoice,
                    'orderCurrencyCode' => $this->invoice->order->order_currency_code,
                ])->render()),
                'invoice-'.$this->invoice->id.'.pdf'
            )->withMime('application/pdf'),
        ];
    }
}
