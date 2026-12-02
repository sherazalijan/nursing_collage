#!/usr/bin/env bash
set -e

cd "$(dirname "$0")"

echo "=================================================="
echo "  NEXUS Nursing College ERP - Local Launcher"
echo "=================================================="
echo ""

# 1. Start Docker & PostgreSQL container if not listening on 5433
if ! lsof -i :5433 >/dev/null 2>&1; then
  echo "[1/2] Starting Docker & PostgreSQL database..."
  open -a Docker >/dev/null 2>&1 || true
  for i in $(seq 1 30); do
    if docker ps >/dev/null 2>&1; then
      break
    fi
    sleep 2
  done
  docker compose up -d postgres
else
  echo "[1/2] PostgreSQL (port 5433) is already running."
fi

# 2. Start Laravel server if not listening on 8000
echo ""
echo "Local URLs:"
echo "  Demo College Login : http://demo.localhost:8000/login"
echo "  Swat Nursing Login : http://swat-nursing.localhost:8000/login"
echo "  SuperAdmin Portal  : http://localhost:8000/platform/login"
echo ""
echo "Demo Password (all roles): Password123!"
echo "  Admin: admin_demo | Accountant: accountant_demo | Exam: exam_demo"
echo "  Student: bsn-2025-0001 | Linked Parent: parent_1"
echo ""

if lsof -i :8000 >/dev/null 2>&1; then
  echo "[2/2] NEXUS server is ALREADY running on http://localhost:8000"
  echo "Press Ctrl+C to exit this window."
  while true; do sleep 60; done
else
  echo "[2/2] Starting NEXUS server on http://0.0.0.0:8000 ..."
  exec php artisan serve --host=0.0.0.0 --port=8000
fi
