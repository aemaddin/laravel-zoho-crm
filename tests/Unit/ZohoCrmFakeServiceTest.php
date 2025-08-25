<?php

namespace Asciisd\LaravelZohoCrm\Tests\Unit;

use Asciisd\LaravelZohoCrm\Tests\TestCase;
use Asciisd\LaravelZohoCrm\ZohoCrmFakeService;

class ZohoCrmFakeServiceTest extends TestCase
{
    protected ZohoCrmFakeService $fakeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeService = new ZohoCrmFakeService;
    }

    public function test_can_be_instantiated()
    {
        $this->assertInstanceOf(ZohoCrmFakeService::class, $this->fakeService);
    }

    public function test_can_enable_and_disable_faking()
    {
        $this->assertFalse($this->fakeService->isFaking());

        $this->fakeService->fake();
        $this->assertTrue($this->fakeService->isFaking());

        $this->fakeService->stopFaking();
        $this->assertFalse($this->fakeService->isFaking());
    }

    public function test_can_fake_create_record()
    {
        $this->fakeService->fake();

        $data = ['Last_Name' => 'Test', 'Email' => 'test@example.com'];
        $result = $this->fakeService->fakeCreateRecord('Leads', $data);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('id', $result);
        $this->assertEquals($data, $result['data']);
    }

    public function test_can_fake_update_record()
    {
        $this->fakeService->fake();

        // Create a record first
        $createResult = $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'Original']);
        $recordId = $createResult['id'];

        // Update it
        $updateData = ['Last_Name' => 'Updated'];
        $result = $this->fakeService->fakeUpdateRecord('Leads', $recordId, $updateData);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertEquals($recordId, $result['id']);
    }

    public function test_can_fake_delete_record()
    {
        $this->fakeService->fake();

        // Create a record first
        $createResult = $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'ToDelete']);
        $recordId = $createResult['id'];

        // Delete it
        $result = $this->fakeService->fakeDeleteRecord('Leads', $recordId);

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertEquals($recordId, $result['id']);
    }

    public function test_can_fake_retrieve_records()
    {
        $this->fakeService->fake();

        // Create some records
        $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'Lead1']);
        $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'Lead2']);

        $result = $this->fakeService->fakeRetrieveRecords('Leads');

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
    }

    public function test_can_fake_find_record()
    {
        $this->fakeService->fake();

        // Create a record
        $createResult = $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'FindMe']);
        $recordId = $createResult['id'];

        // Find it
        $result = $this->fakeService->fakeFindRecord('Leads', $recordId);

        $this->assertIsArray($result);
        $this->assertEquals($recordId, $result['id']);
        $this->assertEquals('FindMe', $result['Last_Name']);
    }

    public function test_find_returns_null_for_non_existent_record()
    {
        $this->fakeService->fake();

        $result = $this->fakeService->fakeFindRecord('Leads', 'non-existent-id');
        $this->assertNull($result);
    }

    public function test_can_generate_fake_records()
    {
        $this->fakeService->fake();

        $this->fakeService->generateFakeRecords('Leads', 5);

        $records = $this->fakeService->getStoredRecords('Leads');
        $this->assertCount(5, $records);

        // Check that records have realistic data
        $firstRecord = array_values($records)[0];
        $this->assertArrayHasKey('Last_Name', $firstRecord);
        $this->assertArrayHasKey('Email', $firstRecord);
        $this->assertArrayHasKey('Company', $firstRecord);
    }

    public function test_can_generate_fake_records_with_custom_data()
    {
        $this->fakeService->fake();

        $customData = ['Industry' => 'Technology'];
        $this->fakeService->generateFakeRecords('Leads', 2, $customData);

        $records = $this->fakeService->getStoredRecords('Leads');
        $this->assertCount(2, $records);

        foreach ($records as $record) {
            $this->assertEquals('Technology', $record['Industry']);
        }
    }

    public function test_can_get_stored_records()
    {
        $this->fakeService->fake();

        $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'Lead1']);
        $this->fakeService->fakeCreateRecord('Contacts', ['Last_Name' => 'Contact1']);

        $leadRecords = $this->fakeService->getStoredRecords('Leads');
        $contactRecords = $this->fakeService->getStoredRecords('Contacts');

        $this->assertCount(1, $leadRecords);
        $this->assertCount(1, $contactRecords);
    }

    public function test_can_clear_stored_records()
    {
        $this->fakeService->fake();

        $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'Lead1']);
        $this->fakeService->fakeCreateRecord('Contacts', ['Last_Name' => 'Contact1']);

        $this->assertCount(1, $this->fakeService->getStoredRecords('Leads'));
        $this->assertCount(1, $this->fakeService->getStoredRecords('Contacts'));

        $this->fakeService->clearStoredRecords();

        $this->assertCount(0, $this->fakeService->getStoredRecords('Leads'));
        $this->assertCount(0, $this->fakeService->getStoredRecords('Contacts'));
    }

    public function test_can_assert_record_created()
    {
        $this->fakeService->fake();

        $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'Test']);

        $this->assertTrue($this->fakeService->assertRecordCreated('Leads'));
        $this->assertFalse($this->fakeService->assertRecordCreated('Contacts'));
    }

    public function test_can_assert_record_created_with_data()
    {
        $this->fakeService->fake();

        $data = ['Last_Name' => 'Smith', 'Email' => 'smith@example.com'];
        $this->fakeService->fakeCreateRecord('Leads', $data);

        $this->assertTrue($this->fakeService->assertRecordCreated('Leads', ['Last_Name' => 'Smith']));
        $this->assertTrue($this->fakeService->assertRecordCreated('Leads', $data));
        $this->assertFalse($this->fakeService->assertRecordCreated('Leads', ['Last_Name' => 'Jones']));
    }

    public function test_can_assert_record_updated()
    {
        $this->fakeService->fake();

        // Create and update a record
        $createResult = $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'Original']);
        $recordId = $createResult['id'];
        $this->fakeService->fakeUpdateRecord('Leads', $recordId, ['Last_Name' => 'Updated']);

        $this->assertTrue($this->fakeService->assertRecordUpdated('Leads', $recordId));
        $this->assertTrue($this->fakeService->assertRecordUpdated('Leads', $recordId, ['Last_Name' => 'Updated']));
        $this->assertFalse($this->fakeService->assertRecordUpdated('Leads', 'non-existent-id'));
    }

    public function test_can_assert_record_deleted()
    {
        $this->fakeService->fake();

        // Create and delete a record
        $createResult = $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'ToDelete']);
        $recordId = $createResult['id'];
        $this->fakeService->fakeDeleteRecord('Leads', $recordId);

        $this->assertTrue($this->fakeService->assertRecordDeleted('Leads', $recordId));
        $this->assertFalse($this->fakeService->assertRecordDeleted('Leads', 'non-existent-id'));
    }

    public function test_can_use_custom_responses()
    {
        $customResponses = [
            'create' => [
                'Leads' => function ($data) {
                    return [
                        'success' => false,
                        'message' => 'Custom error',
                        'errors' => ['Custom validation error'],
                    ];
                },
            ],
        ];

        $this->fakeService->fake($customResponses);

        $result = $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'Test']);

        $this->assertFalse($result['success']);
        $this->assertEquals('Custom error', $result['message']);
        $this->assertContains('Custom validation error', $result['errors']);
    }

    public function test_custom_responses_can_return_arrays()
    {
        $customResponses = [
            'create' => [
                'Leads' => [
                    'success' => true,
                    'id' => 'custom-id-123',
                    'message' => 'Custom success',
                ],
            ],
        ];

        $this->fakeService->fake($customResponses);

        $result = $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'Test']);

        $this->assertTrue($result['success']);
        $this->assertEquals('custom-id-123', $result['id']);
        $this->assertEquals('Custom success', $result['message']);
    }

    public function test_generates_realistic_fake_data_for_different_modules()
    {
        $this->fakeService->fake();

        $modules = ['Leads', 'Contacts', 'Accounts', 'Deals', 'Tasks', 'Events', 'Calls'];

        foreach ($modules as $module) {
            $this->fakeService->generateFakeRecords($module, 1);
            $records = $this->fakeService->getStoredRecords($module);

            $this->assertCount(1, $records);
            $record = array_values($records)[0];

            // Each module should have some basic fields
            $this->assertArrayHasKey('id', $record);
            $this->assertNotEmpty($record['id']);
        }
    }

    public function test_fake_service_respects_field_selection()
    {
        $this->fakeService->fake();

        // Create a record with multiple fields
        $createResult = $this->fakeService->fakeCreateRecord('Leads', [
            'Last_Name' => 'Test',
            'Email' => 'test@example.com',
            'Company' => 'Test Corp',
        ]);
        $recordId = $createResult['id'];

        // Find with specific fields
        $result = $this->fakeService->fakeFindRecord('Leads', $recordId, ['Last_Name', 'Email']);

        $this->assertArrayHasKey('id', $result); // ID should always be included
        $this->assertArrayHasKey('Last_Name', $result);
        $this->assertArrayHasKey('Email', $result);
        $this->assertArrayNotHasKey('Company', $result); // Should be filtered out
    }

    public function test_fake_service_handles_empty_field_selection()
    {
        $this->fakeService->fake();

        $createResult = $this->fakeService->fakeCreateRecord('Leads', ['Last_Name' => 'Test']);
        $recordId = $createResult['id'];

        // Find with empty field selection should return all fields
        $result = $this->fakeService->fakeFindRecord('Leads', $recordId, []);

        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('Last_Name', $result);
    }
}
