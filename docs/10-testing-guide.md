# Testing Guide

This guide covers how to test your Laravel application when using the Laravel Zoho CRM package, including the powerful fake functionality for mocking API responses.

## Overview

The Laravel Zoho CRM package provides comprehensive testing capabilities through:

- **Fake API responses** - Mock Zoho CRM API calls without making real requests
- **Realistic test data** - Automatically generated fake records with appropriate field structures
- **Assertion helpers** - Verify that operations were performed correctly
- **Complete isolation** - Tests run independently without affecting real Zoho CRM data

## Setting Up Tests

### Basic Test Setup

```php
<?php

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\Models\Lead;
use Asciisd\LaravelZohoCrm\Models\Contact;
use Asciisd\LaravelZohoCrm\Models\Account;

class MyFeatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Enable fake mode for all tests
        ZohoCrm::fake();
    }
    
    protected function tearDown(): void
    {
        // Clean up after each test
        ZohoCrm::stopFaking();
        
        parent::tearDown();
    }
}
```

### Pest PHP Setup

If you're using Pest PHP, you can set up global hooks:

```php
// tests/Pest.php

uses(Tests\TestCase::class)->in('Feature');

// Global setup for Zoho CRM tests
beforeEach(function () {
    ZohoCrm::fake();
});

afterEach(function () {
    ZohoCrm::stopFaking();
});
```

## Faking API Responses

### Basic Faking

```php
public function test_can_create_lead()
{
    // Enable fake mode
    ZohoCrm::fake();
    
    // This will return a fake response instead of calling the real API
    $result = Lead::create([
        'Last_Name' => 'Smith',
        'Email' => 'john@example.com',
        'Company' => 'Acme Corp'
    ]);
    
    // Assert the fake response structure
    expect($result['success'])->toBeTrue();
    expect($result['id'])->toBeString();
    expect($result['data']['Last_Name'])->toBe('Smith');
}
```

### Custom Fake Responses

You can provide custom responses for specific scenarios:

```php
public function test_handles_api_errors()
{
    ZohoCrm::fake([
        'create' => [
            'Leads' => function ($data) {
                return [
                    'success' => false,
                    'message' => 'Duplicate email address',
                    'errors' => ['Email already exists']
                ];
            }
        ]
    ]);
    
    $result = Lead::create([
        'Last_Name' => 'Smith',
        'Email' => 'duplicate@example.com'
    ]);
    
    expect($result['success'])->toBeFalse();
    expect($result['message'])->toBe('Duplicate email address');
}
```

### Advanced Custom Responses

```php
public function test_custom_responses_with_logic()
{
    ZohoCrm::fake([
        'create' => [
            'Leads' => function ($data) {
                // Custom logic based on input data
                if (empty($data['Email'])) {
                    return [
                        'success' => false,
                        'message' => 'Email is required'
                    ];
                }
                
                return [
                    'success' => true,
                    'id' => 'custom-' . uniqid(),
                    'data' => $data,
                    'message' => 'Custom create response'
                ];
            }
        ],
        'find' => [
            'Leads' => function ($id) {
                if ($id === 'special-id') {
                    return [
                        'id' => $id,
                        'Last_Name' => 'Special Lead',
                        'Email' => 'special@example.com'
                    ];
                }
                return null; // Not found
            }
        ]
    ]);
    
    // Test the custom logic
    $result = Lead::create(['Last_Name' => 'Test']); // Missing email
    expect($result['success'])->toBeFalse();
    
    $lead = Lead::find('special-id');
    expect($lead->Last_Name)->toBe('Special Lead');
}
```

## Testing Model Operations

### Testing CRUD Operations

```php
public function test_complete_lead_workflow()
{
    ZohoCrm::fake();
    
    // Test creation
    $result = Lead::create([
        'Last_Name' => 'Johnson',
        'Email' => 'sarah@example.com',
        'Company' => 'Tech Corp'
    ]);
    
    expect($result['success'])->toBeTrue();
    $leadId = $result['id'];
    
    // Test finding
    $lead = Lead::find($leadId);
    expect($lead)->not->toBeNull();
    expect($lead->Last_Name)->toBe('Johnson');
    
    // Test updating
    $updateResult = $lead->update(['Lead_Status' => 'Qualified']);
    expect($updateResult)->toBeTrue();
    expect($lead->Lead_Status)->toBe('Qualified');
    
    // Test deletion
    $deleteResult = $lead->delete();
    expect($deleteResult)->toBeTrue();
    expect($lead->exists())->toBeFalse();
}
```

### Testing Query Operations

```php
public function test_lead_querying()
{
    ZohoCrm::fake();
    
    // Create test data
    Lead::create(['Last_Name' => 'Smith', 'Lead_Status' => 'Qualified']);
    Lead::create(['Last_Name' => 'Jones', 'Lead_Status' => 'Unqualified']);
    Lead::create(['Last_Name' => 'Brown', 'Lead_Status' => 'Qualified']);
    
    // Test basic queries
    $allLeads = Lead::all();
    expect($allLeads)->toHaveCount(3);
    
    // Test filtering
    $qualifiedLeads = Lead::where('Lead_Status', '=', 'Qualified')->get();
    expect($qualifiedLeads)->toHaveCount(2);
    
    // Test convenience methods
    $qualified = Lead::qualified()->get();
    expect($qualified)->toHaveCount(2);
    
    // Test field selection
    $leadsWithNames = Lead::select(['Last_Name'])->get();
    expect($leadsWithNames->first())->toHaveKey('Last_Name');
    
    // Test pagination
    $paginatedLeads = Lead::paginate(2);
    expect($paginatedLeads['data'])->toHaveCount(2);
    expect($paginatedLeads['total'])->toBe(3);
}
```

### Testing Instance Operations

```php
public function test_lead_instance_operations()
{
    ZohoCrm::fake();
    
    // Test instance creation
    $lead = new Lead([
        'Last_Name' => 'Wilson',
        'Email' => 'tom@example.com'
    ]);
    
    expect($lead->exists())->toBeFalse();
    
    // Test saving
    $result = $lead->save();
    expect($result['success'])->toBeTrue();
    expect($lead->exists())->toBeTrue();
    expect($lead->getId())->not->toBeNull();
    
    // Test property updates
    $lead->Company = 'New Company';
    $lead->Lead_Status = 'Qualified';
    
    $updateResult = $lead->save();
    expect($updateResult['success'])->toBeTrue();
    expect($lead->Company)->toBe('New Company');
}
```

## Testing Custom Modules

```php
public function test_custom_module_operations()
{
    ZohoCrm::fake();
    
    // Test static methods
    $result = CustomModule::createIn('Projects', [
        'Name' => 'Website Redesign',
        'Status' => 'Active',
        'Budget' => 50000
    ]);
    
    expect($result['success'])->toBeTrue();
    
    // Test querying
    $projects = CustomModule::allFrom('Projects');
    expect($projects)->toHaveCount(1);
    
    // Test instance approach
    $project = new CustomModule('Projects', [
        'Name' => 'Mobile App'
    ]);
    $project->Status = 'Planning';
    $project->save();
    
    expect($project->exists())->toBeTrue();
    
    // Test for() method
    $newProject = CustomModule::for('Projects');
    $newProject->Name = 'API Development';
    $newProject->Priority = 'High';
    $newProject->save();
    
    $allProjects = CustomModule::allFrom('Projects');
    expect($allProjects)->toHaveCount(3);
}
```

## Testing Advanced Features

### Testing Lead Conversion

```php
public function test_lead_conversion()
{
    ZohoCrm::fake();
    
    // Create a lead
    $lead = new Lead([
        'Last_Name' => 'Converter',
        'First_Name' => 'Lead',
        'Email' => 'convert@example.com',
        'Company' => 'Convert Corp'
    ]);
    $lead->save();
    
    // Test conversion
    $result = $lead->convertToContact([
        'Account_Name' => 'Convert Corp Account'
    ]);
    
    expect($result['success'])->toBeTrue();
    expect($result['contact_id'])->not->toBeNull();
    expect($result['account_id'])->not->toBeNull();
    expect($lead->Lead_Status)->toBe('Converted');
}
```

### Testing Deal Progression

```php
public function test_deal_progression()
{
    ZohoCrm::fake();
    
    $deal = new Deal([
        'Deal_Name' => 'Big Sale',
        'Amount' => 100000,
        'Stage' => 'Qualification'
    ]);
    $deal->save();
    
    // Test stage advancement
    $result = $deal->advanceStage('Needs Analysis');
    expect($result['success'])->toBeTrue();
    expect($deal->Stage)->toBe('Needs Analysis');
    
    // Test calculations
    $weightedValue = $deal->getWeightedValue();
    expect($weightedValue)->toBeNumeric();
    
    // Test status changes
    $deal->markAsWon();
    expect($deal->Stage)->toBe('Closed Won');
    
    $deal->markAsLost();
    expect($deal->Stage)->toBe('Closed Lost');
}
```

### Testing Task Management

```php
public function test_task_management()
{
    ZohoCrm::fake();
    
    $task = new Task([
        'Subject' => 'Follow up call',
        'Status' => 'Not Started',
        'Priority' => 'High',
        'Due_Date' => '2024-12-31'
    ]);
    $task->save();
    
    // Test status updates
    $task->markAsInProgress();
    expect($task->Status)->toBe('In Progress');
    
    $task->markAsCompleted();
    expect($task->Status)->toBe('Completed');
    
    // Test convenience queries
    $overdueTasks = Task::overdue()->get();
    $todayTasks = Task::dueToday()->get();
    $highPriorityTasks = Task::highPriority()->get();
    
    // These will work with fake data
    expect($overdueTasks)->toBeCollection();
    expect($todayTasks)->toBeCollection();
    expect($highPriorityTasks)->toBeCollection();
}
```

## Assertion Helpers

### Record Creation Assertions

```php
public function test_record_creation_assertions()
{
    ZohoCrm::fake();
    
    Lead::create(['Last_Name' => 'Test Lead']);
    Contact::create(['Last_Name' => 'Test Contact']);
    
    // Assert records were created
    expect(ZohoCrm::assertRecordCreated('Leads'))->toBeTrue();
    expect(ZohoCrm::assertRecordCreated('Contacts'))->toBeTrue();
    expect(ZohoCrm::assertRecordCreated('Accounts'))->toBeFalse();
}
```

### Stored Records Inspection

```php
public function test_stored_records_inspection()
{
    ZohoCrm::fake();
    
    Lead::create(['Last_Name' => 'Lead 1']);
    Lead::create(['Last_Name' => 'Lead 2']);
    
    // Get stored records
    $storedLeads = ZohoCrm::getStoredRecords('Leads');
    expect($storedLeads)->toBeArray();
    expect(count($storedLeads))->toBe(2);
    
    // Inspect record data
    $firstLead = array_values($storedLeads)[0];
    expect($firstLead['Last_Name'])->toBe('Lead 1');
}
```

### Clearing Test Data

```php
public function test_clearing_test_data()
{
    ZohoCrm::fake();
    
    Lead::create(['Last_Name' => 'Test']);
    Contact::create(['Last_Name' => 'Test']);
    
    expect(count(ZohoCrm::getStoredRecords('Leads')))->toBe(1);
    expect(count(ZohoCrm::getStoredRecords('Contacts')))->toBe(1);
    
    // Clear all stored records
    ZohoCrm::clearStoredRecords();
    
    expect(count(ZohoCrm::getStoredRecords('Leads')))->toBe(0);
    expect(count(ZohoCrm::getStoredRecords('Contacts')))->toBe(0);
}
```

## Generating Test Data

### Automatic Fake Data Generation

```php
public function test_fake_data_generation()
{
    ZohoCrm::fake();
    
    // Generate fake records
    ZohoCrm::generateFakeRecords('Leads', 10);
    ZohoCrm::generateFakeRecords('Contacts', 5);
    ZohoCrm::generateFakeRecords('Accounts', 3);
    
    // Verify generation
    $leads = Lead::all();
    $contacts = Contact::all();
    $accounts = Account::all();
    
    expect($leads)->toHaveCount(10);
    expect($contacts)->toHaveCount(5);
    expect($accounts)->toHaveCount(3);
    
    // Check data structure
    $firstLead = $leads->first();
    expect($firstLead)->toHaveKey('Last_Name');
    expect($firstLead)->toHaveKey('Email');
    expect($firstLead)->toHaveKey('Company');
}
```

### Module-Specific Fake Data

```php
public function test_module_specific_fake_data()
{
    ZohoCrm::fake();
    
    ZohoCrm::generateFakeRecords('Leads', 1);
    ZohoCrm::generateFakeRecords('Deals', 1);
    ZohoCrm::generateFakeRecords('Tasks', 1);
    
    $lead = Lead::select(['Last_Name', 'Email', 'Lead_Status'])->first();
    $deal = ZohoCrm::Deals()->select(['Deal_Name', 'Amount', 'Stage'])->first();
    $task = ZohoCrm::Tasks()->select(['Subject', 'Status', 'Priority'])->first();
    
    // Check Lead-specific fields
    expect($lead)->toHaveKey('Last_Name');
    expect($lead)->toHaveKey('Email');
    expect($lead)->toHaveKey('Lead_Status');
    
    // Check Deal-specific fields
    expect($deal)->toHaveKey('Deal_Name');
    expect($deal)->toHaveKey('Amount');
    expect($deal)->toHaveKey('Stage');
    
    // Check Task-specific fields
    expect($task)->toHaveKey('Subject');
    expect($task)->toHaveKey('Status');
    expect($task)->toHaveKey('Priority');
}
```

## Testing Error Scenarios

### API Error Simulation

```php
public function test_api_error_handling()
{
    ZohoCrm::fake([
        'create' => [
            'Leads' => function ($data) {
                return [
                    'success' => false,
                    'message' => 'API rate limit exceeded',
                    'errors' => ['Too many requests']
                ];
            }
        ]
    ]);
    
    $result = Lead::create(['Last_Name' => 'Test']);
    
    expect($result['success'])->toBeFalse();
    expect($result['message'])->toBe('API rate limit exceeded');
    expect($result['errors'])->toContain('Too many requests');
}
```

### Validation Error Testing

```php
public function test_validation_errors()
{
    ZohoCrm::fake([
        'create' => [
            'Leads' => function ($data) {
                $errors = [];
                
                if (empty($data['Last_Name'])) {
                    $errors[] = 'Last Name is required';
                }
                
                if (empty($data['Email'])) {
                    $errors[] = 'Email is required';
                }
                
                if (!empty($errors)) {
                    return [
                        'success' => false,
                        'message' => 'Validation failed',
                        'errors' => $errors
                    ];
                }
                
                return [
                    'success' => true,
                    'id' => 'test-' . uniqid(),
                    'data' => $data
                ];
            }
        ]
    ]);
    
    // Test missing required fields
    $result = Lead::create(['Company' => 'Test Corp']);
    
    expect($result['success'])->toBeFalse();
    expect($result['errors'])->toContain('Last Name is required');
    expect($result['errors'])->toContain('Email is required');
    
    // Test valid data
    $validResult = Lead::create([
        'Last_Name' => 'Smith',
        'Email' => 'john@example.com'
    ]);
    
    expect($validResult['success'])->toBeTrue();
}
```

## Integration Testing

### Testing Application Features

```php
public function test_lead_management_feature()
{
    ZohoCrm::fake();
    
    // Test a complete application feature
    $response = $this->post('/leads', [
        'first_name' => 'John',
        'last_name' => 'Smith',
        'email' => 'john@example.com',
        'company' => 'Acme Corp'
    ]);
    
    $response->assertStatus(201);
    $response->assertJson(['success' => true]);
    
    // Verify the lead was created in Zoho CRM
    expect(ZohoCrm::assertRecordCreated('Leads'))->toBeTrue();
    
    $storedLeads = ZohoCrm::getStoredRecords('Leads');
    expect(count($storedLeads))->toBe(1);
    
    $lead = array_values($storedLeads)[0];
    expect($lead['Last_Name'])->toBe('Smith');
    expect($lead['Email'])->toBe('john@example.com');
}
```

### Testing Background Jobs

```php
public function test_lead_sync_job()
{
    ZohoCrm::fake();
    
    // Dispatch a job that interacts with Zoho CRM
    SyncLeadToZohoJob::dispatch([
        'Last_Name' => 'Background',
        'Email' => 'bg@example.com'
    ]);
    
    // Process the job
    $this->artisan('queue:work --once');
    
    // Verify the job created the record
    expect(ZohoCrm::assertRecordCreated('Leads'))->toBeTrue();
    
    $storedLeads = ZohoCrm::getStoredRecords('Leads');
    $lead = array_values($storedLeads)[0];
    expect($lead['Last_Name'])->toBe('Background');
}
```

## Performance Testing

### Testing Bulk Operations

```php
public function test_bulk_lead_creation()
{
    ZohoCrm::fake();
    
    $startTime = microtime(true);
    
    // Create multiple leads
    for ($i = 1; $i <= 100; $i++) {
        Lead::create([
            'Last_Name' => "Lead {$i}",
            'Email' => "lead{$i}@example.com"
        ]);
    }
    
    $endTime = microtime(true);
    $executionTime = $endTime - $startTime;
    
    // Verify all leads were created
    $leads = Lead::all();
    expect($leads)->toHaveCount(100);
    
    // Performance assertion (adjust threshold as needed)
    expect($executionTime)->toBeLessThan(5.0); // 5 seconds max
}
```

## Best Practices

### 1. Always Use Fake Mode in Tests

```php
// ✅ Good - Always enable fake mode
public function test_lead_creation()
{
    ZohoCrm::fake();
    
    $result = Lead::create(['Last_Name' => 'Test']);
    expect($result['success'])->toBeTrue();
}

// ❌ Bad - Don't make real API calls in tests
public function test_lead_creation()
{
    // This would make a real API call!
    $result = Lead::create(['Last_Name' => 'Test']);
}
```

### 2. Clean Up After Each Test

```php
// ✅ Good - Clean setup and teardown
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
```

### 3. Test Both Success and Failure Scenarios

```php
public function test_lead_creation_scenarios()
{
    // Test success scenario
    ZohoCrm::fake();
    $result = Lead::create(['Last_Name' => 'Success']);
    expect($result['success'])->toBeTrue();
    
    // Test failure scenario
    ZohoCrm::fake([
        'create' => [
            'Leads' => ['success' => false, 'message' => 'Error']
        ]
    ]);
    $result = Lead::create(['Last_Name' => 'Failure']);
    expect($result['success'])->toBeFalse();
}
```

### 4. Use Descriptive Test Names

```php
// ✅ Good - Descriptive test names
public function test_can_create_lead_with_valid_data()
public function test_returns_error_when_email_is_missing()
public function test_can_convert_qualified_lead_to_contact()

// ❌ Bad - Vague test names
public function test_lead()
public function test_create()
public function test_conversion()
```

### 5. Test Edge Cases

```php
public function test_handles_empty_query_results()
{
    ZohoCrm::fake();
    
    // No records created, should return empty collection
    $leads = Lead::all();
    expect($leads)->toBeEmpty();
    
    // Non-existent record should return null
    $lead = Lead::find('non-existent-id');
    expect($lead)->toBeNull();
}
```

## Common Testing Patterns

### Factory Pattern for Test Data

```php
// Create helper functions for consistent test data
function createTestLead(array $overrides = []): array
{
    return array_merge([
        'Last_Name' => 'Test Lead',
        'Email' => 'test@example.com',
        'Company' => 'Test Company',
        'Lead_Status' => 'Not Contacted'
    ], $overrides);
}

function createTestContact(array $overrides = []): array
{
    return array_merge([
        'Last_Name' => 'Test Contact',
        'Email' => 'contact@example.com',
        'Title' => 'Manager'
    ], $overrides);
}

// Usage in tests
public function test_lead_creation()
{
    ZohoCrm::fake();
    
    $result = Lead::create(createTestLead([
        'Lead_Status' => 'Qualified'
    ]));
    
    expect($result['success'])->toBeTrue();
}
```

### Assertion Helper Pattern

```php
// Create custom assertion helpers
function assertLeadCreated(string $lastName): void
{
    $storedLeads = ZohoCrm::getStoredRecords('Leads');
    $found = false;
    
    foreach ($storedLeads as $lead) {
        if ($lead['Last_Name'] === $lastName) {
            $found = true;
            break;
        }
    }
    
    expect($found)->toBeTrue("Lead with Last_Name '{$lastName}' was not created");
}

// Usage in tests
public function test_lead_workflow()
{
    ZohoCrm::fake();
    
    Lead::create(['Last_Name' => 'Smith']);
    assertLeadCreated('Smith');
}
```

This comprehensive testing guide covers all aspects of testing your Laravel application with the Zoho CRM package, ensuring your code is reliable and your integrations work correctly!
