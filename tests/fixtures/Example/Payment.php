<?php

declare(strict_types=1);

namespace Example;

use Hector\DataTypes\Type\EnumType;
use Hector\Orm\Attributes as Orm;
use Hector\Orm\Entity\MagicEntity;

#[Orm\Type(column: 'method', type: EnumType::class, enum: PaymentMethod::class)]
#[Orm\HasOne(target: Invoice::class, name: 'invoice', columns: ['invoice_id' => 'invoice_id'])]
class Payment extends MagicEntity {}
