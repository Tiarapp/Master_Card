@extends('admin.templates.partials.default')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Input Hasil Produksi - {{ optional($detail->opi)->NoOPI }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('admin.corrplan.index') }}">Plan Corrugating</a></li>
                        <li class="breadcrumb-item active">Input Hasil</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header bg-light">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-0"><strong>{{ $detail->corrMaster->kode_corr }}</strong></h5>
                            <small class="text-muted">OPI: {{ optional($detail->opi)->NoOPI }} | Order: {{ $detail->order_qty }}</small>
                        </div>
                        <div class="col-md-6 text-right">
                            <span class="badge badge-primary">{{ $detail->corrMaster->tanggal_produksi->format('d/m/Y') }}</span>
                            <span class="badge badge-info">Shift {{ $detail->corrMaster->shift }}</span>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <form id="resultsForm">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="paletTable">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 80px">No. Palet</th>
                                        <th style="width: 100px">Tonase (Kg)</th>
                                        <th style="width: 100px">Tinggi (cm)</th>
                                        <th style="width: 120px">PCS/20cm</th>
                                        <th style="width: 100px">Lembar</th>
                                        <th style="width: 120px">Status</th>
                                        <th>Keterangan</th>
                                        <th style="width: 80px">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="paletBody">
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            <button type="button" class="btn btn-secondary" id="btnAddPalet">
                                <i class="fas fa-plus"></i> Tambah Palet
                            </button>
                            <button type="submit" class="btn btn-success" id="btnSave">
                                <i class="fas fa-save"></i> Simpan Hasil
                            </button>
                            <a href="{{ route('admin.corrplan.index') }}" class="btn btn-light">Kembali</a>
                        </div>
                    </form>

                    <div id="savedMessage" class="alert alert-success mt-3" style="display: none;">
                        <i class="fas fa-check-circle"></i> Hasil produksi palet berhasil disimpan
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('javascripts')
<script type="text/javascript">
$(function () {
    const detailId = {{ $detail->id }};
    const csrf = $('meta[name="csrf-token"]').attr('content');
    let paletCount = 0;
    const kgTotal = {{ $detail->kg_total }};
    const orderQty = {{ $detail->order_qty }};
    const beratSheet = kgTotal / orderQty;

    function renderPalets() {
        const $body = $('#paletBody');
        const palets = getFormData();

        // Jika kosong dan belum ada existing data, tampilkan pesan
        if (palets.length === 0 && $body.find('tr').length === 0) {
            $body.append('<tr><td colspan="8" class="text-center text-muted">Belum ada palet. Klik "Tambah Palet" untuk menambahkan.</td></tr>');
            return;
        }

        // Jika sudah ada data, jangan render ulang - hanya binding event handler
        if ($body.find('tr').length > 0) {
            bindRemoveButtons();
            bindCalculateFormulas();
            return;
        }

        palets.forEach((palet, i) => {
            const html = `
                <tr data-index="${i}">
                    <td><input type="number" class="form-control form-control-sm" name="palets[${i}][nomor]" value="${palet.nomor}" min="1" required></td>
                    <td><input type="number" class="form-control form-control-sm input-tonase" name="palets[${i}][tonase]" value="${palet.tonase || ''}" min="0" readonly style="background-color: #f0f0f0;" step="0.01"></td>
                    <td><input type="number" class="form-control form-control-sm input-tinggi" name="palets[${i}][tinggi]" value="${palet.tinggi || ''}"></td>
                    <td><input type="number" class="form-control form-control-sm input-pcs-20cm" name="palets[${i}][pcs_20cm]" value="${palet.pcs_20cm || ''}" min="0" step="0.01"></td>
                    <td><input type="number" class="form-control form-control-sm input-lembar" name="palets[${i}][lembar]" value="${palet.lembar || ''}" readonly style="background-color: #f0f0f0;" step="0.01"></td>
                    <td>
                        <select class="form-control form-control-sm" name="palets[${i}][status]">
                            <option value="Proses" ${palet.status === 'Proses' ? 'selected' : ''}>Proses</option>
                            <option value="Selesai" ${palet.status === 'Selesai' ? 'selected' : ''}>Selesai</option>
                        </select>
                    </td>
                    <td><input type="text" class="form-control form-control-sm" name="palets[${i}][keterangan]" value="${palet.keterangan || ''}" maxlength="500"></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-danger btn-remove-palet" data-index="${i}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            $body.append(html);
        });

        bindRemoveButtons();
        bindCalculateFormulas();
    }

    function getFormData() {
        const palets = [];
        const formData = new FormData(document.getElementById('resultsForm'));
        const entries = formData.entries();

        const indexed = {};
        for (const [key, value] of entries) {
            const match = key.match(/palets\[(\d+)\]\[(\w+)\]/);
            if (match) {
                const idx = parseInt(match[1]);
                const field = match[2];
                if (!indexed[idx]) indexed[idx] = {};
                indexed[idx][field] = value;
            }
        }

        Object.keys(indexed).sort((a, b) => parseInt(a) - parseInt(b)).forEach(idx => {
            palets.push(indexed[idx]);
        });

        return palets;
    }

    function bindCalculateFormulas() {
        // Remove previous handlers
        $(document).off('input.calculate');
        
        // Bind with event namespace
        $(document).on('input.calculate', '.input-tinggi, .input-pcs-20cm', function () {
            const $row = $(this).closest('tr');
            const tinggi = parseFloat($row.find('.input-tinggi').val()) || 0;
            const pcs20cm = parseFloat($row.find('.input-pcs-20cm').val()) || 0;

            if (tinggi > 0 && pcs20cm > 0) {
                const lembar = (tinggi / 20) * pcs20cm;
                const tonase = lembar * beratSheet;

                $row.find('.input-lembar').val(lembar.toFixed(2));
                $row.find('.input-tonase').val(tonase.toFixed(2));
                console.log('Calculate: tinggi=' + tinggi + ', pcs=' + pcs20cm + ', lembar=' + lembar + ', tonase=' + tonase);
            }
        });
    }

    function bindRemoveButtons() {
        $('.btn-remove-palet').off('click').on('click', function () {
            const index = $(this).data('index');
            $(this).closest('tr').remove();
            renderPalets();
        });
    }

    $('#btnAddPalet').on('click', function () {
        paletCount++;
        const $body = $('#paletBody');
        
        // Hapus pesan "belum ada palet" jika ada
        const emptyRow = $body.find('tr td[colspan="8"]');
        if (emptyRow.length) {
            $body.empty();
        }
        
        const index = $body.find('tr').length;
        const html = `
            <tr data-index="${index}">
                <td><input type="number" class="form-control form-control-sm" name="palets[${index}][nomor]" value="${paletCount}" min="1" required></td>
                <td><input type="number" class="form-control form-control-sm input-tonase" name="palets[${index}][tonase]" value="" min="0" readonly style="background-color: #f0f0f0;" step="0.01"></td>
                <td><input type="number" class="form-control form-control-sm input-tinggi" name="palets[${index}][tinggi]" value="" placeholder="cm"></td>
                <td><input type="number" class="form-control form-control-sm input-pcs-20cm" name="palets[${index}][pcs_20cm]" value="" min="0" step="0.01" placeholder="pcs"></td>
                <td><input type="number" class="form-control form-control-sm input-lembar" name="palets[${index}][lembar]" value="" readonly style="background-color: #f0f0f0;" step="0.01"></td>
                <td>
                    <select class="form-control form-control-sm" name="palets[${index}][status]">
                        <option value="Proses" selected>Proses</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </td>
                <td><input type="text" class="form-control form-control-sm" name="palets[${index}][keterangan]" value="" maxlength="500"></td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger btn-remove-palet" data-index="${index}">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $body.append(html);
        bindRemoveButtons();
        bindCalculateFormulas();
    });

    $('#resultsForm').on('submit', function (e) {
        e.preventDefault();

        const palets = getFormData();
        if (!palets.length) {
            alert('Tambahkan minimal 1 palet');
            return;
        }

        const $btn = $('#btnSave').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: '{{ url("/admin/plan/corr") }}/' + detailId + '/hasil-palet',
            type: 'POST',
            contentType: 'application/json',
            headers: { 'X-CSRF-TOKEN': csrf },
            data: JSON.stringify({ palets: palets }),
        }).done(function (res) {
            if (res.success) {
                $('#savedMessage').show();
                setTimeout(() => {
                    window.location.href = '{{ route("admin.corrplan.index") }}';
                }, 1500);
            } else {
                alert('Error: ' + res.message);
            }
        }).fail(function (xhr) {
            const json = xhr.responseJSON || {};
            const errors = json.errors ? Object.values(json.errors).flat().join(' ') : null;
            alert(errors || json.message || 'Terjadi kesalahan saat menyimpan');
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Hasil');
        });
    });

    // Load existing hasil
    const existingPalets = {!! json_encode($detail->hasilPalet->map(function($p) {
        return [
            'nomor' => $p->nomor_palet,
            'tonase' => $p->tonase,
            'tinggi' => $p->tinggi,
            'pcs_20cm' => $p->pcs_20cm,
            'lembar' => $p->lembar,
            'status' => $p->status,
            'keterangan' => $p->keterangan,
        ];
    })->values()) !!};

    if (existingPalets.length > 0) {
        existingPalets.forEach((palet, i) => {
            const html = `
                <tr data-index="${i}">
                    <td><input type="number" class="form-control form-control-sm" name="palets[${i}][nomor]" value="${palet.nomor}" min="1" required></td>
                    <td><input type="number" class="form-control form-control-sm input-tonase" name="palets[${i}][tonase]" value="${palet.tonase || ''}" min="0" readonly style="background-color: #f0f0f0;" step="0.01"></td>
                    <td><input type="number" class="form-control form-control-sm input-tinggi" name="palets[${i}][tinggi]" value="${palet.tinggi || ''}"></td>
                    <td><input type="number" class="form-control form-control-sm input-pcs-20cm" name="palets[${i}][pcs_20cm]" value="${palet.pcs_20cm || ''}" min="0" step="0.01"></td>
                    <td><input type="number" class="form-control form-control-sm input-lembar" name="palets[${i}][lembar]" value="${palet.lembar || ''}" readonly style="background-color: #f0f0f0;" step="0.01"></td>
                    <td>
                        <select class="form-control form-control-sm" name="palets[${i}][status]">
                            <option value="Proses" ${palet.status === 'Proses' ? 'selected' : ''}>Proses</option>
                            <option value="Selesai" ${palet.status === 'Selesai' ? 'selected' : ''}>Selesai</option>
                        </select>
                    </td>
                    <td><input type="text" class="form-control form-control-sm" name="palets[${i}][keterangan]" value="${palet.keterangan || ''}" maxlength="500"></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-danger btn-remove-palet" data-index="${i}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            $('#paletBody').append(html);
            paletCount = Math.max(paletCount, palet.nomor);
        });
        bindRemoveButtons();
        bindCalculateFormulas();
    } else {
        // Tampilkan pesan jika tidak ada data
        $('#paletBody').append('<tr><td colspan="8" class="text-center text-muted">Belum ada palet. Klik "Tambah Palet" untuk menambahkan.</td></tr>');
    }
});
</script>
@endsection
