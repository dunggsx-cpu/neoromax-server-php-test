<?php

declare(strict_types=1);

namespace App\Services;

use GuzzleHttp\Client;

final class TTSService
{
    private Client $http;
    private string $apiKey;






    public function __construct()
    {
        $this->http = new Client([
            'base_uri' => 'https://api.elevenlabs.io/',
            'timeout' => 60,
        ]);

        // Prefer values loaded by Dotenv into superglobals; fallback to getenv; fallback to request header
        $apiKey = $_ENV['ELEVENLABS_API_KEY']
            ?? $_SERVER['ELEVENLABS_API_KEY']
            ?? getenv('ELEVENLABS_API_KEY')
            ?? ($_SERVER['HTTP_XI_API_KEY'] ?? '');

        $this->apiKey = is_string($apiKey) ? $apiKey : '';
        if ($this->apiKey === '') {
            throw new \RuntimeException('ELEVENLABS_API_KEY is required');
        }
    }


    public function buildCurlHandle($voiceId, $modelId, $text)
    {
        $url = "https://api.elevenlabs.io/v1/text-to-speech/$voiceId/stream";

        $payload = json_encode([
            "model_id" => $modelId,
            "text" => $text,
            "output_format" => "mp3_44100_192", // format rõ ràng
        ], JSON_UNESCAPED_UNICODE);

        $apiKey = $this->apiKey;
        if (!$apiKey) {
            throw new \RuntimeException("Không tìm thấy API Key trong ENV");
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                "Accept: audio/mpeg",
                "Content-Type: application/json",
                "xi-api-key: $apiKey",
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);

        return $ch;
    }



    public function getRemainingCredits(): ?int
    {
        try {
            $resp = $this->http->get('v1/user', [
                'headers' => [
                    'xi-api-key' => $this->apiKey,
                    'Accept' => 'application/json',
                ],
            ]);
            $data = json_decode((string) $resp->getBody(), true);
            $used = (int) ($data['subscription']['character_count'] ?? 0);
            $limit = (int) ($data['subscription']['character_limit'] ?? 0);
            if ($limit <= 0) {
                return null;
            }
            return max(0, $limit - $used);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function cacheDir(): string
    {
        $storage = $_ENV['STORAGE_PATH'] ?? $_SERVER['STORAGE_PATH'] ?? getenv('STORAGE_PATH') ?: 'storage';
        $dir = dirname(__DIR__, 2) . '/' . $storage . '/tts-cache';
        @mkdir($dir, 0777, true);
        return $dir;
    }

    private function cacheKey(string $voiceId, string $modelId, string $text): string
    {
        // Include voice settings speed=0.7 used in request to ensure uniqueness
        return sha1($voiceId . '|' . $modelId . '|0.7|' . $text);
    }

    public function synthesizeToFile(string $voiceId, string $modelId, string $text, string $outputFile): void
    {
        // Cache check
        $key = $this->cacheKey($voiceId, $modelId, $text);
        $cacheFile = $this->cacheDir() . '/' . $key . '.mp3';
        if (is_file($cacheFile)) {
            @mkdir(dirname($outputFile), 0777, true);
            copy($cacheFile, $outputFile);
            return;
        }

        $maxLen = 2500;
        $chunks = [];
        $len = strlen($text);
        for ($i = 0; $i < $len; $i += $maxLen) {
            $chunks[] = substr($text, $i, $maxLen);
        }

        $allBytes = '';
        foreach ($chunks as $chunk) {
            ini_set('max_execution_time', 300);
            set_time_limit(300);
            $resp = $this->http->post("v1/text-to-speech/{$voiceId}", [
                'headers' => [
                    'xi-api-key' => $this->apiKey,
                    'Accept' => 'audio/mpeg',
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'text' => $chunk,
                    'model_id' => $modelId,
                    'output_format' => 'mp3_44100_192',
                    'voice_settings' => [
                        'stability' => 0.7,
                        'similarity_boost' => 0.8,
                        'style' => 0.3,
                        'use_speaker_boost' => true,
                        'speed' => 0.7,
                    ],
                ],
            ]);
            $allBytes .= (string) $resp->getBody();
        }

        @mkdir(dirname($outputFile), 0777, true);
        file_put_contents($outputFile, $allBytes);
        // Save to cache
        @copy($outputFile, $cacheFile);
    }
}
