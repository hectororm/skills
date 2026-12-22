<?php

declare(strict_types=1);

namespace Example;

use DateTimeImmutable;
use Hector\DataTypes\Type\DateTimeType;
use Hector\DataTypes\Type\EnumType;
use Hector\DataTypes\Type\JsonType;
use Hector\DataTypes\Type\UuidType;
use Hector\Orm\Attributes as Orm;
use Hector\Orm\Entity\MagicEntity;

#[Orm\Type(column: 'invoice_uuid', type: UuidType::class)]
#[Orm\Type(column: 'status', type: EnumType::class, enum: InvoiceStatus::class)]
#[Orm\Type(column: 'metadata', type: JsonType::class)]
#[Orm\Type(column: 'issued_at', type: DateTimeType::class, class: DateTimeImmutable::class)]
#[Orm\HasMany(target: Payment::class, name: 'payments', columns: ['invoice_id' => 'invoice_id'])]
#[Orm\BelongsToMany(
    target: Tag::class,
    name: 'tags',
    pivotTable: 'invoice_tag',
    columnsFrom: ['invoice_id' => 'inv_id'],
    columnsTo: ['t_id' => 'tag_id'],
)]
#[Orm\Version('version')]
class Invoice extends MagicEntity {}
