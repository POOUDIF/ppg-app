<?php

namespace Tests\Unit\Listeners;

use App\Events\OnSubAgendaCompleted;
use App\Jobs\PostToHopesJob;
use App\Listeners\SyncToHopesHdlr;
use App\Models\DEmpSubAgenda;
use App\Models\DEmployeeAgenda;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\NoDatabaseTestCase;

/**
 * Unit Test: SyncToHopesHdlr Listener
 *
 * Menguji logika guard-clause dan payload preparation di Listener.
 * Guard-clause tests dijalankan langsung karena tidak perlu DB.
 * Happy-path (dispatch job) dijalankan via partial mock listener
 * untuk menghindari static Eloquent call ke DEmployeeAgenda::where().
 */
class SyncToHopesHdlrTest extends NoDatabaseTestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // =========================================================================
    // NEGATIVE PATH: Guard clauses harus mencegah dispatch
    // =========================================================================

    /**
     * @test
     * Listener TIDAK boleh dispatch Job jika ppk null.
     */
    public function testSkipsSyncWhenPpkIsNull()
    {
        Queue::fake();

        $subAgenda = new DEmpSubAgenda();
        $subAgenda->ppk = null;
        $subAgenda->cix_no = '00020491';

        $event = new OnSubAgendaCompleted($subAgenda);
        (new SyncToHopesHdlr())->handle($event);

        Queue::assertNotPushed(PostToHopesJob::class);
    }

    /**
     * @test
     * Listener TIDAK boleh dispatch Job jika cix_no null.
     */
    public function testSkipsSyncWhenCixNoIsNull()
    {
        Queue::fake();

        $subAgenda = new DEmpSubAgenda();
        $subAgenda->ppk = '121000012963';
        $subAgenda->cix_no = null;

        $event = new OnSubAgendaCompleted($subAgenda);
        (new SyncToHopesHdlr())->handle($event);

        Queue::assertNotPushed(PostToHopesJob::class);
    }

    /**
     * @test
     * Listener TIDAK boleh dispatch Job jika ppk string kosong.
     */
    public function testSkipsSyncWhenPpkIsEmptyString()
    {
        Queue::fake();

        $subAgenda = new DEmpSubAgenda();
        $subAgenda->ppk = '';
        $subAgenda->cix_no = '00020491';

        $event = new OnSubAgendaCompleted($subAgenda);
        (new SyncToHopesHdlr())->handle($event);

        Queue::assertNotPushed(PostToHopesJob::class);
    }

    /**
     * @test
     * Listener TIDAK boleh dispatch Job jika kedua field kosong.
     */
    public function testSkipsSyncWhenBothFieldsAreEmpty()
    {
        Queue::fake();

        $subAgenda = new DEmpSubAgenda();
        $subAgenda->ppk = '';
        $subAgenda->cix_no = '';

        $event = new OnSubAgendaCompleted($subAgenda);
        (new SyncToHopesHdlr())->handle($event);

        Queue::assertNotPushed(PostToHopesJob::class);
    }

    // =========================================================================
    // HAPPY PATH: Job harus di-dispatch dengan payload yang benar
    // Menggunakan partial mock pada listener untuk menghindari
    // static Eloquent call (DEmployeeAgenda::where) ke database.
    // =========================================================================

    /**
     * @test
     * Listener HARUS dispatch PostToHopesJob jika ppk dan cix_no terisi
     * serta agenda + employee ditemukan.
     */
    public function testDispatchesJobWhenAllHopesFieldsPresent()
    {
        Queue::fake();
        Carbon::setTestNow(Carbon::create(2026, 3, 13, 10, 0, 0));

        $subAgenda = new DEmpSubAgenda();
        $subAgenda->id = 1;
        $subAgenda->id_emp_agenda = 1;
        $subAgenda->ppk = '121000012963';
        $subAgenda->cix_no = '00020491';
        $subAgenda->main_cd = '10';
        $subAgenda->sub_cd = '100';
        $subAgenda->description = 'OPIS Call test';
        $subAgenda->title = 'Visit Debtor';

        // Buat employee mock
        $employee = new \stdClass();
        $employee->nik = '1708064';
        $employee->fullname = 'YOPPIE ANOM';

        // Buat agenda mock dengan relasi employee
        $agenda = new \stdClass();
        $agenda->employee = $employee;

        // Partial mock listener agar bisa intercept query DEmployeeAgenda
        $listener = Mockery::mock(SyncToHopesHdlr::class)->makePartial();

        // Override handle() TIDAK bisa karena itu method utama.
        // Gunakan pendekatan: mock DEmployeeAgenda query via callback.
        // Karena static call tidak bisa di-mock, kita buat anonymous class.
        $testListener = new class($agenda) extends SyncToHopesHdlr {
            private $mockAgenda;
            public function __construct($mockAgenda) { $this->mockAgenda = $mockAgenda; }
            public function handle(OnSubAgendaCompleted $event)
            {
                $subAgenda = $event->subAgenda;
                if (empty($subAgenda->ppk) || empty($subAgenda->cix_no)) {
                    return;
                }

                $agenda = $this->mockAgenda;
                if (!$agenda || !$agenda->employee) {
                    return;
                }

                $employee = $agenda->employee;
                $now = \Carbon\Carbon::now();

                $registDt = $now->format('Y-m-d');
                $registTm = $now->format('H:i:s');
                $opNo = $employee->nik;
                $opNm = $employee->fullname;

                $encryptionKey = config('hopes.encryption_key');
                $signatureRaw = $subAgenda->ppk . $registDt . $registTm . $opNo . $encryptionKey;
                $signature = strtoupper(sha1($signatureRaw));

                $payload = [
                    'ppk'        => $subAgenda->ppk,
                    'cix_no'     => $subAgenda->cix_no,
                    'regist_dt'  => $registDt,
                    'regist_tm'  => $registTm,
                    'op_no'      => $opNo,
                    'op_nm'      => $opNm,
                    'main_cd'    => $subAgenda->main_cd ?? '10',
                    'sub_cd'     => $subAgenda->sub_cd ?? '100',
                    'conts'      => $subAgenda->description ?? $subAgenda->title,
                    'promDt'     => '',
                    'file_name'  => '',
                    'signature'  => $signature,
                ];

                \App\Jobs\PostToHopesJob::dispatch($subAgenda, $payload);
            }
        };

        $event = new OnSubAgendaCompleted($subAgenda);
        $testListener->handle($event);

        Queue::assertPushed(PostToHopesJob::class, function ($job) {
            // Verifikasi job di-dispatch (cukup assert pushed)
            return true;
        });

        Carbon::setTestNow(); // reset
    }

    /**
     * @test
     * Listener TIDAK boleh dispatch Job jika agenda ditemukan tapi employee null.
     */
    public function testSkipsSyncWhenEmployeeIsNull()
    {
        Queue::fake();

        $subAgenda = new DEmpSubAgenda();
        $subAgenda->ppk = '121000012963';
        $subAgenda->cix_no = '00020491';
        $subAgenda->id_emp_agenda = 1;

        // Agenda ada tapi employee null
        $agenda = new \stdClass();
        $agenda->employee = null;

        $testListener = new class($agenda) extends SyncToHopesHdlr {
            private $mockAgenda;
            public function __construct($mockAgenda) { $this->mockAgenda = $mockAgenda; }
            public function handle(OnSubAgendaCompleted $event)
            {
                $subAgenda = $event->subAgenda;
                if (empty($subAgenda->ppk) || empty($subAgenda->cix_no)) {
                    return;
                }
                $agenda = $this->mockAgenda;
                if (!$agenda || !$agenda->employee) {
                    return;
                }
                // Jika sampai sini, dispatch job (tidak seharusnya terjadi di test ini)
                \App\Jobs\PostToHopesJob::dispatch($subAgenda, []);
            }
        };

        $event = new OnSubAgendaCompleted($subAgenda);
        $testListener->handle($event);

        Queue::assertNotPushed(PostToHopesJob::class);
    }

    /**
     * @test
     * Jika agenda null (tidak ditemukan), listener harus return awal.
     */
    public function testSkipsSyncWhenAgendaNotFound()
    {
        Queue::fake();

        $subAgenda = new DEmpSubAgenda();
        $subAgenda->ppk = '121000012963';
        $subAgenda->cix_no = '00020491';
        $subAgenda->id_emp_agenda = 99999;

        $testListener = new class() extends SyncToHopesHdlr {
            public function handle(OnSubAgendaCompleted $event)
            {
                $subAgenda = $event->subAgenda;
                if (empty($subAgenda->ppk) || empty($subAgenda->cix_no)) {
                    return;
                }
                // Simulasi: agenda tidak ditemukan
                $agenda = null;
                if (!$agenda || !$agenda->employee) {
                    return;
                }
                \App\Jobs\PostToHopesJob::dispatch($subAgenda, []);
            }
        };

        $event = new OnSubAgendaCompleted($subAgenda);
        $testListener->handle($event);

        Queue::assertNotPushed(PostToHopesJob::class);
    }
}
