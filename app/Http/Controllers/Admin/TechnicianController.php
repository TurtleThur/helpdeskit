<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Technician;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TicketAssignmentService;
use App\Support\TicketStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class TechnicianController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();
        $technicians = Technician::with(['user', 'categories', 'schedules', 'exceptions'])
            ->withCount(['tickets as active_tickets_count' => fn ($q) => $q->whereIn('status', TicketStatus::ACTIVE)])
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('employee_code', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.technicians.index', compact('technicians', 'search'));
    }

    public function create(): View
    {
        return view('admin.technicians.form', [
            'technician' => new Technician(['max_active_tickets' => config('helpdesk.max_active_tickets')]),
            'user' => new User(['role' => 'technician', 'is_active' => true]),
            'categories' => Category::orderBy('name')->get(),
            'selected' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $technician = DB::transaction(function () use ($data, $request) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'role' => 'technician',
                'is_active' => $request->boolean('is_active', true),
                'password' => $data['password'],
            ]);

            $technician = Technician::create([
                'user_id' => $user->id,
                'specialization' => $this->specializationLabel($data['categories']),
                'max_active_tickets' => $data['max_active_tickets'],
                'availability' => 'offline',
            ]);

            $technician->categories()->sync($data['categories']);

            return $technician;
        });

        AuditLogger::log('technician.created', 'Membuat akun teknisi '.$technician->user->name.'.', $technician);
        app(TicketAssignmentService::class)->retryQueuedTickets();

        return redirect()->route('admin.technicians.index')->with('success', 'Teknisi berhasil ditambahkan dengan kode '.$technician->employee_code.'. Atur shift di menu Jadwal Kerja agar dapat menerima tiket.');
    }

    public function edit(Technician $technician): View
    {
        $technician->load(['user', 'categories']);

        return view('admin.technicians.form', [
            'technician' => $technician,
            'user' => $technician->user,
            'categories' => Category::orderBy('name')->get(),
            'selected' => $technician->categories->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, Technician $technician): RedirectResponse
    {
        $data = $this->validated($request, $technician);

        DB::transaction(function () use ($technician, $data, $request) {
            $technician->user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);
            if (! empty($data['password'])) {
                $technician->user->password = $data['password'];
            }
            $technician->user->save();

            $technician->update([
                'specialization' => $this->specializationLabel($data['categories']),
                'max_active_tickets' => $data['max_active_tickets'],
            ]);
            $technician->categories()->sync($data['categories']);
        });

        AuditLogger::log('technician.updated', 'Memperbarui data teknisi '.$technician->user->name.'.', $technician);
        app(TicketAssignmentService::class)->retryQueuedTickets();

        return redirect()->route('admin.technicians.index')->with('success', 'Data teknisi diperbarui.');
    }

    public function destroy(Technician $technician): RedirectResponse
    {
        $active = $technician->tickets()->whereIn('status', TicketStatus::ACTIVE)->count();
        if ($active > 0) {
            return back()->with('error', 'Teknisi masih memiliki '.$active.' tiket aktif. Selesaikan atau alihkan tiket terlebih dahulu.');
        }

        AuditLogger::log('technician.deleted', 'Menghapus teknisi '.$technician->user->name.'.');
        $technician->user->delete();

        return redirect()->route('admin.technicians.index')->with('success', 'Teknisi berhasil dihapus.');
    }

    public function toggle(Technician $technician): RedirectResponse
    {
        $technician->user->update(['is_active' => ! $technician->user->is_active]);
        if ($technician->user->is_active) {
            app(TicketAssignmentService::class)->retryQueuedTickets();
        }
        AuditLogger::log('technician.toggled', 'Mengubah status aktif teknisi '.$technician->user->name.'.', $technician);

        return back()->with('success', 'Status teknisi diperbarui.');
    }

    private function specializationLabel(array $categoryIds): string
    {
        return str(Category::whereIn('id', $categoryIds)->pluck('name')->implode(', '))->limit(117)->toString();
    }

    private function validated(Request $request, ?Technician $technician = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($technician?->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'max_active_tickets' => ['required', 'integer', 'min:1', 'max:'.config('helpdesk.max_active_tickets')],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['exists:categories,id'],
            'password' => [$technician ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
