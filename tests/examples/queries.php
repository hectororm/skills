<?php

declare(strict_types=1);

return [
    1 => function (string $code): void {
        $this->orm();
        $invoiceId = 1;

        eval($code);

        self::assertSame('Setup', $line->label);
        self::assertSame(['Setup', 'Support'], array_column($lines->getArrayCopy(), 'label'));
    },
    2 => function (string $code): void {
        $this->orm();
        $accountId = 1;

        eval($code);

        self::assertEqualsCanonicalizing([2, 3, 4], array_column($invoices->getArrayCopy(), 'invoice_id'));
    },
    3 => function (string $code): void {
        $this->orm();
        $accountId = 1;

        $queryParams = ['sort' => 'amount:asc'];
        eval($code);
        self::assertSame([4, 2, 3, 1], array_column($builder->all()->getArrayCopy(), 'invoice_id'));

        $queryParams = ['sort' => 'unknown:asc'];
        eval($code);
        self::assertSame([4, 3, 2, 1], array_column($builder->all()->getArrayCopy(), 'invoice_id'));
    },
    4 => function (string $code): void {
        $this->orm();
        $accountId = 1;

        eval($code);

        self::assertEqualsCanonicalizing(
            [
                ['status' => 'draft', 'total' => 3000],
                ['status' => 'open', 'total' => 13400],
                ['status' => 'paid', 'total' => 12000],
            ],
            iterator_to_array($totalsByStatus, false),
        );
    },
    5 => function (string $code): void {
        $this->orm();
        $accountId = 1;

        eval($code);

        self::assertSame(
            [['number' => 'INV-2026-0001', 'paid' => 12000]],
            iterator_to_array($paidByInvoice, false),
        );
    },
    6 => function (string $code): void {
        $connection = $this->orm();
        $accountId = 1;
        $before = count($connection->getLogger());

        eval($code);

        self::assertCount(4, $invoices);
        self::assertSame(2, array_sum(array_map(static fn($invoice): int => count($invoice->payments), $invoices->getArrayCopy())));
        self::assertCount(2, $this->statements($connection, $before), 'One query per entity class');
    },
    7 => function (string $code): void {
        $connection = $this->database();
        $accountId = 1;

        eval($code);

        self::assertSame(
            ['number' => 'INV-2026-0001', 'total_cents' => 12000],
            iterator_to_array($rows, false)[0],
        );
    },
];
