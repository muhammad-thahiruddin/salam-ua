<?php

namespace App\Filament\Widgets;

use App\Models\LembagaAkreditasi;
use Filament\Widgets\ChartWidget;

class ProdiPerLembagaChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Distribusi Program Studi per Lembaga Akreditasi';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    protected function getData(): array
    {
        $lembaga = LembagaAkreditasi::withCount('prodis')
            ->orderByDesc('prodis_count')
            ->orderBy('singkatan')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Prodi',
                    'data' => $lembaga->pluck('prodis_count')->all(),
                    'backgroundColor' => '#10b981',
                    'borderColor' => '#059669',
                    'borderWidth' => 1,
                ],
            ],
            'labels' => $lembaga->pluck('singkatan')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
