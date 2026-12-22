<?php

declare(strict_types=1);

return [
    1 => function (string $code): void {
        $dsn = $this->databaseDsn();
        $username = null;
        $password = null;
        $database = 'main';
        $cache = null;

        eval($code);

        self::assertTrue($orm->getSchemaContainer()->hasTable('invoice'));
        self::assertSame('INV-2026-0001', \Example\Invoice::find(1)->number);
    },
];
