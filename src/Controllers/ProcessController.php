<?php

declare(strict_types=1);
namespace App\Controllers;

use App\Services\ExcelService;
use App\Services\TTSService;
use App\Services\AudioService;
use App\Utils\Response;
use Symfony\Component\Process\Process;

final class ProcessController
{

    public function deleteFolder($folderPath)
    {
        if (!is_dir($folderPath)) {
            return false;
        }

        $files = array_diff(scandir($folderPath), ['.', '..']);

        foreach ($files as $file) {
            $filePath = $folderPath . DIRECTORY_SEPARATOR . $file;

            if (is_dir($filePath)) {
                $this->deleteFolder($filePath);
            } else {
                unlink($filePath);
            }
        }

        return rmdir($folderPath);
    }



    public function process(): void
    {


        if (empty($_FILES['file']['tmp_name'])) {
            Response::json(['error' => 'Missing file (field name: file)'], 400);
        }

        $storage = getenv('STORAGE_PATH') ?: 'storage';
        // $projectId = date('Ymd-His') . '-' . bin2hex(random_bytes(3));
        $projectId = "20250820-145528-a19ebb 15-24-36-873";
        $rootPath = realpath(__DIR__ . '/../../');
        $projectPath = "$rootPath/$storage/projects/$projectId";

        $speechPath = "$projectPath/speech";
        $outputPath = "$projectPath/final-output";

        // // Tạo thư mục an toàn hơn
        // foreach ([$speechPath, $outputPath] as $dir) {
        //     if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        //         Response::json(['error' => "Failed to create directory: $dir"], 500);
        //     }
        // }

        // // Lưu file upload
        // $uploadedTmp = $_FILES['file']['tmp_name'];
        // $excelPath = "$projectPath/source.xlsx";
        // if (!move_uploaded_file($uploadedTmp, $excelPath)) {
        //     Response::json(['error' => 'Failed to store uploaded file'], 500);
        // }

        // // Đọc file Excel
        // $excel = new ExcelService();
        // $df = $excel->read($excelPath);
        // if ($df === null) {
        //     Response::json(['error' => 'Failed to read Excel'], 400);
        // }

        // $columns = $df['columns'];
        // $rows = $df['rows'];
        // $excluded = ['1', '14'];

        // // Lọc cột cần xử lý
        // $requested = isset($_POST['columns'])
        //     ? array_filter(array_map('trim', explode(',', (string) $_POST['columns'])))
        //     : [];

        // $available = $requested
        //     ? array_values(array_filter($requested, fn($c) => in_array($c, $columns, true) && !in_array($c, $excluded, true)))
        //     : array_values(array_filter($columns, fn($c) => !in_array($c, $excluded, true)));

        // // Chuẩn bị TTS
        // $voiceId = getenv('VOICE_ID') ?: 'GUDYcgRAONiI1nXDcNQQ';
        // $modelId = getenv('MODEL_ID') ?: 'eleven_multilingual_v2';
        // $tts = new TTSService();

        // $remaining = $tts->getRemainingCredits();
        // $estimate = 0;
        // $toProcess = [];

        // // Gom text cần xử lý trước khi gọi TTS
        // foreach ($available as $colName) {
        //     $outFile = "$speechPath/column_$colName.mp3";
        //     if (is_file($outFile)) {
        //         continue;
        //     }
        //     $text = $excel->prepareText($rows, $columns, $colName, 4);
        //     if ($text === null || trim($text) === '') {
        //         continue;
        //     }

        //     // dùng mb_strlen để chính xác với UTF-8
        //     $estimate += mb_strlen($text, 'UTF-8');
        //     $toProcess[] = [$colName, $text, $outFile];
        // }

        // // Kiểm tra quota trước khi chạy
        // if ($remaining !== null && $estimate > $remaining) {
        //     Response::json([
        //         'error' => 'quota_exceeded_predicted',
        //         'message' => 'Estimated characters exceed remaining credits',
        //         'remaining' => $remaining,
        //         'estimated' => $estimate,
        //         'hint' => 'Reduce selected columns or upgrade quota',
        //     ], 402);
        // }


        // // ====== GỌI TTS SONG SONG BẰNG cURL MULTI ======
        // $batchSize = 5;
        // $chunks = array_chunk($toProcess, $batchSize);

        // ini_set('max_execution_time', 300);
        // set_time_limit(300);

        // foreach ($chunks as $batch) {
        //     $mh = curl_multi_init();
        //     $handles = [];

        //     foreach ($batch as [$colName, $text, $outFile]) {
        //         $ch = $tts->buildCurlHandle($voiceId, $modelId, $text);
        //         $fp = fopen($outFile, 'w');
        //         curl_setopt($ch, CURLOPT_FILE, $fp);
        //         curl_setopt($ch, CURLOPT_PRIVATE, $outFile);
        //         $handles[] = [$ch, $fp];
        //         curl_multi_add_handle($mh, $ch);
        //     }

        //     // chạy batch song song
        //     $running = null;
        //     do {
        //         curl_multi_exec($mh, $running);
        //         if ($running) {
        //             curl_multi_select($mh);
        //         }
        //     } while ($running > 0);

        //     // cleanup
        //     foreach ($handles as [$ch, $fp]) {
        //         curl_multi_remove_handle($mh, $ch);
        //         curl_close($ch);
        //         fclose($fp);
        //     }
        //     curl_multi_close($mh);
        // }

        // Response::json([
        //     'error' => 'debug_after_tts',
        //     'to_process' => count($toProcess),
        //     'estimated_characters' => $estimate,
        //     'remaining_credits' => $remaining,
        // ]);




        // Sau khi synthesize xong → stitch thành 1 file hypnosis_voice.mp3
        set_time_limit(300);
        $audio = new AudioService();
        $result = $audio->stitchFast(
            $projectId . '/speech',
            $projectId . '/final-output',
            [
                'voice_speed' => 0.9,
                'fade_duration' => 3.0,
                'bell_volume' => 0.6,
                'pause_before_bell' => 2.0,
                'pause_after_bell' => 2.0,
            ]
        );

        Response::json([
            'error' => 'debug_after_stitch',
            'result' => $result,
        ]);

        $finalFile = $result['voice'] ?? null;
        if (!$finalFile || !is_file($finalFile)) {
            Response::json(['error' => 'Failed to stitch final audio'], 500);
        }

        // ====== Upload file lên Supabase Storage ======
        $supabaseUrl = getenv('SUPABASE_URL');
        $supabaseKey = getenv('SUPABASE_KEY');
        $bucket = "projects";
        $destPath = "projects/$projectId/hypnosis_voice.mp3";

        $ch = curl_init("$supabaseUrl/storage/v1/object/$bucket/$destPath");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_HTTPHEADER => [
                "apikey: $supabaseKey",
                "Authorization: Bearer $supabaseKey",
                "Content-Type: audio/mpeg",
            ],
            CURLOPT_POSTFIELDS => file_get_contents($finalFile),
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            $uploadUrl = "$supabaseUrl/storage/v1/object/public/$bucket/$destPath";
        } else {
            Response::json(['error' => 'Failed to upload to Supabase', 'details' => $response], 500);
        }

        // ====== Insert record vào Supabase Database ======
        $data = json_encode([
            'project_id' => $projectId,
            'file_url' => $uploadUrl,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $ch = curl_init("$supabaseUrl/rest/v1/projects");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_HTTPHEADER => [
                "apikey: $supabaseKey",
                "Authorization: Bearer $supabaseKey",
                "Content-Type: application/json",
                "Prefer: return=representation",
            ],
            CURLOPT_POSTFIELDS => $data,
        ]);

        $dbResponse = curl_exec($ch);
        $dbHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($dbHttpCode < 200 || $dbHttpCode >= 300) {
            Response::json(['error' => 'Failed to insert into DB', 'details' => $dbResponse], 500);
        }

        // Trả về kết quả thành công
        Response::json([
            'success' => true,
            'projectId' => $projectId,
            'fileUrl' => $uploadUrl,
            'db' => json_decode($dbResponse, true),
        ]);
    }
}
