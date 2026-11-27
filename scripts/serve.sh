#!/usr/bin/env bash
# اسکریپت شروع سرور توسعه — فقط برای محیط توسعه
# Production باید از nginx + PHP-FPM استفاده کند.

set -e
PORT="${1:-8000}"
HOST="${2:-127.0.0.1}"
DIR="$(cd "$(dirname "$0")/.." && pwd)"

# اگر php روی PATH نیست، از مسیر پروژه بالا استفاده کن
if [ -x /home/z/my-project/bin/php ]; then
  PHP=/home/z/my-project/bin/php
else
  PHP=php
fi

echo "Starting development server at http://${HOST}:${PORT}/"
echo "Document root: ${DIR}/public"
echo "Press Ctrl+C to stop."
echo ""
exec "${PHP}" -S "${HOST}:${PORT}" -t "${DIR}/public" "${DIR}/public/router.php"
