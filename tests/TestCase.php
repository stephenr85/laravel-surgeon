<?php

namespace Rushing\Surgeon\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Rushing\Surgeon\SurgeonServiceProvider;
use Rushing\Surgeon\Tests\Support\SurfaceServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            SurgeonServiceProvider::class,
            SurfaceServiceProvider::class,
        ];
    }
}
