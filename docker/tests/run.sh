#!/usr/bin/env bash
set -euo pipefail

test_dir=$(mktemp -d /tmp/common-bundle-tests.XXXXXX)
trap 'rm -rf -- "$test_dir"' EXIT
tar -C /source --exclude=.git --exclude=vendor --exclude=var --exclude=.phpunit.cache \
    --exclude=composer.lock --exclude=.agents --exclude=.codex --exclude=.aws -cf - . \
    | tar -C "$test_dir" -xf -
cd "$test_dir"

composer validate --strict --no-check-lock
update_options=(--no-interaction --no-progress --prefer-dist --no-scripts)
if [[ "$TEST_DEPENDENCIES" == lowest ]]; then
    update_options+=(--prefer-lowest --prefer-stable)
fi
composer update "${update_options[@]}"

# Guard against accidentally testing a mixture of component release series.
php docker/tests/verify-symfony.php
php vendor/bin/phpunit "$@"
