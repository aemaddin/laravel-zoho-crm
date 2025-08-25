<?php

namespace Asciisd\LaravelZohoCrm\Tests\Unit\Models;

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\Models\ZohoCrmModel;
use Asciisd\LaravelZohoCrm\Tests\TestCase;
use Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder;
use Asciisd\LaravelZohoCrm\ZohoCrmRecord;
use Illuminate\Support\Collection;

class TestModel extends ZohoCrmModel
{
    protected static string $module = 'TestModule';
}

class ZohoCrmModelTest extends TestCase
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

    public function test_can_get_module_name()
    {
        $this->assertEquals('TestModule', TestModel::getModule());
    }

    public function test_can_create_record()
    {
        $data = ['Name' => 'Test Record'];
        $result = TestModel::create($data);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('id', $result);
        $this->assertEquals($data, $result['data']);
    }

    public function test_can_find_record()
    {
        // Create a record first
        $createResult = TestModel::create(['Name' => 'Find Me']);
        $recordId = $createResult['id'];

        // Find it
        $record = TestModel::find($recordId);

        $this->assertInstanceOf(ZohoCrmRecord::class, $record);
        $this->assertEquals($recordId, $record->getId());
        $this->assertEquals('Find Me', $record->Name);
    }

    public function test_find_returns_null_for_non_existent()
    {
        $record = TestModel::find('non-existent-id');
        $this->assertNull($record);
    }

    public function test_can_get_all_records()
    {
        // Create some test records
        TestModel::create(['Name' => 'Record 1']);
        TestModel::create(['Name' => 'Record 2']);

        $records = TestModel::all();

        $this->assertInstanceOf(Collection::class, $records);
        $this->assertCount(2, $records);
    }

    public function test_can_get_first_record()
    {
        TestModel::create(['Name' => 'First Record']);
        TestModel::create(['Name' => 'Second Record']);

        $record = TestModel::first();

        $this->assertIsArray($record);
        $this->assertArrayHasKey('id', $record);
    }

    public function test_first_returns_null_when_no_records()
    {
        $record = TestModel::first();
        $this->assertNull($record);
    }

    public function test_can_use_where_clause()
    {
        TestModel::create(['Name' => 'Active Record', 'Status' => 'Active']);
        TestModel::create(['Name' => 'Inactive Record', 'Status' => 'Inactive']);

        $builder = TestModel::where('Status', '=', 'Active');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);

        $records = $builder->get();
        $this->assertInstanceOf(Collection::class, $records);
        $this->assertCount(1, $records);
        $this->assertEquals('Active', $records->first()['Status']);
    }

    public function test_can_use_select_fields()
    {
        TestModel::create(['Name' => 'Test', 'Status' => 'Active', 'Description' => 'Test Description']);

        $builder = TestModel::select(['Name', 'Status']);

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);

        $records = $builder->get();
        $record = $records->first();

        $this->assertArrayHasKey('Name', $record);
        $this->assertArrayHasKey('Status', $record);
    }

    public function test_can_use_order_by()
    {
        $builder = TestModel::orderBy('Name', 'desc');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);
    }

    public function test_can_use_limit()
    {
        // Create multiple records
        for ($i = 1; $i <= 5; $i++) {
            TestModel::create(['Name' => "Record {$i}"]);
        }

        $records = TestModel::limit(3)->get();

        $this->assertInstanceOf(Collection::class, $records);
        $this->assertCount(3, $records);
    }

    public function test_can_paginate()
    {
        // Create multiple records
        for ($i = 1; $i <= 15; $i++) {
            TestModel::create(['Name' => "Record {$i}"]);
        }

        $result = TestModel::paginate(10);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('per_page', $result);
        $this->assertCount(10, $result['data']);
        $this->assertEquals(15, $result['total']);
    }

    public function test_can_update_record()
    {
        $updateResult = TestModel::update('test-id', ['Name' => 'Updated']);

        $this->assertIsArray($updateResult);
        $this->assertTrue($updateResult['success']);
    }

    public function test_can_delete_record()
    {
        $deleteResult = TestModel::delete('test-id');

        $this->assertIsArray($deleteResult);
        $this->assertTrue($deleteResult['success']);
    }

    public function test_can_chain_query_methods()
    {
        TestModel::create(['Name' => 'Test 1', 'Status' => 'Active']);
        TestModel::create(['Name' => 'Test 2', 'Status' => 'Active']);
        TestModel::create(['Name' => 'Test 3', 'Status' => 'Inactive']);

        $records = TestModel::select(['Name', 'Status'])
            ->where('Status', '=', 'Active')
            ->orderBy('Name', 'asc')
            ->limit(1)
            ->get();

        $this->assertInstanceOf(Collection::class, $records);
        $this->assertCount(1, $records);
    }

    public function test_can_create_model_instance()
    {
        $model = new TestModel(['Name' => 'Instance Test']);

        $this->assertInstanceOf(TestModel::class, $model);
        $this->assertEquals('Instance Test', $model->Name);
        $this->assertFalse($model->exists());
    }

    public function test_can_save_model_instance()
    {
        $model = new TestModel(['Name' => 'Save Test']);
        $result = $model->save();

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertTrue($model->exists());
        $this->assertNotNull($model->getId());
    }

    public function test_can_set_and_get_properties()
    {
        $model = new TestModel;

        $model->Name = 'Test Name';
        $model->Status = 'Active';

        $this->assertEquals('Test Name', $model->Name);
        $this->assertEquals('Active', $model->Status);
    }

    public function test_can_update_model_instance()
    {
        $model = new TestModel(['Name' => 'Original']);
        $model->save();

        // Update by changing attributes and saving
        $model->Name = 'Updated';
        $updateResult = $model->save();

        $this->assertIsArray($updateResult);
        $this->assertTrue($updateResult['success']);
        $this->assertEquals('Updated', $model->Name);
    }

    public function test_can_delete_model_instance()
    {
        $model = new TestModel(['Name' => 'To Delete']);
        $model->save();
        $recordId = $model->getId();

        // Use static delete method
        $deleteResult = TestModel::delete($recordId);

        $this->assertIsArray($deleteResult);
        $this->assertTrue($deleteResult['success']);
    }

    public function test_model_has_correct_interfaces()
    {
        $model = new TestModel;

        // ZohoCrmModel doesn't implement ArrayAccess, but has toArray and toJson methods
        $this->assertTrue(method_exists($model, 'toArray'));
        $this->assertTrue(method_exists($model, 'toJson'));
    }

    public function test_can_access_model_properties()
    {
        $model = new TestModel(['Name' => 'Property Test']);

        $this->assertEquals('Property Test', $model->Name);

        $model->Status = 'Active';
        $this->assertEquals('Active', $model->Status);
    }

    public function test_can_convert_model_to_array()
    {
        $data = ['Name' => 'Array Convert', 'Status' => 'Active'];
        $model = new TestModel($data);

        $array = $model->toArray();
        $this->assertIsArray($array);
        $this->assertEquals('Array Convert', $array['Name']);
        $this->assertEquals('Active', $array['Status']);
    }

    public function test_can_convert_model_to_json()
    {
        $data = ['Name' => 'JSON Convert', 'Status' => 'Active'];
        $model = new TestModel($data);

        $json = $model->toJson();
        $this->assertIsString($json);

        $decoded = json_decode($json, true);
        $this->assertEquals($data['Name'], $decoded['Name']);
        $this->assertEquals($data['Status'], $decoded['Status']);
    }

    public function test_static_methods_return_correct_types()
    {
        // Test return types of static methods
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, TestModel::where('field', '=', 'value'));
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, TestModel::select(['field']));
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, TestModel::orderBy('field'));
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, TestModel::limit(10));
    }

    public function test_model_handles_empty_constructor()
    {
        $model = new TestModel;

        $this->assertInstanceOf(TestModel::class, $model);
        $this->assertFalse($model->exists());
        $this->assertNull($model->getId());
    }

    public function test_model_handles_null_values()
    {
        $model = new TestModel(['Name' => null, 'Status' => 'Active']);

        $this->assertNull($model->Name);
        $this->assertEquals('Active', $model->Status);
    }
}
