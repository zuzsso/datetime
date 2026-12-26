<?php

/** @noinspection PhpUnhandledExceptionInspection */

declare(strict_types=1);

use DateAndTime\DateAndTimeDiManifest;
use DI\ContainerBuilder;

require_once __DIR__ . '/../vendor/autoload.php';

$builder = new ContainerBuilder();

$builder->useAutowiring(true);

$builder->addDefinitions(DateAndTimeDiManifest::getDependencies());

$GLOBALS['diContainer'] = $builder->build();
