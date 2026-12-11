<?php
namespace App\Filament\Resources;

use App\Models\Creneau;
use Filament\Forms\Form;
use Filament\Forms\Components\{TextInput,Select,Toggle,TimePicker,ColorPicker,Textarea};
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CreneauResource extends Resource
{
    protected static ?string $model = Creneau::class;
    protected static ?string $slug = 'creneaux';
    protected static ?string $modelLabel = 'Créneau';
    protected static ?string $pluralModelLabel = 'Créneaux';
    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationGroup = 'Référentiel';
    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('jour')->label('Jour')->options(array_combine(config('smart-edt.days'),config('smart-edt.days')))->required(),
            TimePicker::make('heure_debut')->label('Début')->seconds(false)->required(),
            TimePicker::make('heure_fin')->label('Fin')->seconds(false)->after('heure_debut')->beforeOrEqual('18:00')->required()
        ])->columns(2);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('jour')->label('Jour')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('heure_debut')->label('Début')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('heure_fin')->label('Fin')->searchable()->sortable()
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
        return ['index'=>CreneauResource\Pages\ManageCreneau::route('/')];
    }
}
