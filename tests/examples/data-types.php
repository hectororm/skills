<?php

declare(strict_types=1);

use Example\Document;
use Example\Reference;
use Hector\DataTypes\Exception\ValueException;
use Hector\Orm\Orm;
use Hector\Schema\Generator\Sqlite;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

return [
    1 => function (string $code): void {
        $dsn = $this->databaseDsn();
        $username = null;
        $password = null;

        eval($code);

        new Orm($connection, (new Sqlite($connection))->generateSchemas('main'));
        $appointment = new \Example\Appointment();
        $appointment->starts_at = new DateTimeImmutable('2026-07-01 11:00:00', new DateTimeZone('Europe/Paris'));
        $appointment->save();

        self::assertSame(
            '2026-07-01 09:00:00',
            $connection->fetchOne('SELECT starts_at FROM appointment')['starts_at'],
        );
        $appointment->refresh();
        self::assertSame('2026-07-01T11:00:00+02:00', $appointment->starts_at->format(DATE_ATOM));
    },
    2 => function (string $code): void {
        $this->orm();

        eval($code);

        $creditNote = \Example\CreditNote::find(1);
        self::assertInstanceOf(UuidInterface::class, $creditNote->credit_uuid);
        self::assertSame('b40c5c6a-e2a4-4b5c-990b-5feacdbdbe61', (string) $creditNote->credit_uuid);
        self::assertFalse($creditNote->isAltered());
    },
    3 => function (string $code): void {
        $this->orm();
        eval(self::blocks('data-types')[2]); // Declares CreditNote.
        $uuid = Uuid::fromString('b40c5c6a-e2a4-4b5c-990b-5feacdbdbe62');

        eval($code);

        self::assertSame(2, $note->credit_note_id);
    },
    4 => function (string $code): void {
        $this->orm();

        eval($code);

        $type = new \Example\ReferenceType();
        self::assertSame('INV-42', $type->toSchema($type->fromSchema('INV-42')));
        self::assertNull($type->fromSchema(null));
        try {
            $type->toSchema('INV-42');
            self::fail('A plain string is not a Reference');
        } catch (ValueException) {
        }

        $document = new Document();
        $document->reference = new Reference('INV-42');
        $document->save();
        $loaded = Document::query()->where('document_id', $document->document_id)->get();
        $loaded->refresh();
        self::assertEquals(new Reference('INV-42'), $loaded->reference);
        self::assertFalse($loaded->isAltered('reference'));
    },
];
