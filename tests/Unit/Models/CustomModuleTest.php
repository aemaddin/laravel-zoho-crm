<?php

namespace Asciisd\LaravelZohoCrm\Tests\Unit\Models;

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\Models\CustomModule;
use Asciisd\LaravelZohoCrm\Tests\TestCase;
use Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder;
use Asciisd\LaravelZohoCrm\ZohoCrmRecord;
use Illuminate\Support\Collection;

class CustomModuleTest extends TestCase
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

    public function test_can_create_record_in_module()
    {
        $data = ['Name' => 'Test Project', 'Status' => 'Active'];
        $result = CustomModule::createIn('Projects', $data);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('id', $result);
        $this->assertEquals($data, $result['data']);
    }

    public function test_can_get_all_records_from_module()
    {
        CustomModule::createIn('Projects', ['Name' => 'Project 1']);
        CustomModule::createIn('Projects', ['Name' => 'Project 2']);

        $records = CustomModule::allFrom('Projects');

        $this->assertInstanceOf(Collection::class, $records);
        $this->assertCount(2, $records);
    }

    public function test_can_find_record_in_module()
    {
        $createResult = CustomModule::createIn('Projects', ['Name' => 'Find Me']);
        $recordId = $createResult['id'];

        // Use select to ensure the Name field is retrieved
        $record = CustomModule::selectFrom('Projects', ['Name'])->find($recordId);

        $this->assertInstanceOf(ZohoCrmRecord::class, $record);
        $this->assertEquals($recordId, $record->getId());
        $this->assertEquals('Find Me', $record->Name);
    }

    public function test_find_in_returns_null_for_non_existent()
    {
        $record = CustomModule::findIn('Projects', 'non-existent-id');
        $this->assertNull($record);
    }

    public function test_can_update_record_in_module()
    {
        $result = CustomModule::updateIn('Projects', 'test-id', ['Name' => 'Updated']);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
    }

    public function test_can_delete_record_from_module()
    {
        $result = CustomModule::deleteFrom('Projects', 'test-id');

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
    }

    public function test_can_query_module()
    {
        $builder = CustomModule::queryModule('Projects');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);
        $this->assertEquals('Projects', $builder->getModule());
    }

    public function test_can_select_from_module()
    {
        $builder = CustomModule::selectFrom('Projects', ['Name', 'Status']);

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);
        $this->assertEquals(['Name', 'Status'], $builder->getSelect());
    }

    public function test_can_use_where_in_module()
    {
        $builder = CustomModule::whereIn('Projects', 'Status', '=', 'Active');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);

        $wheres = $builder->getWheres();
        $this->assertCount(1, $wheres);
        $this->assertEquals('Status', $wheres[0]['field']);
        $this->assertEquals('Active', $wheres[0]['value']);
    }

    public function test_can_use_order_by_in_module()
    {
        $builder = CustomModule::orderByIn('Projects', 'Name', 'desc');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);

        $orderBy = $builder->getOrderBy();
        $this->assertEquals('Name', $orderBy['field']);
        $this->assertEquals('desc', $orderBy['direction']);
    }

    public function test_can_use_limit_in_module()
    {
        $builder = CustomModule::limitIn('Projects', 10);

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);
        $this->assertEquals(10, $builder->getLimit());
    }

    public function test_can_paginate_from_module()
    {
        // Create test data
        for ($i = 1; $i <= 15; $i++) {
            CustomModule::createIn('Projects', ['Name' => "Project {$i}"]);
        }

        $result = CustomModule::paginateFrom('Projects', 10);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertCount(10, $result['data']);
        $this->assertEquals(15, $result['total']);
    }

    public function test_can_create_instance_with_module()
    {
        $module = new CustomModule('Projects', ['Name' => 'Instance Project']);

        $this->assertInstanceOf(CustomModule::class, $module);
        $this->assertEquals('Projects', $module->getInstanceModule());
        $this->assertEquals('Instance Project', $module->Name);
        $this->assertFalse($module->exists());
    }

    public function test_can_save_instance()
    {
        $module = new CustomModule('Projects', ['Name' => 'Save Test']);
        $result = $module->save();

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertTrue($module->exists());
        $this->assertNotNull($module->getId());
    }

    public function test_can_use_for_method()
    {
        $module = CustomModule::for('Projects');

        $this->assertInstanceOf(CustomModule::class, $module);
        $this->assertEquals('Projects', $module->getInstanceModule());
        $this->assertFalse($module->exists());
    }

    public function test_for_method_allows_chaining()
    {
        $module = CustomModule::for('Projects');
        $module->Name = 'Chained Project';
        $module->Status = 'Active';

        $result = $module->save();

        $this->assertTrue($result['success']);
        $this->assertEquals('Chained Project', $module->Name);
        $this->assertEquals('Active', $module->Status);
    }

    public function test_can_update_instance()
    {
        $module = new CustomModule('Projects', ['Name' => 'Original']);
        $module->save();

        $updateResult = $module->update(['Name' => 'Updated']);

        $this->assertTrue($updateResult);
        $this->assertEquals('Updated', $module->Name);
    }

    public function test_can_delete_instance()
    {
        $module = new CustomModule('Projects', ['Name' => 'To Delete']);
        $module->save();

        $deleteResult = $module->delete();

        $this->assertTrue($deleteResult);
        $this->assertFalse($module->exists());
    }

    public function test_instance_property_access()
    {
        $module = new CustomModule('Projects');

        $module->Name = 'Property Test';
        $module->Status = 'Active';
        $module->Priority = 'High';

        $this->assertEquals('Property Test', $module->Name);
        $this->assertEquals('Active', $module->Status);
        $this->assertEquals('High', $module->Priority);
    }

    public function test_instance_array_access()
    {
        $module = new CustomModule('Projects');

        $module['Name'] = 'Array Test';
        $module['Status'] = 'Active';

        $this->assertEquals('Array Test', $module['Name']);
        $this->assertEquals('Active', $module['Status']);
    }

    public function test_instance_to_array()
    {
        $data = ['Name' => 'Array Convert', 'Status' => 'Active'];
        $module = new CustomModule('Projects', $data);

        $array = $module->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($data, $array);
    }

    public function test_instance_to_json()
    {
        $data = ['Name' => 'JSON Convert', 'Status' => 'Active'];
        $module = new CustomModule('Projects', $data);

        $json = $module->toJson();

        $this->assertIsString($json);
        $decoded = json_decode($json, true);
        $this->assertEquals($data, $decoded);
    }

    public function test_can_handle_different_module_names()
    {
        $modules = ['Projects', 'Custom_Tasks', 'Inventory_Items'];

        foreach ($modules as $moduleName) {
            $result = CustomModule::createIn($moduleName, ['Name' => "Test {$moduleName}"]);
            $this->assertTrue($result['success']);

            $records = CustomModule::allFrom($moduleName);
            $this->assertInstanceOf(Collection::class, $records);
            $this->assertCount(1, $records);
        }
    }

    public function test_static_methods_require_module_parameter()
    {
        // All static methods should require a module name as first parameter
        $reflection = new \ReflectionClass(CustomModule::class);

        $staticMethods = ['createIn', 'allFrom', 'findIn', 'updateIn', 'deleteFrom'];

        foreach ($staticMethods as $methodName) {
            $method = $reflection->getMethod($methodName);
            $parameters = $method->getParameters();

            $this->assertGreaterThan(0, count($parameters));
            $this->assertEquals('moduleName', $parameters[0]->getName());
        }
    }

    public function test_instance_methods_use_instance_module()
    {
        $module = new CustomModule('TestModule', ['Name' => 'Test']);

        // The instance should know its module
        $this->assertEquals('TestModule', $module->getInstanceModule());

        // Save should use the instance module
        $result = $module->save();
        $this->assertTrue($result['success']);
    }

    public function test_can_chain_query_methods_on_module()
    {
        CustomModule::createIn('Projects', ['Name' => 'Active Project', 'Status' => 'Active']);
        CustomModule::createIn('Projects', ['Name' => 'Inactive Project', 'Status' => 'Inactive']);

        $records = CustomModule::queryModule('Projects')
            ->selectFrom('Projects', ['Name', 'Status'])
            ->whereIn('Projects', 'Status', '=', 'Active')
            ->get();

        $this->assertInstanceOf(Collection::class, $records);
        $this->assertCount(1, $records);
        $this->assertEquals('Active', $records->first()['Status']);
    }

    public function test_handles_empty_module_name()
    {
        $this->expectException(\InvalidArgumentException::class);
        new CustomModule('', ['Name' => 'Test']);
    }

    public function test_handles_null_module_name()
    {
        $this->expectException(\TypeError::class);
        new CustomModule(null, ['Name' => 'Test']);
    }
}
