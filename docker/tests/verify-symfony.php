<?php

declare(strict_types=1);

$lock = json_decode(file_get_contents('composer.lock'), true, 512, JSON_THROW_ON_ERROR);
$series = rtrim(getenv('SYMFONY_REQUIRE'), '.*') . '.';
foreach (array_merge($lock['packages'], $lock['packages-dev']) as $package) {
    $name = $package['name'];
    if (!str_starts_with($name, 'symfony/') || str_starts_with($name, 'symfony/polyfill-')
        || str_ends_with($name, '-contracts') || $name === 'symfony/flex') {
        continue;
    }
    if (!str_starts_with(ltrim($package['version'], 'v'), $series)) {
        fwrite(STDERR, sprintf("%s resolved to %s; expected %s*\n", $name, $package['version'], $series));
        exit(1);
    }
}
