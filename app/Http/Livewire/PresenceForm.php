<?php

namespace App\Http\Livewire;

use App\Models\Attendance;
use App\Models\Presence;
use Carbon\Carbon;
use Livewire\Component;

class PresenceForm extends Component
{
    public Attendance $attendance;
    public $holiday;
    public $lokasi;
    public $catatan;
    public $data;

    public function mount(Attendance $attendance)
    {
        $this->attendance = $attendance;

        $presence = Presence::query()
            ->where('user_id', auth()->user()->id)
            ->where('attendance_id', $this->attendance->id)
            ->where('presence_date', now()->toDateString())
            ->whereNull('presence_out_time')
            ->first();

        $batasEndTime = Carbon::parse($this->attendance->batas_end_time);

        if ($presence && now()->gt($batasEndTime) && !$this->attendance->data->is_using_qrcode) {
            $this->data['is_not_out_yet'] = false;
            $presence->update([
                'presence_out_time' => now()->toTimeString(),
                'lokasi_pulang' => $this->lokasi,
            ]);

            $this->dispatch('showToast', success: true, message: "Atas nama '" . auth()->user()->name . "' terlambat melakukan absensi pulang.");
        }
    }

    public function sendEnterPresence()
    {
        if (!$this->attendance->data->is_start || $this->attendance->data->is_using_qrcode) {
            return;
        }

        $exists = Presence::query()
            ->where('user_id', auth()->user()->id)
            ->where('attendance_id', $this->attendance->id)
            ->where('presence_date', now()->toDateString())
            ->exists();

        if ($exists) {
            $this->dispatch('showToast', success: false, message: 'Anda sudah melakukan absensi masuk hari ini.');
            return;
        }

        Presence::create([
            'user_id' => auth()->user()->id,
            'attendance_id' => $this->attendance->id,
            'presence_date' => now()->toDateString(),
            'presence_enter_time' => now()->toTimeString(),
            'presence_out_time' => null,
            'lokasi_masuk' => $this->lokasi,
            'lokasi_pulang' => null,
            'catatan_masuk' => $this->catatan,
        ]);

        $this->data['is_has_enter_today'] = true;
        $this->data['is_not_out_yet'] = true;

        $this->dispatch('showToast', success: true, message: "Atas nama '" . auth()->user()->name . "' berhasil melakukan absensi masuk.");
    }

    public function sendLateEnterPresence()
    {
        if (!$this->attendance->data->is_end || $this->attendance->data->is_using_qrcode) {
            return;
        }

        $exists = Presence::query()
            ->where('user_id', auth()->user()->id)
            ->where('attendance_id', $this->attendance->id)
            ->where('presence_date', now()->toDateString())
            ->exists();

        if ($exists) {
            $this->dispatch('showToast', success: false, message: 'Anda sudah melakukan absensi hari ini.');
            return;
        }

        Presence::create([
            'user_id' => auth()->user()->id,
            'attendance_id' => $this->attendance->id,
            'presence_date' => now()->toDateString(),
            'presence_enter_time' => now()->toTimeString(),
            'presence_out_time' => now()->toTimeString(),
            'lokasi_masuk' => $this->lokasi,
            'lokasi_pulang' => $this->lokasi,
            'catatan_masuk' => $this->catatan,
            'catatan_pulang' => $this->catatan,
        ]);

        $this->data['is_has_enter_today'] = true;
        $this->data['is_not_out_yet'] = false;

        $this->dispatch('showToast', success: true, message: "Atas nama '" . auth()->user()->name . "' terlambat melakukan absensi masuk.");
    }

    public function sendOutPresence()
    {
        if (!$this->attendance->data->is_end || $this->attendance->data->is_using_qrcode) {
            return;
        }

        $presence = Presence::query()
            ->where('user_id', auth()->user()->id)
            ->where('attendance_id', $this->attendance->id)
            ->where('presence_date', now()->toDateString())
            ->whereNull('presence_out_time')
            ->first();

        if (!$presence) {
            $this->dispatch('showToast', success: false, message: 'Terjadi masalah pada saat melakukan absensi.');
            return;
        }

        $this->data['is_not_out_yet'] = false;
        $presence->update([
            'presence_out_time' => now()->toTimeString(),
            'lokasi_pulang' => $this->lokasi,
            'catatan_pulang' => $this->catatan,
        ]);

        $this->dispatch('showToast', success: true, message: "Atas nama '" . auth()->user()->name . "' berhasil melakukan absensi pulang.");
    }

    public function render()
    {
        return view('livewire.presence-form');
    }
}
