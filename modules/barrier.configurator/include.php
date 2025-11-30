<?php

use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses(
    'barrier.configurator',
    [
        'BarrierConfigurator\\BarrierFormHandler' => 'lib/BarrierFormHandler.php',
    ]
);

