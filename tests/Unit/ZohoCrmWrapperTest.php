<?php

namespace Asciisd\LaravelZohoCrm\Tests\Unit;

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\Tests\TestCase;
use Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder;
use Asciisd\LaravelZohoCrm\ZohoCrmWrapper;

class ZohoCrmWrapperTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ZohoCrm::fake();
    }

    protected function tearDown(): void
    {
        ZohoCrm::stopFaking();
        parent::tearDown();
    }

    public function test_can_create_record()
    {
        $data = ['Last_Name' => 'Test', 'Email' => 'test@example.com'];
        $result = ZohoCrmWrapper::createRecord('Leads', $data);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('id', $result);
        $this->assertEquals($data, $result['data']);
    }

    public function test_can_update_record()
    {
        // First create a record
        $createResult = ZohoCrmWrapper::createRecord('Leads', ['Last_Name' => 'Original']);
        $recordId = $createResult['id'];

        // Then update it
        $updateData = ['Last_Name' => 'Updated'];
        $result = ZohoCrmWrapper::updateRecord('Leads', $recordId, $updateData);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertEquals($recordId, $result['id']);
    }

    public function test_can_delete_record()
    {
        // First create a record
        $createResult = ZohoCrmWrapper::createRecord('Leads', ['Last_Name' => 'ToDelete']);
        $recordId = $createResult['id'];

        // Then delete it
        $result = ZohoCrmWrapper::deleteRecord('Leads', $recordId);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertEquals($recordId, $result['id']);
    }

    public function test_can_get_query_builders()
    {
        $queryBuilder = ZohoCrmWrapper::Leads();
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $queryBuilder);

        $queryBuilder = ZohoCrmWrapper::Accounts();
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $queryBuilder);

        $queryBuilder = ZohoCrmWrapper::Contacts();
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $queryBuilder);

        $queryBuilder = ZohoCrmWrapper::Deals();
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $queryBuilder);

        $queryBuilder = ZohoCrmWrapper::Tasks();
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $queryBuilder);

        $queryBuilder = ZohoCrmWrapper::Events();
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $queryBuilder);

        $queryBuilder = ZohoCrmWrapper::Calls();
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $queryBuilder);
    }

    public function test_can_get_custom_module_query_builder()
    {
        $queryBuilder = ZohoCrmWrapper::Module('Custom_Module');
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $queryBuilder);
    }

    public function test_can_handle_different_modules()
    {
        $modules = ['Leads', 'Contacts', 'Accounts', 'Deals'];

        foreach ($modules as $module) {
            $result = ZohoCrmWrapper::createRecord($module, ['Name' => "Test {$module}"]);
            $this->assertTrue($result['success']);
        }
    }

    public function test_create_record_with_empty_data()
    {
        $result = ZohoCrmWrapper::createRecord('Leads', []);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('id', $result);
    }

    public function test_update_record_with_empty_data()
    {
        // Create a record first
        $createResult = ZohoCrmWrapper::createRecord('Leads', ['Last_Name' => 'Test']);
        $recordId = $createResult['id'];

        // Update with empty data
        $result = ZohoCrmWrapper::updateRecord('Leads', $recordId, []);
        $this->assertTrue($result['success']);
    }

    public function test_wrapper_methods_are_static()
    {
        $reflection = new \ReflectionClass(ZohoCrmWrapper::class);

        $methods = ['createRecord', 'updateRecord', 'deleteRecord', 'Leads', 'Accounts', 'Contacts'];

        foreach ($methods as $methodName) {
            $method = $reflection->getMethod($methodName);
            $this->assertTrue($method->isStatic(), "Method {$methodName} should be static");
        }
    }

    public function test_can_handle_custom_modules()
    {
        $result = ZohoCrmWrapper::createRecord('Custom_Module', ['Name' => 'Custom Test']);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('id', $result);
    }

    public function test_legacy_create_methods()
    {
        // Test legacy create methods
        $result = ZohoCrmWrapper::Lead(['Last_Name' => 'Lead Test']);
        $this->assertIsArray($result);
        $this->assertTrue($result['success']);

        $result = ZohoCrmWrapper::Account(['Account_Name' => 'Account Test']);
        $this->assertIsArray($result);
        $this->assertTrue($result['success']);

        $result = ZohoCrmWrapper::Contact(['Last_Name' => 'Contact Test']);
        $this->assertIsArray($result);
        $this->assertTrue($result['success']);

        $result = ZohoCrmWrapper::Deal(['Deal_Name' => 'Deal Test']);
        $this->assertIsArray($result);
        $this->assertTrue($result['success']);

        $result = ZohoCrmWrapper::Task(['Subject' => 'Task Test']);
        $this->assertIsArray($result);
        $this->assertTrue($result['success']);

        $result = ZohoCrmWrapper::Event(['Event_Title' => 'Event Test']);
        $this->assertIsArray($result);
        $this->assertTrue($result['success']);

        $result = ZohoCrmWrapper::Call(['Subject' => 'Call Test']);
        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
    }

    public function test_legacy_custom_method()
    {
        $result = ZohoCrmWrapper::Custom('Projects', ['Name' => 'Project Test']);
        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
    }

    public function test_query_methods_return_different_instances()
    {
        $leads1 = ZohoCrmWrapper::Leads();
        $leads2 = ZohoCrmWrapper::Leads();

        // Should be different instances
        $this->assertNotSame($leads1, $leads2);
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $leads1);
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $leads2);
    }

    public function test_can_chain_operations_on_query_builders()
    {
        ZohoCrmWrapper::createRecord('Leads', ['Last_Name' => 'Chain Test', 'Lead_Status' => 'Qualified']);

        $result = ZohoCrmWrapper::Leads()
            ->select(['Last_Name', 'Lead_Status'])
            ->where('Lead_Status', '=', 'Qualified')
            ->get();

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $result);
    }

    public function test_handles_invalid_module_names()
    {
        // Should still work with fake service
        $result = ZohoCrmWrapper::createRecord('', ['Name' => 'Test']);
        $this->assertTrue($result['success']);

        $result = ZohoCrmWrapper::createRecord('NonExistentModule', ['Name' => 'Test']);
        $this->assertTrue($result['success']);
    }
}
