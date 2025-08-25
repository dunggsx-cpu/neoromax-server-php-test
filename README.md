## NeuroMax PHP API Server

A PHP server that mirrors the Python pipeline: upload Excel, generate TTS via ElevenLabs, and stitch audio with FFmpeg.

### Requirements
- PHP 8.0+
- Composer
- ffmpeg and ffprobe installed in PATH

### Setup
```bash
cd server-php
cp .env.example .env  # fill ELEVENLABS_API_KEY
composer install
mkdir -p storage/projects intro-outro-audio background-audio effects-audio
# put column_1.mp3 and column_14.mp3 into intro-outro-audio/
# put a background music mp3 into background-audio/
# put bell-15s.mp3 into effects-audio/
php -S 0.0.0.0:8080 -t public
```

### Endpoints
- POST `/api/process`
  - Form-data: `file` (Excel .xlsx)
  - Response: JSON with `project_id` and output file paths
- GET `/health`

### Notes
- Columns `1` and `14` are skipped (intro/outro shared).
- Excel content starts from row 4.
- Two outputs: `hypnosis_voice.mp3` and `hypnosis_background.mp3` in `storage/projects/{id}/final-output/`.
