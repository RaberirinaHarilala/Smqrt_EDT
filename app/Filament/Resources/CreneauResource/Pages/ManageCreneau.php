<?php
namespace App\Filament\Resources\CreneauResource\Pages;
use App\Filament\Resources\CreneauResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Actions;
class ManageCreneau extends ManageRecords
{
    protected static string $resource = CreneauResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
