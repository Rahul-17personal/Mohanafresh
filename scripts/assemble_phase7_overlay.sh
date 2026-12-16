#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ARTIFACTS="$ROOT/artifacts"
ARCHIVE="$ARTIFACTS/MohanaFresh-Phase7-overlay.tar.xz"
TMP="$ARCHIVE.tmp"
cleanup() { rm -f "$TMP"; }
trap cleanup EXIT

cat \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part01.b64" \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part02.b64" \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part03a.b64" \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part03b.b64" \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part04.b64" \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part05a1.b64" \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part05a2.b64" \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part05b.b64" \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part05c.b64" \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part05d.b64" \
  "$ARTIFACTS/MohanaFresh-Phase7-overlay.part06.b64" \
  | base64 --decode > "$TMP"

tar -tJf "$TMP" >/dev/null
mv "$TMP" "$ARCHIVE"
trap - EXIT
printf 'Verified Phase 7 overlay: %s\\n' "$ARCHIVE"
