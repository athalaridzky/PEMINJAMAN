<div class="modal fade" id="addBorrowingModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h1 class="modal-title fs-5" id="exampleModalLabel">Tambah Peminjaman</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form action="{{ route('students.borrowings.store') }}" method="POST">
          @csrf
          <div class="row">
            <div class="col-12">
              <div class="mb-3">
                <label class="form-label">Tambah Barang</label>

                <div id="itemsContainer">
                  @php
                    $allOptions = '';
                    foreach ($availableCommodities as $commodity) {
                      $disabled = ($commodity->stock <= 0) ? ' disabled' : '';
                      $label = addslashes($commodity->name . ' - ' . $commodity->stock . ' tersedia');
                      $allOptions .= '<option value="' . $commodity->id . '"' . $disabled . '>' . $label . '</option>';
                    }
                  @endphp

                  {{-- Prepopulate from old input or show one empty row --}}
                  @php
                    $oldItems = old('items', []);
                    if (empty($oldItems)) {
                      $oldItems = [['commodity_id' => '', 'quantity' => 1]];
                    }
                  @endphp

                  @foreach($oldItems as $idx => $oldItem)
                    <div class="row mb-2 item-row" data-index="{{ $idx }}">
                      <div class="col-md-8">
                        <select name="items[{{ $idx }}][commodity_id]" class="form-select" required>
                          <option value="">Pilih..</option>
                          {!! $allOptions !!}
                        </select>
                      </div>
                      <div class="col-md-3">
                        <input type="number" min="1" name="items[{{ $idx }}][quantity]" class="form-control" value="{{ $oldItem['quantity'] ?? 1 }}" required>
                      </div>
                      <div class="col-md-1 d-flex align-items-center">
                        <button type="button" class="btn btn-danger btn-sm remove-item">&times;</button>
                      </div>
                    </div>
                  @endforeach
                </div>

                <div class="mt-2">
                  <button type="button" id="addItemButton" class="btn btn-sm btn-primary">Tambah Baris</button>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="time_start" class="form-label">Jam Pinjam</label>
                  <div class="input-group mb-3">
                    <span class="d-block input-group-text"><i class="bi bi-clock-fill"></i></span>
                    <input type="time" class="form-control @error('time_start', 'store') is-invalid @enderror"
                      name="time_start" @if($errors->hasBag('store')) value="{{ old('time_start') }}" @endif id="time_start" required>
                    @error('time_start', 'store')
                    <div class="d-block invalid-feedback">
                      {{ $message }}
                    </div>
                    @enderror
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            <button type="submit" class="btn btn-success">Tambah</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
