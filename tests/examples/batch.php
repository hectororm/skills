<?php

declare(strict_types=1);

return [
    1 => function (string $code): void {
        $this->orm();
        $accountId = 1;
        $written = [];
        $writeRow = function ($invoice) use (&$written): void {
            $written[$invoice->invoice_id] = count($invoice->payments);
        };

        eval($code);

        self::assertSame([1 => 2, 2 => 0, 3 => 0, 4 => 0], $written);
    },
    2 => function (string $code): void {
        $connection = $this->orm();
        $accountId = 1;
        $lastId = 0;
        $upperId = 3;
        $applied = [];
        $checkpoints = [];
        $apply = function ($invoice) use (&$applied): void {
            $applied[] = $invoice->invoice_id;
        };
        $checkpoint = function (int $id) use (&$checkpoints): void {
            $checkpoints[] = $id;
        };

        eval($code);

        self::assertSame([1, 2, 3], $applied);
        self::assertSame([3], $checkpoints);
        self::assertSame(3, $lastId);
    },
];
