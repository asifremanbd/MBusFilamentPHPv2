<?php

namespace App\Filament\Resources\NotificationTargetResource\Pages;

use App\Filament\Resources\NotificationTargetResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNotificationTarget extends EditRecord
{
    protected static string $resource = NotificationTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}