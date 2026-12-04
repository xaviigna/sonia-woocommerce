#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
slug="sonia-for-woocommerce"
dist="$root/dist"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT

rm -rf "$dist"
mkdir -p "$dist" "$stage/$slug"

rsync -a \
  --exclude='.git' --exclude='.gitignore' --exclude='.DS_Store' \
  --exclude='bin' --exclude='tests' --exclude='dist' --exclude='docs' \
  --exclude='README.md' --exclude='node_modules' --exclude='*.log' \
  "$root/" "$stage/$slug/"

(cd "$stage" && zip -qrX "$dist/$slug.zip" "$slug")

rm "$stage/$slug/includes/class-update-checker.php"
(cd "$stage" && zip -qrX "$dist/$slug-wporg.zip" "$slug")

ls -l "$dist"
