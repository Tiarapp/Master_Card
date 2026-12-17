<!-- jQuery -->
<script src="{{ asset('asset/plugins/jquery/jquery.min.js') }}"></script>

@extends('admin.templates.partials.default')


<style>
.label {
  color: white;
}

.status {
  width: auto;
  height: auto;
  margin-top: 20px;
  text-align: center;
  padding: 8px;
  border-radius: 10%;
}

.success {background-color: #04AA6D;} /* Green */
.info {background-color: #2196F3;} /* Blue */
.warning {background-color: #ff9800;} /* Orange */
.danger {background-color: #f44336;} /* Red */
.other {background-color: #e7e7e7; color: black;} /* Gray */
</style>

@section('content')
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0">Kontrak</h1>
        </div><!-- /.col -->
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="#">Home</a></li>
            <li class="breadcrumb-item active">Kontrak</li>
          </ol>
        </div><!-- /.col -->
      </div><!-- /.row -->
    </div><!-- /.container-fluid -->
  </div>
  <!-- /.content-header -->

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">

      <!-- Control Panel -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
          <!-- Header Actions Row -->
          <div class="row mb-3">
            <div class="col-12">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <!-- Status Indicators -->
                <div class="d-flex align-items-center gap-2">
                  @if(request('search'))
                    <span class="badge bg-primary">
                      <i class="fas fa-filter me-1"></i>
                      Filter Aktif
                    </span>
                  @endif
                </div>
              </div>
            </div>
          </div>

          <!-- Filter & Export Controls Row -->
          <div class="row g-3">
            <div class="col-12">
              <div class="border rounded p-3 h-100" style="background-color: #f0f8f0;">
                <div class="d-flex align-items-center mb-3">
                  <i class="fas fa-filter text-success me-2"></i>
                  <h6 class="mb-0 fw-bold text-dark">Filter dan Export PO</h6>
                </div>

                <form action="{{ route('fb.index_po') }}" method="GET" class="row g-2 align-items-center">
                  <div class="col-md-3">
                    <div class="input-group input-group-sm">
                      <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-calendar-alt text-muted"></i>
                      </span>
                      <input type="month" name="periode" class="form-control border-start-0"
                             value="{{ request('periode', now()->format('Y-m')) }}"
                             title="Periode (MM/YYYY)" aria-label="Periode">
                    </div>
                  </div>

                  <div class="col-md-5">
                    <div class="input-group input-group-sm">
                      <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-search text-muted"></i>
                      </span>
                      <input type="search" name="search" class="form-control border-start-0"
                             placeholder="Cari No PO atau supplier"
                             value="{{ request('search') }}" aria-label="Cari No PO atau supplier">
                    </div>
                  </div>

                  <div class="col-md-2">
                    <button type="submit"
                            class="btn btn-primary btn-sm w-100 d-flex align-items-center justify-content-center shadow-sm">
                      <i class="fas fa-filter me-1"></i>
                      <span>Filter</span>
                    </button>
                  </div>

                  <div class="col-md-2">
                    <button type="submit" formaction="{{ route('fb.export_teknik.po') }}"
                            class="btn btn-success btn-sm w-100 d-flex align-items-center justify-content-center shadow-sm"
                            title="Export hasil filter ke Excel">
                      <i class="fas fa-download me-1"></i>
                      <span>Export</span>
                    </button>
                  </div>
                </form>

                @if(request()->filled('search'))
                  <div class="mt-2">
                    <small class="text-muted">
                      <i class="fas fa-info-circle me-1"></i>
                      Pencarian aktif: <strong>"{{ request('search') }}"</strong>
                    </small>
                  </div>
                @endif
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="table-responsive shadow rounded-3">
        <table class="table align-middle table-row-dashed table-row-bordered gy-5 gs-7 fs-6" style="background-color: #fff;">
            <thead>
                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                    <th class="min-w-125px">{{ __('No PO') }}</th>
                    <th class="min-w-125px">{{ __('Tanggal PO') }}</th>
                    <th class="min-w-125px">{{ __('Supplier') }}</th>
                    <th class="min-w-150px">{{ __('Total (Rp)') }}</th>
                    <th class="min-w-125px">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody class="text-gray-900 fw-semibold">
                @foreach ($purchases as $item)
                    <tr>
                        <td class="text-gray-800 bold">{{ trim($item->NoOP) }}</td>
                        @php
                          $status = $item->Aktif;
                          switch ($status) {
                            case 1:
                              $colorClass = 'success';
                              $statusText = 'N';
                              break;
                            case 2:
                              $colorClass = 'info';
                              $statusText = 'Y';
                              break;
                            default:
                              $colorClass = 'other';
                              $statusText = $status;
                          }
                        @endphp
                        <td class="text-gray-800 bold">{{ $item->TglPesan }}</td>
                        <td class="text-gray-800 bold">{{ $item->NamaSupp }}</td>
                        <td class="text-gray-800 bold">{{ $item->TotalRp }}</td>
                        <td class="text-gray-800 bold text-{{ $colorClass }}">{{ $statusText === 'Y' ? 'Lunas' : 'Belum Lunas' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $purchases->appends(request()->query())->links('pagination::bootstrap-4') }}
      <!-- /.row -->
    </div><!-- /.container-fluid -->
  </section>
  <!-- /.content -->
  @endsection
