<div class="modal fade" id="generateFirebirdModal" tabindex="-1" role="dialog" aria-labelledby="generateFirebirdTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="generateFirebirdTitle">Generate Barang ke Firebird</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <form method="POST" id="generate-firebird-form">
                @csrf
                <input type="hidden" name="confirmed_kode" id="generate-confirmed-kode">
                <input type="hidden" name="confirmed_nama" id="generate-confirmed-nama">
                
                <div class="modal-body">
                    <p>Kode: <strong id="generate-kode"></strong><br>Nama: <strong id="generate-nama"></strong></p>

                    <div class="form-group">
                        <label for="generate-satuan"><strong>Satuan *</strong></label>
                        <select name="satuan" id="generate-satuan" class="form-control" required>
                            <option value="">Pilih satuan</option>
                            @foreach(['PCS', 'KG', 'SET', 'ROLL', 'BDL', 'CRT', 'SACK'] as $satuan)
                                <option value="{{ $satuan }}">{{ $satuan }}</option>
                            @endforeach
                        </select>
                    </div>

                    @foreach(['isi' => 'Isi per Karton *', 'berat' => 'Berat Standar *', 'beratcrt' => 'Berat per CRT *', 'hargajual' => 'Harga Jual Rupiah *', 'hargausd' => 'Harga Jual USD *'] as $field => $label)
                        <div class="form-group">
                            <label for="generate-{{ $field }}"><strong>{{ $label }}</strong></label>
                            <input class="form-control" type="number" step="any" min="0" required
                                   name="{{ $field }}" id="generate-{{ $field }}" value="" placeholder="Masukkan nilai">
                        </div>
                    @endforeach
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Generate Barang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('generateFirebirdModal');
    const form = document.getElementById('generate-firebird-form');
    
    if (modal) {
        modal.addEventListener('show.bs.modal', function(e) {
            const button = e.relatedTarget;
            const mastercardId = button.getAttribute('data-mastercard-id');
            const kode = button.getAttribute('data-kode');
            const nama = button.getAttribute('data-nama');
            
            // Set basic info
            document.getElementById('generate-confirmed-kode').value = kode;
            document.getElementById('generate-confirmed-nama').value = nama;
            document.getElementById('generate-kode').textContent = kode;
            document.getElementById('generate-nama').textContent = nama;
            
            // Reset MANUAL INPUT fields (user harus input)
            document.getElementById('generate-satuan').value = '';
            document.getElementById('generate-isi').value = '';
            document.getElementById('generate-berat').value = '';
            document.getElementById('generate-beratcrt').value = '';
            document.getElementById('generate-hargajual').value = '';
            document.getElementById('generate-hargausd').value = '';
            
            // Set form action menggunakan route
            let routeUrl = "{{ route('mastercard.generate_firebird', '__ID__') }}".replace('__ID__', mastercardId);
            form.action = routeUrl;
        });
    }
});
</script>
