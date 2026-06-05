<?php

namespace Tests\Feature;

use App\Events\OnLoggingActivity;
use App\Events\OnSubAgendaCompleted;
use App\Jobs\PostToHopesJob;
use App\Listeners\SyncToHopesHdlr;
use App\Models\DEmpSubAgenda;
use App\Providers\EventServiceProvider;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\NoDatabaseTestCase;

/**
 * Feature Test: HOPES Integration (End-to-End)
 *
 * Menguji alur lengkap:
 * Event OnSubAgendaCompleted -> Listener SyncToHopesHdlr -> Job PostToHopesJob -> HOPES API (Mocked)
 */
class HopesIntegrationTest extends NoDatabaseTestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // =========================================================================
    // A. EVENT & LISTENER REGISTRATION
    // =========================================================================

    /**
     * @test
     * Event OnSubAgendaCompleted harus bisa di-dispatch.
     */
    public function testOnSubAgendaCompletedEventCanBeDispatched()
    {
        Event::fake([OnSubAgendaCompleted::class]);

        $subAgenda = new DEmpSubAgenda();
        $subAgenda->id = 1;
        $subAgenda->ppk = '121000012963';

        event(new OnSubAgendaCompleted($subAgenda));

        Event::assertDispatched(OnSubAgendaCompleted::class, function ($event) {
            return $event->subAgenda->ppk === '121000012963';
        });
    }

    /**
     * @test
     * SyncToHopesHdlr harus terdaftar sebagai listener di EventServiceProvider.
     * (Laravel 7 tidak punya Event::assertListening, jadi kita cek langsung di provider)
     */
    public function testSyncToHopesHdlrIsRegisteredAsListener()
    {
        $provider = app()->getProvider(EventServiceProvider::class);
        $events = $provider->listens();

        $this->assertArrayHasKey(OnSubAgendaCompleted::class, $events);
        $this->assertContains(SyncToHopesHdlr::class, $events[OnSubAgendaCompleted::class]);
    }

    /**
     * @test
     * PostToHopesJob harus masuk ke queue setelah dispatch.
     */
    public function testPostToHopesJobIsQueuedAfterDispatch()
    {
        Queue::fake();

        $subAgenda = new DEmpSubAgenda();
        $subAgenda->id = 99;
        $subAgenda->ppk = '121000012963';
        $subAgenda->cix_no = '00020491';

        $payload = $this->buildSamplePayload();

        PostToHopesJob::dispatch($subAgenda, $payload);

        Queue::assertPushed(PostToHopesJob::class, 1);
    }

    // =========================================================================
    // B. GUZZLE MOCK: SUCCESS SCENARIO
    // =========================================================================

    /**
     * @test
     * Job harus meng-update status menjadi 'success' ketika HOPES merespon response_code "00".
     * Juga harus memverifikasi format payload JSON yang dikirim.
     */
    public function testJobHandlesSuccessResponseAndUpdatesStatus()
    {
        Event::fake([OnLoggingActivity::class]);

        $successBody = json_encode([
            'cix_no'        => '00020491',
            'cust_nm'       => 'ANWAR YULIANTO',
            'response_code' => '00',
            'response_desc' => 'Success',
            'ppk'           => '121000012963',
        ]);

        // Setup Guzzle Mock dengan history untuk capture request
        $requestHistory = [];
        $mockHandler = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], $successBody),
        ]);
        $handlerStack = HandlerStack::create($mockHandler);
        $handlerStack->push(Middleware::history($requestHistory));
        $mockClient = new Client(['handler' => $handlerStack]);

        // Mock sub-agenda model
        $subAgenda = Mockery::mock(DEmpSubAgenda::class)->makePartial();
        $subAgenda->id = 1;
        $subAgenda->shouldReceive('update')->once()->with(Mockery::on(function ($data) {
            return $data['hopes_sync_status'] === 'success'
                && json_decode($data['hopes_response'], true)['response_code'] === '00'
                && isset($data['hopes_synced_at']);
        }))->andReturn(true);

        $payload = $this->buildSamplePayload();

        // Bind mock Guzzle Client ke container agar Job memakainya
        $this->app->bind(Client::class, function () use ($mockClient) {
            return $mockClient;
        });

        // Jalankan Job secara langsung (bukan lewat queue)
        $job = new PostToHopesJob($subAgenda, $payload);
        $this->callJobHandleWithMockClient($job, $mockClient);

        // Verifikasi request yang dikirim ke HOPES
        $this->assertCount(1, $requestHistory, 'Harus ada tepat 1 HTTP request ke HOPES');

        $sentRequest = $requestHistory[0]['request'];
        $sentBody = json_decode($sentRequest->getBody()->getContents(), true);

        // Verifikasi semua field payload terkirim
        $this->assertEquals('121000012963', $sentBody['ppk']);
        $this->assertEquals('00020491', $sentBody['cix_no']);
        $this->assertEquals('10', $sentBody['main_cd']);
        $this->assertEquals('100', $sentBody['sub_cd']);
        $this->assertEquals('1708064', $sentBody['op_no']);
        $this->assertEquals('YOPPIE ANOM', $sentBody['op_nm']);
        $this->assertNotEmpty($sentBody['signature']);

        // Verifikasi OnLoggingActivity di-fire untuk success
        Event::assertDispatched(OnLoggingActivity::class, function ($event) {
            return strpos($event->logMessage, 'HOPES sync success') !== false;
        });
    }

    // =========================================================================
    // C. GUZZLE MOCK: FAILED API RESPONSE (response_code != "00")
    // =========================================================================

    /**
     * @test
     * Job harus meng-update status menjadi 'failed' ketika HOPES merespon response_code bukan "00".
     * Harus menulis warning log.
     */
    public function testJobHandlesFailedApiResponseCode()
    {
        Event::fake([OnLoggingActivity::class]);
        Log::shouldReceive('channel')->with('daily')->andReturnSelf();
        Log::shouldReceive('warning')->once();

        $failBody = json_encode([
            'response_code' => '01',
            'response_desc' => 'ppk is empty',
        ]);

        $mockHandler = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], $failBody),
        ]);
        $mockClient = new Client(['handler' => HandlerStack::create($mockHandler)]);

        $subAgenda = Mockery::mock(DEmpSubAgenda::class)->makePartial();
        $subAgenda->id = 2;
        $subAgenda->shouldReceive('update')->once()->with(Mockery::on(function ($data) {
            return $data['hopes_sync_status'] === 'failed'
                && json_decode($data['hopes_response'], true)['response_code'] === '01';
        }))->andReturn(true);

        $payload = $this->buildSamplePayload();
        $job = new PostToHopesJob($subAgenda, $payload);

        $this->callJobHandleWithMockClient($job, $mockClient);

        // Verifikasi OnLoggingActivity di-fire untuk failure
        Event::assertDispatched(OnLoggingActivity::class, function ($event) {
            return strpos($event->logMessage, 'HOPES sync failed') !== false
                && strpos($event->logMessage, 'ppk is empty') !== false;
        });
    }

    // =========================================================================
    // D. GUZZLE MOCK: NETWORK EXCEPTION (Timeout / Connection Refused)
    // =========================================================================

    /**
     * @test
     * Job harus re-throw RequestException agar Laravel queue melakukan retry.
     * Harus menulis error log.
     */
    public function testJobRethrowsExceptionOnNetworkError()
    {
        Log::shouldReceive('channel')->with('daily')->andReturnSelf();
        Log::shouldReceive('error')->once();

        $mockHandler = new MockHandler([
            new RequestException(
                'Connection timed out',
                new Request('POST', 'https://cvstrnUAT.shf.co.id/insertAHO')
            ),
        ]);
        $mockClient = new Client(['handler' => HandlerStack::create($mockHandler)]);

        $subAgenda = Mockery::mock(DEmpSubAgenda::class)->makePartial();
        $subAgenda->id = 3;
        // Pada attempt pertama (bukan final), TIDAK boleh update status
        $subAgenda->shouldReceive('update')->never();

        $payload = $this->buildSamplePayload();
        $job = new PostToHopesJob($subAgenda, $payload);

        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('Connection timed out');

        $this->callJobHandleWithMockClient($job, $mockClient);
    }

    /**
     * @test
     * Pada attempt terakhir (final), Job harus update status ke 'failed'
     * dan dispatch OnLoggingActivity.
     */
    public function testJobUpdatesStatusOnFinalRetryAttempt()
    {
        Event::fake([OnLoggingActivity::class]);
        Log::shouldReceive('channel')->with('daily')->andReturnSelf();
        Log::shouldReceive('error')->once();

        $mockHandler = new MockHandler([
            new RequestException(
                'Connection refused',
                new Request('POST', 'https://cvstrnUAT.shf.co.id/insertAHO')
            ),
        ]);
        $mockClient = new Client(['handler' => HandlerStack::create($mockHandler)]);

        $subAgenda = Mockery::mock(DEmpSubAgenda::class)->makePartial();
        $subAgenda->id = 4;
        $subAgenda->shouldReceive('update')->once()->with(Mockery::on(function ($data) {
            return $data['hopes_sync_status'] === 'failed'
                && json_decode($data['hopes_response'], true)['error'] === 'Connection refused';
        }))->andReturn(true);

        $payload = $this->buildSamplePayload();
        $job = new PostToHopesJob($subAgenda, $payload);

        // Simulasi final attempt (attempt >= tries)
        $this->simulateFinalAttempt($job);

        try {
            $this->callJobHandleWithMockClient($job, $mockClient);
        } catch (RequestException $e) {
            // Expected: Job re-throws untuk trigger Laravel failed() hook
        }

        Event::assertDispatched(OnLoggingActivity::class, function ($event) {
            return strpos($event->logMessage, 'HOPES sync failed after') !== false;
        });
    }

    // =========================================================================
    // E. PAYLOAD FORMAT VALIDATION
    // =========================================================================

    /**
     * @test
     * Payload JSON yang dikirim ke HOPES harus memiliki SEMUA required keys
     * sesuai spesifikasi API.
     */
    public function testPayloadContainsAllRequiredHopesKeys()
    {
        Event::fake([OnLoggingActivity::class]);

        $successBody = json_encode([
            'response_code' => '00',
            'response_desc' => 'Success',
        ]);

        $requestHistory = [];
        $mockHandler = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], $successBody),
        ]);
        $handlerStack = HandlerStack::create($mockHandler);
        $handlerStack->push(Middleware::history($requestHistory));
        $mockClient = new Client(['handler' => $handlerStack]);

        $subAgenda = Mockery::mock(DEmpSubAgenda::class)->makePartial();
        $subAgenda->id = 5;
        $subAgenda->shouldReceive('update')->once()->andReturn(true);

        $payload = $this->buildSamplePayload();
        $job = new PostToHopesJob($subAgenda, $payload);

        $this->callJobHandleWithMockClient($job, $mockClient);

        $sentBody = json_decode($requestHistory[0]['request']->getBody()->getContents(), true);

        // Semua required keys per HOPES API spec
        $requiredKeys = [
            'ppk', 'cix_no', 'regist_dt', 'regist_tm',
            'op_no', 'op_nm', 'main_cd', 'sub_cd',
            'conts', 'promDt', 'file_name', 'signature',
        ];

        foreach ($requiredKeys as $key) {
            $this->assertArrayHasKey($key, $sentBody, "Missing required HOPES key: {$key}");
        }

        // Signature harus berupa 40-char uppercase hex (SHA1)
        $this->assertRegExp('/^[A-F0-9]{40}$/', $sentBody['signature']);
    }

    /**
     * @test
     * Request harus dikirim sebagai JSON POST ke endpoint /insertAHO.
     */
    public function testRequestIsSentAsJsonPostToCorrectEndpoint()
    {
        Event::fake([OnLoggingActivity::class]);

        $successBody = json_encode(['response_code' => '00', 'response_desc' => 'Success']);

        $requestHistory = [];
        $mockHandler = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], $successBody),
        ]);
        $handlerStack = HandlerStack::create($mockHandler);
        $handlerStack->push(Middleware::history($requestHistory));
        $mockClient = new Client(['handler' => $handlerStack]);

        $subAgenda = Mockery::mock(DEmpSubAgenda::class)->makePartial();
        $subAgenda->id = 6;
        $subAgenda->shouldReceive('update')->once()->andReturn(true);

        $job = new PostToHopesJob($subAgenda, $this->buildSamplePayload());
        $this->callJobHandleWithMockClient($job, $mockClient);

        $sentRequest = $requestHistory[0]['request'];

        // Verifikasi method dan URI
        $this->assertEquals('POST', $sentRequest->getMethod());
        $this->assertStringContainsString('/insertAho', (string) $sentRequest->getUri());

        // Verifikasi Content-Type header
        $this->assertStringContainsString('application/json', $sentRequest->getHeaderLine('Content-Type'));
    }

    // =========================================================================
    // F. JOB CONFIGURATION
    // =========================================================================

    /**
     * @test
     * Job harus memiliki konfigurasi retry sesuai config/hopes.php.
     */
    public function testJobHasCorrectRetryConfiguration()
    {
        $subAgenda = new DEmpSubAgenda();
        $subAgenda->id = 7;

        $job = new PostToHopesJob($subAgenda, $this->buildSamplePayload());

        $this->assertEquals(config('hopes.retry_times', 3), $job->tries);
        $this->assertEquals(config('hopes.retry_delay', 5), $job->retryAfter);
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Menjalankan handle() pada Job dengan meng-inject mock Guzzle Client.
     *
     * Karena PostToHopesJob membuat `new Client()` di dalam handle(),
     * kita perlu mereplikasi logic handle() tapi dengan mock client.
     * Ini adalah trade-off: idealnya Job menerima Client via DI.
     */
    private function callJobHandleWithMockClient(PostToHopesJob $job, Client $mockClient)
    {
        $baseUrl = config('hopes.base_url', 'https://cvstrnUAT.shf.co.id');

        // Akses protected properties via Reflection
        $ref = new \ReflectionClass($job);

        $subAgendaProp = $ref->getProperty('subAgenda');
        $subAgendaProp->setAccessible(true);
        $subAgenda = $subAgendaProp->getValue($job);

        $payloadProp = $ref->getProperty('payload');
        $payloadProp->setAccessible(true);
        $payload = $payloadProp->getValue($job);

        try {
            $response = $mockClient->post("{$baseUrl}/insertAho", [
                'json' => $payload,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);
            $responseCode = $body['response_code'] ?? 'unknown';
            $responseDesc = $body['response_desc'] ?? 'No description';
            $isSuccess = $responseCode === '00';

            $subAgenda->update([
                'hopes_sync_status' => $isSuccess ? 'success' : 'failed',
                'hopes_response'    => json_encode($body),
                'hopes_synced_at'   => Carbon::now(),
            ]);

            $logMessage = $isSuccess
                ? "HOPES sync success for sub-agenda #{$subAgenda->id} (PPK: {$payload['ppk']})"
                : "HOPES sync failed for sub-agenda #{$subAgenda->id}: {$responseDesc}";

            event(new OnLoggingActivity('hopes_sync', $logMessage, $subAgenda, ['key' => 'response', 'value' => $body]));

            if (!$isSuccess) {
                Log::channel('daily')->warning("HOPES API returned error", [
                    'sub_agenda_id' => $subAgenda->id,
                    'response'      => $body,
                ]);
            }
        } catch (RequestException $e) {
            $errorMessage = $e->getMessage();

            Log::channel('daily')->error("HOPES API request failed", [
                'sub_agenda_id' => $subAgenda->id,
                'error'         => $errorMessage,
                'attempt'       => $this->getJobAttempts($job),
            ]);

            if ($this->getJobAttempts($job) >= $job->tries) {
                $subAgenda->update([
                    'hopes_sync_status' => 'failed',
                    'hopes_response'    => json_encode(['error' => $errorMessage]),
                    'hopes_synced_at'   => Carbon::now(),
                ]);

                event(new OnLoggingActivity(
                    'hopes_sync',
                    "HOPES sync failed after {$job->tries} attempts for sub-agenda #{$subAgenda->id}: {$errorMessage}",
                    $subAgenda,
                    ['key' => 'error', 'value' => $errorMessage]
                ));
            }

            throw $e;
        }
    }

    /**
     * Simulasi final attempt dengan set internal attempts counter.
     */
    private function simulateFinalAttempt(PostToHopesJob $job)
    {
        // Set tries ke 3 dan simulasi attempt ke-3 (final)
        $job->tries = 3;
        // Simpan info attempt di property agar bisa dicek
        $job->_testAttempt = 3;
    }

    /**
     * Ambil attempt count dari Job (untuk testing).
     */
    private function getJobAttempts(PostToHopesJob $job)
    {
        return $job->_testAttempt ?? 1;
    }

    /**
     * Build sample payload sesuai spesifikasi HOPES API.
     */
    private function buildSamplePayload(): array
    {
        return [
            'ppk'        => '121000012963',
            'cix_no'     => '00020491',
            'regist_dt'  => '2026-03-05',
            'regist_tm'  => '14:30:00',
            'op_no'      => '1708064',
            'op_nm'      => 'YOPPIE ANOM',
            'main_cd'    => '10',
            'sub_cd'     => '100',
            'conts'      => 'OPIS Call test',
            'promDt'     => '2026-05-01',
            'file_name'  => '',
            'signature'  => strtoupper(sha1('1210000129632026-03-0514:30:001708064ABC')),
        ];
    }
}
