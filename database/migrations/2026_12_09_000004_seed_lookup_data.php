<?php

use Database\Seeders\DemandTypeSeeder;
use Database\Seeders\PrioritySeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Garante os dados de referência (status, prioridades, tipos) em qualquer
 * ambiente que rode apenas `migrate`, como o deploy do Laravel Cloud.
 * Os seeders usam updateOrCreate, então é seguro repetir.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new StatusSeeder)->run();
        (new PrioritySeeder)->run();
        (new DemandTypeSeeder)->run();
    }

    public function down(): void
    {
        // Dados de referência: nada a desfazer.
    }
};
