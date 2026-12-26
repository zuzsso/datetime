<?php

/** @noinspection PhpUnhandledExceptionInspection */

declare(strict_types=1);

use DateAndTime\DateAndTimeDiDefinitions;
use DI\ContainerBuilder;

require_once __DIR__ . '/../vendor/autoload.php';

$builder = new ContainerBuilder();

$builder->useAutowiring(true);

$builder->addDefinitions(DateAndTimeDiDefinitions::getDependencies());

$GLOBALS['diContainer'] = $builder->build();
