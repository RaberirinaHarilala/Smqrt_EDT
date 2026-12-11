<?php
namespace App\Filament\Resources\ContrainteResource\Pages;
use App\Filament\Resources\ContrainteResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Actions;
class ManageContrainte extends ManageRecords
{
    protected static string $resource = ContrainteResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
