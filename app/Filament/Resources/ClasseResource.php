<?php
namespace App\Filament\Resources;

use App\Models\Classe;
use Filament\Forms\Form;
use Filament\Forms\Components\{TextInput,Select,Toggle,TimePicker,ColorPicker,Textarea};
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ClasseResource extends Resource
{
    protected static ?string $model = Classe::class;
    protected static ?string $slug = 'classes';
    protected static ?string $modelLabel = 'Classe';
    protected static ?string $pluralModelLabel = 'Classes';
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'Référentiel';
    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('nom')->label('Nom')->required()->unique(ignoreRecord:true)->maxLength(255),
            TextInput::make('niveau')->label('Niveau')->required()->maxLength(255),
            TextInput::make('effectif')->label('Effectif')->integer()->minValue(1)->maxValue(10000)->required(),
            Select::make('salle_principale')->label('Salle principale')->relationship('sallePrincipale','nom')->searchable()->preload()
        ])->columns(2);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('nom')->label('Nom')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('niveau')->label('Niveau')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('effectif')->label('Effectif')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('sallePrincipale.nom')->label('Salle principale')->searchable()->sortable()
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
        return ['index'=>ClasseResource\Pages\ManageClasse::route('/')];
    }
}
