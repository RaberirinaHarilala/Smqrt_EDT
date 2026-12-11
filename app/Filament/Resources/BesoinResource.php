<?php
namespace App\Filament\Resources;

use App\Models\Besoin;
use Filament\Forms\Form;
use Filament\Forms\Components\{TextInput,Select,Toggle,TimePicker,ColorPicker,Textarea};
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BesoinResource extends Resource
{
    protected static ?string $model = Besoin::class;
    protected static ?string $slug = 'besoins';
    protected static ?string $modelLabel = 'Besoin pédagogique';
    protected static ?string $pluralModelLabel = 'Besoins pédagogiques';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Référentiel';
    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('formateur_id')->label('Formateur')->relationship('formateur','nom',fn ($query)=>$query->where('actif',true))->searchable()->preload()->required(),
            Select::make('classe_id')->label('Classe')->relationship('classe','nom')->searchable()->preload()->required(),
            Select::make('matiere_id')->label('Matière')->relationship('matiere','nom')->searchable()->preload()->required(),
            TextInput::make('seances')->label('Séances par semaine')->integer()->minValue(1)->maxValue(30)->required()->default(1),
            TextInput::make('duree_minutes')->label('Durée d’une séance (minutes)')->integer()->minValue(15)->maxValue(480)->required()->default(120),
            Select::make('type_salle')->label('Type de salle requis')->options(['salle_info'=>'Salle informatique','atelier'=>'Atelier','amphi'=>'Amphithéâtre'])
        ])->columns(2);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('formateur.nom')->label('Formateur')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('classe.nom')->label('Classe')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('matiere.nom')->label('Matière')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('seances')->label('Séances')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('duree_minutes')->label('Durée (min)')->searchable()->sortable()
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
        return ['index'=>BesoinResource\Pages\ManageBesoin::route('/')];
    }
}
