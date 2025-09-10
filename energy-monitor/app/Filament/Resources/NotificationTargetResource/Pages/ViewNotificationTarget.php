<?php

namespace App\Filament\Resources\NotificationTargetResource\Pages;

use App\Filament\Resources\NotificationTargetResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewNotificationTarget extends ViewRecord
{
    protected static string $resource = NotificationTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}