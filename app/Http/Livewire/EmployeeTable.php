<?php

namespace App\Http\Livewire;

use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\Traits\WithExport;
use PowerComponents\LivewirePowerGrid\{Button, Column, PowerGridComponent, PowerGridFields};

final class EmployeeTable extends PowerGridComponent
{
    use WithExport;

    public string $tableName = 'employee-table';
    public string $primaryKey = 'users.id';
    public ?string $primaryKeyAlias = 'id';
    public string $sortField = 'users.id';
    public string $sortDirection = 'asc';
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

        if (in_array(auth()->user()->id, $ids)) {
            $this->dispatch('showToast', success: false, message: 'Anda tidak diizinkan untuk menghapus data yang sedang anda gunakan untuk login.');
            return;
        }

        try {
            User::whereIn('id', $ids)->delete();
            $this->dispatch('showToast', success: true, message: 'Data karyawaan berhasil dihapus.');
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

        $this->dispatch('redirect', url: route('employees.edit', ['ids' => join(',', $ids)]));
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
     * @return Builder<\App\Models\User>
     */
    public function datasource(): Builder
    {
        return User::query()
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->join('positions', 'users.position_id', '=', 'positions.id')
            ->select('users.*', 'roles.name as role', 'positions.name as position');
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
            ->add('name')
            ->add('email')
            ->add('phone', fn (User $model) => (string) ($model->phone ?? '-'))
            ->add('role', fn (User $model) => ucfirst((string) $model->role))
            ->add('position', fn (User $model) => ucfirst((string) $model->position))
            ->add('created_at')
            ->add('created_at_formatted', fn (User $model) => $model->created_at ? Carbon::parse($model->created_at)->format('d/m/Y H:i:s') : '-');
    }

    /**
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('No.', 'no'),

            Column::make('Name', 'name', 'users.name')
                ->searchable()
                ->sortable(),

            Column::make('Email', 'email', 'users.email')
                ->searchable()
                ->sortable(),

            Column::make('No. Telp', 'phone', 'users.phone')
                ->searchable()
                ->sortable(),

            Column::make('Jabatan', 'position', 'positions.name')
                ->searchable()
                ->sortable(),

            Column::make('Role', 'role', 'roles.name')
                ->searchable()
                ->sortable(),

            Column::make('Created at', 'created_at', 'users.created_at')
                ->hidden(),

            Column::make('Created at', 'created_at_formatted', 'users.created_at')
                ->searchable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::inputText('name', 'users.name'),
            Filter::inputText('email', 'users.email'),
            Filter::inputText('phone', 'users.phone'),
            Filter::multiSelect('position', 'users.position_id')
                ->dataSource(Position::all())
                ->optionLabel('name')
                ->optionValue('id'),
            Filter::multiSelect('role', 'users.role_id')
                ->dataSource(Role::all())
                ->optionLabel('name')
                ->optionValue('id'),
            Filter::datepicker('created_at_formatted', 'users.created_at'),
        ];
    }
}
