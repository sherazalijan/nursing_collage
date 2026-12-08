#!/usr/bin/env bash

cd "$(dirname "$0")" || exit 1

SERVER_PID=""
cleanup() {
  if [ -n "$SERVER_PID" ] && kill -0 "$SERVER_PID" >/dev/null 2>&1; then
    echo ""
    echo "Stopping local server..."
    kill "$SERVER_PID" >/dev/null 2>&1 || true
  fi
}
trap cleanup EXIT INT TERM

fail() {
  echo ""
  echo "❌ Error: $1"
  read -r -p "Press Enter to close this window..." _
  exit 1
}

echo "=================================================="
echo "  NEXUS Nursing College ERP - Offline Demo Launcher"
echo "=================================================="
echo ""

# 1. Start Docker & PostgreSQL container if not listening on 5433
if ! lsof -i :5433 >/dev/null 2>&1; then
  echo "[1/3] Starting Docker & PostgreSQL database..."
  open -a Docker >/dev/null 2>&1 || true
  DOCKER_READY=0
  for _ in $(seq 1 45); do
    if docker ps >/dev/null 2>&1; then
      DOCKER_READY=1
      break
    fi
    sleep 2
  done
  [ "$DOCKER_READY" -eq 1 ] || fail "Docker Desktop did not start in time. Open Docker Desktop manually and try again."

  docker compose up -d postgres || fail "Could not start the PostgreSQL container."

  echo "      Waiting for PostgreSQL to accept connections..."
  PG_READY=0
  for _ in $(seq 1 30); do
    if docker exec nexus-postgres pg_isready -U nexus_admin -d nexus_central >/dev/null 2>&1; then
      PG_READY=1
      break
    fi
    sleep 1
  done
  [ "$PG_READY" -eq 1 ] || fail "PostgreSQL started but did not become ready on port 5433."
else
  echo "[1/3] PostgreSQL (port 5433) is already running."
fi

# 2. Apply any pending tenant migrations, clear stale view cache & start Laravel server if needed
php artisan nexus:migrate-tenant >/dev/null 2>&1 || true
php artisan view:clear >/dev/null 2>&1 || true

if lsof -i :8000 >/dev/null 2>&1; then
  echo "[2/3] NEXUS server is already running on http://localhost:8000"
else
  echo "[2/3] Starting NEXUS server on http://0.0.0.0:8000 ..."
  php artisan serve --host=0.0.0.0 --port=8000 >/tmp/nexus-demo-server.log 2>&1 &
  SERVER_PID=$!

  SERVER_READY=0
  for _ in $(seq 1 30); do
    if curl -s -o /dev/null http://127.0.0.1:8000/; then
      SERVER_READY=1
      break
    fi
    sleep 1
  done
  [ "$SERVER_READY" -eq 1 ] || fail "Laravel server failed to start. Check /tmp/nexus-demo-server.log"
fi

# 3. Print URLs & open browser automatically
echo "[3/3] Opening browser at http://demo.localhost:8000/login ..."
echo ""
echo "Local URLs (works offline):"
echo "  Demo College Login : http://demo.localhost:8000/login"
echo "  Swat Nursing Login : http://swat-nursing.localhost:8000/login"
echo "  SuperAdmin Portal  : http://localhost:8000/platform/login"
echo ""
echo "Demo Password (all roles): Password123!"
echo "  Admin: admin_demo | Principal: principal_demo | Exam: exam_demo"
echo "  Accountant: accountant_demo | HR: hr_demo | Faculty: faculty1"
echo "  Student: bsn-2025-0001 | Linked Parent: parent_1"
echo ""
echo "✅ Running! Keep this window open during your demo."
echo "   Press Ctrl+C (or close this window) when finished."

open "http://demo.localhost:8000/login" >/dev/null 2>&1 || open "http://localhost:8000/platform/login" >/dev/null 2>&1 || true

if [ -n "$SERVER_PID" ]; then
  wait "$SERVER_PID"
else
  while true; do sleep 60; done
fi
