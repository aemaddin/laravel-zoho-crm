<?php

namespace Asciisd\LaravelZohoCrm\Tests\Unit;

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\Tests\TestCase;
use Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder;
use Asciisd\LaravelZohoCrm\ZohoCrmRecord;
use Illuminate\Support\Collection;

class ZohoCrmQueryBuilderTest extends TestCase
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

    public function test_can_be_instantiated()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);
    }

    public function test_can_add_where_clause()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->where('Email', '=', 'test@example.com');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $result);
        $this->assertSame($builder, $result); // Should return same instance for chaining
    }

    public function test_can_add_multiple_where_clauses()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->where('Email', '=', 'test@example.com')
            ->where('Lead_Status', '=', 'Qualified');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $result);
    }

    public function test_can_set_select_fields()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->select(['First_Name', 'Last_Name', 'Email']);

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $result);
    }

    public function test_can_set_order_by()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->orderBy('Created_Time', 'desc');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $result);
    }

    public function test_order_by_defaults_to_asc()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->orderBy('Last_Name');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $result);
    }

    public function test_can_set_limit()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->limit(50);

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $result);
    }

    public function test_can_get_all_records()
    {
        // Create some test data
        ZohoCrm::generateFakeRecords('Leads', 3);

        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->all();

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(3, $result);
    }

    public function test_can_get_first_record()
    {
        // Create test data
        ZohoCrm::generateFakeRecords('Leads', 2);

        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->first();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('id', $result);
    }

    public function test_first_returns_null_when_no_records()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->first();

        $this->assertNull($result);
    }

    public function test_can_find_record_by_id()
    {
        // Create a record
        $createResult = ZohoCrm::createRecord('Leads', ['Last_Name' => 'FindTest']);
        $recordId = $createResult['id'];

        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->find($recordId);

        $this->assertInstanceOf(ZohoCrmRecord::class, $result);
        $this->assertEquals($recordId, $result->getId());
    }

    public function test_find_returns_null_for_non_existent_record()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->find('non-existent-id');

        $this->assertNull($result);
    }

    public function test_can_get_paginated_results()
    {
        // Create test data
        ZohoCrm::generateFakeRecords('Leads', 15);

        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->paginate(10);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('per_page', $result);
        $this->assertArrayHasKey('current_page', $result);

        $this->assertCount(10, $result['data']);
        $this->assertEquals(15, $result['total']);
        $this->assertEquals(10, $result['per_page']);
    }

    public function test_can_get_records_with_where_clause()
    {
        // Create test data with different statuses
        ZohoCrm::createRecord('Leads', ['Last_Name' => 'Lead1', 'Lead_Status' => 'Qualified']);
        ZohoCrm::createRecord('Leads', ['Last_Name' => 'Lead2', 'Lead_Status' => 'Unqualified']);

        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->select(['Last_Name', 'Lead_Status'])
            ->where('Lead_Status', '=', 'Qualified')
            ->get();

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
        $this->assertEquals('Qualified', $result->first()['Lead_Status']);
    }

    public function test_can_chain_multiple_methods()
    {
        ZohoCrm::generateFakeRecords('Leads', 10);

        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->select(['Last_Name', 'Email'])
            ->where('Lead_Status', '=', 'Qualified')
            ->orderBy('Last_Name', 'asc')
            ->limit(5)
            ->get();

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertLessThanOrEqual(5, $result->count());
    }

    public function test_get_method_returns_collection()
    {
        ZohoCrm::generateFakeRecords('Leads', 2);

        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->get();

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(2, $result);
    }

    public function test_can_handle_different_where_operators()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');

        $operators = ['=', '!=', '>', '<', '>=', '<=', 'like', 'not_like'];

        foreach ($operators as $operator) {
            $result = $builder->where('Field', $operator, 'value');
            $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $result);
        }
    }

    public function test_can_handle_empty_results()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');

        $all = $builder->all();
        $this->assertInstanceOf(Collection::class, $all);
        $this->assertTrue($all->isEmpty());

        $get = $builder->get();
        $this->assertInstanceOf(Collection::class, $get);
        $this->assertTrue($get->isEmpty());
    }

    public function test_can_update_record()
    {
        // Create a record first
        $createResult = ZohoCrm::createRecord('Leads', ['Last_Name' => 'UpdateTest']);
        $recordId = $createResult['id'];

        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->update($recordId, ['Last_Name' => 'Updated']);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
    }

    public function test_can_delete_record()
    {
        // Create a record first
        $createResult = ZohoCrm::createRecord('Leads', ['Last_Name' => 'DeleteTest']);
        $recordId = $createResult['id'];

        $builder = new ZohoCrmQueryBuilder('Leads');
        $result = $builder->delete($recordId);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
    }

    public function test_builder_methods_return_self_for_chaining()
    {
        $builder = new ZohoCrmQueryBuilder('Leads');

        $this->assertSame($builder, $builder->select(['Last_Name']));
        $this->assertSame($builder, $builder->where('Email', '=', 'test@example.com'));
        $this->assertSame($builder, $builder->orderBy('Created_Time'));
        $this->assertSame($builder, $builder->limit(10));
    }

    public function test_can_handle_different_modules()
    {
        $modules = ['Leads', 'Contacts', 'Accounts', 'Deals'];

        foreach ($modules as $module) {
            $builder = new ZohoCrmQueryBuilder($module);
            $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);

            // Test that we can call methods on different modules
            $result = $builder->select(['Name'])->get();
            $this->assertInstanceOf(Collection::class, $result);
        }
    }
}
