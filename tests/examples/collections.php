<?php

declare(strict_types=1);

use Example\Invoice;

return [
    1 => function (string $code): void {
        $this->orm();
        $invoices = Invoice::query()->where('account_id', 1)->orderBy('invoice_id')->all();

        eval($code);

        self::assertSame(['INV-2026-0002', 'INV-2026-0003'], $numbers);
        self::assertSame(['paid', 'open', 'draft'], array_keys($byStatus->all()));
        self::assertCount(2, $byStatus->all()['open']);
    },
    2 => function (string $code): void {
        $rows = [['number' => 'INV-1'], ['number' => 'INV-2']];
        $written = [];
        $writeNumber = function (string $number) use (&$written): void {
            $written[] = $number;
        };

        eval($code);

        self::assertSame(['INV-1', 'INV-2'], $written);
    },
];
