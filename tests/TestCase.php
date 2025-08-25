<?php

namespace Asciisd\LaravelZohoCrm\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Asciisd\LaravelZohoCrm\ZohoCrmServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Additional setup if needed
    }

    protected function getPackageProviders($app)
    {
        return [
            ZohoCrmServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app)
    {
        return [
            'ZohoCrm' => \Asciisd\LaravelZohoCrm\Facades\ZohoCrm::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        // Define test environment configuration
        $app['config']->set('zoho-crm.oauth.client_id', 'test_client_id');
        $app['config']->set('zoho-crm.oauth.client_secret', 'test_client_secret');
        $app['config']->set('zoho-crm.oauth.redirect_uri', 'https://test.example.com/callback');
        $app['config']->set('zoho-crm.environment', 'sandbox');
        $app['config']->set('zoho-crm.domain', 'com');
    }
}
