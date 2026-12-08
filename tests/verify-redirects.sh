#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${1:-https://www.wilpattunature.lk}"

check_redirect() {
  local from="$1"
  local expected="$2"
  local actual
  actual="$(curl -sI "$from" | awk -F': ' '/^Location:/ {print $2}' | tr -d '\r')"
  if [[ "$actual" != "$expected" ]]; then
    echo "FAIL: $from -> ${actual:-<none>} (expected $expected)"
    exit 1
  fi
}

check_status() {
  local url="$1"
  local expected="$2"
  local actual
  actual="$(curl -s -o /dev/null -w '%{http_code}' "$url")"
  if [[ "$actual" != "$expected" ]]; then
    echo "FAIL: $url returned $actual (expected $expected)"
    exit 1
  fi
}

check_contains() {
  local url="$1"
  local needle="$2"
  if ! curl -s "$url" | grep -Fq "$needle"; then
    echo "FAIL: $url missing $needle"
    exit 1
  fi
}

check_redirect "${BASE_URL/https:\/\//http://}" "https://www.wilpattunature.lk/"
check_redirect "https://wilpattunature.lk/" "https://www.wilpattunature.lk/"
check_redirect "https://www.wilpattunature.lk/index.php" "https://www.wilpattunature.lk/"
check_redirect "https://www.wilpattunature.lk/index.php?page=home" "https://www.wilpattunature.lk/"
check_redirect "https://www.wilpattunature.lk/index.php?page=gallery" "https://www.wilpattunature.lk/gallery"

check_status "${BASE_URL}/" 200
check_status "${BASE_URL}/gallery" 200
check_status "${BASE_URL}/does-not-exist" 404

check_contains "${BASE_URL}/" '<link rel="canonical" href="https://www.wilpattunature.lk/">'
check_contains "${BASE_URL}/gallery" '<link rel="canonical" href="https://www.wilpattunature.lk/gallery">'
check_contains "${BASE_URL}/does-not-exist" 'name="robots" content="noindex, nofollow"'

echo "All redirect and canonical checks passed."
