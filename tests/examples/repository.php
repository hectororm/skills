<?php

declare(strict_types=1);

use Example\InvoiceStatus;

return [
    1 => function (string $code): void {
        $this->orm();

        eval($code);

        $repository = new \Example\InvoiceRepository();
        $uuid = '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a03';
        self::assertSame(3, $repository->findByUuid(1, $uuid)->invoice_id);
        self::assertNull($repository->findByUuid(2, $uuid), 'Another account');
        self::assertSame(
            [3, 2],
            array_column($repository->findByStatus(1, InvoiceStatus::Open)->getArrayCopy(), 'invoice_id'),
        );
        self::assertTrue($repository->hasOpenInvoices(1));
        self::assertFalse($repository->hasOpenInvoices(2));
        self::assertSame(
            [
                ['number' => 'INV-2026-0002', 'total_cents' => 4500],
                ['number' => 'INV-2026-0003', 'total_cents' => 8900],
            ],
            $repository->openInvoiceTotals(1),
        );
    },
];
