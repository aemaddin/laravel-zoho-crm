<?php

namespace Asciisd\LaravelZohoCrm\Tests\Unit\Models;

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\Models\Lead;
use Asciisd\LaravelZohoCrm\Tests\TestCase;
use Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder;
use Illuminate\Support\Collection;

class LeadModelTest extends TestCase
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

    public function test_has_correct_module_name()
    {
        $this->assertEquals('Leads', Lead::getModule());
    }

    public function test_can_create_lead()
    {
        $data = [
            'Last_Name' => 'Smith',
            'Email' => 'john@example.com',
            'Company' => 'Acme Corp',
        ];

        $result = Lead::create($data);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('id', $result);
        $this->assertEquals($data, $result['data']);
    }

    public function test_qualified_convenience_method()
    {
        Lead::create(['Last_Name' => 'Qualified Lead', 'Lead_Status' => 'Qualified']);
        Lead::create(['Last_Name' => 'Unqualified Lead', 'Lead_Status' => 'Unqualified']);

        $builder = Lead::qualified();

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);

        $records = $builder->get();
        $this->assertInstanceOf(Collection::class, $records);
        $this->assertCount(1, $records);
        $this->assertEquals('Qualified', $records->first()['Lead_Status']);
    }

    public function test_by_industry_convenience_method()
    {
        Lead::create(['Last_Name' => 'Tech Lead', 'Industry' => 'Technology']);
        Lead::create(['Last_Name' => 'Finance Lead', 'Industry' => 'Finance']);

        $builder = Lead::byIndustry('Technology');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);

        $records = $builder->get();
        $this->assertCount(1, $records);
        $this->assertEquals('Technology', $records->first()['Industry']);
    }

    public function test_by_source_convenience_method()
    {
        Lead::create(['Last_Name' => 'Web Lead', 'Lead_Source' => 'Web Form']);
        Lead::create(['Last_Name' => 'Email Lead', 'Lead_Source' => 'Email']);

        $builder = Lead::bySource('Web Form');

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);

        $records = $builder->get();
        $this->assertCount(1, $records);
        $this->assertEquals('Web Form', $records->first()['Lead_Source']);
    }

    public function test_high_value_convenience_method()
    {
        Lead::create(['Last_Name' => 'High Value', 'Annual_Revenue' => 2000000]);
        Lead::create(['Last_Name' => 'Low Value', 'Annual_Revenue' => 500000]);

        $builder = Lead::highValue(1000000);

        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $builder);

        $records = $builder->get();
        $this->assertCount(1, $records);
        $this->assertEquals(2000000, $records->first()['Annual_Revenue']);
    }

    public function test_convert_to_contact_method()
    {
        $lead = new Lead([
            'Last_Name' => 'Convert Me',
            'First_Name' => 'John',
            'Email' => 'convert@example.com',
            'Company' => 'Convert Corp',
        ]);
        $lead->save();

        $result = $lead->convertToContact(['Account_Name' => 'Convert Corp Account']);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('contact_id', $result);
        $this->assertArrayHasKey('account_id', $result);
        $this->assertEquals('Converted', $lead->Lead_Status);
    }

    public function test_convert_to_contact_without_account()
    {
        $lead = new Lead([
            'Last_Name' => 'Simple Convert',
            'Email' => 'simple@example.com',
        ]);
        $lead->save();

        $result = $lead->convertToContact();

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('contact_id', $result);
    }

    public function test_convert_to_contact_fails_without_id()
    {
        $lead = new Lead(['Last_Name' => 'No ID Lead']);

        $result = $lead->convertToContact();

        $this->assertIsArray($result);
        $this->assertFalse($result['success']);
        $this->assertEquals('Lead must be saved before conversion', $result['message']);
    }

    public function test_lead_instance_creation()
    {
        $lead = new Lead([
            'Last_Name' => 'Instance Lead',
            'Email' => 'instance@example.com',
        ]);

        $this->assertInstanceOf(Lead::class, $lead);
        $this->assertEquals('Instance Lead', $lead->Last_Name);
        $this->assertEquals('instance@example.com', $lead->Email);
        $this->assertFalse($lead->exists());
    }

    public function test_lead_instance_save()
    {
        $lead = new Lead([
            'Last_Name' => 'Save Test',
            'Email' => 'save@example.com',
        ]);

        $result = $lead->save();

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertTrue($lead->exists());
        $this->assertNotNull($lead->getId());
    }

    public function test_lead_instance_update()
    {
        $lead = new Lead(['Last_Name' => 'Update Test']);
        $lead->save();

        $updateResult = $lead->update(['Lead_Status' => 'Qualified']);

        $this->assertTrue($updateResult);
        $this->assertEquals('Qualified', $lead->Lead_Status);
    }

    public function test_lead_instance_delete()
    {
        $lead = new Lead(['Last_Name' => 'Delete Test']);
        $lead->save();

        $deleteResult = $lead->delete();

        $this->assertTrue($deleteResult);
        $this->assertFalse($lead->exists());
    }

    public function test_lead_property_access()
    {
        $lead = new Lead;

        $lead->Last_Name = 'Property Test';
        $lead->Email = 'property@example.com';
        $lead->Lead_Status = 'Not Contacted';

        $this->assertEquals('Property Test', $lead->Last_Name);
        $this->assertEquals('property@example.com', $lead->Email);
        $this->assertEquals('Not Contacted', $lead->Lead_Status);
    }

    public function test_lead_array_access()
    {
        $lead = new Lead;

        $lead['Last_Name'] = 'Array Test';
        $lead['Email'] = 'array@example.com';

        $this->assertEquals('Array Test', $lead['Last_Name']);
        $this->assertEquals('array@example.com', $lead['Email']);
    }

    public function test_lead_to_array()
    {
        $data = [
            'Last_Name' => 'Array Convert',
            'Email' => 'convert@example.com',
            'Company' => 'Convert Corp',
        ];

        $lead = new Lead($data);
        $array = $lead->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($data, $array);
    }

    public function test_lead_to_json()
    {
        $data = [
            'Last_Name' => 'JSON Convert',
            'Email' => 'json@example.com',
        ];

        $lead = new Lead($data);
        $json = $lead->toJson();

        $this->assertIsString($json);
        $decoded = json_decode($json, true);
        $this->assertEquals($data, $decoded);
    }

    public function test_lead_convenience_methods_return_query_builder()
    {
        $methods = [
            'qualified',
            ['byIndustry', 'Technology'],
            ['bySource', 'Web Form'],
            ['highValue', 1000000],
        ];

        foreach ($methods as $method) {
            if (is_array($method)) {
                $result = Lead::{$method[0]}($method[1]);
            } else {
                $result = Lead::{$method}();
            }

            $this->assertInstanceOf(ZohoCrmQueryBuilder::class, $result);
        }
    }

    public function test_lead_static_methods()
    {
        // Test that static methods work correctly
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, Lead::where('Email', '=', 'test@example.com'));
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, Lead::select(['Last_Name', 'Email']));
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, Lead::orderBy('Created_Time'));
        $this->assertInstanceOf(ZohoCrmQueryBuilder::class, Lead::limit(10));
    }

    public function test_lead_chaining_with_convenience_methods()
    {
        Lead::create(['Last_Name' => 'Tech Lead', 'Industry' => 'Technology', 'Lead_Status' => 'Qualified']);
        Lead::create(['Last_Name' => 'Finance Lead', 'Industry' => 'Finance', 'Lead_Status' => 'Qualified']);

        $records = Lead::qualified()
            ->byIndustry('Technology')
            ->select(['Last_Name', 'Industry'])
            ->get();

        $this->assertInstanceOf(Collection::class, $records);
        $this->assertCount(1, $records);
        $this->assertEquals('Technology', $records->first()['Industry']);
    }

    public function test_lead_handles_null_values()
    {
        $lead = new Lead([
            'Last_Name' => 'Null Test',
            'Email' => null,
            'Company' => 'Test Corp',
        ]);

        $this->assertEquals('Null Test', $lead->Last_Name);
        $this->assertNull($lead->Email);
        $this->assertEquals('Test Corp', $lead->Company);
    }
}
