<?php
namespace App\Filament\Resources\ClasseResource\Pages;
use App\Filament\Resources\ClasseResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Actions;
class ManageClasse extends ManageRecords
{
    protected static string $resource = ClasseResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
