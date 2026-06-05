<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Console\Command;

class HopesManualTest extends Command
{
    protected $signature = 'hopes:test
                            {--endpoint=all : Endpoint to test (selectCust, insertAHO, all)}
                            {--ppk=121000012963 : PPK (contract number)}
                            {--cix_no=00020491 : Customer number}
                            {--op_no=1708064 : Operator ID (NIK)}
                            {--op_nm=YOPPIE ANOM : Operator name}
                            {--main_cd=10 : Main visit code}
                            {--sub_cd=100 : Sub visit code}
                            {--conts=OPIS Call test : Visit contents/notes}
                            {--file_name=- : OPIS link address}
                            {--promDt= : Promise date (yyyy-MM-dd)}';

    protected $description = 'Manual integration test ke API HOPES UAT (selectCust & insertAHO)';

    public function handle()
    {
        $baseUrl = config('hopes.base_url');
        $encryptionKey = config('hopes.encryption_key');
        $screenId = config('hopes.screen_id', 'OPIS');
        $timeout = config('hopes.timeout', 30);
        $endpoint = $this->option('endpoint');

        $this->info('==========================================================');
        $this->info('  HOPES API Manual Test - Hana on AHO Service');
        $this->info('==========================================================');
        $this->line('');

        // Show config
        $this->info('[CONFIG]');
        $this->table(['Key', 'Value'], [
            ['Base URL', $baseUrl],
            ['Encryption Key', $encryptionKey],
            ['Screen ID', $screenId],
            ['Timeout', $timeout . 's'],
            ['Retry Times', config('hopes.retry_times', 3)],
            ['Retry Delay', config('hopes.retry_delay', 5) . 's'],
        ]);
        $this->line('');

        // Build common params
        $now = Carbon::now();
        $registDt = $now->format('Y-m-d');
        $registTm = $now->format('H:i:s');
        $ppk = $this->option('ppk');
        $opNo = $this->option('op_no');

        // Generate signature
        $signatureRaw = $ppk . $registDt . $registTm . $opNo . $encryptionKey;
        $signature = strtoupper(sha1($signatureRaw));

        $this->info('[SIGNATURE]');
        $this->table(['Key', 'Value'], [
            ['Raw String', $signatureRaw],
            ['SHA1 Result', $signature],
            ['Timestamp', $now->toDateTimeString()],
        ]);
        $this->line('');

        $client = new Client([
            'timeout' => $timeout,
            'verify'  => false,
        ]);

        $results = [];

        // ===== TEST 1: selectCust =====
        if (in_array($endpoint, ['selectCust', 'all'])) {
            $this->info('==========================================================');
            $this->info('  TEST 1: selectCust');
            $this->info('==========================================================');

            $selectCustPayload = [
                'ppk'       => $ppk,
                'scrn_Id'   => $screenId,
                'regist_dt' => $registDt,
                'regist_tm' => $registTm,
                'op_no'     => $opNo,
                'signature' => $signature,
            ];

            $this->info('[REQUEST]');
            $this->line('POST ' . $baseUrl . '/selectCust');
            $this->line(json_encode($selectCustPayload, JSON_PRETTY_PRINT));
            $this->line('');

            $results['selectCust'] = $this->executeRequest(
                $client,
                $baseUrl . '/selectCust',
                $selectCustPayload
            );
        }

        // ===== TEST 2: insertAHO =====
        if (in_array($endpoint, ['insertAHO', 'all'])) {
            $this->info('==========================================================');
            $this->info('  TEST 2: insertAHO');
            $this->info('==========================================================');

            $insertAhoPayload = [
                'ppk'        => $ppk,
                'cix_no'     => $this->option('cix_no'),
                'regist_dt'  => $registDt,
                'regist_tm'  => $registTm,
                'op_no'      => $opNo,
                'op_nm'      => $this->option('op_nm'),
                'main_cd'    => $this->option('main_cd'),
                'sub_cd'     => $this->option('sub_cd'),
                'conts'      => $this->option('conts'),
                'promDt'     => $this->option('promDt') ?? '',
                'file_name'  => $this->option('file_name') ?? '',
                'signature'  => $signature,
            ];

            $this->info('[REQUEST]');
            $this->line('POST ' . $baseUrl . '/insertAho');
            $this->line(json_encode($insertAhoPayload, JSON_PRETTY_PRINT));
            $this->line('');

            $results['insertAHO'] = $this->executeRequest(
                $client,
                $baseUrl . '/insertAho',
                $insertAhoPayload
            );
        }

        // ===== TEST 2B: insertAho with exact doc sample data =====
        if (in_array($endpoint, ['insertAHO', 'all'])) {
            $this->info('==========================================================');
            $this->info('  TEST 2B: insertAho - Data dari Dokumentasi API');
            $this->info('==========================================================');

            // Persis dari contoh JSON di SERVICE_API_HANA_ON_AHO.md
            $docRegistDt = $now->format('Y-m-d'); // YYYY-MM-DD seperti di doc JSON
            $docRegistTm = $now->format('H:i:s');
            $docSigRaw = $ppk . $docRegistDt . $docRegistTm . $opNo . $encryptionKey;
            $docSignature = strtoupper(sha1($docSigRaw));

            $docPayload = [
                'ppk'        => '121000012963',
                'cix_no'     => '00020491',
                'regist_dt'  => $docRegistDt,
                'regist_tm'  => $docRegistTm,
                'op_no'      => '1708064',
                'op_nm'      => 'YOPPIE ANOM',
                'main_cd'    => '10',
                'sub_cd'     => '100',
                'conts'      => 'OPIS Call test',
                'promDt'     => '2026-05-01',
                'file_name'  => '',
                'signature'  => $docSignature,
            ];

            $this->info('[REQUEST] (regist_dt format: YYYY-MM-DD, promDt terisi, file_name kosong)');
            $this->line('POST ' . $baseUrl . '/insertAho');
            $this->line(json_encode($docPayload, JSON_PRETTY_PRINT));
            $this->line('Signature raw: ' . $docSigRaw);
            $this->line('');

            $results['insertAho_doc'] = $this->executeRequest(
                $client,
                $baseUrl . '/insertAho',
                $docPayload
            );
        }

        // ===== TEST 3: insertAHO with empty PPK (negative test) =====
        if ($endpoint === 'all') {
            $this->info('==========================================================');
            $this->info('  TEST 3: insertAHO - Negative (PPK kosong)');
            $this->info('==========================================================');

            $negativePayload = [
                'ppk'        => '',
                'cix_no'     => $this->option('cix_no'),
                'regist_dt'  => $registDt,
                'regist_tm'  => $registTm,
                'op_no'      => $opNo,
                'op_nm'      => $this->option('op_nm'),
                'main_cd'    => $this->option('main_cd'),
                'sub_cd'     => $this->option('sub_cd'),
                'conts'      => $this->option('conts'),
                'promDt'     => '',
                'file_name'  => '',
                'signature'  => strtoupper(sha1('' . $registDt . $registTm . $opNo . $encryptionKey)),
            ];

            $this->info('[REQUEST]');
            $this->line('POST ' . $baseUrl . '/insertAho');
            $this->line(json_encode($negativePayload, JSON_PRETTY_PRINT));
            $this->line('');

            $results['insertAHO_negative'] = $this->executeRequest(
                $client,
                $baseUrl . '/insertAho',
                $negativePayload
            );
        }

        // ===== SUMMARY =====
        $this->line('');
        $this->info('==========================================================');
        $this->info('  SUMMARY');
        $this->info('==========================================================');

        $summaryRows = [];
        foreach ($results as $name => $result) {
            $summaryRows[] = [
                $name,
                $result['status'],
                $result['response_code'] ?? '-',
                $result['response_desc'] ?? $result['error'] ?? '-',
                $result['duration'] . 'ms',
            ];
        }

        $this->table(
            ['Endpoint', 'Status', 'Code', 'Description', 'Duration'],
            $summaryRows
        );

        // Log results
        $this->line('');
        $this->info('Log tersimpan di: storage/logs/laravel-' . date('Y-m-d') . '.log');

        return 0;
    }

    /**
     * Execute HTTP request and display results.
     */
    private function executeRequest(Client $client, $url, array $payload)
    {
        $startTime = microtime(true);

        try {
            $response = $client->post($url, [
                'json' => $payload,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ],
            ]);

            $duration = round((microtime(true) - $startTime) * 1000);
            $statusCode = $response->getStatusCode();
            $body = json_decode($response->getBody()->getContents(), true);

            $responseCode = $body['response_code'] ?? 'unknown';
            $responseDesc = $body['response_desc'] ?? 'No description';
            $isSuccess = $responseCode === '00';

            $this->info('[RESPONSE] HTTP ' . $statusCode . ' (' . $duration . 'ms)');
            $this->line(json_encode($body, JSON_PRETTY_PRINT));
            $this->line('');

            if ($isSuccess) {
                $this->info('>> RESULT: SUCCESS (response_code: 00)');
            } else {
                $this->error('>> RESULT: FAILED (response_code: ' . $responseCode . ' - ' . $responseDesc . ')');
            }
            $this->line('');

            // Log to Laravel log
            \Illuminate\Support\Facades\Log::channel('daily')->info('HOPES Manual Test', [
                'url'           => $url,
                'payload'       => $payload,
                'http_status'   => $statusCode,
                'response'      => $body,
                'duration_ms'   => $duration,
                'result'        => $isSuccess ? 'SUCCESS' : 'FAILED',
            ]);

            return [
                'status'        => $isSuccess ? 'SUCCESS' : 'FAILED',
                'response_code' => $responseCode,
                'response_desc' => $responseDesc,
                'body'          => $body,
                'duration'      => $duration,
            ];
        } catch (RequestException $e) {
            $duration = round((microtime(true) - $startTime) * 1000);
            $errorMessage = $e->getMessage();

            $this->error('[ERROR] ' . $errorMessage . ' (' . $duration . 'ms)');
            $this->line('');

            // Check if there's a response body
            if ($e->hasResponse()) {
                $errorBody = $e->getResponse()->getBody()->getContents();
                $this->line('Response Body: ' . $errorBody);
                $this->line('');
            }

            // Log to Laravel log
            \Illuminate\Support\Facades\Log::channel('daily')->error('HOPES Manual Test FAILED', [
                'url'         => $url,
                'payload'     => $payload,
                'error'       => $errorMessage,
                'duration_ms' => $duration,
            ]);

            return [
                'status'   => 'ERROR',
                'error'    => substr($errorMessage, 0, 80),
                'duration' => $duration,
            ];
        } catch (\Exception $e) {
            $duration = round((microtime(true) - $startTime) * 1000);

            $this->error('[EXCEPTION] ' . $e->getMessage() . ' (' . $duration . 'ms)');
            $this->line('');

            \Illuminate\Support\Facades\Log::channel('daily')->error('HOPES Manual Test EXCEPTION', [
                'url'     => $url,
                'error'   => $e->getMessage(),
            ]);

            return [
                'status'   => 'EXCEPTION',
                'error'    => substr($e->getMessage(), 0, 80),
                'duration' => $duration,
            ];
        }
    }
}
