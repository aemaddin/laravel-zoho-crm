<?php

namespace Asciisd\LaravelZohoCrm\Tests\Unit;

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\Tests\TestCase;
use Asciisd\LaravelZohoCrm\ZohoCrmService;

class ZohoCrmServiceTest extends TestCase
{
    public function test_service_can_be_instantiated()
    {
        $service = new ZohoCrmService;
        $this->assertInstanceOf(ZohoCrmService::class, $service);
    }

    public function test_service_can_be_resolved_from_container()
    {
        $service = $this->app->make('zoho-crm');
        $this->assertInstanceOf(ZohoCrmService::class, $service);
    }

    public function test_facade_can_access_service()
    {
        $this->assertInstanceOf(ZohoCrmService::class, ZohoCrm::getFacadeRoot());
    }

    public function test_config_can_be_retrieved()
    {
        $config = ZohoCrm::getConfig();
        $this->assertIsArray($config);
        $this->assertArrayHasKey('oauth', $config);
        $this->assertArrayHasKey('environment', $config);
    }

    public function test_config_can_be_updated()
    {
        $newConfig = ['test_key' => 'test_value'];
        ZohoCrm::setConfig($newConfig);

        $config = ZohoCrm::getConfig();
        $this->assertEquals('test_value', $config['test_key']);
    }

    public function test_initialization_status_can_be_checked()
    {
        $this->assertFalse(ZohoCrm::isInitialized());
    }

    public function test_cache_methods_exist()
    {
        $service = ZohoCrm::getFacadeRoot();
        $this->assertTrue(method_exists($service, 'cached'));
        $this->assertTrue(method_exists($service, 'clearCache'));
    }

    public function test_operation_methods_exist()
    {
        $methods = [
            'records', 'modules', 'users', 'org', 'fields',
            'layouts', 'relatedRecords', 'attachments', 'notes',
            'tags', 'customViews',
        ];

        $service = ZohoCrm::getFacadeRoot();
        foreach ($methods as $method) {
            $this->assertTrue(method_exists($service, $method));
        }
    }
}
