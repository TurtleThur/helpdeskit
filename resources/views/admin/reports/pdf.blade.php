<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Helpdesk</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 17px; margin: 0 0 2px; color: #312e81; }
        h2 { font-size: 12px; margin: 18px 0 6px; color: #312e81; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        .muted { color: #64748b; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
        .meta { text-align: right; font-size: 9px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #e2e8f0; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #eef2ff; color: #312e81; font-size: 9px; text-transform: uppercase; }
        td.num, th.num { text-align: right; }
        .summary td { border: none; padding: 3px 6px; }
        .summary td:first-child { color: #475569; width: 44%; }
        .summary td:last-child { font-weight: bold; }
        .badge { font-size: 8px; }
        .footer { margin-top: 16px; font-size: 8px; color: #94a3b8; text-align: center; }
        .cards { width: 100%; border-collapse: separate; border-spacing: 6px; }
        .cards td { border: 1px solid #e2e8f0; background: #f8fafc; padding: 6px 8px; width: 25%; }
        .cards .label { font-size: 8px; color: #64748b; text-transform: uppercase; }
        .cards .value { font-size: 15px; font-weight: bold; color: #1e1b4b; }
        .small { font-size: 8px; }
    </style>
</head>
<body>
    <div class="head">
        <div>
            <h1>Laporan Sistem Helpdesk IT</h1>
            <div class="muted">Periode {{ \Carbon\Carbon::parse($filters['from'])->translatedFormat('d F Y') }} – {{ \Carbon\Carbon::parse($filters['to'])->translatedFormat('d F Y') }}</div>
        </div>
        <div class="meta">
            Dicetak {{ now()->format('d/m/Y H:i') }} WIB<br>
            Filter teknisi: {{ $filters['technician'] ? (\App\Models\Technician::find($filters['technician'])?->user?->name ?? '-') : 'Semua' }}<br>
            Filter kategori: {{ $filters['category'] ? (\App\Models\Category::find($filters['category'])?->name ?? '-') : 'Semua' }}
        </div>
    </div>

    <table class="cards">
        <tr>
            <td><div class="label">Total Tiket</div><div class="value">{{ number_format($summary['total']) }}</div></td>
            <td><div class="label">Tiket Selesai</div><div class="value">{{ number_format($summary['resolved']) }}</div></td>
            <td><div class="label">Rata-rata Respons</div><div class="value">{{ number_format($summary['avg_response'], 1) }} mnt</div></td>
            <td><div class="label">Rata-rata Penyelesaian</div><div class="value">{{ number_format($summary['avg_resolution'], 1) }} mnt</div></td>
        </tr>
        <tr>
            <td><div class="label">Dibatalkan</div><div class="value">{{ number_format($summary['cancelled']) }}</div></td>
            <td><div class="label">Transfer / Eskalasi</div><div class="value">{{ number_format($summary['transfers']) }}</div></td>
            <td><div class="label">Rata-rata Rating</div><div class="value">{{ $summary['avg_rating'] === '-' ? '-' : number_format((float) $summary['avg_rating'], 2) }}</div></td>
            <td><div class="label">Jumlah Penilaian</div><div class="value">{{ number_format($ratingCount) }}</div></td>
        </tr>
    </table>

    <h2>Rekapitulasi per Status</h2>
    <table>
        <thead><tr><th>Status</th><th class="num">Jumlah</th><th class="num">Persentase</th></tr></thead>
        <tbody>
        @forelse($byStatus as $status => $total)
            <tr>
                <td>{{ \App\Support\TicketStatus::label($status) }}</td>
                <td class="num">{{ $total }}</td>
                <td class="num">{{ $summary['total'] ? number_format($total / $summary['total'] * 100, 1) : 0 }}%</td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Kinerja Teknisi</h2>
    <table>
        <thead>
        <tr>
            <th>Teknisi</th><th class="num">Ditangani</th><th class="num">Selesai</th><th class="num">Aktif</th>
            <th class="num">Transfer</th><th class="num">Respons (mnt)</th><th class="num">Penyelesaian (mnt)</th><th class="num">Rating</th>
        </tr>
        </thead>
        <tbody>
        @forelse($byTechnician as $row)
            <tr>
                <td>{{ $row['name'] }}</td>
                <td class="num">{{ $row['total'] }}</td>
                <td class="num">{{ $row['resolved'] }}</td>
                <td class="num">{{ $row['active'] }}</td>
                <td class="num">{{ $row['transfers'] }}</td>
                <td class="num">{{ number_format($row['avg_response'], 1) }}</td>
                <td class="num">{{ number_format($row['avg_resolution'], 1) }}</td>
                <td class="num">{{ $row['rating'] === '-' ? '-' : number_format((float) $row['rating'], 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">Tidak ada data teknisi.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Daftar Tiket</h2>
    <table>
        <thead>
        <tr>
            <th>No. Tiket</th><th>Tanggal</th><th>Pelapor</th><th>Kategori</th><th>Prioritas</th>
            <th>Status</th><th>Teknisi</th><th>Judul</th>
        </tr>
        </thead>
        <tbody>
        @forelse($tickets as $ticket)
            <tr>
                <td class="small">{{ $ticket->ticket_number }}</td>
                <td class="small">{{ $ticket->created_at?->format('d/m/Y H:i') }}</td>
                <td class="small">{{ $ticket->user?->name }}</td>
                <td class="small">{{ $ticket->category?->name }}</td>
                <td class="small">{{ \App\Support\Priority::label($ticket->priority) }}</td>
                <td class="small">{{ \App\Support\TicketStatus::label($ticket->status) }}</td>
                <td class="small">{{ $ticket->technician?->user?->name ?? '-' }}</td>
                <td class="small">{{ $ticket->subject }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">Tidak ada tiket pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="footer">Dokumen ini dihasilkan otomatis oleh Sistem Helpdesk IT · {{ now()->format('d/m/Y H:i:s') }} WIB</div>
</body>
</html>
