<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Apenas tabelas de apoio; usuários se cadastram pela tela de registro.
     */
    public function run(): void
    {
        $this->call([
            StatusSeeder::class,
            PrioritySeeder::class,
            DemandTypeSeeder::class,
        ]);
    }
}
