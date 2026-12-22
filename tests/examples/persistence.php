<?php

declare(strict_types=1);

use Example\Invoice;
use Hector\Orm\Exception\NotFoundException;
use Hector\Orm\Exception\OptimisticLockException;

return [
    1 => function (string $code): void {
        $connection = $this->orm();
        $accountId = 1;
        $uuid = '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a07';
        $number = 'INV-2026-0007';
        $totalCents = 1200;
        $issuedAt = new DateTimeImmutable('2026-03-05 08:00:00');

        eval($code);

        self::assertSame(7, $invoiceId);
        self::assertSame(
            ['account_id' => 1, 'status' => 'draft', 'issued_at' => '2026-03-05 08:00:00', 'version' => 1],
            $connection->fetchOne(
                'SELECT account_id, status, issued_at, version FROM invoice WHERE invoice_id = 7',
            ),
        );
    },
    2 => function (string $code): void {
        $connection = $this->orm();
        $accountId = 1;
        $invoiceId = 2;
        $newNumber = 'INV-2026-0002-A';

        eval($code);

        self::assertSame(
            'INV-2026-0002-A',
            $connection->fetchOne('SELECT number FROM invoice WHERE invoice_id = 2')['number'],
        );

        $accountId = 2;
        $this->expectException(NotFoundException::class);
        eval($code);
    },
    3 => function (string $code): void {
        $connection = $this->orm();
        $accountId = 1;
        $invoiceId = 4;

        eval($code);

        self::assertNull($connection->fetchOne('SELECT 1 FROM invoice WHERE invoice_id = 4'));

        $invoiceId = 2; // Open, so the deletion policy rejects it.
        $this->expectException(NotFoundException::class);
        eval($code);
    },
    4 => function (string $code): void {
        $connection = $this->orm();
        $accountId = 1;
        $invoiceId = 2;
        $lateFeeCents = 500;

        eval($code);

        self::assertSame(
            [1 => 12000, 2 => 5000],
            array_column(
                $connection->fetchAll('SELECT invoice_id, total_cents FROM invoice WHERE invoice_id IN (1, 2)'),
                'total_cents',
                'invoice_id',
            ),
        );
    },
    5 => function (string $code): void {
        $connection = $this->orm();
        $accountId = 1;
        $invoiceId = 2;

        eval($code);
        self::assertSame(1, $affected);
        self::assertSame('void', $connection->fetchOne('SELECT status FROM invoice WHERE invoice_id = 2')['status']);

        eval($code);
        self::assertSame(0, $affected, 'No longer open');
    },
    6 => function (string $code): void {
        $connection = $this->orm();
        $accountId = 1;
        $invoiceId = 2;
        $submittedVersion = 1;
        $newNumber = 'INV-2026-0002-A';

        eval($code);

        self::assertSame(
            ['number' => 'INV-2026-0002-A', 'version' => 2],
            $connection->fetchOne('SELECT number, version FROM invoice WHERE invoice_id = 2'),
        );

        $newNumber = 'INV-2026-0002-B';
        $this->expectException(OptimisticLockException::class);
        eval($code); // Still submits version 1.
    },
    7 => function (string $code): void {
        $connection = $this->database();
        $rows = [
            ['account_id' => 1, 'external_id' => 'a', 'amount_cents' => 100, 'note' => 'first'],
            ['account_id' => 1, 'external_id' => 'b', 'amount_cents' => 200, 'note' => 'first'],
        ];
        eval($code);

        $rows = [['account_id' => 1, 'external_id' => 'a', 'amount_cents' => 150, 'note' => 'second']];
        eval($code);

        self::assertSame(
            [
                ['external_id' => 'a', 'amount_cents' => 150, 'note' => 'first'],
                ['external_id' => 'b', 'amount_cents' => 200, 'note' => 'first'],
            ],
            $connection->fetchAll('SELECT external_id, amount_cents, note FROM import_line ORDER BY external_id'),
        );
    },
];
