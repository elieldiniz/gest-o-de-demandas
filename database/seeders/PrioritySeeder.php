<?php

namespace Database\Seeders;

use App\Models\Priority;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PrioritySeeder extends Seeder
{
    public const PRIORITIES = [
        ['Baixa', ['#F1F5F9', '#475569', '#94A3B8']],
        ['Média', ['#EFF6FF', '#1D4ED8', '#3B82F6']],
        ['Alta', ['#FFFBEB', '#A16207', '#E0A526']],
        ['Urgente', ['#FFF1F2', '#BE123C', '#E5484D']],
    ];

    public function run(): void
    {
        foreach (self::PRIORITIES as $i => [$name, [$bg, $fg, $dot]]) {
            Priority::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'color_bg' => $bg,
                    'color_fg' => $fg,
                    'color_dot' => $dot,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
