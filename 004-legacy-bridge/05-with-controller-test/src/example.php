<?php

namespace spriebsch\veryOldApplication;

use spriebsch\shinyNewStuff\ShinyNewCalculation;
use spriebsch\shinyNewStuff\ShinyNewStuffBridge;
use spriebsch\shinyNewStuff\SomeService;

require_once __DIR__ . '/../vendor/autoload.php';

$someService = new SomeService;
$shinyCalculation = new ShinyNewCalculation($someService);

ShinyNewStuffBridge::configureWith($shinyCalculation);

new VeryOldApplication()->run();
