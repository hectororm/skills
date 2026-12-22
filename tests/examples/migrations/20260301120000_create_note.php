<?php

declare(strict_types=1);

use Hector\Migration\MigrationInterface;
use Hector\Schema\Plan\Plan;

return new class implements MigrationInterface {
    public function up(Plan $plan): void
    {
        $plan->create('note')->addColumn('body', 'TEXT');
    }
};
