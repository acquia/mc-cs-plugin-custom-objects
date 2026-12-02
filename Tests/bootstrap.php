<?php

declare(strict_types=1);

require __DIR__.'/../../../vendor/autoload.php';

$root = dirname(__DIR__, 3);

DG\BypassFinals::enable();
DG\BypassFinals::allowPaths([
    $root.'/app/*',
    $root.'/plugins/*',
]);
