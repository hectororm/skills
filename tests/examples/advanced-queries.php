<?php

declare(strict_types=1);

return [
    1 => function (string $code): void {
        $this->orm();
        $accountId = 1;
        $method = 'card';

        eval($code);

        self::assertSame([1], array_column($invoices->getArrayCopy(), 'invoice_id'));
    },
    2 => function (string $code): void {
        $connection = $this->database();
        $accountId = 1;
        $method = 'card';

        eval($code);

        self::assertSame(
            [
                ['number' => 'INV-2026-0001', 'last_payment_at' => '2026-01-15 10:00:00'],
                ['number' => 'INV-2026-0002', 'last_payment_at' => null],
            ],
            array_slice(iterator_to_array($rows, false), 0, 2),
        );
    },
    3 => function (string $code): void {
        $connection = $this->database();
        $accountId = 1;

        eval($code);

        self::assertSame(
            [
                ['number' => 'INV-2026-0001', 'paid_cents' => 12000, 'credited_cents' => 2500],
                ['number' => 'INV-2026-0002', 'paid_cents' => 0, 'credited_cents' => 0],
            ],
            array_slice(iterator_to_array($rows, false), 0, 2),
        );
    },
    4 => function (string $code): void {
        $connection = $this->database();
        $accountId = 1;
        $feeCents = 100;

        eval($code);

        self::assertSame(
            [
                ['number' => 'INV-2026-0002', 'with_fee_cents' => 4600],
                ['number' => 'INV-2026-0003', 'with_fee_cents' => 9000],
            ],
            iterator_to_array($rows, false),
        );
    },
    5 => function (): void {
        self::markTestSkipped('MySQL example: SQLite rejects the parenthesised selects of the compound statement.');
    },
];
