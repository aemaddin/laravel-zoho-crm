<?php

namespace Asciisd\LaravelZohoCrm\Tests\Unit;

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\Tests\TestCase;
use Asciisd\LaravelZohoCrm\ZohoCrmRecord;

class ZohoCrmRecordTest extends TestCase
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
        $data = ['id' => 'test-id', 'Last_Name' => 'Test'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $this->assertInstanceOf(ZohoCrmRecord::class, $record);
    }

    public function test_can_get_id()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Test'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $this->assertEquals('test-id', $record->getId());
    }

    public function test_can_get_module()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Test'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $this->assertEquals('Leads', $record->getModule());
    }

    public function test_exists_returns_true_when_has_id()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Test'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $this->assertTrue($record->exists());
    }

    public function test_exists_returns_false_when_no_id()
    {
        $data = ['Last_Name' => 'Test'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $this->assertFalse($record->exists());
    }

    public function test_can_access_properties_as_object_properties()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Smith', 'Email' => 'test@example.com'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $this->assertEquals('Smith', $record->Last_Name);
        $this->assertEquals('test@example.com', $record->Email);
    }

    public function test_can_access_properties_as_array()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Smith', 'Email' => 'test@example.com'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $this->assertEquals('Smith', $record['Last_Name']);
        $this->assertEquals('test@example.com', $record['Email']);
    }

    public function test_can_set_properties_as_object_properties()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Smith'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $record->Email = 'new@example.com';
        $this->assertEquals('new@example.com', $record->Email);
    }

    public function test_can_set_properties_as_array()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Smith'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $record['Email'] = 'new@example.com';
        $this->assertEquals('new@example.com', $record['Email']);
    }

    public function test_can_check_if_property_exists()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Smith'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $this->assertTrue(isset($record->Last_Name));
        $this->assertTrue(isset($record['Last_Name']));
        $this->assertFalse(isset($record->NonExistent));
        $this->assertFalse(isset($record['NonExistent']));
    }

    public function test_can_unset_properties()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Smith', 'Email' => 'test@example.com'];
        $record = new ZohoCrmRecord($data, 'Leads');

        unset($record->Email);
        $this->assertFalse(isset($record->Email));

        unset($record['Last_Name']);
        $this->assertFalse(isset($record['Last_Name']));
    }

    public function test_can_convert_to_array()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Smith', 'Email' => 'test@example.com'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $array = $record->toArray();
        $this->assertIsArray($array);
        $this->assertEquals($data, $array);
    }

    public function test_can_convert_to_json()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Smith', 'Email' => 'test@example.com'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $json = $record->toJson();
        $this->assertIsString($json);
        $this->assertEquals($data, json_decode($json, true));
    }

    public function test_json_serialize_returns_array()
    {
        $data = ['id' => 'test-id', 'Last_Name' => 'Smith'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $serialized = $record->jsonSerialize();
        $this->assertIsArray($serialized);
        $this->assertEquals($data, $serialized);
    }

    public function test_can_update_record()
    {
        // Create a record first
        $createResult = ZohoCrm::createRecord('Leads', ['Last_Name' => 'Original']);
        $recordId = $createResult['id'];

        // Create record object
        $record = new ZohoCrmRecord('Leads', ['id' => $recordId, 'Last_Name' => 'Original']);

        // Update it
        $updateData = ['Last_Name' => 'Updated', 'Email' => 'updated@example.com'];
        $result = $record->update($updateData);

        $this->assertTrue($result);
        $this->assertEquals('Updated', $record->Last_Name);
        $this->assertEquals('updated@example.com', $record->Email);
    }

    public function test_update_returns_false_for_non_existent_record()
    {
        $record = new ZohoCrmRecord('Leads', ['Last_Name' => 'Test']); // No ID
        $result = $record->update(['Last_Name' => 'Updated']);

        $this->assertFalse($result);
    }

    public function test_can_delete_record()
    {
        // Create a record first
        $createResult = ZohoCrm::createRecord('Leads', ['Last_Name' => 'ToDelete']);
        $recordId = $createResult['id'];

        // Create record object
        $record = new ZohoCrmRecord('Leads', ['id' => $recordId, 'Last_Name' => 'ToDelete']);

        // Delete it
        $result = $record->delete();

        $this->assertTrue($result);
        $this->assertFalse($record->exists());
    }

    public function test_delete_returns_false_for_non_existent_record()
    {
        $record = new ZohoCrmRecord('Leads', ['Last_Name' => 'Test']); // No ID
        $result = $record->delete();

        $this->assertFalse($result);
    }

    public function test_can_refresh_record()
    {
        // Create a record
        $createResult = ZohoCrm::createRecord('Leads', ['Last_Name' => 'Original']);
        $recordId = $createResult['id'];

        // Create record object
        $record = new ZohoCrmRecord('Leads', ['id' => $recordId, 'Last_Name' => 'Original']);

        // Update the record externally
        ZohoCrm::updateRecord('Leads', $recordId, ['Last_Name' => 'ExternalUpdate']);

        // Refresh should get the updated data
        $refreshed = $record->refresh();

        $this->assertInstanceOf(ZohoCrmRecord::class, $refreshed);
        $this->assertEquals('ExternalUpdate', $refreshed->Last_Name);
    }

    public function test_refresh_returns_null_for_non_existent_record()
    {
        $record = new ZohoCrmRecord('Leads', ['id' => 'non-existent']);
        $result = $record->refresh();

        $this->assertNull($result);
    }

    public function test_can_get_original_data()
    {
        $originalData = ['id' => 'test-id', 'Last_Name' => 'Smith'];
        $record = new ZohoCrmRecord('Leads', $originalData);

        // Modify the record
        $record->Last_Name = 'Updated';
        $record->Email = 'new@example.com';

        // Original should remain unchanged
        $this->assertEquals($originalData, $record->getOriginal());
    }

    public function test_can_check_if_dirty()
    {
        $record = new ZohoCrmRecord('Leads', ['id' => 'test-id', 'Last_Name' => 'Smith']);

        $this->assertFalse($record->isDirty());

        $record->Last_Name = 'Updated';
        $this->assertTrue($record->isDirty());
    }

    public function test_can_get_dirty_attributes()
    {
        $record = new ZohoCrmRecord('Leads', ['id' => 'test-id', 'Last_Name' => 'Smith', 'Email' => 'old@example.com']);

        $record->Last_Name = 'Updated';
        $record->Email = 'new@example.com';

        $dirty = $record->getDirty();
        $this->assertArrayHasKey('Last_Name', $dirty);
        $this->assertArrayHasKey('Email', $dirty);
        $this->assertEquals('Updated', $dirty['Last_Name']);
        $this->assertEquals('new@example.com', $dirty['Email']);
    }

    public function test_can_get_changes_after_update()
    {
        // Create a record
        $createResult = ZohoCrm::createRecord('Leads', ['Last_Name' => 'Original']);
        $recordId = $createResult['id'];

        $record = new ZohoCrmRecord('Leads', ['id' => $recordId, 'Last_Name' => 'Original']);

        // Update it
        $record->update(['Last_Name' => 'Updated']);

        $changes = $record->getChanges();
        $this->assertArrayHasKey('Last_Name', $changes);
        $this->assertEquals('Updated', $changes['Last_Name']);
    }

    public function test_record_implements_array_access()
    {
        $record = new ZohoCrmRecord('Leads', ['id' => 'test-id']);

        $this->assertInstanceOf(\ArrayAccess::class, $record);
    }

    public function test_record_implements_arrayable()
    {
        $record = new ZohoCrmRecord('Leads', ['id' => 'test-id']);

        $this->assertInstanceOf(\Illuminate\Contracts\Support\Arrayable::class, $record);
    }

    public function test_record_implements_jsonable()
    {
        $record = new ZohoCrmRecord('Leads', ['id' => 'test-id']);

        $this->assertInstanceOf(\Illuminate\Contracts\Support\Jsonable::class, $record);
    }

    public function test_record_implements_json_serializable()
    {
        $record = new ZohoCrmRecord('Leads', ['id' => 'test-id']);

        $this->assertInstanceOf(\JsonSerializable::class, $record);
    }

    public function test_can_handle_null_values()
    {
        $data = ['id' => 'test-id', 'Last_Name' => null, 'Email' => 'test@example.com'];
        $record = new ZohoCrmRecord($data, 'Leads');

        $this->assertNull($record->Last_Name);
        $this->assertEquals('test@example.com', $record->Email);
    }

    public function test_can_handle_nested_arrays()
    {
        $data = [
            'id' => 'test-id',
            'Last_Name' => 'Smith',
            'Custom_Field' => ['nested' => 'value'],
        ];
        $record = new ZohoCrmRecord($data, 'Leads');

        $this->assertIsArray($record->Custom_Field);
        $this->assertEquals(['nested' => 'value'], $record->Custom_Field);
    }
}
