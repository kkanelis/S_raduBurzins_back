<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SiteUpdateResource\Pages;
use App\Models\SiteUpdate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SiteUpdateResource extends Resource
{
    protected static ?string $model = SiteUpdate::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Vietnes jaunumi';

    protected static ?string $navigationGroup = 'Ģimene';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')
                ->label('Virsraksts')
                ->required()
                ->maxLength(160),
            Forms\Components\TextInput::make('label')
                ->label('Etiķete')
                ->required()
                ->maxLength(50)
                ->default('Jaunums'),
            Forms\Components\Textarea::make('text')
                ->label('Apraksts')
                ->required()
                ->rows(5),
            Forms\Components\TextInput::make('icon')
                ->label('Ikona')
                ->helperText('Izmanto emoji, piemēram, 📲, 🔔, 💎')
                ->maxLength(20),
            Forms\Components\Toggle::make('is_featured')
                ->label('Jaunākais'),
            Forms\Components\Toggle::make('is_published')
                ->label('Publicēts')
                ->default(true),
            Forms\Components\TextInput::make('sort_order')
                ->label('Secība')
                ->numeric()
                ->default(100),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('Virksraksts')->searchable()->limit(50),
                Tables\Columns\TextColumn::make('label')->label('Etiķete')->badge(),
                Tables\Columns\IconColumn::make('is_featured')->label('Jaunākais')->boolean(),
                Tables\Columns\IconColumn::make('is_published')->label('Publicēts')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('Secība')->sortable(),
                Tables\Columns\TextColumn::make('updated_at')->label('Atjaunināts')->dateTime(),
            ])
            ->defaultSort('sort_order')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSiteUpdates::route('/'),
            'create' => Pages\CreateSiteUpdate::route('/create'),
            'edit' => Pages\EditSiteUpdate::route('/{record}/edit'),
        ];
    }
}
