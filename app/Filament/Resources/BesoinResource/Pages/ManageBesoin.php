<?php
namespace App\Filament\Resources\BesoinResource\Pages;
use App\Filament\Resources\BesoinResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Actions;
class ManageBesoin extends ManageRecords
{
    protected static string $resource = BesoinResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
