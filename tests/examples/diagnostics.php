<?php

declare(strict_types=1);

use Example\Invoice;
use Example\InvoiceStatus;

return [
    1 => function (string $code): void {
        $connection = $this->orm();
        $accountId = 1;

        eval($code);

        ksort($counts);
        self::assertSame([1 => 2, 2 => 0, 3 => 0, 4 => 0], $counts);
        self::assertCount(5, $queries, 'One query for four invoices, then one per invoice');
        self::assertIsFloat($queries[0]['ms']);
    },
    2 => function (string $code): void {
        $connection = $this->orm();
        $builder = Invoice::query()->where('account_id', 1)->where('status', InvoiceStatus::Open);

        eval($code);

        self::assertStringContainsString('WHERE account_id = ', $sql);
        self::assertSame(
            [['php' => 'int', 'pdo' => PDO::PARAM_INT], ['php' => 'string', 'pdo' => PDO::PARAM_STR]],
            array_values($types),
        );
    },
];
