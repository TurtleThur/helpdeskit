{{-- Isian catatan libur/cuti/istirahat, dipakai modal tambah dan edit. --}}
@php($item = $item ?? null)
<div class="mb-3">
    <label class="form-label">Teknisi</label>
    <select name="technician_id" class="form-select" required>
        <option value="all" @selected($item?->all_technicians)>Semua Teknisi (libur nasional / perusahaan)</option>
        @foreach($technicians as $tech)<option value="{{ $tech->id }}" @selected($item ? $item->technician_id === $tech->id : $loop->first)>{{ $tech->user?->name }}</option>@endforeach
        @if($item && ! $item->all_technicians && ! $technicians->contains('id', $item->technician_id))
            <option value="{{ $item->technician_id }}" selected>{{ $item->technician?->user?->name }} (nonaktif)</option>
        @endif
    </select>
</div>
<div class="mb-3">
    <label class="form-label">Jenis</label>
    <select name="type" class="form-select" required>
        @foreach(\App\Models\ScheduleException::TYPES as $value => $label)<option value="{{ $value }}" @selected($item?->type === $value)>{{ $label }}</option>@endforeach
    </select>
</div>
<div class="row g-2 mb-3">
    <div class="col-6"><label class="form-label">Mulai tanggal</label><input type="date" name="start_date" class="form-control" value="{{ $item?->start_date?->toDateString() ?? now()->toDateString() }}" required></div>
    <div class="col-6"><label class="form-label">Selesai tanggal</label><input type="date" name="end_date" class="form-control" value="{{ $item?->end_date?->toDateString() ?? now()->toDateString() }}" required></div>
</div>
<div class="row g-2 mb-3">
    <div class="col-6"><label class="form-label">Jam mulai <span class="text-muted">(khusus istirahat)</span></label><input type="time" name="start_time" class="form-control" value="{{ $item?->start_time ? substr($item->start_time, 0, 5) : '' }}"></div>
    <div class="col-6"><label class="form-label">Jam selesai</label><input type="time" name="end_time" class="form-control" value="{{ $item?->end_time ? substr($item->end_time, 0, 5) : '' }}"></div>
</div>
<label class="form-label">Keterangan / alasan</label>
<textarea name="reason" rows="2" class="form-control" maxlength="500" placeholder="Contoh: cuti tahunan">{{ $item?->reason }}</textarea>
