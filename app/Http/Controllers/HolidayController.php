<?php

namespace App\Http\Controllers;

use App\Imports\HolidayImport;
use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class HolidayController extends Controller
{
    public function index()
    {
        return view('holidays.index', [
            "title" => "Hari Libur"
        ]);
    }

    public function create()
    {
        return view('holidays.create', [
            "title" => "Tambah Data Hari Libur"
        ]);
    }

    public function edit()
    {
        $ids = request('ids');
        if (!$ids)
            return redirect()->back();
        $ids = explode(',', $ids);

        $holidays = Holiday::query()
            ->whereIn('id', $ids)
            ->get();

        return view('holidays.edit', [
            "title" => "Edit Data Hari Libur",
            "holidays" => $holidays
        ]);
    }

    public function importHoliday(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:csv,xls,xlsx',
        ]);

        $file = $request->file('file');
        $path = $file->storeAs('excelimport', $file->hashName(), 'local');

        try {
            Excel::import(new HolidayImport(), Storage::disk('local')->path($path));
        } finally {
            Storage::disk('local')->delete($path);
        }

        return redirect()->route('holidays.index')->with(['success' => 'Data Berhasil Diimport!']);
    }
}
