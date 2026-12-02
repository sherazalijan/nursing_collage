#!/usr/bin/env bash
set -e

cd "$(dirname "$0")"

echo "=================================================="
echo "  NEXUS - Live Public Client Demo (Cloudflare)"
echo "=================================================="
echo ""

# 1. Ensure Docker & PostgreSQL are running
if ! lsof -i :5433 >/dev/null 2>&1; then
  echo "[1/3] Starting Docker & PostgreSQL database..."
  open -a Docker >/dev/null 2>&1 || true
  for i in $(seq 1 30); do
    if docker ps >/dev/null 2>&1; then
      break
    fi
    sleep 2
  done
  docker compose up -d postgres
else
  echo "[1/3] PostgreSQL (port 5433) is already running."
fi

# 2. Ensure Laravel server is running on port 8000
SERVER_PID=""
cleanup() {
  if [ -n "$SERVER_PID" ] && kill -0 "$SERVER_PID" >/dev/null 2>&1; then
    kill "$SERVER_PID" >/dev/null 2>&1 || true
  fi
}
trap cleanup EXIT

if ! lsof -i :8000 >/dev/null 2>&1; then
  echo "[2/3] Starting Laravel server on port 8000..."
  php artisan serve --host=0.0.0.0 --port=8000 > /tmp/nexus-server.log 2>&1 &
  SERVER_PID=$!
  sleep 2
else
  echo "[2/3] Laravel server (port 8000) is already running."
fi

# 3. Ensure cloudflared is available
CF_BIN="$(command -v cloudflared || true)"
if [ -z "$CF_BIN" ]; then
  echo "cloudflared is not installed. Run: brew install cloudflared"
  exit 1
fi

echo "[3/3] Opening live public Cloudflare HTTPS tunnel..."
LOG_FILE="/tmp/nexus-cloudflared.log"
rm -f "$LOG_FILE"
"$CF_BIN" tunnel --url http://127.0.0.1:8000 --no-autoupdate > "$LOG_FILE" 2>&1 &
CF_PID=$!

trap 'kill "$CF_PID" >/dev/null 2>&1 || true; cleanup' EXIT

LIVE_URL=""
for i in $(seq 1 30); do
  LIVE_URL=$(grep -o 'https://[a-zA-Z0-9-]*\.trycloudflare\.com' "$LOG_FILE" | head -n 1 || true)
  if [ -n "$LIVE_URL" ]; then
    break
  fi
  sleep 1
done

if [ -z "$LIVE_URL" ]; then
  echo "Could not obtain Cloudflare tunnel URL. Log output:"
  cat "$LOG_FILE"
  exit 1
fi

HOSTNAME="${LIVE_URL#https://}"

# Automatically bind this public hostname to Demo Nursing College
php -r '
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$demo = \App\Models\College::where("slug", "demo")->firstOrFail();
\App\Models\CollegeDomain::updateOrCreate(
    ["hostname" => $argv[1]],
    ["college_id" => $demo->id, "type" => "custom", "is_primary" => false, "verified_at" => now()]
);
' "$HOSTNAME"

echo ""
echo "=================================================="
echo "  LIVE PUBLIC WEBSITE IS READY!"
echo "=================================================="
echo "  Client Demo Login : ${LIVE_URL}/login"
echo "  SuperAdmin Portal : ${LIVE_URL}/platform/login"
echo ""
echo "  Demo Password (all roles): Password123!"
echo "    Admin     : admin_demo"
echo "    Accountant: accountant_demo"
echo "    Exam Ctrl : exam_demo"
echo "    Student   : bsn-2025-0001"
echo "    Parent    : parent_1"
echo ""
echo "  Keep this window open while your client uses the link."
echo "  Press Ctrl+C to stop sharing."
echo "=================================================="

wait "$CF_PID"
