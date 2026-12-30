@extends('layouts.app')

@section('buttons')
<div class="btn-toolbar mb-2 mb-md-0">
    <div>
        <a href="{{ route('employees.create') }}" class="btn btn-sm btn-primary">
            <span data-feather="plus-circle" class="align-text-bottom me-1"></span>
            Tambah Data Karyawaan
        </a>
    </div>
</div>
@endsection

@section('content')
@include('partials.alerts')
<livewire:employee-table />
@endsection