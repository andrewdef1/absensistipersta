<?php

namespace App\Http\Livewire;

use App\Models\Holiday;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\Traits\WithExport;
use PowerComponents\LivewirePowerGrid\{Button, Column, PowerGridComponent, PowerGridFields};

final class HolidayTable extends PowerGridComponent
{
    use WithExport;

    public string $tableName = 'holiday-table';
    public string $primaryKey = 'id';
    public string $sortField = 'holidays.holiday_date';
    public string $sortDirection = 'desc';
    protected int $index = 0;

    public function header(): array
    {
        return [
            Button::add('bulk-checked')
                ->slot(__('Hapus'))
                ->class('btn btn-danger border-0')
                ->dispatch('bulkCheckedDelete', []),
            Button::add('bulk-edit-checked')
                ->slot(__('Edit'))
                ->class('btn btn-success border-0')
                ->dispatch('bulkCheckedEdit', []),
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
            Holiday::whereIn('id', $ids)->delete();
            $this->dispatch('showToast', success: true, message: 'Data hari libur berhasil dihapus.');
        } catch (QueryException) {
            $this->dispatch('showToast', success: false, message: 'Data gagal dihapus, kemungkinan ada data lain yang menggunakan data tersebut.');
        }
    }

    #[On('bulkCheckedEdit')]
    public function bulkCheckedEdit(): void
    {
        if (!auth()->check()) {
            return;
        }

        $ids = $this->checkedValues();

        if (!$ids) {
            $this->dispatch('showToast', success: false, message: 'Pilih data yang ingin diedit terlebih dahulu.');
            return;
        }

        $this->dispatch('redirect', url: route('holidays.edit', ['ids' => join(',', $ids)]));
    }

    public function setUp(): array
    {
        $this->showCheckBox('id');

        return [
            PowerGrid::exportable('export')
                ->striped()
                ->type(Exportable::TYPE_XLS, Exportable::TYPE_CSV)
                ->stripTags(true),
            PowerGrid::header()->showSearchInput(),
            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),
        ];
    }

    /**
     * @return Builder<\App\Models\Holiday>
     */
    public function datasource(): Builder
    {
        return Holiday::query()->latest();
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
            ->add('holiday_date')
            ->add('holiday_date_formatted', fn (Holiday $model) => Carbon::parse($model->holiday_date)->format('d/m/Y'))
            ->add('created_at')
            ->add('created_at_formatted', fn (Holiday $model) => $model->created_at ? Carbon::parse($model->created_at)->format('d/m/Y H:i:s') : '-');
    }

    /**
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('No.', 'no'),

            Column::make('Nama Hari Libur', 'title')
                ->searchable()
                ->sortable(),

            Column::make('Keterangan', 'description')
                ->searchable()
                ->sortable(),

            Column::make('Tanggal Libur', 'holiday_date')
                ->hidden(),

            Column::make('Tanggal Libur', 'holiday_date_formatted', 'holiday_date')
                ->searchable(),

            Column::make('Created at', 'created_at')
                ->hidden(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::inputText('title', 'title'),
            Filter::inputText('description', 'description'),
            Filter::datepicker('holiday_date_formatted', 'holiday_date'),
        ];
    }
}
