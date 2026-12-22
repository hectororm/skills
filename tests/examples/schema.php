<?php

declare(strict_types=1);

use Hector\Orm\Orm;
use Hector\Schema\Index;

return [
    1 => function (string $code): void {
        $connection = $this->orm();
        $database = 'main';

        eval($code);

        self::assertSame(['invoice_id'], $primary);
        self::assertSame(['type' => 'varchar', 'nullable' => false, 'autoIncrement' => false], $columns['status']);
        self::assertTrue($columns['invoice_id']['autoIncrement']);
        self::assertSame([Index::INDEX, ['account_id', 'status']], $indexes['invoice_account_status']);
    },
    2 => function (string $code): void {
        $this->orm();
        $table = Orm::get()->getSchemaContainer()->getTable('line_tax');

        eval($code);

        self::assertSame(
            [[
                'target' => 'invoice_line',
                'columns' => ['invoice_id' => 'invoice_id', 'invoice_line_no' => 'line_no'],
            ]],
            $links,
        );
    },
];
