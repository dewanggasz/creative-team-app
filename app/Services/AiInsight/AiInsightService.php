<?php

namespace App\Services\AiInsight;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Memanggil AI dengan sistem cadangan.
 *
 * Alur per provider (urutan dari config/ai.php):
 *   1. Lewati bila sedang "jeda" (cooldown) karena kuota habis sebelumnya.
 *   2. Kirim request. Bila gagal sementara (503 / limit singkat / JSON rusak),
 *      coba sekali lagi setelah jeda pendek.
 *   3. Bila tetap gagal, pindah ke provider berikutnya.
 * Semua dibatasi total_budget detik supaya request web tidak menggantung.
 */
class AiInsightService
{
    /** @var string[] Catatan hasil tiap provider, ditampilkan bila semua gagal. */
    private array $attempts = [];

    /**
     * @return array{issue: string, solution: string, provider: string, model: string}
     *
     * @throws AiProviderException bila semua provider gagal.
     */
    public function generate(string $system, string $user, array $schema): array
    {
        $this->attempts = [];
        $deadline = microtime(true) + (int) config('ai.total_budget', 55);
        $providers = $this->availableProviders();

        if (empty($providers)) {
            throw new AiProviderException(
                'Tidak ada provider AI yang terkonfigurasi.',
                'belum ada provider AI yang dikonfigurasi. Isi minimal GEMINI_API_KEY di .env lalu jalankan php artisan config:clear.'
            );
        }

        foreach ($providers as $name => $cfg) {
            if (Cache::has($this->cooldownKey($name))) {
                $this->attempts[] = "{$cfg['label']}: dijeda sementara karena limit sebelumnya";
                continue;
            }

            for ($try = 1; $try <= 2; $try++) {
                $remaining = (int) floor($deadline - microtime(true));
                if ($remaining < 5) {
                    $this->attempts[] = "{$cfg['label']}: dilewati, batas waktu habis";
                    break 2;
                }

                try {
                    $timeout = min((int) config('ai.timeout', 30), $remaining);
                    $text = $this->call($cfg, $system, $user, $schema, $timeout);

                    return $this->parse($text) + [
                        'provider' => $cfg['label'],
                        'model' => (string) $cfg['model'],
                    ];
                } catch (AiProviderException $e) {
                    Log::warning("AI Insight [{$name}] percobaan {$try} gagal: {$e->getMessage()}");

                    if ($e->cooldown > 0) {
                        Cache::put($this->cooldownKey($name), true, $e->cooldown);
                    }

                    $wait = max(1, $e->retryAfter ?? 2);
                    $canRetry = $e->retryable
                        && $try === 1
                        && $wait <= 8
                        && ($deadline - microtime(true)) > $wait + 10;

                    if ($canRetry) {
                        sleep($wait);
                        continue;
                    }

                    $this->attempts[] = "{$cfg['label']}: {$e->reason}";
                    continue 2; // provider berikutnya
                }
            }
        }

        throw new AiProviderException(
            'Semua provider gagal: ' . implode(' | ', $this->attempts),
            'semua AI gagal merespons (' . implode('; ', $this->attempts) . ').'
        );
    }

    // ------------------------------------------------------------------
    // Pemilihan provider
    // ------------------------------------------------------------------

    private function availableProviders(): array
    {
        $all = config('ai.providers', []);
        $result = [];

        foreach (config('ai.order', []) as $name) {
            $cfg = $all[$name] ?? null;
            if (! $cfg || blank($cfg['api_key'] ?? null) || blank($cfg['model'] ?? null)) {
                continue;
            }
            $result[$name] = $cfg;
        }

        return $result;
    }

    private function cooldownKey(string $name): string
    {
        return "ai-insight:cooldown:{$name}";
    }

    // ------------------------------------------------------------------
    // Pemanggilan API
    // ------------------------------------------------------------------

    private function call(array $cfg, string $system, string $user, array $schema, int $timeout): string
    {
        try {
            $response = match ($cfg['driver'] ?? '') {
                'gemini' => $this->requestGemini($cfg, $system, $user, $schema, $timeout),
                'openai' => $this->requestOpenAi($cfg, $system, $user, $timeout),
                default => throw new AiProviderException("Driver tidak dikenal: {$cfg['driver']}", 'driver tidak dikenal'),
            };
        } catch (ConnectionException $e) {
            // API key dikirim lewat header, jadi pesan ini aman untuk log.
            throw new AiProviderException('Koneksi gagal/timeout: ' . $e->getMessage(), 'tidak merespons tepat waktu (timeout)');
        }

        if ($response->failed()) {
            throw $this->httpError($response);
        }

        return $cfg['driver'] === 'gemini'
            ? $this->textFromGemini($response)
            : $this->textFromOpenAi($response);
    }

    private function http(int $timeout): PendingRequest
    {
        return Http::withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
            ->connectTimeout((int) config('ai.connect_timeout', 8))
            ->timeout(max(5, $timeout))
            ->acceptJson()
            ->asJson();
    }

    private function requestGemini(array $cfg, string $system, string $user, array $schema, int $timeout): Response
    {
        $generationConfig = [
            'temperature' => (float) config('ai.temperature', 0.4),
            // Token "berpikir" ikut dihitung di sini, jadi beri ruang yang lega
            // agar jawaban tidak terpotong (finishReason MAX_TOKENS).
            'maxOutputTokens' => 8192,
            'responseMimeType' => 'application/json',
            'responseSchema' => $schema,
        ];

        if (filled($cfg['thinking_level'] ?? null)) {
            $generationConfig['thinkingConfig'] = ['thinkingLevel' => $cfg['thinking_level']];
        }

        return $this->http($timeout)
            ->withHeaders(['x-goog-api-key' => $cfg['api_key']]) // bukan di URL, supaya tidak bocor ke log
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$cfg['model']}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
                'generationConfig' => $generationConfig,
            ]);
    }

    private function requestOpenAi(array $cfg, string $system, string $user, int $timeout): Response
    {
        $payload = [
            'model' => $cfg['model'],
            'temperature' => (float) config('ai.temperature', 0.4),
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];

        if ($cfg['json_mode'] ?? true) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        return $this->http($timeout)
            ->withToken($cfg['api_key'])
            ->post(rtrim($cfg['base_url'], '/') . '/chat/completions', $payload);
    }

    // ------------------------------------------------------------------
    // Membaca respons
    // ------------------------------------------------------------------

    private function textFromGemini(Response $response): string
    {
        $data = $response->json() ?? [];

        if ($block = data_get($data, 'promptFeedback.blockReason')) {
            throw new AiProviderException("Prompt diblokir: {$block}", 'diblokir filter keamanan');
        }

        $candidate = data_get($data, 'candidates.0', []);

        // Gabungkan semua bagian teks, abaikan bagian "thought" bila ada.
        $text = collect(data_get($candidate, 'content.parts', []))
            ->reject(fn ($part) => ! empty($part['thought']))
            ->pluck('text')
            ->filter()
            ->implode('');

        if (trim($text) === '') {
            $finish = $candidate['finishReason'] ?? 'UNKNOWN';
            throw new AiProviderException(
                "Respons kosong (finishReason: {$finish})",
                "jawaban kosong ({$finish})",
                retryable: in_array($finish, ['STOP', 'OTHER', 'UNKNOWN', 'FINISH_REASON_UNSPECIFIED'], true),
                retryAfter: 1,
            );
        }

        return $text;
    }

    private function textFromOpenAi(Response $response): string
    {
        $text = (string) data_get($response->json(), 'choices.0.message.content', '');

        if (trim($text) === '') {
            $finish = data_get($response->json(), 'choices.0.finish_reason', 'unknown');
            throw new AiProviderException("Respons kosong (finish_reason: {$finish})", "jawaban kosong ({$finish})", retryable: true, retryAfter: 1);
        }

        return $text;
    }

    private function httpError(Response $response): AiProviderException
    {
        $status = $response->status();
        $message = data_get($response->json(), 'error.message') ?? mb_substr($response->body(), 0, 300);
        $detail = "HTTP {$status}: {$message}";
        $retryAfter = $this->retryAfterSeconds($response);

        if ($status === 429) {
            // Limit per menit yang cepat pulih: tunggu sebentar lalu ulangi.
            if ($retryAfter !== null && $retryAfter <= 8) {
                return new AiProviderException($detail, 'limit per menit tercapai', retryable: true, retryAfter: $retryAfter);
            }

            // Kuota per menit/harian: jeda provider ini supaya klik berikutnya
            // langsung ke cadangan tanpa membuang waktu.
            return new AiProviderException($detail, 'kuota atau limit habis (429)', cooldown: min(max($retryAfter ?? 60, 60), 3600));
        }

        if ($status >= 500) {
            return new AiProviderException($detail, "server sedang sibuk ({$status})", retryable: true, retryAfter: 2);
        }

        return match ($status) {
            401, 403 => new AiProviderException($detail, 'API key ditolak, periksa kuncinya', cooldown: 600),
            404 => new AiProviderException($detail, 'nama model tidak ditemukan, periksa .env', cooldown: 600),
            default => new AiProviderException($detail, "permintaan ditolak ({$status})"),
        };
    }

    private function retryAfterSeconds(Response $response): ?int
    {
        $header = $response->header('Retry-After');
        if (is_numeric($header)) {
            return (int) ceil((float) $header);
        }

        // Gemini menaruhnya di error.details[].retryDelay, misalnya "46.13s".
        foreach ((array) data_get($response->json(), 'error.details', []) as $detail) {
            if (is_array($detail) && isset($detail['retryDelay'])) {
                return (int) ceil((float) rtrim((string) $detail['retryDelay'], 's'));
            }
        }

        return null;
    }

    // ------------------------------------------------------------------
    // Validasi & normalisasi hasil
    // ------------------------------------------------------------------

    private function parse(string $text): array
    {
        $clean = trim($text);
        $clean = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $clean));

        $data = json_decode($clean, true);
        if (! is_array($data) && preg_match('/\{.*\}/s', $clean, $match)) {
            $data = json_decode($match[0], true);
        }

        if (! is_array($data)) {
            throw new AiProviderException('JSON tidak valid: ' . mb_substr($clean, 0, 200), 'format jawaban tidak valid', retryable: true, retryAfter: 1);
        }

        $issue = $this->toList($data['issue'] ?? $data['issues'] ?? null, numbered: true);
        $solution = $this->toList($data['solution'] ?? $data['solutions'] ?? null, numbered: false);

        if ($issue === '' || $solution === '') {
            throw new AiProviderException('Kunci issue/solution kosong: ' . mb_substr($clean, 0, 200), 'jawaban tidak lengkap', retryable: true, retryAfter: 1);
        }

        return ['issue' => $issue, 'solution' => $solution];
    }

    /**
     * Mengubah array maupun string menjadi teks poin per baris.
     * Masalah diberi nomor (agar bisa dirujuk "[M1]"), solusi diberi "- ".
     */
    private function toList(mixed $value, bool $numbered): string
    {
        $items = is_array($value) ? $value : preg_split('/\r\n|\r|\n/', (string) $value);
        $lines = [];

        foreach ($items as $item) {
            if (is_array($item)) {
                $item = implode(' ', array_filter($item, 'is_scalar'));
            }

            $item = trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', (string) $item));

            if ($item !== '') {
                $lines[] = ($numbered ? (count($lines) + 1) . '. ' : '- ') . $item;
            }
        }

        return implode("\n", $lines);
    }
}