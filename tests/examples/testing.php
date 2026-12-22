<?php

declare(strict_types=1);

return [
    1 => function (string $code): void {
        $connection = $this->orm();
        eval(self::blocks('repository')[1]); // Declares InvoiceRepository.
        $repository = new \Example\InvoiceRepository();

        eval($code);

        self::assertSame(
            '{"po":"PO-77"}',
            $connection->fetchOne('SELECT metadata FROM invoice WHERE invoice_id = 1')['metadata'],
            'The test transaction was rolled back',
        );
    },
];
