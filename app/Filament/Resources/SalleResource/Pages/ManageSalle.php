<?php
namespace App\Filament\Resources\SalleResource\Pages;
use App\Filament\Resources\SalleResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Actions;
class ManageSalle extends ManageRecords
{
    protected static string $resource = SalleResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
