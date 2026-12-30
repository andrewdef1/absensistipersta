<?php

namespace App\Models;

use Carbon\Carbon;
use DateTime;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\URL;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Traits\Uuids;

class Attendance extends Model
{
    use HasFactory, Uuids;

    protected $fillable = [
        'title',
        'description',
        'start_time',
        'batas_start_time',
        'end_time',
        'batas_end_time',
        'tanggal_awal',
        'tanggal_akhir',
        'catatan_masuk',
        'catatan_pulang',
         'code'
    ];

    protected $appends = ['data'];

    protected function data(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                $now = now();
                $nowDate = $now->toDateString();
                $startTime = Carbon::parse($this->start_time);
                $batasStartTime = Carbon::parse($this->batas_start_time);

                $endTime = Carbon::parse($this->end_time);
                $batasEndTime = Carbon::parse($this->batas_end_time);

                $inDateRange = (!$this->tanggal_awal || Carbon::parse($this->tanggal_awal)->toDateString() <= $nowDate)
                    && (!$this->tanggal_akhir || Carbon::parse($this->tanggal_akhir)->toDateString() >= $nowDate);

                static $holidayCache = [];
                $isHolidayToday = app()->runningUnitTests()
                    ? Holiday::query()->where('holiday_date', $nowDate)->exists()
                    : ($holidayCache[$nowDate] ??= Holiday::query()->where('holiday_date', $nowDate)->exists());

                return (object) [
                    "start_time" => $this->start_time,
                    "batas_start_time" => $this->batas_start_time,
                    "end_time" => $this->end_time,
                    "batas_end_time" => $this->batas_end_time,
                    "tanggal_awal" => $this->tanggal_awal,
                    "tanggal_akhir" => $this->tanggal_akhir,
                    "now" => $now->format("H:i:s"),
                    "now_tgl" => $now->format("d-m-Y"),
                    "is_start" => $startTime <= $now && $batasStartTime >= $now,
                    "is_end" => $endTime <= $now && $batasEndTime >= $now,
                    "in_date_range" => $inDateRange,
                    'is_using_qrcode' => (bool) $this->code,
                    'is_holiday_today' => $isHolidayToday,
                ];
            },
        );
    }

    public function scopeForCurrentUser($query, $userPositionId)
    {
        $query->whereHas('positions', function ($query) use ($userPositionId) {
            $query->where('position_id', $userPositionId);
        });
    }

    public function positions()
    {
    return $this->belongsToMany(Position::class)
    ->using(new class () extends Pivot {
        use Uuids;
    });
}

    public function presences()
    {
        return $this->hasMany(Presence::class);
    }
}