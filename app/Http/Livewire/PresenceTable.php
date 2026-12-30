<?php

namespace App\Http\Livewire;

use App\Models\Presence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\Traits\WithExport;
use PowerComponents\LivewirePowerGrid\{Column, PowerGridComponent, PowerGridFields};

final class PresenceTable extends PowerGridComponent
{
    use WithExport;

    public string $tableName = 'presence-table';
    public string $primaryKey = 'presences.id';
    public ?string $primaryKeyAlias = 'id';
    public $attendanceId;
    public string $sortField = 'presences.user_id';
    public string $sortDirection = 'asc';
    protected int $index = 0;

    public function setUp(): array
    {
        $this->showCheckBox('id');

        return [
            PowerGrid::exportable('export')
                ->striped()
                ->type(Exportable::TYPE_XLS, Exportable::TYPE_CSV)
                ->stripTags(true),
            PowerGrid::header()->showSearchInput()->showToggleColumns(),
            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),
        ];
    }

    /**
     * @return Builder<\App\Models\Presence>
     */
    public function datasource(): Builder
    {
        return Presence::query()
            ->where('presences.attendance_id', $this->attendanceId)
            ->join('users', 'presences.user_id', '=', 'users.id')
            ->select('presences.*', 'users.name as user_name');
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function relationSearch(): array
    {
        return [];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('no', fn () => (string) ++$this->index)
            ->add('user_name', fn (Presence $model) => (string) ($model->user_name ?? '-'))
            ->add('presence_date', fn (Presence $model) => (string) ($model->presence_date ?? '-'))
            ->add('presence_enter_time', fn (Presence $model) => (string) ($model->presence_enter_time ?? '-'))
            ->add('presence_out_time', fn (Presence $model) => $model->presence_out_time ?? '<span class="badge text-bg-danger">Belum Absensi Pulang</span>')
            ->add('lokasi_masuk', fn (Presence $model) => (string) ($model->lokasi_masuk ?? '-'))
            ->add('lokasi_pulang', fn (Presence $model) => (string) ($model->lokasi_pulang ?? '-'))
            ->add('catatan_masuk', fn (Presence $model) => (string) ($model->catatan_masuk ?? '-'))
            ->add('catatan_pulang', fn (Presence $model) => (string) ($model->catatan_pulang ?? '-'))
            ->add('is_permission', fn (Presence $model) => $model->is_permission
                ? '<span class="badge text-bg-warning">Izin</span>'
                : '<span class="badge text-bg-success">Hadir</span>')
            ->add('created_at')
            ->add('created_at_formatted', fn (Presence $model) => $model->created_at ? Carbon::parse($model->created_at)->format('d/m/Y H:i:s') : '-');
    }

    /**
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('No.', 'no'),

            Column::make('Nama', 'user_name', 'users.name')
                ->searchable()
                ->sortable(),

            Column::make('Tanggal Hadir', 'presence_date', 'presences.presence_date')
                ->searchable()
                ->sortable(),

            Column::make('Jam Absen Masuk', 'presence_enter_time', 'presences.presence_enter_time')
                ->searchable()
                ->sortable(),

            Column::make('Jam Absen Pulang', 'presence_out_time', 'presences.presence_out_time')
                ->searchable()
                ->sortable(),

            Column::make('Lok. Masuk', 'lokasi_masuk', 'presences.lokasi_masuk'),

            Column::make('Lok. Pulang', 'lokasi_pulang', 'presences.lokasi_pulang'),

            Column::make('Ctt Masuk', 'catatan_masuk', 'presences.catatan_masuk'),

            Column::make('Ctt Pulang', 'catatan_pulang', 'presences.catatan_pulang'),

            Column::make('Status', 'is_permission', 'presences.is_permission')
                ->sortable(),

            Column::make('Created at', 'created_at', 'presences.created_at')
                ->hidden(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::inputText('user_name', 'users.name'),
            Filter::datepicker('presence_date', 'presences.presence_date'),
            Filter::inputText('presence_enter_time', 'presences.presence_enter_time'),
            Filter::inputText('presence_out_time', 'presences.presence_out_time'),
        ];
    }
}
