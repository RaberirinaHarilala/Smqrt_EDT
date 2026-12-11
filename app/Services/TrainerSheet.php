<?php
namespace App\Services;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithLimit;
use Maatwebsite\Excel\Concerns\WithReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class TrainerSheet implements WithHeadingRow, WithLimit, WithReadFilter
{
    public function limit(): int { return 201; }
    public function readFilter(): IReadFilter
    {
        return new class implements IReadFilter {
            public function readCell($columnAddress, $row, $worksheetName = ''): bool
            {
                return $row<=202 && strlen($columnAddress)===1 && $columnAddress<='H';
            }
        };
    }
}
