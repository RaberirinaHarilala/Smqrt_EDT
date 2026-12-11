<?php
namespace App\Filament\Resources\MatiereResource\Pages;
use App\Filament\Resources\MatiereResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Actions;
class ManageMatiere extends ManageRecords
{
    protected static string $resource = MatiereResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
