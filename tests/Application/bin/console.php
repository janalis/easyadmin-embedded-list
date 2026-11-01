<?php

declare(strict_types=1);

use Janalis\EasyAdminEmbeddedList\Tests\Application\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$application = new Application(new Kernel('e2e', false));
exit($application->run());
