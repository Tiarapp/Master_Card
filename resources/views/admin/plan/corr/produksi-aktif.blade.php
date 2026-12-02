@extends('admin.templates.partials.default')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Produksi Corrugating Aktif</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('admin.corrplan.index') }}">Plan Corrugating</a></li>
                        <li class="breadcrumb-item active">Produksi Aktif</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Pilih Tanggal dan Shift</h3>
                </div>
                <div class="card-body">
                    <div class="form-row mb-3">
                        <div class="form-group col-md-4">
                            <label for="filterTanggal">Tanggal</label>
                            <input type="date" id="filterTanggal" class="form-control" value="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="filterShift">Shift</label>
                            <select id="filterShift" class="form-control">
                                <option value="A" selected>A</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label>&nbsp;</label>
                            <button type="button" class="btn btn-primary btn-block" id="btnCari">
                                <i class="fas fa-search"></i> Cari
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card" id="produksiCard" style="display: none;">
                <div class="card-header">
                    <h3 class="card-title" id="produksiTitle"></h3>
                </div>
                <div class="card-body">
                    <div id="produksiError" class="alert alert-info" style="display: none;">
                        Tidak ada rencana produksi pada tanggal dan shift yang dipilih.
                    </div>
                    <div id="produksiList"></div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('javascripts')
<script type="text/javascript">
$(function () {
    function cariProduksi() {
        const tanggal = $('#filterTanggal').val();
        const shift = $('#filterShift').val();

        $.ajax({
            url: '{{ route("admin.corrplan.api.produksi-aktif") }}',
            type: 'GET',
            data: { tanggal, shift },
        }).done(function (res) {
            if (!res.data || res.data.length === 0) {
                $('#produksiCard').show();
                $('#produksiTitle').text('Tidak Ada Data');
                $('#produksiError').show();
                $('#produksiList').empty();
                return;
            }

            $('#produksiCard').show();
            $('#produksiError').hide();
            $('#produksiTitle').text('Produksi Aktif - ' + tanggal + ' Shift ' + shift);

            const $list = $('#produksiList').empty();
            res.data.forEach(master => {
                const detailsHtml = master.details.map(d => {
                    const waktuMulai = d.waktu_mulai ? d.waktu_mulai : '-';
                    const btnStart = d.detail_status === 'Pending' 
                        ? `<button type="button" class="btn btn-sm btn-warning btn-start-opi" data-detail-id="${d.id}"><i class="fas fa-play"></i> Start OPI</button> `
                        : '';
                    const btnInputHasil = d.detail_status !== 'Pending'
                        ? `<button type="button" class="btn btn-sm btn-primary btn-input-hasil" data-detail-id="${d.id}"><i class="fas fa-edit"></i> Input Hasil</button>`
                        : '';
                    
                    return `
                        <tr>
                            <td>${d.opi_no}</td>
                            <td>${d.order}</td>
                            <td><span class="badge badge-${d.status === 'Selesai' ? 'success' : d.status === 'Proses' ? 'info' : 'secondary'}">${d.status}</span></td>
                            <td>${d.paletCount} palet</td>
                            <td>${waktuMulai}</td>
                            <td>
                                ${btnStart}
                                ${btnInputHasil}
                            </td>
                        </tr>
                    `;
                }).join('');

                const masterCard = `
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">
                                <strong>${master.kode_corr}</strong> 
                                <span class="text-muted">(Revisi ${master.revisi})</span>
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-sm table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>No. OPI</th>
                                        <th>Order Qty</th>
                                        <th>Status</th>
                                        <th>Palet</th>
                                        <th>Waktu Mulai</th>
                                        <th style="width: 200px">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${detailsHtml}
                                </tbody>
                            </table>
                        </div>
                    </div>
                `;
                $list.append(masterCard);
            });

            bindInputHasil();
            bindStartOpi();
        }).fail(function (xhr) {
            alert('Error: ' + ((xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan'));
        });
    }

    function bindInputHasil() {
        $('.btn-input-hasil').off('click').on('click', function () {
            const detailId = $(this).data('detail-id');
            window.location.href = '{{ url("/admin/plan/corr") }}/' + detailId + '/hasil-form';
        });
    }

    function bindStartOpi() {
        $('.btn-start-opi').off('click').on('click', function () {
            const $btn = $(this);
            const detailId = $btn.data('detail-id');
            const csrf = $('meta[name="csrf-token"]').attr('content');

            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Memulai...');

            $.ajax({
                url: '{{ url("/admin/plan/corr") }}/' + detailId + '/start-opi',
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf },
            }).done(function (res) {
                if (res.success) {
                    alert('OPI berhasil dimulai');
                    cariProduksi();
                } else {
                    alert('Error: ' + res.message);
                    $btn.prop('disabled', false).html('<i class="fas fa-play"></i> Start OPI');
                }
            }).fail(function (xhr) {
                const json = xhr.responseJSON || {};
                alert(json.message || 'Terjadi kesalahan');
                $btn.prop('disabled', false).html('<i class="fas fa-play"></i> Start OPI');
            });
        });
    }

    $('#btnCari').on('click', cariProduksi);
    $('#filterTanggal, #filterShift').on('change', cariProduksi);

    cariProduksi();
});
</script>
@endsection
