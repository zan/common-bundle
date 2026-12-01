# common-bundle

Common code shared among many Symfony applications.

### Compatibility

Supports Symfony **6.4 and 7.4**, with PHP **8.1+** for Symfony 6.4
and **8.2+** for Symfony 7.4. Symfony 5.4 and PHP 8.0 support have been
removed; applications using them must stay on the previous release.

### Local tests

Install Docker (Docker Desktop on macOS/Windows) and Bash. Host PHP and Composer
are unnecessary. From the repository root:

```bash
# Default: PHP 8.2, Symfony 7.4, latest dependencies
./scripts/test

# Select versions and lowest resolvable dependencies
./scripts/test --php 8.1 --symfony 6.4 --dependencies lowest

# Forward arguments to PHPUnit
./scripts/test -- --testsuite unit
./scripts/test -- --filter RequestUtilsTest

# Run every CI combination, continuing after failures
./scripts/test --matrix
```

Supported PHP selections are 8.1, 8.2, and 8.4. PHP 8.1 with Symfony 7.4 is
rejected before building an image.

The first run builds a PHP CLI image with Composer and the test extensions;
subsequent builds reuse Docker layers. Source is mounted read-only and copied
into a temporary directory inside the container. Dependencies, SQLite databases,
and PHPUnit caches stay there and are removed when the container exits.
The working tree and host `vendor/` are untouched. Containers run as your host user.

Composer downloads are cached at
`${XDG_CACHE_HOME:-$HOME/.cache}/common-bundle-tests/composer`.
Set `TEST_COMPOSER_CACHE_DIR` to choose another directory. Dependencies are
resolved afresh per run without a lockfile, matching how consumers install this
library. `composer.lock` is intentionally untracked. A global Symfony Flex plugin
in the image uses `SYMFONY_REQUIRE` to constrain transitive Symfony components;
the runner verifies their versions before invoking PHPUnit. Lowest runs use
`--prefer-lowest --prefer-stable`, respecting platform requirements and security
advisory filtering.

The suite covers query-string parsing through Symfony Request, array utilities,
bundle/container initialization, and SQL helpers using an in-memory SQLite
database reset for each test. SQLite coverage does not verify database-specific SQL.

GitHub Actions uses the same runner:

| PHP | Symfony | Dependencies |
| --- | --- | --- |
| 8.1 | 6.4 | Lowest |
| 8.1 | 6.4 | Latest |
| 8.2 | 7.4 | Lowest |
| 8.2 | 7.4 | Latest |
| 8.4 | 6.4 | Latest |
| 8.4 | 7.4 | Latest |

CI caches Docker layers and Composer downloads, setting `TEST_IMAGE_PREBUILT=1`
after loading the image with Buildx. Leave that unset locally so Docker checks
for Dockerfile changes. Dependency and test failures return nonzero exit codes.

With a compatible host PHP and Composer installation, tests can also run directly:

```bash
composer update
composer test
composer test -- --filter RequestUtilsTest
```

### Code quality

```bash
composer code-quality
```
