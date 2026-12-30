@extends('layouts.base')

@section('base')
<div class="container py-4">
    @if (session('status'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h4 class="mb-0 pt-1">CETAK LAPORAN ABSEN</h4>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <label for="tglawal" class="form-label">Tanggal Awal</label>
                <input required class="form-control" type="date" name="tglawal" id="tglawal" />
            </div>

            <div class="mb-3">
                <label for="tglakhir" class="form-label">Tanggal Akhir</label>
                <input required class="form-control" type="date" name="tglakhir" id="tglakhir" />
            </div>

            <a href="#" id="cetak-laporan-btn" target="_blank" class="btn btn-primary w-100">
                Cetak Laporan Pertanggal
            </a>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    document.getElementById('cetak-laporan-btn').addEventListener('click', function (e) {
        const tglawal = document.getElementById('tglawal').value;
        const tglakhir = document.getElementById('tglakhir').value;

        if (!tglawal || !tglakhir) {
            e.preventDefault();
            alert('Pilih tanggal awal dan tanggal akhir terlebih dahulu.');
            return;
        }

        if (tglakhir < tglawal) {
            e.preventDefault();
            alert('Tanggal akhir harus sama atau setelah tanggal awal.');
            return;
        }

        this.href = '/laporanabsen/laporan/cetak/' + encodeURIComponent(tglawal) + '/' + encodeURIComponent(tglakhir);
    });
</script>
@endpush
