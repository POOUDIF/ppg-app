<?php

namespace App\Jobs;

use App\Events\OnLoggingActivity;
use App\Models\DEmpSubAgenda;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PostToHopesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries;
    public $retryAfter;

    protected $subAgenda;
    protected $payload;

    public function __construct(DEmpSubAgenda $subAgenda, array $payload)
    {
        $this->subAgenda   = $subAgenda;
        $this->payload     = $payload;
        $this->tries       = config('hopes.retry_times', 3);
        $this->retryAfter  = config('hopes.retry_delay', 5);
    }

    public function handle()
    {
        $baseUrl = config('hopes.base_url');
        $timeout = config('hopes.timeout', 30);

        try {
            $client = new Client([
                'timeout' => $timeout,
                'verify'  => false,
            ]);

            $response = $client->post("{$baseUrl}/insertAho", [
                'json'    => $this->payload,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ],
            ]);

            $rawBody = $response->getBody()->getContents();
            $body    = json_decode($rawBody, true);

            // Non-JSON response (e.g. HTML error from reverse proxy) — retry via queue.
            if (json_last_error() !== JSON_ERROR_NONE) {
                $truncated = mb_substr($rawBody, 0, 1000);

                Log::channel('daily')->error('HOPES API returned non-JSON response.', [
                    'sub_agenda_id' => $this->subAgenda->id,
                    'json_error'    => json_last_error_msg(),
                    'raw_response'  => $truncated,
                    'attempt'       => $this->attempts(),
                ]);

                // Only mark failed on the last attempt to avoid overwriting status mid-retry.
                if ($this->attempts() >= $this->tries) {
                    $this->subAgenda->update([
                        'hopes_sync_status' => 'failed',
                        'hopes_response'    => json_encode([
                            'error'        => 'Invalid JSON response from HOPES API',
                            'json_error'   => json_last_error_msg(),
                            'raw_response' => $truncated,
                        ]),
                        'hopes_synced_at' => Carbon::now(),
                    ]);
                }

                throw new \RuntimeException(
                    "HOPES API returned non-JSON for sub-agenda #{$this->subAgenda->id}: " . json_last_error_msg()
                );
            }

            $responseCode = $body['response_code'] ?? 'unknown';
            $responseDesc = $body['response_desc'] ?? 'No description';
            $isSuccess    = $responseCode === '00';

            $this->subAgenda->update([
                'hopes_sync_status' => $isSuccess ? 'success' : 'failed',
                'hopes_response'    => json_encode($body),
                'hopes_synced_at'   => Carbon::now(),
            ]);

            $logMessage = $isSuccess
                ? "HOPES sync success for sub-agenda #{$this->subAgenda->id} (PPK: {$this->payload['ppk']})"
                : "HOPES sync failed for sub-agenda #{$this->subAgenda->id}: {$responseDesc}";

            event(new OnLoggingActivity(
                'hopes_sync',
                $logMessage,
                $this->subAgenda,
                ['key' => 'response', 'value' => $body]
            ));

            if (!$isSuccess) {
                Log::channel('daily')->warning('HOPES API returned error.', [
                    'sub_agenda_id' => $this->subAgenda->id,
                    'response'      => $body,
                ]);
            }
        } catch (RequestException $e) {
            $errorMessage = $e->getMessage();

            Log::channel('daily')->error('HOPES API request failed.', [
                'sub_agenda_id' => $this->subAgenda->id,
                'error'         => $errorMessage,
                'attempt'       => $this->attempts(),
            ]);

            if ($this->attempts() >= $this->tries) {
                $this->subAgenda->update([
                    'hopes_sync_status' => 'failed',
                    'hopes_response'    => json_encode(['error' => $errorMessage]),
                    'hopes_synced_at'   => Carbon::now(),
                ]);

                event(new OnLoggingActivity(
                    'hopes_sync',
                    "HOPES sync failed after {$this->tries} attempts for sub-agenda #{$this->subAgenda->id}: {$errorMessage}",
                    $this->subAgenda,
                    ['key' => 'error', 'value' => $errorMessage]
                ));
            }

            throw $e;
        }
    }

    public function failed(\Throwable $exception)
    {
        Log::channel('daily')->error('HOPES PostToHopesJob permanently failed.', [
            'sub_agenda_id' => $this->subAgenda->id,
            'error'         => $exception->getMessage(),
        ]);
    }
}
