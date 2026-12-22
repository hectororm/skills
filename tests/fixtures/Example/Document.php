<?php

declare(strict_types=1);

namespace Example;

use Hector\Orm\Attributes as Orm;
use Hector\Orm\Entity\Entity;

#[Orm\Type(column: 'reference', type: ReferenceType::class)]
class Document extends Entity
{
    public ?int $document_id = null;
    public ?Reference $reference = null;
}
