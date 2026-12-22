<?php

declare(strict_types=1);

namespace Example;

enum PaymentMethod: string
{
    case Card = 'card';
    case Transfer = 'transfer';
}
