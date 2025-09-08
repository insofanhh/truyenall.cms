<?php

namespace App\Filament\Widgets;

use App\Models\Chapter;
use App\Models\Story;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;

class ChapterChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Chapter Chart';
    protected static string $color = 'warning';
    protected static ?int $sort = 2;
    protected function getData(): array
    {
        $data = Trend::model(Chapter::class)
            ->between(
                start: now()->startOfMonth(),
                end: now()->endOfMonth(),
            )
            ->perDay()
            ->count();

        return [
            'datasets' => [
                [
                    'label' => 'Chapters',
                    'data' => $data->map(fn (TrendValue $value) => $value->aggregate),
                ],
            ],
            'labels' => $data->map(fn (TrendValue $value) => $value->date),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
