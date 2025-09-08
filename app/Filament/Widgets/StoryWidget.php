<?php

namespace App\Filament\Widgets;

use App\Models\Chapter;
use App\Models\Story;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoryWidget extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Users', User::count())
                ->description('Total number of users')
                ->descriptionIcon('heroicon-o-user-group')
                ->chart([1,3,5,10,20,40,80,100])
                ->color('success'),
            Stat::make('Stories', Story::count())
                ->description('Total number of stories')
                ->descriptionIcon('heroicon-o-book-open')
                ->chart([1,3,5,10,20,40,80,100,200,400,800,1000,2000,4000,8000,10000,15000,20000])
                ->color('info'),
            Stat::make('Chapters', Chapter::count())
                ->description('Total number of chapters')
                ->descriptionIcon('heroicon-o-document-text')
                ->chart([1,3,5,10,20,40,80,100,200,400,800,1000,2000,4000,8000,10000,15000,20000,40000,80000,100000])
                ->color('warning'),
        ];
    }
}
