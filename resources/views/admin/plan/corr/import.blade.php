@extends('admin.templates.partials.default')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Import Plan Corrugating dari PDF</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('admin.corrplan.index') }}">Plan Corrugating</a></li>
                        <li class="breadcrumb-item active">Import PDF</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header"><h3 class="card-title">1. Pilih file PDF (form FR-PPIC-04)</h3></div>
                <div class="card-body">
                    <form id="importUploadForm" class="form-inline">
                        <input type="file" id="importFile" accept="application/pdf" class="form-control-file mr-3" required>
                        <button type="submit" class="btn btn-primary" id="btnPreview">
                            <i class="fas fa-search"></i> Baca PDF
                        </button>
                    </form>
                    <div id="importError" class="alert alert-danger mt-3" style="display:none"></div>
                </div>
            </div>

            <div class="card" id="importPreviewCard" style="display:none">
                <div class="card-header"><h3 class="card-title">2. Periksa data lalu simpan</h3></div>
                <div class="card-body">
                    <div class="form-group" id="importModeGroup" style="display:none">
                        <label for="importMode">Tujuan Import</label>
                        <select id="importMode" class="form-control"></select>
                        <small class="text-muted">Pada mode revisi, hanya baris baru/berubah yang disimpan. Baris yang sudah dibooking roll (sudah berjalan) tidak diubah.</small>
                    </div>

                    <div class="form-row mb-3" id="importNewFields">
                        <div class="form-group col-md-3">
                            <label for="importTgl">Tanggal Produksi</label>
                            <input type="date" id="importTgl" class="form-control">
                        </div>
                        <div class="form-group col-md-2">
                            <label for="importShift">Shift</label>
                            <select id="importShift" class="form-control">
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                            </select>
                            <small class="text-muted" id="importShiftHint"></small>
                        </div>
                        <div class="form-group col-md-7">
                            <label for="importNotes">Catatan</label>
                            <input type="text" id="importNotes" class="form-control" maxlength="500">
                        </div>
                    </div>

                    <p id="importSummary" class="text-muted"></p>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover" style="font-size:12px">
                            <thead class="thead-light">
                                <tr>
                                    <th><input type="checkbox" id="importCheckAll"></th>
                                    <th>No</th>
                                    <th>No. OPI</th>
                                    <th>No. MC</th>
                                    <th>Customer / Barang</th>
                                    <th>Order</th>
                                    <th>Plan (+)</th>
                                    <th>Out Corr</th>
                                    <th>Lebar Roll</th>
                                    <th>Kertas (L1 / BF / LT / CF / L2)</th>
                                    <th>Keterangan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="importRows"></tbody>
                        </table>
                    </div>

                    <div id="importMissing" class="mb-3" style="display:none">
                        <h6>Ada di plan tapi tidak ada di PDF revisi</h6>
                        <small class="text-muted">Tidak dihapus kecuali dicentang. Baris yang sudah dibooking tidak bisa dihapus.</small>
                        <ul class="list-unstyled mt-2" id="importMissingList"></ul>
                    </div>

                    <button type="button" class="btn btn-success" id="btnImportSave">
                        <i class="fas fa-save"></i> Simpan Planning
                    </button>
                    <a href="{{ route('admin.corrplan.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('javascripts')
<script type="text/javascript">
$(function () {
    const csrf = $('meta[name="csrf-token"]').attr('content');
    const layerKeys = ['atas', 'flute1', 'tengah', 'flute2', 'bawah'];
    let parsed = null;

    const fmt = n => Number(n || 0).toLocaleString('id-ID');
    const showError = msg => $('#importError').text(msg).show();

    function layerText(layers) {
        return layerKeys.map(k => layers[k].jenis ? layers[k].jenis + ' ' + layers[k].gram : '-').join(' / ');
    }

    function cell(text) {
        return $('<td>').text(text);
    }

    function currentPlan() {
        const id = $('#importMode').val();
        return id ? parsed.plans.find(p => String(p.id) === id) : null;
    }

    // Menentukan tampilan baris sesuai mode (plan baru atau revisi plan tertentu)
    function rowView(row) {
        const plan = currentPlan();
        const match = plan && row.matches ? row.matches[plan.id] : null;
        if (!match || row.status === 'error') {
            return { status: row.status, text: row.status_text, checked: row.status === 'ok', disabled: row.status === 'error' };
        }
        const diff = (match.changes || []).map(c => c.field + ': ' + (c.old === null || c.old === '' ? '-' : c.old) + ' → ' + (c.new === '' ? '-' : c.new)).join('; ');
        switch (match.state) {
            case 'changed': return { status: 'warning', text: 'Berubah — ' + diff, checked: true, disabled: false };
            case 'locked': return { status: 'locked', text: 'Terkunci (roll sudah dibooking), tidak diubah' + (diff ? ' — PDF: ' + diff : ''), checked: false, disabled: true };
            case 'same': return { status: 'same', text: 'Tidak berubah', checked: false, disabled: true };
            default: return { status: row.status, text: row.status === 'ok' ? 'Baru, akan ditambahkan' : row.status_text, checked: row.status === 'ok', disabled: false };
        }
    }

    function renderMissing() {
        const plan = currentPlan();
        const $list = $('#importMissingList').empty();
        const missing = plan ? plan.missing : [];
        missing.forEach(m => {
            $list.append($('<li>').append(
                $('<label>').append(
                    $('<input type="checkbox" class="import-remove">').attr('data-detail', m.detail_id).prop('disabled', m.locked),
                    document.createTextNode(' ' + (m.opi_no || ('detail #' + m.detail_id)) + ' (order ' + fmt(m.order_qty) + ')' + (m.locked ? ' — terkunci' : ''))
                )
            ));
        });
        $('#importMissing').toggle(missing.length > 0);
    }

    function renderRows() {
        const $body = $('#importRows').empty();
        const revising = !!currentPlan();
        $('#importNewFields').toggle(!revising);
        $('#btnImportSave').html(revising ? '<i class="fas fa-save"></i> Simpan Revisi' : '<i class="fas fa-save"></i> Simpan Planning');
        renderMissing();
        parsed.rows.forEach((row, i) => {
            const view = rowView(row);
            const $tr = $('<tr>').toggleClass('table-danger', view.status === 'error')
                .toggleClass('table-warning', view.status === 'warning')
                .toggleClass('table-secondary', view.status === 'locked' || view.status === 'same');
            $tr.append($('<td>').append(
                $('<input type="checkbox" class="import-check">').attr('data-index', i)
                    .prop('disabled', view.disabled).prop('checked', view.checked)
            ));
            $tr.append(cell(row.no), cell(row.opi_no), cell(row.mc_kode));
            $tr.append($('<td>').append($('<strong>').text(row.customer)).append($('<br>')).append(document.createTextNode(row.bentuk)));
            $tr.append(cell(fmt(row.order_qty)), cell(fmt(row.plan_plus)), cell(row.out_corr), cell(fmt(row.lebar_roll)));
            $tr.append(cell(layerText(row.layers)), cell(row.keterangan), cell(view.text));
            $body.append($tr);
        });
        updateSummary();
    }

    function updateSummary() {
        const total = parsed.rows.length;
        const views = parsed.rows.map(rowView);
        const ok = views.filter(v => v.status === 'ok').length;
        const warn = views.filter(v => v.status === 'warning').length;
        const err = views.filter(v => v.status === 'error').length;
        const checked = $('.import-check:checked').length;
        const sumRm = parsed.rows.reduce((s, r) => s + r.rm_order, 0);
        let text = `${total} baris terbaca (${ok} siap, ${warn} perlu dicek, ${err} OPI tidak ditemukan). ${checked} baris dipilih untuk disimpan.`;
        if (parsed.total_rm) {
            text += ` Total RM di PDF: ${fmt(parsed.total_rm)}, jumlah baris: ${fmt(sumRm)}.`;
        }
        $('#importSummary').text(text);
    }

    $('#importUploadForm').on('submit', function (e) {
        e.preventDefault();
        $('#importError').hide();
        const file = $('#importFile')[0].files[0];
        if (!file) { return; }

        const formData = new FormData();
        formData.append('file', file);
        formData.append('_token', csrf);

        $('#btnPreview').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Membaca...');
        $.ajax({
            url: '{{ route("admin.corrplan.import.preview") }}',
            type: 'POST', data: formData, processData: false, contentType: false,
        }).done(function (res) {
            parsed = res.data;
            $('#importTgl').val(parsed.tanggal || '');
            $('#importShiftHint').text(parsed.shift ? 'Di PDF: shift ' + parsed.shift + '. Pilih shift untuk plan ini.' : '');
            $('#importNotes').val('Import PDF ' + file.name + (parsed.revisi ? ' (revisi ' + parsed.revisi + ')' : ''));
            const $mode = $('#importMode').empty().append($('<option>').val('').text('Buat plan baru'));
            (parsed.plans || []).forEach(p => {
                $mode.append($('<option>').val(p.id).text('Revisi plan ' + p.kode_corr + ' (shift ' + p.shift + ', revisi ke-' + p.revisi + ')'));
            });
            $('#importModeGroup').toggle((parsed.plans || []).length > 0);
            if ((parsed.plans || []).length) { $mode.val(String(parsed.plans[0].id)); }
            renderRows();
            $('#importPreviewCard').show();
        }).fail(function (xhr) {
            const json = xhr.responseJSON || {};
            const errors = json.errors ? Object.values(json.errors).flat().join(' ') : null;
            showError(errors || json.message || 'Gagal membaca file PDF');
            $('#importPreviewCard').hide();
        }).always(function () {
            $('#btnPreview').prop('disabled', false).html('<i class="fas fa-search"></i> Baca PDF');
        });
    });

    $('#importMode').on('change', renderRows);
    $('#importCheckAll').on('change', function () {
        $('.import-check:not(:disabled)').prop('checked', this.checked);
        updateSummary();
    });
    $(document).on('change', '.import-check', updateSummary);

    function saveRevision(plan, selected) {
        const removeIds = $('.import-remove:checked').map((_, el) => $(el).data('detail')).get();
        if (!selected.length && !removeIds.length) { alert('Tidak ada perubahan yang dipilih'); return; }
        if (removeIds.length && !confirm(removeIds.length + ' baris akan dihapus dari plan. Lanjutkan?')) { return; }

        const rows = selected.map(row => {
            const match = row.matches && row.matches[plan.id];
            return Object.assign({}, row, { detail_id: match && match.detail_id ? match.detail_id : null });
        });

        const $btn = $('#btnImportSave').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: '{{ url("/admin/plan/corr") }}/' + plan.id + '/import-revise',
            type: 'POST', contentType: 'application/json', dataType: 'json',
            headers: { 'X-CSRF-TOKEN': csrf },
            data: JSON.stringify({ rows: rows, remove_detail_ids: removeIds }),
        }).done(function (res) {
            const d = res.data;
            alert('Revisi ' + d.kode_corr + ' tersimpan (revisi ke-' + d.revisi + '): ' + d.created + ' baru, ' + d.updated + ' diubah, ' + d.removed + ' dihapus' + (d.skipped_locked ? ', ' + d.skipped_locked + ' terkunci dilewati' : '') + '.');
            window.location.href = '{{ route("admin.corrplan.index") }}';
        }).fail(function (xhr) {
            alert('Error: ' + ((xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan saat menyimpan revisi'));
        }).always(function () {
            $btn.prop('disabled', false);
            renderRows();
        });
    }

    $('#btnImportSave').on('click', function () {
        const selected = $('.import-check:checked').map((_, el) => parsed.rows[$(el).data('index')]).get();
        const plan = currentPlan();
        if (plan) { return saveRevision(plan, selected); }
        if (!$('#importTgl').val()) { alert('Tanggal produksi harus diisi'); return; }
        if (!selected.length) { alert('Pilih minimal 1 baris'); return; }

        const fd = new FormData();
        fd.append('_token', csrf);
        fd.append('tgl', $('#importTgl').val());
        fd.append('shift', $('#importShift').val());
        fd.append('notes', $('#importNotes').val());

        const names = {
            atas: ['jenisAtas', 'gramAtas', 'kebutuhanAtas'],
            flute1: ['jenisFlute1', 'gramFlute1', 'kebutuhanFlute1'],
            tengah: ['jenisTengah', 'gramTengah', 'kebutuhanTengah'],
            flute2: ['jenisFlute2', 'gramFlute2', 'kebutuhanFlute2'],
            bawah: ['jenisBawah', 'gramBawah', 'kebutuhanBawah'],
        };

        selected.forEach(row => {
            const add = (name, value) => fd.append(name + '[]', value === null || value === undefined ? '' : value);
            add('opi_id', row.opi_id);
            add('mc_id', row.mc_id);
            add('urutan', row.no);
            add('sheetp', row.sheet_p);
            add('sheetl', row.sheet_l);
            add('tipebox', row.tipebox);
            add('flute', row.flute);
            add('order', row.order_qty);
            add('outCorr', row.out_corr);
            add('outFlexo', row.out_flx);
            add('plan', row.plan_plus);
            add('roll', row.lebar_roll);
            add('trim', row.trim_waste);
            add('cop', row.cop_plus);
            add('beratSheet', row.berat_per_pcs);
            add('keterangan', row.keterangan);
            layerKeys.forEach(k => {
                add(names[k][0], row.layers[k].jenis);
                add(names[k][1], row.layers[k].gram);
                add(names[k][2], row.layers[k].kebutuhan);
            });
        });

        const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: '{{ route("admin.corrplan.store") }}',
            type: 'POST', data: fd, processData: false, contentType: false,
        }).done(function (res) {
            if (res.success) {
                alert('Planning corrugating berhasil disimpan dengan kode: ' + res.data.kode_corr);
                window.location.href = '{{ route("admin.corrplan.index") }}';
            } else {
                alert('Error: ' + res.message);
            }
        }).fail(function (xhr) {
            alert('Error: ' + ((xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan saat menyimpan data'));
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Planning');
        });
    });
});
</script>
@endsection
