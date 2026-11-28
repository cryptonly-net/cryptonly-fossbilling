#!/usr/bin/env bash
# Build a FOSSBilling adapter zip: manifest.json, icon.png and library/ at the root.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

SLUG="cryptonly-fossbilling"
VERSION="$(grep -E '"version"' package.json | head -1 | sed 's/.*"version"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/')"
DIST_DIR="${ROOT_DIR}/dist"
STAGE_DIR="${DIST_DIR}/stage"
ZIP_PATH="${DIST_DIR}/${SLUG}-${VERSION}.zip"
ADAPTER_SRC="${ROOT_DIR}/library/Payment/Adapter/Cryptonly"
ADAPTER_STAGE="${STAGE_DIR}/library/Payment/Adapter/Cryptonly"

MANIFEST_VERSION="$(grep -E '"version"' manifest.json | head -1 | sed 's/.*"version"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/')"
if [[ "${MANIFEST_VERSION}" != "${VERSION}" ]]; then
  echo "manifest.json version (${MANIFEST_VERSION}) does not match package.json (${VERSION})" >&2
  exit 1
fi

rm -rf "${STAGE_DIR}"
mkdir -p "${ADAPTER_STAGE}"
cp -R "${ADAPTER_SRC}/." "${ADAPTER_STAGE}/"
# The FOSSBilling extension directory requires manifest.json at the ZIP root.
cp manifest.json "${STAGE_DIR}/manifest.json"
# The directory takes the listing icon from the ZIP root (icon.png); without it the generic icon is shown.
cp icon.png "${STAGE_DIR}/icon.png"
find "${STAGE_DIR}" -name '.DS_Store' -delete

mkdir -p "${DIST_DIR}"
rm -f "${ZIP_PATH}"
(
  cd "${STAGE_DIR}"
  zip -r "${ZIP_PATH}" manifest.json icon.png library -x "*.DS_Store"
)

test -f "${STAGE_DIR}/manifest.json"
test -f "${STAGE_DIR}/icon.png"
test -f "${ADAPTER_STAGE}/Cryptonly.php"
test -f "${ADAPTER_STAGE}/lib/billing/bootstrap.php"
if command -v php >/dev/null 2>&1; then
  php -l "${ADAPTER_STAGE}/Cryptonly.php" >/dev/null
fi
echo "Built ${ZIP_PATH}"
