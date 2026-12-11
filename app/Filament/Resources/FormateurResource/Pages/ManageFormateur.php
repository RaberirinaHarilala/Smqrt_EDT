<?php
namespace App\Filament\Resources\FormateurResource\Pages;
use App\Filament\Resources\FormateurResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Actions;
class ManageFormateur extends ManageRecords
{
    protected static string $resource = FormateurResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
