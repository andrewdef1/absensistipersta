<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Permission;
use App\Models\Presence;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public $data;
    public $lokasi;
    public function index()
    {
        $attendances = Attendance::query()
            // ->with('positions')
            ->forCurrentUser(auth()->user()->position_id)
            // ->whereYear('created_at', '=', date("Y"))
            ->whereYear('tanggal_akhir', date('Y'))
            ->get()
            ->sortByDesc('data.is_end')
            ->sortByDesc('data.is_start')
            ->sortBy('tanggal_awal');

        return view('home.index', [
            "title" => "Beranda",
            "attendances" => $attendances
        ]);
    }

    public function show(Attendance $attendance)
    {
        $presences = Presence::query()
            ->where('attendance_id', $attendance->id)
            ->where('user_id', auth()->user()->id)
            ->get();

        // $isNotEnterToday = $presences
        //     ->where('presence_date', null)
        //     ->isEmpty();

        $isHasEnterToday = $presences
            // ->where('presence_enter_time', now()->toDateString())
            ->where('presence_date', now()->toDateString()) //default
            ->isNotEmpty();

        $isTherePermission = Permission::query()
            ->where('permission_date', now()->toDateString())
            ->where('attendance_id', $attendance->id)
            ->where('user_id', auth()->user()->id)
            ->first();

        $data = [
            'is_has_enter_today' => $isHasEnterToday, // sudah absen masuk
            // 'is_not_enter_today' => $presences->where('presence_enter_time', null)->isEmpty(), // belum absen masuk
            'is_not_out_yet' => $presences->where('presence_out_time', null)->isNotEmpty(), // belum absen pulang
            'is_there_permission' => (bool) $isTherePermission,
            'is_permission_accepted' => $isTherePermission?->is_accepted ?? false
        ];

        $holiday = $attendance->data->is_holiday_today ? Holiday::query()
            ->where('holiday_date', now()->toDateString())
            ->first() : false;

        $history = Presence::query()
            ->where('user_id', auth()->user()->id)
            ->where('attendance_id', $attendance->id)
            ->get();

        // untuku melihat karyawan yang tidak hadir
        $priodDate = CarbonPeriod::create($attendance->created_at->toDateString(), now()->toDateString())
            ->toArray();

        foreach ($priodDate as $i => $date) { // get only stringdate
            $priodDate[$i] = $date->toDateString();
        }

        $priodDate = array_slice(array_reverse($priodDate), 0, 30);

        return view('home.show', [
            "title" => "Informasi Absensi Kehadiran",
            "attendance" => $attendance,
            "data" => $data,
            "holiday" => $holiday,
            'history' => $history,
            'priodDate' => $priodDate
        ]);
    }

    public function permission(Attendance $attendance)
    {
        return view('home.permission', [
            "title" => "Form Permintaan Izin",
            "attendance" => $attendance
        ]);
    }

    // for qrcode
    public function sendEnterPresenceUsingQRCode()
    {
        $code = request('code');
        $attendance = Attendance::query()
            ->forCurrentUser(auth()->user()->position_id)
            ->where('code', $code)
            ->first();

        if ($attendance && $attendance->data->is_start && $attendance->data->is_using_qrcode) {
            $exists = Presence::query()
                ->where('user_id', auth()->user()->id)
                ->where('attendance_id', $attendance->id)
                ->where('presence_date', now()->toDateString())
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda sudah melakukan absensi masuk hari ini.',
                ], 400);
            }

            Presence::create([
                'user_id' => auth()->user()->id,
                'attendance_id' => $attendance->id,
                'presence_date' => now()->toDateString(),
                'presence_enter_time' => now()->toTimeString(),
                'presence_out_time' => null,
                'lokasi_masuk' => $this->lokasi,
                'lokasi_pulang' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Kehadiran atas nama '" . auth()->user()->name . "' berhasil dikirim.",
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Terjadi masalah pada saat melakukan absensi.',
        ], 400);
    }

    public function sendOutPresenceUsingQRCode()
    {
        $code = request('code');
        $attendance = Attendance::query()
            ->forCurrentUser(auth()->user()->position_id)
            ->where('code', $code)
            ->first();

        if (!$attendance || !$attendance->data->is_end || !$attendance->data->is_using_qrcode) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi masalah pada saat melakukan absensi.',
            ], 400);
        }

        $presence = Presence::query()
            ->where('user_id', auth()->user()->id)
            ->where('attendance_id', $attendance->id)
            ->where('presence_date', now()->toDateString())
            ->whereNull('presence_out_time')
            ->first();

        if (!$presence) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi masalah pada saat melakukan absensi.',
            ], 400);
        }

        $presence->update([
            'presence_out_time' => now()->toTimeString(),
            'lokasi_pulang' => $this->lokasi,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Atas nama '" . auth()->user()->name . "' berhasil melakukan absensi pulang.",
        ]);
    }
}