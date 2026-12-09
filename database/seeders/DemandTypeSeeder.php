<?php

namespace Database\Seeders;

use App\Models\DemandType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemandTypeSeeder extends Seeder
{
    public const TYPES = [
        'Chamado',
        'Tarefa',
        'Tarefa | E-mail',
        'Tarefa | Chat',
        'Atividade de Projeto',
        'Projeto',
        'Subtarefa',
        'Ticket CobranSaaS',
        'Ticket Ibratan',
    ];

    public function run(): void
    {
        foreach (self::TYPES as $name) {
            DemandType::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true],
            );
        }
    }
}
