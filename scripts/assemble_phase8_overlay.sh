#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ARTIFACTS="$ROOT/artifacts"
ARCHIVE="$ARTIFACTS/MohanaFresh-Phase8-ui-overlay.tar.xz"
TMP="$ARCHIVE.tmp"

cleanup() { rm -f "$TMP"; }
trap cleanup EXIT

cat \
  "$ARTIFACTS/MohanaFresh-Phase8-ui-overlay.part01.b64" \
  "$ARTIFACTS/MohanaFresh-Phase8-ui-overlay.part02.b64" \
  "$ARTIFACTS/MohanaFresh-Phase8-ui-overlay.part03.b64" \
  | base64 --decode > "$TMP"

tar -tJf "$TMP" >/dev/null
mv "$TMP" "$ARCHIVE"
trap - EXIT
printf 'Verified Phase 8 overlay: %s\\n' "$ARCHIVE"
printf 'Extract this archive into the existing Phase 7 project directory.\\n'
