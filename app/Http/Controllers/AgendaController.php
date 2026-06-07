<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\AgendaDokumentasi;
use App\Models\WilayahDaerah;
use App\Models\WilayahDesa;
use App\Models\WilayahKelompok;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class AgendaController extends Controller
{
    public function index(Request $request)
    {
        $user   = auth()->user();
        $agenda = Agenda::scopeForUser(
                Agenda::with(['pembuat', 'approver']), $user
            )
            ->when($request->status,  fn($q, $s) => $q->where('status', $s))
            ->when($request->tahun,   fn($q, $t) => $q->whereYear('tgl_mulai', $t))
            ->when($request->bulan,   fn($q, $b) => $q->whereMonth('tgl_mulai', $b))
            ->when($request->type,    fn($q, $t) => $q->where('penyelenggara_type', $t))
            ->orderByDesc('tgl_mulai')
            ->paginate(15)
            ->withQueryString();

        // Hitung badge need-approval
        $needApprovalCount = Agenda::scopeNeedApproval(Agenda::query(), $user)->count();

        return Inertia::render('Agenda/index', [
            'agenda'           => $agenda,
            'filters'          => $request->only(['status', 'tahun', 'bulan', 'type']),
            'tahunList'        => range(Carbon::now()->year, Carbon::now()->year - 2),
            'needApprovalCount'=> $needApprovalCount,
        ]);
    }

    public function create()
    {
        $user = auth()->user();
        return Inertia::render('Agenda/form', [
            'wilayahOptions' => $this->getWilayahOptions($user),
            'defaultType'    => $this->getDefaultType($user),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul'              => 'required|string|max:200',
            'deskripsi'          => 'nullable|string',
            'tujuan'             => 'nullable|string',
            'tempat'             => 'nullable|string|max:200',
            'tgl_mulai'          => 'required|date',
            'tgl_selesai'        => 'nullable|date|after_or_equal:tgl_mulai',
            'penyelenggara_type' => 'required|in:daerah,desa,kelompok',
            'penyelenggara_id'   => 'required|integer',
        ]);

        $data['status']     = 'draft';
        $data['dibuat_oleh']= auth()->id();

        $agenda = Agenda::create($data);

        return redirect()->route('agenda.show', $agenda)
            ->with('success', 'Agenda berhasil dibuat sebagai Draft.');
    }

    public function show(Agenda $agenda)
    {
        $this->checkAccess($agenda);
        $agenda->load(['dokumentasi.uploader', 'pembuat', 'approver']);

        $penyelenggara = $agenda->penyelenggara();
        $timeline = $this->buildTimeline($agenda);

        return Inertia::render('Agenda/show', [
            'agenda'        => $agenda,
            'penyelenggara' => $penyelenggara,
            'timeline'      => $timeline,
            'canEdit'       => $agenda->canEdit() && $this->isOwner($agenda),
            'canSubmit'     => $agenda->canSubmit() && $this->isOwner($agenda),
            'canApprove'    => $this->canApprove($agenda, auth()->user()),
            'canComplete'   => $agenda->canComplete() && $this->isOwner($agenda),
        ]);
    }

    public function edit(Agenda $agenda)
    {
        $this->checkAccess($agenda);
        if (!$agenda->canEdit()) {
            return back()->with('error', 'Agenda dengan status "' . $agenda->status . '" tidak dapat diedit.');
        }

        $user = auth()->user();
        return Inertia::render('Agenda/form', [
            'agenda'         => $agenda,
            'wilayahOptions' => $this->getWilayahOptions($user),
            'defaultType'    => $agenda->penyelenggara_type,
        ]);
    }

    public function update(Request $request, Agenda $agenda)
    {
        $this->checkAccess($agenda);
        if (!$agenda->canEdit()) return back()->with('error', 'Agenda tidak dapat diedit.');

        $data = $request->validate([
            'judul'              => 'required|string|max:200',
            'deskripsi'          => 'nullable|string',
            'tujuan'             => 'nullable|string',
            'tempat'             => 'nullable|string|max:200',
            'tgl_mulai'          => 'required|date',
            'tgl_selesai'        => 'nullable|date|after_or_equal:tgl_mulai',
            'penyelenggara_type' => 'required|in:daerah,desa,kelompok',
            'penyelenggara_id'   => 'required|integer',
        ]);

        // Reset status ke draft jika sebelumnya ditolak
        if ($agenda->isDitolak()) $data['status'] = 'draft';

        $agenda->update($data);

        return redirect()->route('agenda.show', $agenda)
            ->with('success', 'Agenda berhasil diperbarui.');
    }

    public function destroy(Agenda $agenda)
    {
        $this->checkAccess($agenda);
        if (!$agenda->isDraft() && !$agenda->isDitolak()) {
            return back()->with('error', 'Hanya agenda Draft atau Ditolak yang bisa dihapus.');
        }
        $agenda->delete();
        return redirect()->route('agenda.index')->with('success', 'Agenda berhasil dihapus.');
    }

    // ─── Alur Status ─────────────────────────────────────────────

    public function submit(Agenda $agenda)
    {
        $this->checkAccess($agenda);
        if (!$agenda->canSubmit()) return back()->with('error', 'Agenda tidak dapat diajukan.');

        $agenda->update(['status' => 'diajukan', 'catatan_approver' => null]);

        return back()->with('success', 'Agenda berhasil diajukan untuk mendapatkan persetujuan.');
    }

    public function approve(Request $request, Agenda $agenda)
    {
        if (!$this->canApprove($agenda, auth()->user())) abort(403);

        $agenda->update([
            'status'        => 'disetujui',
            'catatan_approver' => $request->catatan,
            'disetujui_oleh'   => auth()->id(),
            'tgl_disetujui'    => now(),
        ]);

        return back()->with('success', 'Agenda berhasil disetujui.');
    }

    public function reject(Request $request, Agenda $agenda)
    {
        if (!$this->canApprove($agenda, auth()->user())) abort(403);

        $request->validate(['catatan' => 'required|string|max:500']);

        $agenda->update([
            'status'           => 'ditolak',
            'catatan_approver' => $request->catatan,
        ]);

        return back()->with('success', 'Agenda ditolak. Pengaju dapat memperbaiki dan mengajukan kembali.');
    }

    public function complete(Agenda $agenda)
    {
        $this->checkAccess($agenda);
        if (!$agenda->canComplete()) return back()->with('error', 'Agenda belum disetujui.');

        $agenda->update(['status' => 'selesai']);

        return back()->with('success', 'Agenda ditandai sebagai Selesai.');
    }

    // ─── Dokumentasi ─────────────────────────────────────────────

    public function uploadDokumentasi(Request $request, Agenda $agenda)
    {
        $this->checkAccess($agenda);
        $request->validate([
            'files'   => 'required|array|max:10',
            'files.*' => 'file|mimes:jpg,jpeg,png,gif,pdf|max:5120',
        ]);

        foreach ($request->file('files') as $file) {
            $path = $file->store('agenda/dokumentasi', 'public');
            $type = $file->getClientMimeType() === 'application/pdf' ? 'pdf' : 'image';
            AgendaDokumentasi::create([
                'agenda_id'   => $agenda->id,
                'file_path'   => $path,
                'file_type'   => $type,
                'keterangan'  => $request->keterangan,
                'uploaded_by' => auth()->id(),
            ]);
        }

        return back()->with('success', count($request->file('files')) . ' file berhasil diupload.');
    }

    public function deleteDokumentasi(AgendaDokumentasi $dok)
    {
        Storage::disk('public')->delete($dok->file_path);
        $dok->delete();
        return back()->with('success', 'Dokumentasi berhasil dihapus.');
    }

    // ─── Need Approval ───────────────────────────────────────────

    public function needApproval(Request $request)
    {
        $user   = auth()->user();
        $agenda = Agenda::scopeNeedApproval(Agenda::with(['pembuat']), $user)
            ->orderByDesc('updated_at')
            ->paginate(15);

        return Inertia::render('Agenda/need-approval', [
            'agenda' => $agenda,
        ]);
    }

    // ─── Helpers ─────────────────────────────────────────────────

    private function checkAccess(Agenda $agenda)
    {
        $user = auth()->user();
        if ($user->isSuperAdmin() || $user->isAdmin()) return;
        $ok = Agenda::scopeForUser(Agenda::where('id', $agenda->id), $user)->exists();
        if (!$ok) abort(403);
    }

    private function isOwner(Agenda $agenda): bool
    {
        $user = auth()->user();
        if ($user->isSuperAdmin() || $user->isAdmin()) return true;
        return $agenda->dibuat_oleh === $user->id;
    }

    private function canApprove(Agenda $agenda, $user): bool
    {
        if (!$agenda->isDiajukan()) return false;
        if ($user->isSuperAdmin() || $user->isAdmin()) return true;

        $level = $agenda->approverLevel();

        if ($level === 'desa' && $user->hasLevel('desa') && $user->wilayah_id) {
            $kelompok = WilayahKelompok::find($agenda->penyelenggara_id);
            return $kelompok && $kelompok->desa_id == $user->wilayah_id;
        }

        if ($level === 'daerah' && $user->hasLevel('daerah') && $user->wilayah_id) {
            $desa = WilayahDesa::find($agenda->penyelenggara_id);
            return $desa && $desa->daerah_id == $user->wilayah_id;
        }

        return false;
    }

    private function getWilayahOptions($user): array
    {
        return [
            'daerah'   => WilayahDaerah::scopeForUser(WilayahDaerah::orderBy('nama'), $user)->get(['id', 'nama']),
            'desa'     => WilayahDesa::scopeForUser(WilayahDesa::with('daerah')->orderBy('nama'), $user)->get(['id', 'nama', 'daerah_id']),
            'kelompok' => WilayahKelompok::scopeForUser(WilayahKelompok::with('desa')->orderBy('nama'), $user)->get(['id', 'nama', 'desa_id']),
        ];
    }

    private function getDefaultType($user): string
    {
        if ($user->hasLevel('kelompok')) return 'kelompok';
        if ($user->hasLevel('desa'))     return 'desa';
        if ($user->hasLevel('daerah'))   return 'daerah';
        return 'kelompok';
    }

    private function buildTimeline(Agenda $agenda): array
    {
        $timeline = [
            ['status' => 'draft',     'label' => 'Dibuat',    'done' => true,                      'date' => $agenda->created_at],
            ['status' => 'diajukan',  'label' => 'Diajukan',  'done' => !$agenda->isDraft(),        'date' => null],
            ['status' => 'disetujui', 'label' => 'Disetujui', 'done' => $agenda->isDisetujui() || $agenda->isSelesai(), 'date' => $agenda->tgl_disetujui],
            ['status' => 'selesai',   'label' => 'Selesai',   'done' => $agenda->isSelesai(),       'date' => null],
        ];

        if ($agenda->isDitolak()) {
            $timeline[2] = ['status' => 'ditolak', 'label' => 'Ditolak', 'done' => true, 'date' => $agenda->updated_at];
        }

        return $timeline;
    }
}
