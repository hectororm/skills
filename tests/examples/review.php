<?php

declare(strict_types=1);

use Example\InvoiceStatus;

return [
    1 => function (string $code): void {
        $this->orm();
        $uuid = '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a03';

        $accountId = 1;
        $invoice = eval($code);
        self::assertSame(InvoiceStatus::Open, $invoice->status);
        self::assertSame(['po' => 'PO-91', 'note' => 'net 30'], $invoice->metadata);

        $accountId = 2;
        self::assertNull(eval($code));
    },
];
