@extends('admin.templates.partials.default')

@section('content')
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            @if(session('generate_success'))
                <div class="alert alert-success" role="alert">{{ session('generate_success') }}</div>
            @endif
            @if(session('generate_warning'))
                <div class="alert alert-warning" role="alert">{{ session('generate_warning') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Mastercard</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Mastercard</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">

            <!-- Action Buttons -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <a href="{{ route('mastercard.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> Tambah Mastercard
                    </a>
                </div>
                <div class="col-md-6">
                    <!-- Search Form -->
                    <form method="GET" action="{{ route('mastercard.index_new') }}" class="d-flex">
                        <input type="text" name="search" class="form-control" placeholder="Cari kode, nama barang, kode barang, atau customer..."
                               value="{{ request('search') }}">
                        <button type="submit" class="btn btn-outline-secondary ml-2">
                            <i class="fas fa-search"></i>
                        </button>
                        @if(request('search'))
                            <a href="{{ route('mastercard.index_new') }}" class="btn btn-outline-danger ml-2">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            <!-- Data Table Card -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Data Mastercard</h3>
                    <div class="card-tools">
                        <span class="badge badge-info">{{ $mastercards->total() }} Total Records</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    @if($mastercards->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Kode</th>
                                        <th>Revisi</th>
                                        <th>Kode Barang</th>
                                        <th>Nama Barang</th>
                                        <th>Tipe Box</th>
                                        <th>Gram</th>
                                        <th>Panjang Sheet</th>
                                        <th>Lebar Sheet</th>
                                        <th>Customer</th>
                                        <th>Printed</th>
                                        <th>Keterangan</th>
                                        <th>Tanggal Dibuat</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($mastercards as $mastercard)
                                        <tr @if($mastercard->status == 5) style="color:#4842f5;" @endif>
                                            <td>{{ $mastercard->id }}</td>
                                            <td>{{ $mastercard->kode }}</td>
                                            <td>
                                                @if($mastercard->revisi && $mastercard->revisi !== 'R0')
                                                    <span class="badge badge-warning">{{ $mastercard->revisi }}</span>
                                                @else
                                                    <span class="badge badge-success">Original</span>
                                                @endif
                                            </td>
                                            <td>
                                                {{ $mastercard->kodeBarang }}
                                                @if(isset($generatedCodes[trim((string) $mastercard->kodeBarang)]))
                                                    <span class="badge badge-success">Sudah digenerate</span>
                                                @else
                                                    <span class="badge badge-secondary">Belum tercatat</span>
                                                @endif
                                            </td>
                                            <td>{{ $mastercard->namaBarang }}</td>
                                            <td>
                                                <span class="badge badge-secondary">{{ $mastercard->tipeBox ?? 'N/A' }}</span>
                                            </td>
                                            <td>{{ $mastercard->gramSheetBoxKontrak }}</td>
                                            <td>{{ $mastercard->panjangSheet ?? '' }}</td>
                                            <td>{{ $mastercard->lebarSheet ?? '' }}</td>
                                            <td>{{ $mastercard->customer }}</td>
                                            <td>
                                                <span class="badge badge-secondary">{{ $mastercard->text }}</span>
                                            </td>
                                            <td>{{ $mastercard->keterangan ?? '' }}</td>
                                            <td>{{ $mastercard->created_at ? $mastercard->created_at->format('d/m/Y H:i') : 'N/A' }}</td>
                                            <td class="text-center">
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('mastercard.pdfb1', $mastercard->id)  }}"
                                                       class="btn btn-sm btn-danger"
                                                       title="Print PDF">
                                                        <i class="fas fa-print"></i> Print
                                                    </a>
                                                    <a href="{{ route('mastercard.approvals', $mastercard->id) }}"
                                                       class="btn btn-sm btn-info" title="File approval">
                                                        <i class="fas fa-paperclip"></i> Approval
                                                    </a>
                                                    @if(hasMenuAccess('mastercard'))
                                                        <button type="button" class="btn btn-sm btn-success generate-firebird"
                                                                data-toggle="modal" data-target="#generateFirebirdModal"
                                                                data-mastercard-id="{{ $mastercard->id }}"
                                                                data-kode="{{ $mastercard->kodeBarang }}"
                                                                data-nama="{{ $mastercard->namaBarang }}"
                                                                data-mastercard-json="{{ json_encode([
                                                                    'tipebox' => $mastercard->tipebox,
                                                                    'flute' => $mastercard->flute,
                                                                    'kode' => $mastercard->kode,
                                                                    'tujuan' => null,
                                                                    'golongan' => null,
                                                                    'koli' => $mastercard->koli,
                                                                    'tipeMc' => $mastercard->tipeMc,
                                                                    'fsc' => $mastercard->fsc,
                                                                ]) }}"
                                                                title="Generate barang ke Firebird">
                                                            <i class="fas fa-database"></i> Generate Barang
                                                        </button>
                                                    @endif
                                                    <a href="{{ route('mastercard.revisi', $mastercard->id) }}"
                                                       class="btn btn-sm btn-warning"
                                                       title="Edit">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <a href="{{ route('mastercard.edit', $mastercard->id) }}"
                                                       class="btn btn-sm btn-primary"
                                                       title="Revisi">
                                                        <i class="fas fa-cog"></i> Revisi
                                                    </a>
                                                    <a href="#"
                                                       class="btn btn-sm btn-primary history"
                                                       data-id="{{ $mastercard->id }}"
                                                       title="History">
                                                        <i class="fas fa-history"></i> History
                                                    </a>
                                                    @include('admin.mastercard.history-modal', ['data' => $mastercard])
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Tidak ada data mastercard ditemukan</h5>
                            @if(request('search'))
                                <p class="text-muted">untuk pencarian: "{{ request('search') }}"</p>
                                <a href="{{ route('mastercard.index_new') }}" class="btn btn-primary">
                                    Lihat Semua Data
                                </a>
                            @else
                                <a href="{{ route('mastercard.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Buat Mastercard Pertama
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                @if($mastercards->count() > 0)
                    <div class="card-footer">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <p class="text-muted mb-0">
                                    Menampilkan {{ $mastercards->firstItem() }} - {{ $mastercards->lastItem() }}
                                    dari {{ $mastercards->total() }} hasil
                                </p>
                            </div>
                            <div class="col-md-6">
                                {{ $mastercards->links() }}
                            </div>
                        </div>
                    </div>
                @endif
            </div>

        </div>
    </section>
    @if(hasMenuAccess('mastercard'))
        @include('admin.mastercard.generate-firebird-modal')
    @endif
    <!-- /.content -->
</div>
@endsection

@section('javascripts')
<script>
// Function to generate kode barang from mastercard data
function generateKodeBarang(mastercardData) {
    let koli = mastercardData.koli || '';
    let tipemc = mastercardData.tipeMc || '';
    let flute = mastercardData.flute || '';
    let tujuan = mastercardData.tujuan || 'L';
    let fsc = mastercardData.fsc || '';
    let nomc = mastercardData.kode || '';
    let golongan = mastercardData.golongan || '';
    
    // Transform koli
    let kodeKoli = '00';
    if (koli == '100') {
        kodeKoli = '00';
    } else if (koli == '00') {
        kodeKoli = '00';
    } else {
        kodeKoli = koli;
    }
    
    // Transform tipemc
    let tipemc_transformed = tipemc;
    if (tipemc == 'B1' || tipemc == 'B1 Terbalik') {
        tipemc_transformed = 'B';
    } else if (tipemc == 'DC') {
        tipemc_transformed = 'D';
    } else if (tipemc == 'LAYER') {
        tipemc_transformed = 'L';
    } else if (tipemc == 'SINGLEFACE') {
        tipemc_transformed = 'F';
    } else if (tipemc == 'ROLL') {
        tipemc_transformed = 'R';
    } else if (tipemc == 'SHEET') {
        tipemc_transformed = 'S';
    } else if (tipemc == 'REJECT') {
        tipemc_transformed = 'X';
    } else if (tipemc == 'RMG') {
        tipemc_transformed = 'Z';
    } else if (tipemc == 'PALET') {
        tipemc_transformed = 'P';
    }
    
    // Transform flute
    let flute_transformed = flute;
    if (flute == 'BF') {
        flute_transformed = '01';
    } else if (flute == 'CF') {
        flute_transformed = '02';
    } else if (flute == 'BCF') {
        flute_transformed = '03';
    } else if (flute == 'EF') {
        flute_transformed = '04';
    } else if (flute == 'EBF') {
        flute_transformed = '05';
    } else if (flute == 'Roll') {
        flute_transformed = '50';
    } else if (flute == 'NF') {
        flute_transformed = '06';
    }
    
    // Map fsc to code
    let kodeFsc = fsc ? (fsc == 'Y' ? '1' : '0') : '0';
    
    // Generate kodebarang
    let kodebarang = '';
    if (tipemc_transformed == 'F' || mastercardData.tipebox == 'R' || tipemc_transformed == 'P') {
        kodebarang = tujuan + tipemc_transformed + kodeFsc + '.' + flute_transformed + '.01.W01.' + nomc + '0.' + golongan;
    } else {
        kodebarang = tujuan + tipemc_transformed + kodeFsc + '.' + flute_transformed + '.01.S' + kodeKoli + '.' + nomc + '0.' + golongan;
    }
    
    return kodebarang;
}

$(document).ready(function() {
    $('#generateFirebirdModal').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var mastercardId = button.attr('data-mastercard-id');
        var kode = button.attr('data-kode');
        var nama = button.attr('data-nama');
        var mastercardData = JSON.parse(button.attr('data-mastercard-json') || '{}');
        
        // Set basic info
        $('#generate-mastercard-id').val(mastercardId);
        $('#generate-confirmed-kode').val(kode);
        $('#generate-confirmed-nama').val(nama);
        $('#generate-kode').text(kode || '(belum diisi)');
        $('#generate-nama').text(nama || '(belum diisi)');
        
        // Generate kode barang
        let generatedKodeBarang = generateKodeBarang(mastercardData);
        
        // Display generated kode barang
        $('#generated-kode-barang').text(generatedKodeBarang);
        
        // Auto-populate dari Mastercard data
        $('#generate-tipebox').val(mastercardData.tipebox || '');
        $('#generate-flute').val(mastercardData.flute || '');
        $('#generate-design').val('01');
        $('#generate-mcnumb').val(mastercardData.kode || '');
        $('#generate-tujuan').val(mastercardData.tujuan || '');
        $('#generate-golongan').val(mastercardData.golongan || '');
        
        // Display generated kode barang (read-only info)
        console.log('Generated Kode Barang:', generatedKodeBarang);
        
        // Reset required fields (user harus input)
        $('#generate-satuan').val('');
        $('#generate-isi').val('');
        $('#generate-berat').val('');
        $('#generate-beratcrt').val('');
        $('#generate-hargajual').val('');
        $('#generate-hargausd').val('');
        
        // Set form action
        $('#generate-firebird-form').attr('action', '/mastercard/' + mastercardId + '/generate-firebird');
    });

    @if($errors->any() && old('generate_mastercard_id'))
        var previousButton = $('.generate-firebird').filter(function () {
            return $(this).attr('data-mastercard-id') === @json((string) old('generate_mastercard_id'));
        }).first();
        if (previousButton.length) previousButton.trigger('click');
    @endif
    // Auto-focus search input if there's a search term
    @if(request('search'))
        $('input[name="search"]').focus();
    @endif
});
</script>
    // Add loading state to buttons
    $('.btn-group a').click(function() {
        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
    });

    // Tooltip for action buttons
    $('[title]').tooltip();
});

$('.history').on('click', function() {
    var id = $(this).data('id');

    $.ajax({
        url: '/mastercard/history/' + id,
        method: 'GET',
        success: function(data) {
            data = JSON.parse(data);

            // alert(data); // Debugging line to check the data received

            $('#historyTableBody').empty(); // Clear previous history data
            $.each(data, function(index, history) {
                var row = '<tr>' +
                    '<td>' + history.id + '</td>' +
                    '<td>' + history.kode + '</td>' +
                    '<td>' + history.revisi + '</td>' +
                    '<td>' + history.namaBarang + '</td>' +
                    '<td>' + (history.parent_id ? history.parent_id : 'N/A') + '</td>' +
                    '</tr>';
                $('#historyTableBody').append(row);
            });
            $('#historyModal').modal('show');
        },
        error: function() {
            alert('Gagal memuat data history.');
        }
    });
});
</script>
@endsection
