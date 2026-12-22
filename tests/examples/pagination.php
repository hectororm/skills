<?php

declare(strict_types=1);

return [
    1 => function (string $code): void {
        $connection = $this->orm();
        // Account 1 gets 30 more invoices sharing three dates, so pages cross equal sort values.
        for ($i = 7; $i <= 36; $i++) {
            $connection->execute(
                'INSERT INTO invoice (account_id, invoice_uuid, number, status, total_cents, issued_at)
                 VALUES (1, :uuid, :number, :status, 100, :issued_at)',
                [
                    'uuid' => sprintf('0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1b%02d', $i),
                    'number' => sprintf('INV-2026-%04d', $i),
                    'status' => 'open',
                    'issued_at' => sprintf('2026-03-%02d 10:00:00', $i % 3 + 1),
                ],
            );
        }
        $accountId = 1;

        eval($code);

        $expected = array_column(
            $connection->fetchAll(
                'SELECT invoice_id FROM invoice WHERE account_id = 1 ORDER BY issued_at DESC, invoice_id DESC',
            ),
            'invoice_id',
        );
        self::assertCount(25, $items);
        self::assertSame(
            $expected,
            array_column([...$items, ...$nextPage->getArrayCopy()], 'invoice_id'),
        );
    },
];
