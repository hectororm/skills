<?php

declare(strict_types=1);

namespace Example;

use InvalidArgumentException;

final class Reference
{
    public function __construct(public readonly string $value)
    {
        if (1 !== preg_match('/^[A-Z]+-\d+$/', $value)) {
            throw new InvalidArgumentException('Invalid reference');
        }
    }
}
