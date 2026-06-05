<?php

namespace App\Console\Commands;

use App\Models\DEmpSubAgenda;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * GAP-8: Monitor status queue HOPES sync dan statistik sinkronisasi.
 *
 * Usage:
 *   php artisan hopes:monitor              — tampilkan ringkasan
 *   php artisan hopes:monitor --failed     — list detail yang failed
 *   php artisan hopes:monitor --pending    — list detail yang pending/belum sync
 */
class HopesQueueMonitor extends Command
{
    protected $signature = 'hopes:monitor
                            {--failed : Tampilkan daftar sub-agenda dengan status failed}
                            {--pending : Tampilkan daftar sub-agenda yang belum di-sync (has PPK, not success)}
                            {--limit=20 : Jumlah record yang ditampilkan pada mode --failed/--pending}';

    protected $description = 'Monitor status queue HOPES sync dan statistik sinkronisasi data AHO';

    public function handle()
    {
        $this->printHeader();
        $this->printStats();
        $this->printQueueStats();

        if ($this->option('failed')) {
            $this->printFailedList();
        }

        if ($this->option('pending')) {
            $this->printPendingList();
        }

        if (!$this->option('failed') && !$this->option('pending')) {
            $this->line('');
            $this->line('<fg=cyan>Tips: Gunakan --failed atau --pending untuk detail record.</>');
            $this->line('  php artisan hopes:monitor --failed');
            $this->line('  php artisan hopes:monitor --pending');
        }

        return 0;
    }

    private function printHeader()
    {
        $this->line('');
        $this->info('======================================================');
        $this->info('  HOPES Queue Monitor - Hana on AHO');
        $this->info('  ' . now()->format('Y-m-d H:i:s'));
        $this->info('======================================================');
        $this->line('');
    }

    private function printStats()
    {
        $total    = DEmpSubAgenda::whereNotNull('ppk')->count();
        $success  = DEmpSubAgenda::where('hopes_sync_status', 'success')->count();
        $failed   = DEmpSubAgenda::where('hopes_sync_status', 'failed')->count();
        $pending  = DEmpSubAgenda::where('hopes_sync_status', 'pending')->count();
        $unsynced = DEmpSubAgenda::whereNotNull('ppk')
            ->where(function ($q) {
                $q->whereNull('hopes_sync_status')
                  ->orWhere(function ($q2) {
                      $q2->where('hopes_sync_status', '!=', 'success')
                         ->where('hopes_sync_status', '!=', 'pending');
                  });
            })->count();

        $this->info('[STATISTIK SYNC]');
        $this->table(
            ['Status', 'Jumlah', 'Keterangan'],
            [
                ['Total (ada PPK)', $total,   'Sub-agenda dengan data HOPES'],
                ['Success',         $success,  'Berhasil terkirim ke HOPES'],
                ['Failed',          $failed,   'Gagal setelah semua retry'],
                ['Pending',         $pending,  'Menunggu di queue'],
                ['Belum Sync',      $unsynced, 'PPK ada tapi belum pernah di-sync'],
            ]
        );

        if ($failed > 0) {
            $this->error("  ⚠  Ada {$failed} sub-agenda GAGAL sync ke HOPES!");
            $this->line('  Jalankan: php artisan hopes:monitor --failed');
        }

        if ($unsynced > 0) {
            $this->warn("  ⓘ  Ada {$unsynced} sub-agenda belum tersinkronisasi.");
        }

        if ($failed === 0 && $unsynced === 0) {
            $this->info('  ✓  Semua data sudah tersinkronisasi dengan baik.');
        }

        $this->line('');
    }

    private function printQueueStats()
    {
        $this->info('[QUEUE STATS]');

        try {
            $jobsCount       = DB::table('jobs')->where('queue', 'default')->count();
            $failedJobsCount = DB::table('failed_jobs')
                ->where('payload', 'like', '%PostToHopesJob%')
                ->count();

            $this->table(
                ['Queue', 'Nilai', 'Keterangan'],
                [
                    ['Pending Jobs (queue)', $jobsCount,       'Job menunggu diproses worker'],
                    ['Failed Jobs (HOPES)',  $failedJobsCount, 'Job HOPES di tabel failed_jobs'],
                ]
            );

            if ($jobsCount > 0) {
                $this->warn("  ⓘ  Ada {$jobsCount} job menunggu. Pastikan queue worker aktif:");
                $this->line('     php artisan queue:work --tries=3 --delay=5');
            }

            if ($failedJobsCount > 0) {
                $this->error("  ⚠  Ada {$failedJobsCount} HOPES job di failed_jobs. Jalankan:");
                $this->line('     php artisan queue:retry all');
            }
        } catch (\Exception $e) {
            $this->warn('  Tidak bisa membaca tabel jobs/failed_jobs: ' . $e->getMessage());
        }

        $this->line('');
    }

    private function printFailedList()
    {
        $limit  = (int) $this->option('limit');
        $failed = DEmpSubAgenda::where('hopes_sync_status', 'failed')
            ->with(['agenda' => fn($q) => $q->with('employee')])
            ->latest('hopes_synced_at')
            ->limit($limit)
            ->get();

        $this->info("[DETAIL FAILED (max {$limit})]");

        if ($failed->isEmpty()) {
            $this->line('  Tidak ada sub-agenda dengan status failed.');
            $this->line('');
            return;
        }

        $rows = $failed->map(function ($item) {
            $response = json_decode($item->hopes_response, true);
            $errCode  = $response['response_code'] ?? ($response['error'] ? substr($response['error'], 0, 40) : '-');
            return [
                $item->id,
                $item->ppk ?? '-',
                optional($item->agenda)->employee->fullname ?? '-',
                $item->title,
                $errCode,
                optional($item->hopes_synced_at)->format('Y-m-d H:i') ?? '-',
            ];
        });

        $this->table(
            ['ID', 'PPK', 'Employee', 'Title', 'Error', 'Last Attempt'],
            $rows->toArray()
        );
        $this->line('');
    }

    private function printPendingList()
    {
        $limit   = (int) $this->option('limit');
        $pending = DEmpSubAgenda::whereNotNull('ppk')
            ->where(function ($q) {
                $q->whereNull('hopes_sync_status')
                  ->orWhere('hopes_sync_status', 'pending');
            })
            ->with(['agenda' => fn($q) => $q->with('employee')])
            ->latest('created_at')
            ->limit($limit)
            ->get();

        $this->info("[DETAIL BELUM SYNC / PENDING (max {$limit})]");

        if ($pending->isEmpty()) {
            $this->line('  Tidak ada sub-agenda pending.');
            $this->line('');
            return;
        }

        $rows = $pending->map(function ($item) {
            return [
                $item->id,
                $item->ppk,
                optional($item->agenda)->employee->fullname ?? '-',
                $item->title,
                $item->hopes_sync_status ?? 'null',
                $item->time_out ? 'Ya' : 'Belum Check-Out',
                $item->created_at->format('Y-m-d'),
            ];
        });

        $this->table(
            ['ID', 'PPK', 'Employee', 'Title', 'Status', 'Checkout', 'Tgl Dibuat'],
            $rows->toArray()
        );
        $this->line('');
    }
}
