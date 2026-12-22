<?php

declare(strict_types=1);

use Example\Invoice;
use Example\Payment;
use Hector\Orm\Orm;

$relationship = static fn(string $entity, string $name) => Orm::get()
    ->getMapper($entity)
    ->getRelationships()
    ->get($name);

return [
    1 => function (string $code) use ($relationship): void {
        $this->orm();

        eval($code);

        // The entities are declared without properties: check the declarations themselves.
        self::assertSame(Payment::class, $relationship(Invoice::class, 'payments')->getTargetEntity());
        self::assertSame(Invoice::class, $relationship(Payment::class, 'invoice')->getTargetEntity());
    },
    2 => function (string $code): void {
        $this->orm();

        eval($code);

        self::assertSame('Setup', \Example\LineTax::find(1)->line->label);
        self::assertSame('Licence', \Example\LineTax::find(2)->line->label, 'Line 1 of the other invoice');
    },
    3 => function (string $code): void {
        $this->orm();

        eval($code);

        self::assertInstanceOf(Invoice::class, \Example\Comment::find(1)->owner);
        self::assertInstanceOf(Payment::class, \Example\Comment::find(2)->owner);
    },
    4 => function (string $code) use ($relationship): void {
        $this->orm();

        eval($code);

        self::assertSame(\Example\Tag::class, $relationship(Invoice::class, 'tags')->getTargetEntity());
    },
    5 => function (string $code): void {
        $this->orm();
        $invoice = Invoice::find(1);

        eval($code);

        self::assertSame([1], array_column($cardPayments->getArrayCopy(), 'payment_id'));
    },
    6 => function (string $code): void {
        $connection = $this->orm();
        $invoice = Invoice::find(1);

        eval($code);

        self::assertSame(
            [
                ['inv_id' => 1, 't_id' => 1, 'added_at' => '2026-01-01 00:00:00'],
                ['inv_id' => 1, 't_id' => 2, 'added_at' => null],
                ['inv_id' => 2, 't_id' => 1, 'added_at' => null],
            ],
            $connection->fetchAll('SELECT * FROM invoice_tag ORDER BY inv_id, t_id'),
        );
    },
];
