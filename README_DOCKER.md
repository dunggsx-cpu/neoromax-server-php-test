# Run this project with Docker

## 1) Files added
- `Dockerfile`
- `docker/php.ini`
- `docker-compose.yml`
- `.env.example-docker` (copy to `.env` and fill)

## 2) One-time setup
```bash
# inside the project root (where composer.json lives)
cp .env.example-docker .env
# edit .env and set ELEVENLABS_API_KEY (+ optional Supabase vars)

# ensure runtime folders exist on host (they'll be volume-mounted)
mkdir -p storage/projects background-audio effects-audio intro-outro-audio
```

## 3) Build & run
```bash
docker compose up --build
# App will be available at http://localhost:8080
# Health check: http://localhost:8080/health
```

## 4) Test the API
Minimal request (auto pick columns, skip 1 and 14):
```bash
curl -X POST http://localhost:8080/api/process       -F "file=@/absolute/path/to/source.xlsx"
```

With extra options:
```bash
curl -X POST http://localhost:8080/api/process       -F "file=@/absolute/path/to/source.xlsx"       -F "script=Buoi thoi mien so 1"       -F "bg_audio=Pufino - Enjoy (freetouse.com).mp3"       -F "columns=2a,2b,3,4,5,6a,6b,7,8,9,10a,10b,11,12a,12b,13"
```

## 5) Notes
- The app requires `ffmpeg` (already installed in image).
- It uses `public/index.php` as the front controller (Apache document root is set to `public/`).
- Runtime output goes to `storage/projects/{projectId}` (persisted via Docker volume mapping).
- Place your assets:
  - `background-audio/` — background music mp3 (e.g. `Pufino - Enjoy (freetouse.com).mp3`)
  - `effects-audio/` — e.g. `bell-15s.mp3`
  - `intro-outro-audio/` — optional: `column_1.mp3` (intro) and `column_14.mp3` (outro)
- Environment variables are read from `.env` using `vlucas/phpdotenv`.
