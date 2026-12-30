<?php

namespace App\Http\Livewire;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\Traits\WithExport;
use PowerComponents\LivewirePowerGrid\{Button, Column, PowerGridComponent, PowerGridFields};

final class AttendanceTable extends PowerGridComponent
{
    use WithExport;

    public string $tableName = 'attendance-table';
    public string $primaryKey = 'id';
    public string $sortField = 'attendances.tanggal_awal';
    public string $sortDirection = 'desc';
    protected int $index = 0;

    public function header(): array
    {
        return [
            Button::add('bulk-checked')
                ->slot(__('Hapus'))
                ->class('btn btn-danger border-0')
                ->dispatch('bulkCheckedDelete', []),
        ];
    }

    #[On('bulkCheckedDelete')]
    public function bulkCheckedDelete(): void
    {
        if (!auth()->check()) {
            return;
        }

        $ids = $this->checkedValues();

        if (!$ids) {
            $this->dispatch('showToast', success: false, message: 'Pilih data yang ingin dihapus terlebih dahulu.');
            return;
        }

        try {
            Attendance::whereIn('id', $ids)->delete();
            $this->dispatch('showToast', success: true, message: 'Data absensi berhasil dihapus.');
        } catch (QueryException) {
            $this->dispatch('showToast', success: false, message: 'Data gagal dihapus, kemungkinan ada data lain yang menggunakan data tersebut.');
        }
    }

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
     * @return Builder<\App\Models\Attendance>
     */
    public function datasource(): Builder
    {
        return Attendance::query();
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
            ->add('title')
            ->add('description')
            ->add('start_time', fn (Attendance $model) => substr($model->start_time, 0, -3) . '-' . substr($model->batas_start_time, 0, -3))
            ->add('end_time', fn (Attendance $model) => substr($model->end_time, 0, -3) . '-' . substr($model->batas_end_time, 0, -3))
            ->add('tanggal_awal', fn (Attendance $model) => $model->tanggal_awal ? Carbon::parse($model->tanggal_awal)->format('d-m-Y') : '-')
            ->add('tanggal_akhir', fn (Attendance $model) => $model->tanggal_akhir ? Carbon::parse($model->tanggal_akhir)->format('d-m-Y') : '-')
            ->add('created_at')
            ->add('created_at_formatted', fn (Attendance $model) => $model->created_at ? Carbon::parse($model->created_at)->format('d/m/Y H:i:s') : '-');
    }

    /**
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('No.', 'no'),

            Column::make('Nama', 'title')
                ->searchable()
                ->sortable(),

            Column::make('Waktu Absen Masuk', 'start_time', 'start_time')
                ->searchable()
                ->sortable(),

            Column::make('Waktu Absen Keluar', 'end_time', 'end_time')
                ->searchable()
                ->sortable(),

            Column::make('Tanggal Mulai', 'tanggal_awal', 'tanggal_awal')
                ->sortable(),

            Column::make('Tanggal Berakhir', 'tanggal_akhir', 'tanggal_akhir')
                ->sortable(),

            Column::make('Created at', 'created_at')
                ->hidden(),

            Column::action('Aksi'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::inputText('title', 'title'),
            Filter::inputText('start_time', 'start_time'),
            Filter::inputText('end_time', 'end_time'),
            Filter::datepicker('tanggal_awal', 'tanggal_awal'),
            Filter::datepicker('tanggal_akhir', 'tanggal_akhir'),
        ];
    }

    /**
     * @return array<int, Button>
     */
    public function actions(Attendance $row): array
    {
        return [
            Button::add('edit')
                ->slot('Edit')
                ->class('badge text-bg-success border-0 text-decoration-none')
                ->route('attendances.edit', ['id' => $row->id]),
        ];
    }
}
