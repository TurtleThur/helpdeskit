<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketRating;
use App\Support\AssignmentStatus;
use App\Support\Priority;
use App\Support\TicketStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $report = $this->build($request);

        return view('admin.reports.index', $report + [
            'categories' => Category::orderBy('name')->get(),
            'technicians' => Technician::with('user')->get()->sortBy(fn ($t) => $t->user->name),
        ]);
    }

    public function exportPdf(Request $request)
    {
        $report = $this->build($request);

        $pdf = Pdf::loadView('admin.reports.pdf', $report)->setPaper('a4', 'landscape');

        return $pdf->download('laporan-helpdesk-'.$report['filters']['from'].'-'.$report['filters']['to'].'.pdf');
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $report = $this->build($request);
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()->setCreator('Helpdesk IT')->setTitle('Laporan Helpdesk');

        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Ringkasan');
        $summary->fromArray([
            ['LAPORAN SISTEM HELPDESK'],
            ['Periode', $report['filters']['from'].' s/d '.$report['filters']['to']],
            ['Dibuat', now()->format('d/m/Y H:i').' WIB'],
            [],
            ['Metrik', 'Nilai'],
            ['Total tiket', $report['summary']['total']],
            ['Tiket selesai', $report['summary']['resolved']],
            ['Tiket dibatalkan', $report['summary']['cancelled']],
            ['Rata-rata respons (menit)', $report['summary']['avg_response']],
            ['Rata-rata penyelesaian (menit)', $report['summary']['avg_resolution']],
            ['Tiket dialihkan', $report['summary']['transfers']],
            ['Rata-rata rating', $report['summary']['avg_rating']],
        ]);
        $summary->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $summary->getStyle('A5:B5')->getFont()->setBold(true);
        $summary->getStyle('A5:B5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E8EEF9');
        $summary->getColumnDimension('A')->setWidth(38);
        $summary->getColumnDimension('B')->setWidth(30);

        $statusSheet = $spreadsheet->createSheet();
        $statusSheet->setTitle('Per Status');
        $statusSheet->fromArray([['Status', 'Jumlah']]);
        $appendRow = function ($sheet, array $row): void {
            $sheet->fromArray($row, null, 'A'.($sheet->getHighestRow() + 1));
        };
        foreach ($report['byStatus'] as $status => $total) {
            $appendRow($statusSheet, [TicketStatus::label($status), $total]);
        }

        $categorySheet = $spreadsheet->createSheet();
        $categorySheet->setTitle('Per Kategori');
        $categorySheet->fromArray([['Kategori', 'Jumlah Tiket']]);
        foreach ($report['byCategory'] as $name => $total) {
            $appendRow($categorySheet, [$name, $total]);
        }

        $techSheet = $spreadsheet->createSheet();
        $techSheet->setTitle('Kinerja Teknisi');
        $techSheet->fromArray([['Teknisi', 'Total Ditangani', 'Selesai', 'Aktif', 'Transfer Masuk', 'Rata-rata Respons (menit)', 'Rata-rata Penyelesaian (menit)', 'Rating']]);
        foreach ($report['byTechnician'] as $row) {
            $appendRow($techSheet, [
                $row['name'], $row['total'], $row['resolved'], $row['active'], $row['transfers'],
                $row['avg_response'], $row['avg_resolution'], $row['rating'],
            ]);
        }

        $ticketSheet = $spreadsheet->createSheet();
        $ticketSheet->setTitle('Daftar Tiket');
        $ticketSheet->fromArray([['No. Tiket', 'Tanggal', 'Pelapor', 'Kategori', 'Prioritas', 'Status', 'Teknisi', 'Judul', 'Respons (menit)', 'Penyelesaian (menit)']]);
        foreach ($report['tickets'] as $ticket) {
            $appendRow($ticketSheet, [
                $ticket->ticket_number,
                $ticket->created_at?->format('d/m/Y H:i'),
                $ticket->user?->name,
                $ticket->category?->name,
                Priority::label($ticket->priority),
                TicketStatus::label($ticket->status),
                $ticket->technician?->user?->name ?? '-',
                $ticket->subject,
                $ticket->first_response_at ? $ticket->created_at->diffInMinutes($ticket->first_response_at) : '-',
                $ticket->resolved_at ? $ticket->created_at->diffInMinutes($ticket->resolved_at) : '-',
            ]);
        }

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $highestColumn = $sheet->getHighestColumn();
            foreach (range('A', $highestColumn) as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
            if ($sheet->getHighestRow() > 0) {
                $sheet->getStyle('A1:'.$highestColumn.'1')->getFont()->setBold(true);
                $sheet->getStyle('A1:'.$highestColumn.'1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            }
        }

        $filename = 'laporan-helpdesk-'.$report['filters']['from'].'-'.$report['filters']['to'].'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function build(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();
        if ($to->lessThan($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $technicianId = $request->integer('technician') ?: null;
        $categoryId = $request->integer('category') ?: null;

        $tickets = Ticket::with(['user', 'category', 'technician.user'])
            ->whereBetween('created_at', [$from, $to])
            ->when($technicianId, fn ($q) => $q->where('assigned_technician_id', $technicianId))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->latest()
            ->get();

        $byStatus = $tickets->groupBy('status')->map->count();
        $byCategory = $tickets->groupBy(fn ($t) => $t->category?->name ?? 'Tanpa Kategori')->map->count();
        $byPriority = $tickets->groupBy('priority')->map->count();

        $responseMinutes = $tickets->filter(fn ($t) => $t->first_response_at)
            ->map(fn ($t) => $t->created_at->diffInMinutes($t->first_response_at));
        $resolutionMinutes = $tickets->filter(fn ($t) => $t->resolved_at)
            ->map(fn ($t) => $t->created_at->diffInMinutes($t->resolved_at));

        $transfers = TicketAssignment::whereIn('status', [AssignmentStatus::REJECTED, AssignmentStatus::EXPIRED])
            ->whereIn('ticket_id', $tickets->pluck('id'))
            ->count();

        $ratings = TicketRating::whereIn('ticket_id', $tickets->pluck('id'))->get();

        $byTechnician = collect();
        foreach (Technician::with('user')->get() as $technician) {
            $techTickets = $tickets->where('assigned_technician_id', $technician->id);
            if ($techTickets->isEmpty() && $technicianId) {
                continue;
            }
            $techRatings = $ratings->where('technician_id', $technician->id);
            $byTechnician->push([
                'id' => $technician->id,
                'name' => $technician->user?->name ?? '-',
                'total' => $techTickets->count(),
                'resolved' => $techTickets->whereIn('status', [TicketStatus::RESOLVED, TicketStatus::CLOSED])->count(),
                'active' => $techTickets->whereIn('status', TicketStatus::ACTIVE)->count(),
                'transfers' => TicketAssignment::where('technician_id', $technician->id)
                    ->whereIn('status', [AssignmentStatus::REJECTED, AssignmentStatus::EXPIRED])
                    ->whereIn('ticket_id', $tickets->pluck('id'))->count(),
                'avg_response' => round($techTickets->filter(fn ($t) => $t->first_response_at)
                    ->avg(fn ($t) => $t->created_at->diffInMinutes($t->first_response_at)) ?? 0, 1),
                'avg_resolution' => round($techTickets->filter(fn ($t) => $t->resolved_at)
                    ->avg(fn ($t) => $t->created_at->diffInMinutes($t->resolved_at)) ?? 0, 1),
                'rating' => $techRatings->count() ? round($techRatings->avg('rating'), 2) : '-',
            ]);
        }

        $daily = collect();
        for ($date = $from->copy()->startOfDay(); $date->lte($to); $date->addDay()) {
            $daily->put($date->format('Y-m-d'), 0);
        }
        foreach ($tickets as $ticket) {
            $key = $ticket->created_at->format('Y-m-d');
            if ($daily->has($key)) {
                $daily[$key] = $daily[$key] + 1;
            }
        }

        return [
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'technician' => $technicianId,
                'category' => $categoryId,
            ],
            'tickets' => $tickets,
            'summary' => [
                'total' => $tickets->count(),
                'resolved' => $tickets->whereIn('status', [TicketStatus::RESOLVED, TicketStatus::CLOSED])->count(),
                'cancelled' => $tickets->where('status', TicketStatus::CANCELLED)->count(),
                'avg_response' => round($responseMinutes->avg() ?? 0, 1),
                'avg_resolution' => round($resolutionMinutes->avg() ?? 0, 1),
                'transfers' => $transfers,
                'avg_rating' => $ratings->count() ? round($ratings->avg('rating'), 2) : '-',
            ],
            'byStatus' => $byStatus,
            'byCategory' => $byCategory,
            'byPriority' => $byPriority,
            'byTechnician' => $byTechnician,
            'daily' => $daily,
            'ratingCount' => $ratings->count(),
        ];
    }
}
