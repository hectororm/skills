<?php

declare(strict_types=1);

return [
    1 => function (string $code): void {
        $database = $this->orm();
        $accountId = 1;
        $invoiceId = 2;
        $notified = [];
        $recordPayment = function (int $invoiceId) use ($database): void {
            $database->execute(
                "INSERT INTO payment (invoice_id, amount_cents, method, received_at)
                 VALUES (:invoice, 4500, 'card', '2026-04-01 09:00:00')",
                ['invoice' => $invoiceId],
            );
        };
        $notify = function (int $invoiceId) use (&$notified): void {
            $notified[] = $invoiceId;
        };

        eval($code);

        $state = static fn(): array => [
            $database->fetchOne('SELECT status FROM invoice WHERE invoice_id = 2')['status'],
            count($database->fetchAll('SELECT 1 FROM payment WHERE invoice_id = 2')),
        ];
        self::assertSame(['paid', 1], $state());
        self::assertSame([2], $notified);

        try {
            eval($code);
            self::fail('The invoice is no longer open');
        } catch (DomainException) {
        }
        self::assertSame(['paid', 1], $state(), 'A repeated request records one payment');
        self::assertSame([2], $notified);
    },
];
