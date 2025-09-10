<?php

namespace App\Filament\Resources\NotificationTargetResource\Pages;

use App\Filament\Resources\NotificationTargetResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListNotificationTargets extends ListRecords
{
    protected static string $resource = NotificationTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}