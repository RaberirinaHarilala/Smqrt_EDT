<?php
namespace App\Filament\Resources;

use App\Models\Contrainte;
use Filament\Forms\Form;
use Filament\Forms\Components\{TextInput,Select,Toggle,TimePicker,ColorPicker,Textarea};
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContrainteResource extends Resource
{
    protected static ?string $model = Contrainte::class;
    protected static ?string $slug = 'contraintes';
    protected static ?string $modelLabel = 'Contrainte';
    protected static ?string $pluralModelLabel = 'Contraintes';
    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?string $navigationGroup = 'Référentiel';
    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('type')->label('Type')->options(['preferer'=>'Préférer','eviter'=>'Éviter','interdire'=>'Interdire','obliger'=>'Obliger'])->required(),
            Select::make('formateur_id')->label('Formateur (vide = tous)')->relationship('formateur','nom')->searchable()->preload(),
            Select::make('classe_id')->label('Classe (vide = toutes)')->relationship('classe','nom')->searchable()->preload(),
            Select::make('jour')->label('Jour')->options(array_combine(config('smart-edt.days'),config('smart-edt.days'))),
            Select::make('creneau')->label('Créneau')->relationship('slot','id')->getOptionLabelFromRecordUsing(fn ($record)=>$record->jour.' '.$record->heure_debut.'–'.$record->heure_fin)->preload(),
            Textarea::make('description')->label('Description')->required()->maxLength(2000),
            TextInput::make('priorite')->label('Priorité')->integer()->minValue(1)->maxValue(10)->default(5)->required()
        ])->columns(2);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('type')->label('Type')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('formateur.nom')->label('Formateur')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('classe.nom')->label('Classe')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('jour')->label('Jour')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('description')->label('Description')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('priorite')->label('Priorité')->searchable()->sortable()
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
        return ['index'=>ContrainteResource\Pages\ManageContrainte::route('/')];
    }
}
