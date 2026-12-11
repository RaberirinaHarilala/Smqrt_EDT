<?php
namespace App\Filament\Resources;

use App\Models\Formateur;
use Filament\Forms\Form;
use Filament\Forms\Components\{TextInput,Select,Toggle,TimePicker,ColorPicker,Textarea};
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FormateurResource extends Resource
{
    protected static ?string $model = Formateur::class;
    protected static ?string $slug = 'formateurs';
    protected static ?string $modelLabel = 'Formateur';
    protected static ?string $pluralModelLabel = 'Formateurs';
    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationGroup = 'Référentiel';
    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('nom')->label('Nom')->required()->maxLength(255),
            TextInput::make('prenom')->label('Prénom')->required()->maxLength(255),
            TextInput::make('matricule')->label('Matricule')->required()->unique(ignoreRecord:true)->maxLength(255),
            TextInput::make('email')->label('E-mail')->email()->required()->unique(ignoreRecord:true)->maxLength(255),
            TextInput::make('telephone')->label('Téléphone')->tel()->maxLength(40),
            TextInput::make('specialite')->label('Spécialité')->required()->maxLength(255),
            TextInput::make('max_heures_semaine')->label('Maximum d’heures par semaine')->integer()->minValue(1)->maxValue(48)->default(40)->required(),
            Toggle::make('actif')->label('Actif')->default(true)
        ])->columns(2);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('nom')->label('Nom')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('prenom')->label('Prénom')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('matricule')->label('Matricule')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('specialite')->label('Spécialité')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('max_heures_semaine')->label('Heures / semaine')->searchable()->sortable()
        ])->actions([Tables\Actions\EditAction::make(),Tables\Actions\DeleteAction::make()
            ->before(function ($record) {
                if (method_exists($record,'cours') && $record->cours()->exists() || method_exists($record,'besoins') && $record->besoins()->exists() || method_exists($record,'classes') && $record->classes()->exists()) {
                    \Filament\Notifications\Notification::make()->danger()->title('Suppression impossible : cet élément est utilisé.')->send();
                    throw new \Filament\Support\Exceptions\Halt;
                }
            })])->defaultSort('id','desc');
    }
    public static function getPages(): array
    {
        return ['index'=>FormateurResource\Pages\ManageFormateur::route('/')];
    }
}
