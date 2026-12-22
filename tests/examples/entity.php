<?php

declare(strict_types=1);

use Example\Invoice;
use Example\InvoiceStatus;
use Hector\Orm\Event\EntityBeforeSaveEvent;
use Hector\Orm\Orm;
use Psr\EventDispatcher\EventDispatcherInterface;

return [
    1 => function (string $code): void {
        $this->orm();

        eval($code);

        $invoice = Invoice::find(1);
        self::assertFalse($invoice->isAltered());
        self::assertSame(InvoiceStatus::Paid, $invoice->status);
        self::assertSame(['po' => 'PO-77'], $invoice->metadata);
        self::assertEquals(new DateTimeImmutable('2026-01-10 09:00:00'), $invoice->issued_at);
        self::assertCount(2, $invoice->payments);
    },
    2 => function (string $code): void {
        $connection = $this->orm();

        eval($code);

        self::assertFalse(Invoice::find(1)->isAltered());

        $invoice = new Invoice();
        $invoice->account_id = 1;
        $invoice->invoice_uuid = '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a07';
        $invoice->number = 'INV-2026-0007';
        $invoice->status = InvoiceStatus::Draft;
        $invoice->total_cents = 1200;
        $invoice->metadata = ['po' => 'PO-1'];
        $invoice->issued_at = new DateTimeImmutable('2026-03-05 08:00:00');
        $invoice->save();

        self::assertSame(7, $invoice->invoice_id);
        self::assertSame(
            ['status' => 'draft', 'metadata' => '{"po":"PO-1"}', 'issued_at' => '2026-03-05 08:00:00'],
            $connection->fetchOne('SELECT status, metadata, issued_at FROM invoice WHERE invoice_id = 7'),
        );
    },
    3 => function (string $code): void {
        $this->orm();
        Orm::get()->setEventDispatcher(new class ($code) implements EventDispatcherInterface {
            public function __construct(private string $listener)
            {
            }

            public function dispatch(object $event): object
            {
                if ($event instanceof EntityBeforeSaveEvent) {
                    eval($this->listener);
                }

                return $event;
            }
        });

        $invoice = new Invoice();
        $invoice->account_id = 1;
        $invoice->invoice_uuid = '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a07';
        $invoice->number = 'INV-2026-0007';
        $invoice->status = InvoiceStatus::Draft;
        $invoice->total_cents = 1200;
        $invoice->save();
        self::assertInstanceOf(DateTimeImmutable::class, $invoice->issued_at);

        $issuedAt = Invoice::find(1)->issued_at;
        $existing = Invoice::find(1);
        $existing->number = 'INV-2026-0001-A';
        $existing->save();
        self::assertEquals($issuedAt, $existing->issued_at);
    },
];
