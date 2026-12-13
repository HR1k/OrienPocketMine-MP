#!/bin/sh
set -eu

cd "$(dirname "$0")/.."

P=patches/bedrock-protocol-compat.patch

if git apply --reverse --check "$P" 2>/dev/null; then
    echo "OrienMC: compatibility patches already applied"
elif git apply --check "$P"; then
    git apply "$P"
    echo "OrienMC: compatibility patches applied"
else
    echo "OrienMC: incompatible dependency version" >&2
    exit 1
fi
