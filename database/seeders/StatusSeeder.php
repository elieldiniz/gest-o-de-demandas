<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StatusSeeder extends Seeder
{
    /**
     * Status do protótipo: [nome, is_open, is_pending, [bg, fg, dot]].
     */
    public const STATUSES = [
        ['Aberta', true, true, ['#F1F5F9', '#475569', '#94A3B8']],
        ['Em triagem', true, true, ['#F5F3FF', '#6D28D9', '#8B5CF6']],
        ['A fazer', true, true, ['#F0F9FF', '#0369A1', '#0EA5E9']],
        ['Em andamento', true, false, ['#EFF6FF', '#1D4ED8', '#3B82F6']],
        ['Aguardando terceiros', true, false, ['#FFFBEB', '#A16207', '#E0A526']],
        ['Em revisão', true, false, ['#F0FDFA', '#0F766E', '#14B8A6']],
        ['Concluída', false, false, ['#F0FDF4', '#15803D', '#22A06B']],
        ['Cancelada', false, false, ['#FFF1F2', '#BE123C', '#E5484D']],
    ];

    public function run(): void
    {
        foreach (self::STATUSES as $i => [$name, $open, $pending, [$bg, $fg, $dot]]) {
            Status::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'color_bg' => $bg,
                    'color_fg' => $fg,
                    'color_dot' => $dot,
                    'is_open' => $open,
                    'is_pending' => $pending,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
