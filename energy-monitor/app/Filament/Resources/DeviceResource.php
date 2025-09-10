<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeviceResource\Pages;
use App\Models\Device;
use App\Models\Gateway;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DeviceResource extends Resource
{
    protected static ?string $model = Device::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationGroup = 'Configuration';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('gateway_id')
                    ->label('Gateway')
                    ->options(Gateway::with('site')->get()->mapWithKeys(function ($gateway) {
                        return [$gateway->id => $gateway->site->name . ' - ' . $gateway->name];
                    }))
                    ->required()
                    ->searchable(),
                
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                
                Forms\Components\Select::make('type')
                    ->options([
                        'energy_meter' => 'Energy Meter',
                        'pulse_counter' => 'Pulse Counter',
                        'sensor' => 'Sensor',
                        'other' => 'Other',
                    ])
                    ->required(),
                
                Forms\Components\Textarea::make('register_map')
                    ->label('Register Map (JSON)')
                    ->rows(10)
                    ->nullable()
                    ->helperText('Optional JSON configuration for device registers. Leave empty to configure registers separately.')
                    ->placeholder('{\n  "voltage": {"address": 0, "type": "holding"},\n  "current": {"address": 2, "type": "holding"},\n  "power": {"address": 4, "type": "holding"}\n}'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('gateway.name')
                    ->label('Gateway')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('gateway.site.name')
                    ->label('Site')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\BadgeColumn::make('type')
                    ->colors([
                        'primary' => 'energy_meter',
                        'success' => 'pulse_counter',
                        'warning' => 'sensor',
                        'secondary' => 'other',
                    ]),
                
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'online',
                        'danger' => 'offline',
                        'secondary' => 'unknown',
                    ])
                    ->icons([
                        'heroicon-o-check-circle' => 'online',
                        'heroicon-o-x-circle' => 'offline',
                        'heroicon-o-question-mark-circle' => 'unknown',
                    ]),
                
                Tables\Columns\TextColumn::make('last_seen_at')
                    ->label('Last Seen')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never'),
                
                Tables\Columns\TextColumn::make('readings_count')
                    ->label('Readings')
                    ->counts('readings')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('gateway')
                    ->relationship('gateway', 'name'),
                
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'energy_meter' => 'Energy Meter',
                        'pulse_counter' => 'Pulse Counter',
                        'sensor' => 'Sensor',
                        'other' => 'Other',
                    ]),
                
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'online' => 'Online',
                        'offline' => 'Offline',
                        'unknown' => 'Unknown',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDevices::route('/'),
            'create' => Pages\CreateDevice::route('/create'),
            'view' => Pages\ViewDevice::route('/{record}'),
            'edit' => Pages\EditDevice::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('readings');
    }
}
