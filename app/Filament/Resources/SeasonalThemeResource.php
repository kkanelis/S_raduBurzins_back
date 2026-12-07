<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SeasonalThemeResource\Pages;
use App\Models\SeasonalTheme;
use App\Services\SeasonalThemeResolver;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class SeasonalThemeResource extends Resource
{
    protected static ?string $model = SeasonalTheme::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationLabel = 'Svētku dizaini';

    protected static ?string $navigationGroup = 'Dizains';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        $implementedKeys = collect(config('seasons', []))
            ->filter(fn (array $season): bool => $season['implemented'])
            ->keys()
            ->all();

        return $form->schema([
            Forms\Components\Select::make('key')
                ->label('Svētku dizains')
                ->options(collect(config('seasons', []))
                    ->filter(fn (array $season): bool => $season['implemented'])
                    ->mapWithKeys(fn (array $season, string $key): array => [$key => $season['label']])
                    ->all())
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('name')
                ->label('Nosaukums')
                ->required()
                ->maxLength(100),
            Forms\Components\Select::make('mode')
                ->label('Režīms')
                ->options([
                    'off' => 'Izslēgts',
                    'auto' => 'Automātiski',
                    'on' => 'Ieslēgts visiem',
                ])
                ->default('off')
                ->required()
                ->live()
                ->disableOptionWhen(fn (string $value, Get $get): bool => $value !== 'off'
                    && ! in_array($get('key'), $implementedKeys, true)),
            Forms\Components\Placeholder::make('active_theme_warning')
                ->label('Brīdinājums')
                ->content('Cits svētku dizains jau ir ieslēgts visiem. Vienlaikus var būt aktīvs tikai viens.')
                ->visible(fn (Get $get, ?SeasonalTheme $record): bool => $get('mode') === 'on'
                    && SeasonalTheme::query()
                        ->where('mode', 'on')
                        ->when($record, fn ($query) => $query->where('id', '<>', $record->getKey()))
                        ->exists()),
            Forms\Components\TextInput::make('auto_start')
                ->label('Automātiski ieslēgt (MM-DD)')
                ->placeholder('12-01')
                ->maxLength(5)
                ->rules(['nullable', 'regex:/^(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$/', 'date_format:m-d'])
                ->required(fn (Get $get): bool => $get('mode') === 'auto'),
            Forms\Components\TextInput::make('auto_end')
                ->label('Automātiski izslēgt (MM-DD)')
                ->placeholder('01-06')
                ->maxLength(5)
                ->rules(['nullable', 'regex:/^(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$/', 'date_format:m-d'])
                ->required(fn (Get $get): bool => $get('mode') === 'auto'),
            Forms\Components\TextInput::make('countdown_target')
                ->label('Atpakaļskaitīšanas datums (MM-DD)')
                ->placeholder('12-24')
                ->maxLength(5)
                ->rules(['nullable', 'regex:/^(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$/', 'date_format:m-d']),
            Forms\Components\TextInput::make('countdown_label')
                ->label('Atpakaļskaitīšanas teksts')
                ->maxLength(100),
            Forms\Components\TextInput::make('banner_title')
                ->label('Sveiciena virsraksts')
                ->required()
                ->maxLength(160),
            Forms\Components\Textarea::make('banner_text')
                ->label('Sveiciena teksts')
                ->rows(3)
                ->maxLength(1000),
            Forms\Components\Toggle::make('snow_enabled')
                ->label('Rādīt sniegu un svētku dekorācijas')
                ->default(true),
            Forms\Components\TextInput::make('priority')
                ->label('Prioritāte')
                ->numeric()
                ->default(0)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nosaukums')->searchable(),
                Tables\Columns\TextColumn::make('mode')
                    ->label('Režīms')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'on' => 'Ieslēgts visiem',
                        'auto' => 'Automātiski',
                        default => 'Izslēgts',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'on' => 'success',
                        'auto' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('currently_active')
                    ->label('Šobrīd aktīvs')
                    ->boolean()
                    ->state(fn (SeasonalTheme $record): bool => app(SeasonalThemeResolver::class)
                        ->current()?->is($record) ?? false),
                Tables\Columns\TextColumn::make('auto_start')
                    ->label('Automātiskie datumi')
                    ->formatStateUsing(fn (?string $state, SeasonalTheme $record): string => $state && $record->auto_end
                        ? "{$state} — {$record->auto_end}"
                        : 'Nav iestatīti'),
            ])
            ->actions([
                Tables\Actions\Action::make('activate')
                    ->label('Ieslēgt visiem')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->disabled(fn (SeasonalTheme $record): bool => ! config("seasons.{$record->key}.implemented", false))
                    ->action(function (SeasonalTheme $record): void {
                        DB::transaction(function () use ($record): void {
                            SeasonalTheme::query()
                                ->where('mode', 'on')
                                ->where('id', '<>', $record->getKey())
                                ->update([
                                    'mode' => 'off',
                                    'updated_by' => auth()->id(),
                                    'updated_at' => now(),
                                ]);

                            $record->mode = 'on';
                            $record->save();
                        });
                    }),
                Tables\Actions\Action::make('deactivate')
                    ->label('Izslēgt')
                    ->icon('heroicon-o-no-symbol')
                    ->color('gray')
                    ->action(fn (SeasonalTheme $record) => $record->update(['mode' => 'off'])),
                Tables\Actions\Action::make('preview')
                    ->label('Priekšskatīt')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (SeasonalTheme $record): string => rtrim(config('app.frontend_url'), '/')
                        .'/?season_preview='.$record->key, shouldOpenInNewTab: true)
                    ->disabled(fn (SeasonalTheme $record): bool => ! config("seasons.{$record->key}.implemented", false)),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSeasonalThemes::route('/'),
            'create' => Pages\CreateSeasonalTheme::route('/create'),
            'edit' => Pages\EditSeasonalTheme::route('/{record}/edit'),
        ];
    }
}
