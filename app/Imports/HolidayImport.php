<?php

namespace App\Imports;

use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class HolidayImport implements ToModel
{
    public function model(array $row): ?Model
    {
        if (empty($row[0]) || empty($row[1])) {
            return null;
        }

        $date = is_numeric($row[0])
            ? Date::excelToDateTimeObject($row[0])->format('Y-m-d')
            : Carbon::parse($row[0])->format('Y-m-d');

        return new Holiday([
            'title' => $row[1],
            'description' => $row[2] ?? '',
            'holiday_date' => $date,
        ]);
    }
}
