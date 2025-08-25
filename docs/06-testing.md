# Testing Guide

This comprehensive guide covers testing your Laravel applications that use Zoho CRM integration, including the powerful fake functionality for mocking API responses.

## Overview

The Laravel Zoho CRM package provides extensive testing capabilities through the `ZohoCrm::fake()` method, allowing you to test your application without making actual API calls to Zoho CRM.

## Why Use Fake Testing?

- **No API Calls**: Test without hitting the real Zoho CRM API
- **Fast Tests**: Fake responses are instant
- **Predictable Data**: Control exactly what data is returned
- **No Rate Limits**: Avoid API rate limiting during testing
- **Offline Testing**: Test without internet connection
- **Cost Effective**: No API usage costs during testing
- **Reliable**: Tests don't fail due to network issues

## Basic Fake Setup

### Enable Faking

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Enable faking - all ZohoCrm operations will now be faked
ZohoCrm::fake();

// Your application code works normally
$result = ZohoCrm::Lead(['Last_Name' => 'Test', 'Email' => 'test@example.com']);

// Disable faking
ZohoCrm::stopFaking();
```

### Check Faking Status

```php
if (ZohoCrm::isFaking()) {
    echo "Faking is enabled";
} else {
    echo "Using real API";
}
```

## Pest Testing Framework

### Basic Test Setup

```php
<?php

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

describe('Lead Management', function () {
    beforeEach(function () {
        ZohoCrm::fake();
    });

    afterEach(function () {
        ZohoCrm::stopFaking();
    });

    it('can create a lead', function () {
        $leadData = [
            'Last_Name' => 'Test Lead',
            'Email' => 'test@example.com',
            'Company' => 'Test Company'
        ];

        $result = ZohoCrm::Lead($leadData);

        expect($result['success'])->toBeTrue();
        expect($result['id'])->toBeString();
        expect(ZohoCrm::assertRecordCreated('Leads'))->toBeTrue();
    });

    it('can retrieve leads', function () {
        // Generate fake data
        ZohoCrm::generateFakeRecords('Leads', 5);

        $leads = ZohoCrm::Leads()->all();

        expect($leads)->toHaveCount(5);
        expect($leads->first())->toHaveKey('Last_Name');
    });

    it('can find specific lead', function () {
        // Create a lead
        $createResult = ZohoCrm::Lead(['Last_Name' => 'Findable Lead']);
        $leadId = $createResult['id'];

        // Find the lead
        $lead = ZohoCrm::Leads()->find($leadId);

        expect($lead)->not->toBeNull();
        expect($lead->getId())->toBe($leadId);
        expect($lead->Last_Name)->toBe('Findable Lead');
    });

    it('can update leads', function () {
        // Create a lead
        $createResult = ZohoCrm::Lead(['Last_Name' => 'Original Name']);
        $leadId = $createResult['id'];

        // Update the lead
        $lead = ZohoCrm::Leads()->find($leadId);
        $updateResult = $lead->update(['Last_Name' => 'Updated Name']);

        expect($updateResult)->toBeTrue();
        expect($lead->Last_Name)->toBe('Updated Name');
    });

    it('can delete leads', function () {
        // Create a lead
        $createResult = ZohoCrm::Lead(['Last_Name' => 'To Be Deleted']);
        $leadId = $createResult['id'];

        // Delete the lead
        $lead = ZohoCrm::Leads()->find($leadId);
        $deleteResult = $lead->delete();

        expect($deleteResult)->toBeTrue();
        expect($lead->exists())->toBeFalse();
    });
});
```

### Advanced Pest Tests

```php
describe('Sales Pipeline', function () {
    beforeEach(function () {
        ZohoCrm::fake();
    });

    afterEach(function () {
        ZohoCrm::stopFaking();
    });

    it('can manage deal progression', function () {
        // Create a deal
        $dealData = [
            'Deal_Name' => 'Test Deal',
            'Amount' => 50000,
            'Stage' => 'Qualification'
        ];

        $result = ZohoCrm::Deal($dealData);
        expect($result['success'])->toBeTrue();

        $dealId = $result['id'];
        $deal = ZohoCrm::Deals()->find($dealId);

        // Progress through stages
        $stages = [
            'Needs Analysis' => 50,
            'Proposal/Price Quote' => 75,
            'Closed Won' => 100
        ];

        foreach ($stages as $stage => $probability) {
            $deal->update([
                'Stage' => $stage,
                'Probability' => $probability
            ]);

            expect($deal->Stage)->toBe($stage);
            expect($deal->Probability)->toBe($probability);
        }
    });

    it('can filter deals by stage', function () {
        // Create deals in different stages
        $stages = ['Qualification', 'Needs Analysis', 'Proposal/Price Quote'];
        
        foreach ($stages as $stage) {
            ZohoCrm::Deal([
                'Deal_Name' => "Deal in {$stage}",
                'Stage' => $stage,
                'Amount' => 25000
            ]);
        }

        // Filter by specific stage
        $qualificationDeals = ZohoCrm::Deals()
            ->where('Stage', '=', 'Qualification')
            ->get();

        expect($qualificationDeals)->toHaveCount(1);
        expect($qualificationDeals->first()['Stage'])->toBe('Qualification');
    });
});
```

## PHPUnit Testing

### Basic PHPUnit Setup

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

class ZohoCrmIntegrationTest extends TestCase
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

    public function test_can_create_lead()
    {
        $leadData = [
            'Last_Name' => 'Test Lead',
            'Email' => 'test@example.com',
            'Company' => 'Test Company'
        ];

        $result = ZohoCrm::Lead($leadData);

        $this->assertTrue($result['success']);
        $this->assertIsString($result['id']);
        $this->assertTrue(ZohoCrm::assertRecordCreated('Leads'));
    }

    public function test_can_retrieve_leads()
    {
        // Generate fake data
        ZohoCrm::generateFakeRecords('Leads', 3);

        $leads = ZohoCrm::Leads()->all();

        $this->assertCount(3, $leads);
        $this->assertArrayHasKey('Last_Name', $leads->first());
    }

    public function test_can_update_lead()
    {
        // Create lead
        $createResult = ZohoCrm::Lead(['Last_Name' => 'Original']);
        $leadId = $createResult['id'];

        // Update lead
        $updateResult = ZohoCrm::updateRecord('Leads', $leadId, [
            'Last_Name' => 'Updated'
        ]);

        $this->assertTrue($updateResult['success']);

        // Verify update
        $lead = ZohoCrm::Leads()->find($leadId);
        $this->assertEquals('Updated', $lead->Last_Name);
    }
}
```

### Testing Laravel Features

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

class LeadFormTest extends TestCase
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

    public function test_lead_form_submission()
    {
        // Simulate form submission
        $response = $this->post('/leads', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'company' => 'Acme Corp'
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Assert lead was created in Zoho CRM
        $this->assertTrue(ZohoCrm::assertRecordCreated('Leads', [
            'First_Name' => 'John',
            'Last_Name' => 'Doe',
            'Email' => 'john.doe@example.com'
        ]));
    }

    public function test_lead_listing_page()
    {
        // Generate test data
        ZohoCrm::generateFakeRecords('Leads', 10);

        $response = $this->get('/leads');

        $response->assertStatus(200);
        $response->assertViewHas('leads');

        $leads = $response->viewData('leads');
        $this->assertCount(10, $leads);
    }

    public function test_lead_detail_page()
    {
        // Create a lead
        $createResult = ZohoCrm::Lead([
            'First_Name' => 'Jane',
            'Last_Name' => 'Smith',
            'Email' => 'jane.smith@example.com'
        ]);

        $leadId = $createResult['id'];

        $response = $this->get("/leads/{$leadId}");

        $response->assertStatus(200);
        $response->assertSee('Jane Smith');
        $response->assertSee('jane.smith@example.com');
    }
}
```

## Custom Fake Responses

### Static Custom Responses

```php
ZohoCrm::fake([
    'create' => [
        'Leads' => [
            'success' => true,
            'id' => 'custom-lead-id',
            'message' => 'Custom lead created'
        ]
    ],
    'retrieve' => [
        'Leads' => [
            ['id' => '1', 'Last_Name' => 'Custom Lead 1'],
            ['id' => '2', 'Last_Name' => 'Custom Lead 2']
        ]
    ]
]);

// Now all create operations return custom response
$result = ZohoCrm::Lead(['Last_Name' => 'Test']);
// Returns: ['success' => true, 'id' => 'custom-lead-id', ...]

// All retrieve operations return custom data
$leads = ZohoCrm::Leads()->all();
// Returns collection with custom lead data
```

### Dynamic Custom Responses

```php
ZohoCrm::fake([
    'create' => [
        'Leads' => function ($data, $recordId) {
            return [
                'success' => true,
                'id' => 'dynamic-' . $recordId,
                'message' => 'Created lead: ' . $data['Last_Name'],
                'data' => $data
            ];
        }
    ],
    'find' => [
        'Leads' => function ($recordId, $fields) {
            return [
                'id' => $recordId,
                'Last_Name' => 'Dynamic Lead',
                'Email' => 'dynamic@example.com',
                'fields_requested' => $fields
            ];
        }
    ]
]);
```

### Testing Error Scenarios

```php
it('handles create failures', function () {
    ZohoCrm::fake([
        'create' => [
            'Leads' => [
                'success' => false,
                'message' => 'Validation failed',
                'errors' => ['Email is required']
            ]
        ]
    ]);

    $result = ZohoCrm::Lead(['Last_Name' => 'Test']);

    expect($result['success'])->toBeFalse();
    expect($result['message'])->toBe('Validation failed');
});

it('handles network errors', function () {
    ZohoCrm::fake([
        'create' => [
            'Leads' => function () {
                throw new \Exception('Network timeout');
            }
        ]
    ]);

    expect(function () {
        ZohoCrm::Lead(['Last_Name' => 'Test']);
    })->toThrow(\Exception::class, 'Network timeout');
});
```

## Test Data Generation

### Generate Fake Records

```php
// Generate fake leads
ZohoCrm::fake();
ZohoCrm::generateFakeRecords('Leads', 10);

$leads = ZohoCrm::Leads()->all();
expect($leads)->toHaveCount(10);

// Generate different modules
ZohoCrm::generateFakeRecords('Contacts', 5);
ZohoCrm::generateFakeRecords('Accounts', 3);
ZohoCrm::generateFakeRecords('Deals', 7);

$contacts = ZohoCrm::Contacts()->all();
$accounts = ZohoCrm::Accounts()->all();
$deals = ZohoCrm::Deals()->all();

expect($contacts)->toHaveCount(5);
expect($accounts)->toHaveCount(3);
expect($deals)->toHaveCount(7);
```

### Realistic Test Data

Generated fake records include realistic data:

```php
ZohoCrm::fake();
ZohoCrm::generateFakeRecords('Leads', 1);

$lead = ZohoCrm::Leads()->first();

// Lead will have realistic data like:
// {
//     "id": "1000000000000000000",
//     "Last_Name": "Fake Lead 1000000000000000000",
//     "First_Name": "Test",
//     "Email": "fake1000000000000000000@example.com",
//     "Company": "Fake Company 1000000000000000000",
//     "Phone": "+1234567890",
//     "Lead_Status": "Not Contacted",
//     "Lead_Source": "Web Form"
// }
```

## Assertion Methods

### Record Creation Assertions

```php
ZohoCrm::fake();

// Create some records
ZohoCrm::Lead(['Last_Name' => 'Test Lead']);
ZohoCrm::Contact(['Last_Name' => 'Test Contact']);

// Assert records were created
expect(ZohoCrm::assertRecordCreated('Leads'))->toBeTrue();
expect(ZohoCrm::assertRecordCreated('Contacts'))->toBeTrue();
expect(ZohoCrm::assertRecordCreated('Accounts'))->toBeFalse();

// Assert specific record data
expect(ZohoCrm::assertRecordCreated('Leads', [
    'Last_Name' => 'Test Lead'
]))->toBeTrue();

expect(ZohoCrm::assertRecordCreated('Leads', [
    'Last_Name' => 'Different Lead'
]))->toBeFalse();
```

### Stored Records Inspection

```php
ZohoCrm::fake();

// Create records
ZohoCrm::Lead(['Last_Name' => 'Lead 1']);
ZohoCrm::Lead(['Last_Name' => 'Lead 2']);
ZohoCrm::Contact(['Last_Name' => 'Contact 1']);

// Get stored records
$storedLeads = ZohoCrm::getStoredRecords('Leads');
$storedContacts = ZohoCrm::getStoredRecords('Contacts');

expect($storedLeads)->toHaveCount(2);
expect($storedContacts)->toHaveCount(1);

// Inspect record data
foreach ($storedLeads as $id => $record) {
    expect($record)->toHaveKey('Last_Name');
    expect($record)->toHaveKey('id');
}
```

### Clear Test Data

```php
ZohoCrm::fake();

// Create test data
ZohoCrm::Lead(['Last_Name' => 'Test']);
expect(ZohoCrm::getStoredRecords('Leads'))->toHaveCount(1);

// Clear all stored records
ZohoCrm::clearStoredRecords();
expect(ZohoCrm::getStoredRecords('Leads'))->toHaveCount(0);
```

## Testing Patterns

### Test Record Workflows

```php
it('can complete lead to customer workflow', function () {
    ZohoCrm::fake();

    // 1. Create lead
    $leadResult = ZohoCrm::Lead([
        'Last_Name' => 'Prospect',
        'Email' => 'prospect@example.com',
        'Company' => 'Prospect Corp'
    ]);

    expect($leadResult['success'])->toBeTrue();
    $leadId = $leadResult['id'];

    // 2. Qualify lead
    $lead = ZohoCrm::Leads()->find($leadId);
    $lead->update(['Lead_Status' => 'Qualified']);
    expect($lead->Lead_Status)->toBe('Qualified');

    // 3. Convert to contact and account
    $accountResult = ZohoCrm::Account([
        'Account_Name' => 'Prospect Corp'
    ]);
    expect($accountResult['success'])->toBeTrue();

    $contactResult = ZohoCrm::Contact([
        'Last_Name' => 'Prospect',
        'Email' => 'prospect@example.com',
        'Account_Name' => $accountResult['id']
    ]);
    expect($contactResult['success'])->toBeTrue();

    // 4. Create opportunity
    $dealResult = ZohoCrm::Deal([
        'Deal_Name' => 'Prospect Corp Deal',
        'Account_Name' => $accountResult['id'],
        'Amount' => 50000,
        'Stage' => 'Qualification'
    ]);
    expect($dealResult['success'])->toBeTrue();

    // 5. Mark lead as converted
    $lead->update(['Lead_Status' => 'Converted']);
    expect($lead->Lead_Status)->toBe('Converted');

    // Verify all records exist
    expect(ZohoCrm::assertRecordCreated('Leads'))->toBeTrue();
    expect(ZohoCrm::assertRecordCreated('Accounts'))->toBeTrue();
    expect(ZohoCrm::assertRecordCreated('Contacts'))->toBeTrue();
    expect(ZohoCrm::assertRecordCreated('Deals'))->toBeTrue();
});
```

### Test Query Operations

```php
it('can filter and sort records', function () {
    ZohoCrm::fake();

    // Create test data with different statuses
    $statuses = ['Not Contacted', 'Contacted', 'Qualified', 'Unqualified'];
    
    foreach ($statuses as $status) {
        ZohoCrm::Lead([
            'Last_Name' => "Lead {$status}",
            'Lead_Status' => $status,
            'Email' => strtolower(str_replace(' ', '', $status)) . '@example.com'
        ]);
    }

    // Test filtering
    $qualifiedLeads = ZohoCrm::Leads()
        ->where('Lead_Status', '=', 'Qualified')
        ->get();

    expect($qualifiedLeads)->toHaveCount(1);
    expect($qualifiedLeads->first()['Lead_Status'])->toBe('Qualified');

    // Test field selection
    $leadsWithFields = ZohoCrm::Leads()
        ->select(['Last_Name', 'Lead_Status'])
        ->get();

    foreach ($leadsWithFields as $lead) {
        expect($lead)->toHaveKey('Last_Name');
        expect($lead)->toHaveKey('Lead_Status');
        expect($lead)->toHaveKey('id'); // Always included
        expect($lead)->not->toHaveKey('Email'); // Not selected
    }

    // Test limiting
    $limitedLeads = ZohoCrm::Leads()->limit(2)->get();
    expect($limitedLeads)->toHaveCount(2);
});
```

### Test Error Handling

```php
it('handles record not found gracefully', function () {
    ZohoCrm::fake();

    $lead = ZohoCrm::Leads()->find('non-existent-id');
    expect($lead)->toBeNull();
});

it('handles update failures', function () {
    ZohoCrm::fake([
        'update' => [
            'Leads' => [
                'success' => false,
                'message' => 'Update failed'
            ]
        ]
    ]);

    // Create a lead first
    $createResult = ZohoCrm::Lead(['Last_Name' => 'Test']);
    $leadId = $createResult['id'];

    // Try to update (will fail due to fake response)
    $updateResult = ZohoCrm::updateRecord('Leads', $leadId, [
        'Last_Name' => 'Updated'
    ]);

    expect($updateResult['success'])->toBeFalse();
    expect($updateResult['message'])->toBe('Update failed');
});
```

## Integration with Laravel Testing

### Testing Controllers

```php
// tests/Feature/LeadControllerTest.php
class LeadControllerTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_store_lead()
    {
        $leadData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'company' => 'Acme Corp'
        ];

        $response = $this->post('/api/leads', $leadData);

        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        // Verify lead was created in Zoho CRM
        $this->assertTrue(ZohoCrm::assertRecordCreated('Leads', [
            'First_Name' => 'John',
            'Last_Name' => 'Doe'
        ]));
    }

    public function test_index_leads()
    {
        // Generate test data
        ZohoCrm::generateFakeRecords('Leads', 5);

        $response = $this->get('/api/leads');

        $response->assertStatus(200);
        $response->assertJsonCount(5, 'data');
    }
}
```

### Testing Jobs

```php
// tests/Feature/SyncLeadsJobTest.php
class SyncLeadsJobTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ZohoCrm::fake();
    }

    public function test_sync_leads_job()
    {
        // Generate fake Zoho data
        ZohoCrm::generateFakeRecords('Leads', 10);

        // Run the job
        $job = new SyncLeadsJob();
        $job->handle();

        // Assert database was updated
        $this->assertDatabaseCount('leads', 10);
    }
}
```

### Testing Commands

```php
// tests/Feature/ImportLeadsCommandTest.php
class ImportLeadsCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ZohoCrm::fake();
    }

    public function test_import_leads_command()
    {
        // Setup fake data
        ZohoCrm::generateFakeRecords('Leads', 20);

        // Run command
        $this->artisan('leads:import')
             ->expectsOutput('Imported 20 leads')
             ->assertExitCode(0);

        // Verify results
        $this->assertDatabaseCount('leads', 20);
    }
}
```

## Performance Testing

### Testing with Large Datasets

```php
it('can handle large datasets efficiently', function () {
    ZohoCrm::fake();

    // Generate large dataset
    ZohoCrm::generateFakeRecords('Leads', 1000);

    $startTime = microtime(true);

    // Test pagination performance
    $result = ZohoCrm::Leads()->paginate(50);

    $endTime = microtime(true);
    $executionTime = $endTime - $startTime;

    expect($result['data'])->toHaveCount(50);
    expect($executionTime)->toBeLessThan(1.0); // Should be fast with faking
});
```

### Memory Usage Testing

```php
it('uses memory efficiently with large datasets', function () {
    ZohoCrm::fake();

    $initialMemory = memory_get_usage();

    // Generate and process large dataset
    ZohoCrm::generateFakeRecords('Leads', 5000);
    $leads = ZohoCrm::Leads()->all();

    $finalMemory = memory_get_usage();
    $memoryUsed = $finalMemory - $initialMemory;

    expect($leads)->toHaveCount(5000);
    expect($memoryUsed)->toBeLessThan(50 * 1024 * 1024); // Less than 50MB
});
```

## Best Practices

### 1. Always Clean Up

```php
// In Pest
afterEach(function () {
    ZohoCrm::stopFaking();
});

// In PHPUnit
protected function tearDown(): void
{
    ZohoCrm::stopFaking();
    parent::tearDown();
}
```

### 2. Use Specific Assertions

```php
// Good: Specific assertions
expect(ZohoCrm::assertRecordCreated('Leads', [
    'Email' => 'test@example.com'
]))->toBeTrue();

// Avoid: Generic assertions
expect(ZohoCrm::getStoredRecords('Leads'))->not->toBeEmpty();
```

### 3. Test Both Success and Failure Cases

```php
describe('Lead Creation', function () {
    it('handles successful creation', function () {
        ZohoCrm::fake();
        
        $result = ZohoCrm::Lead(['Last_Name' => 'Test']);
        expect($result['success'])->toBeTrue();
    });
    
    it('handles creation failures', function () {
        ZohoCrm::fake([
            'create' => [
                'Leads' => ['success' => false, 'message' => 'Error']
            ]
        ]);
        
        $result = ZohoCrm::Lead(['Last_Name' => 'Test']);
        expect($result['success'])->toBeFalse();
    });
});
```

### 4. Use Realistic Test Data

```php
// Good: Realistic test data
$leadData = [
    'First_Name' => 'John',
    'Last_Name' => 'Smith',
    'Email' => 'john.smith@acme.com',
    'Company' => 'Acme Corporation',
    'Phone' => '+1-555-123-4567'
];

// Avoid: Minimal or unrealistic data
$leadData = ['Last_Name' => 'Test'];
```

### 5. Test Edge Cases

```php
it('handles empty results', function () {
    ZohoCrm::fake();
    
    // No records created
    $leads = ZohoCrm::Leads()->all();
    expect($leads)->toBeEmpty();
});

it('handles invalid record IDs', function () {
    ZohoCrm::fake();
    
    $lead = ZohoCrm::Leads()->find('invalid-id');
    expect($lead)->toBeNull();
});
```

## Troubleshooting Tests

### Fake Not Working

```php
// Make sure faking is enabled
if (!ZohoCrm::isFaking()) {
    ZohoCrm::fake();
}

// Check if you're calling stopFaking() too early
```

### Records Not Found

```php
// Debug what's actually stored
$storedRecords = ZohoCrm::getStoredRecords('Leads');
dd($storedRecords);

// Make sure you're using correct module name
ZohoCrm::assertRecordCreated('Leads'); // Not 'Lead'
```

### Custom Responses Not Working

```php
// Make sure structure matches expected format
ZohoCrm::fake([
    'create' => [
        'Leads' => [ // Module name must match exactly
            'success' => true,
            'id' => 'test-id'
        ]
    ]
]);
```

## Next Steps

- **Advanced Features**: Learn about caching and performance → [Advanced Features](07-advanced-features.md)
- **API Reference**: Complete method reference → [API Reference](08-api-reference.md)
- **Examples**: Real-world usage examples → [Examples](09-examples.md)
