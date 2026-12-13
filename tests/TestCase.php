<?php

namespace SecondBrain\AI\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use SecondBrain\AI\AIServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            AIServiceProvider::class,
        ];
    }
}
