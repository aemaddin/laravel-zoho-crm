# Model API Guide

This guide covers the new Laravel-like Model API that provides a safer, more intuitive way to interact with Zoho CRM records.

## Overview

The Model API introduces dedicated model classes for each Zoho CRM module, providing:

- **Clear intent** - `Lead::create()` vs `ZohoCrm::Lead()` (which could be accidentally called)
- **Laravel-like syntax** - Familiar patterns for Laravel developers
- **Instance-based approach** - `$lead = new Lead(); $lead->save()`
- **Built-in convenience methods** - `Lead::qualified()`, `Deal::won()`, etc.
- **Type safety** - Better IDE support and error prevention

## Why Use the Model API?

### ❌ Problems with Legacy API

```php
// Could be accidentally called - not clear it's creating a record
$result = ZohoCrm::Lead($data);

// Verbose and not immediately clear
$leads = ZohoCrm::Leads()->where('Status', '=', 'Qualified')->get();

// Custom modules require remembering exact syntax
$result = ZohoCrm::Custom('Module_Name', $data);
```

### ✅ Benefits of Model API

```php
// Clear intent - obviously creating a record
$result = Lead::create($data);

// Clean, Laravel-like syntax
$leads = Lead::qualified()->get();

// Explicit method names for custom modules
$result = CustomModule::createIn('Module_Name', $data);

// Instance-based approach (very Laravel-like)
$lead = new Lead();
$lead->First_Name = 'John';
$lead->save();
```

## Available Model Classes

### Standard Zoho Modules

- **`Lead`** - Lead management with conversion capabilities
- **`Contact`** - Contact management with role updates  
- **`Account`** - Account management with relationships
- **`Deal`** - Deal management with stage progression
- **`Task`** - Task management with status tracking
- **`Event`** - Event management with date filtering
- **`Call`** - Call management with type filtering

### Custom Modules

- **`CustomModule`** - Dynamic module handling with explicit methods

## Basic Usage Patterns

### Creating Records

#### Static Create Methods

```php
use Asciisd\LaravelZohoCrm\Models\Lead;
use Asciisd\LaravelZohoCrm\Models\Contact;
use Asciisd\LaravelZohoCrm\Models\Account;

// Clear and safe - obvious what's happening
$leadResult = Lead::create([
    'Last_Name' => 'Smith',
    'First_Name' => 'John',
    'Email' => 'john@example.com',
    'Company' => 'Acme Corp'
]);

$contactResult = Contact::create([
    'Last_Name' => 'Johnson',
    'Email' => 'sarah@example.com'
]);

$accountResult = Account::create([
    'Account_Name' => 'Tech Solutions Inc'
]);
```

#### Instance-Based Approach

```php
// Very Laravel-like - familiar to Laravel developers
$lead = new Lead();
$lead->First_Name = 'John';
$lead->Last_Name = 'Smith';
$lead->Email = 'john@example.com';
$lead->Company = 'Acme Corp';
$lead->Lead_Status = 'Not Contacted';

$result = $lead->save();

if ($result['success']) {
    echo "Lead created with ID: " . $lead->getId();
    echo "Lead exists: " . ($lead->exists() ? 'Yes' : 'No');
}
```

#### Constructor with Data

```php
// Pass data to constructor
$lead = new Lead([
    'Last_Name' => 'Smith',
    'Email' => 'john@example.com'
]);

$result = $lead->save();
```

### Reading Records

#### Basic Retrieval

```php
// Get all records
$leads = Lead::all();
$contacts = Contact::all();
$accounts = Account::all();

// Get first record
$firstLead = Lead::first();

// Find by ID (returns ZohoCrmRecord object)
$lead = Lead::find('4226666000002658001');

if ($lead) {
    echo $lead->First_Name . ' ' . $lead->Last_Name;
    echo $lead->Email;
}
```

#### Query Builder Methods

```php
// All standard query builder methods work
$qualifiedLeads = Lead::where('Lead_Status', '=', 'Qualified')
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->orderBy('Created_Time', 'desc')
    ->limit(10)
    ->get();

// Pagination
$paginatedLeads = Lead::paginate(25);

// Field selection
$leadsWithFields = Lead::select(['First_Name', 'Last_Name', 'Email'])
    ->all();
```

#### Convenience Methods

Each model class includes convenience methods for common queries:

```php
// Lead convenience methods
$qualifiedLeads = Lead::qualified()->get();
$techLeads = Lead::byIndustry('Technology')->get();
$webLeads = Lead::bySource('Web Form')->get();
$highValueLeads = Lead::highValue(1000000)->get();

// Contact convenience methods
$decisionMakers = Contact::decisionMakers()->get();
$managers = Contact::byTitle('Manager')->get();
$nyContacts = Contact::inCity('New York')->get();

// Account convenience methods
$customers = Account::customers()->get();
$largeAccounts = Account::large(10000000)->get();
$enterprises = Account::enterprise(500)->get();

// Deal convenience methods
$openDeals = Deal::open()->get();
$wonDeals = Deal::won()->get();
$qualificationDeals = Deal::qualification()->get();

// Task convenience methods
$overdueTasks = Task::overdue()->get();
$todayTasks = Task::dueToday()->get();
$highPriorityTasks = Task::highPriority()->get();
```

### Updating Records

#### Using Record Objects (Recommended)

```php
// Find and update - most convenient approach
$lead = Lead::find('4226666000002658001');

if ($lead) {
    // Method 1: Update method
    $result = $lead->update([
        'Lead_Status' => 'Qualified',
        'Rating' => 'Hot',
        'Annual_Revenue' => 2500000
    ]);
    
    // Method 2: Set properties and save
    $lead->Lead_Status = 'Qualified';
    $lead->Rating = 'Hot';
    $lead->Annual_Revenue = 2500000;
    $result = $lead->save();
    
    if ($result['success']) {
        echo "Lead updated successfully";
        echo "New status: " . $lead->Lead_Status;
    }
}
```

#### Using Static Methods

```php
// Update using static method
$updateResult = Lead::update($recordId, [
    'Lead_Status' => 'Qualified',
    'Rating' => 'Hot'
]);
```

### Deleting Records

#### Using Record Objects (Recommended)

```php
// Find and delete
$lead = Lead::find('4226666000002658001');

if ($lead) {
    $result = $lead->delete();
    
    if ($result) {
        echo "Lead deleted successfully";
        echo "Exists: " . ($lead->exists() ? 'Yes' : 'No'); // Will show 'No'
    }
}
```

#### Using Static Methods

```php
// Delete using static method
$deleteResult = Lead::delete($recordId);
```

## Advanced Model Features

### Lead Model Features

#### Lead Conversion

```php
$lead = Lead::find($leadId);

// Simple conversion (creates contact only)
$result = $lead->convertToContact();

// Conversion with account creation
$result = $lead->convertToContact([
    'Account_Name' => 'New Account Name',
    'Website' => 'https://newaccount.com'
]);

if ($result['success']) {
    echo "Contact ID: " . $result['contact_id'];
    echo "Account ID: " . $result['account_id'];
    echo "Lead Status: " . $lead->Lead_Status; // Will be 'Converted'
}
```

### Deal Model Features

#### Stage Progression

```php
$deal = Deal::find($dealId);

// Advance to specific stage
$result = $deal->advanceStage('Needs Analysis');

// Quick methods
$deal->markAsWon();
$deal->markAsLost();

// Calculate weighted value
$weightedValue = $deal->getWeightedValue(); // (Amount * Probability) / 100
```

### Contact Model Features

#### Role Management

```php
$contact = Contact::find($contactId);

// Update contact role with predefined mappings
$result = $contact->updateRole('decision_maker');
// Sets Title, Contact_Role, and Priority fields

// Available roles: 'decision_maker', 'influencer', 'user'
```

### Account Model Features

#### Relationships

```php
$account = Account::find($accountId);

// Get related records
$contacts = $account->contacts()->get();
$deals = $account->deals()->get();

// Use with additional filters
$activeContacts = $account->contacts()
    ->where('Status', '=', 'Active')
    ->get();
```

### Task Model Features

#### Status Management

```php
$task = Task::find($taskId);

// Quick status updates
$task->markAsCompleted();
$task->markAsInProgress();

// Or update manually
$task->Status = 'Completed';
$task->save();
```

## Custom Modules

### Static Methods

```php
use Asciisd\LaravelZohoCrm\Models\CustomModule;

// Explicit method names to avoid confusion
$result = CustomModule::createIn('Projects', [
    'Name' => 'Website Redesign',
    'Status' => 'Active',
    'Budget' => 50000
]);

$projects = CustomModule::allFrom('Projects');
$project = CustomModule::findIn('Projects', $projectId);
$result = CustomModule::updateIn('Projects', $projectId, $data);
$result = CustomModule::deleteFrom('Projects', $projectId);
```

### Instance Approach

```php
// Create instance for specific module
$project = new CustomModule('Projects', [
    'Name' => 'Mobile App Development'
]);
$project->Status = 'Planning';
$project->Budget = 100000;
$project->save();

// Using for() method
$project = CustomModule::for('Projects');
$project->Name = 'New Project';
$project->Priority = 'High';
$project->save();
```

### Query Custom Modules

```php
// Query custom modules
$activeProjects = CustomModule::queryModule('Projects')
    ->where('Status', '=', 'Active')
    ->orderBy('Created_Time', 'desc')
    ->get();

// Select specific fields
$projectNames = CustomModule::selectFrom('Projects', ['Name', 'Status'])
    ->get();
```

## Working with Record Objects

When you use `find()` or create model instances, you get `ZohoCrmRecord` objects with additional functionality:

### Property Access

```php
$lead = Lead::find($id);

// Access as properties
echo $lead->First_Name;
echo $lead->Last_Name;
echo $lead->Email;

// Access as array
echo $lead['First_Name'];
echo $lead['Email'];

// Set properties
$lead->Lead_Status = 'Qualified';
$lead['Rating'] = 'Hot';
```

### Record Information

```php
$lead = Lead::find($id);

// Get record metadata
$recordId = $lead->getId();
$moduleName = $lead->getModule(); // Returns 'Leads'
$exists = $lead->exists();

// Data conversion
$array = $lead->toArray();
$json = $lead->toJson();
$prettyJson = $lead->toJson(JSON_PRETTY_PRINT);
```

### Record Operations

```php
$lead = Lead::find($id);

// Update record
$result = $lead->update($data);

// Delete record
$result = $lead->delete();

// Refresh from CRM (get latest data)
$refreshed = $lead->refresh();
```

## Complete Workflow Examples

### Lead Management Workflow

```php
use Asciisd\LaravelZohoCrm\Models\Lead;
use Asciisd\LaravelZohoCrm\Models\Contact;
use Asciisd\LaravelZohoCrm\Models\Account;

class LeadWorkflow
{
    public function processNewLead(array $leadData)
    {
        // Create lead
        $lead = new Lead($leadData);
        $lead->Lead_Source = 'Website';
        $lead->Lead_Status = 'Not Contacted';
        
        $result = $lead->save();
        
        if (!$result['success']) {
            return ['error' => 'Failed to create lead'];
        }
        
        // Qualify lead based on criteria
        if ($this->shouldQualifyLead($lead)) {
            $lead->Lead_Status = 'Qualified';
            $lead->Rating = 'Hot';
            $lead->save();
            
            // Convert qualified lead
            $conversionResult = $lead->convertToContact([
                'Account_Name' => $lead->Company . ' Account'
            ]);
            
            if ($conversionResult['success']) {
                return [
                    'lead_id' => $lead->getId(),
                    'contact_id' => $conversionResult['contact_id'],
                    'account_id' => $conversionResult['account_id'],
                    'status' => 'converted'
                ];
            }
        }
        
        return [
            'lead_id' => $lead->getId(),
            'status' => 'created'
        ];
    }
    
    private function shouldQualifyLead(Lead $lead): bool
    {
        return $lead->Annual_Revenue > 1000000 && 
               $lead->Industry === 'Technology';
    }
}
```

### Sales Pipeline Management

```php
use Asciisd\LaravelZohoCrm\Models\Deal;
use Asciisd\LaravelZohoCrm\Models\Task;

class SalesPipeline
{
    public function advanceDeal($dealId, $newStage)
    {
        $deal = Deal::find($dealId);
        
        if (!$deal) {
            return ['error' => 'Deal not found'];
        }
        
        $result = $deal->advanceStage($newStage);
        
        if ($result['success']) {
            // Create follow-up task
            $this->createFollowUpTask($deal);
            
            return [
                'deal_id' => $deal->getId(),
                'new_stage' => $deal->Stage,
                'probability' => $deal->Probability,
                'weighted_value' => $deal->getWeightedValue()
            ];
        }
        
        return ['error' => 'Failed to advance deal'];
    }
    
    private function createFollowUpTask(Deal $deal)
    {
        $taskSubject = "Follow up on {$deal->Deal_Name}";
        
        Task::create([
            'Subject' => $taskSubject,
            'Status' => 'Not Started',
            'Priority' => 'High',
            'Due_Date' => date('Y-m-d', strtotime('+3 days')),
            'What_Id' => $deal->getId()
        ]);
    }
}
```

## Migration from Legacy API

### Before (Legacy API)

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Creating records
$result = ZohoCrm::Lead($data);
$result = ZohoCrm::Custom('Projects', $data);

// Querying
$leads = ZohoCrm::Leads()->all();
$lead = ZohoCrm::Leads()->find($id);
$qualified = ZohoCrm::Leads()->where('Status', '=', 'Qualified')->get();

// Updating
$result = ZohoCrm::updateRecord('Leads', $id, $data);
$lead = ZohoCrm::Leads()->find($id);
$lead->update($data);

// Deleting
$result = ZohoCrm::deleteRecord('Leads', $id);
```

### After (Model API)

```php
use Asciisd\LaravelZohoCrm\Models\Lead;
use Asciisd\LaravelZohoCrm\Models\CustomModule;

// Creating records - clearer intent
$result = Lead::create($data);
$result = CustomModule::createIn('Projects', $data);

// Instance approach - very Laravel-like
$lead = new Lead($data);
$lead->save();

// Querying - same methods, cleaner syntax
$leads = Lead::all();
$lead = Lead::find($id);
$qualified = Lead::qualified()->get(); // or Lead::where('Status', '=', 'Qualified')->get();

// Updating - using record objects
$lead = Lead::find($id);
$lead->update($data);
// or
$lead->Lead_Status = 'Qualified';
$lead->save();

// Deleting - using record objects
$lead = Lead::find($id);
$lead->delete();
```

## Best Practices

### 1. Use Model API for New Code

```php
// ✅ Recommended - Clear and safe
$result = Lead::create($data);

// ❌ Legacy - Could be accidentally called
$result = ZohoCrm::Lead($data);
```

### 2. Leverage Convenience Methods

```php
// ✅ Use convenience methods when available
$qualifiedLeads = Lead::qualified()->get();

// ❌ Verbose when convenience method exists
$qualifiedLeads = Lead::where('Lead_Status', '=', 'Qualified')->get();
```

### 3. Use Record Objects for Updates

```php
// ✅ Recommended - Object-oriented approach
$lead = Lead::find($id);
$lead->update($data);

// ❌ Less convenient
$result = Lead::update($id, $data);
```

### 4. Handle Null Returns

```php
// ✅ Always check for null
$lead = Lead::find($id);
if ($lead) {
    $lead->update($data);
} else {
    // Handle not found
}

// ❌ Don't assume record exists
$lead = Lead::find($id);
$lead->update($data); // Could throw error if null
```

### 5. Use Instance Approach for Complex Creation

```php
// ✅ Good for complex logic
$lead = new Lead();
$lead->First_Name = $data['first_name'];
$lead->Last_Name = $data['last_name'];

if ($this->shouldSetHighPriority($data)) {
    $lead->Priority = 'High';
}

$lead->save();

// ❌ Less flexible for complex logic
$result = Lead::create($data);
```

## Testing with Model API

The Model API works seamlessly with the fake functionality:

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\Models\Lead;

// Enable faking
ZohoCrm::fake();

// Test with Model API
$result = Lead::create(['Last_Name' => 'Test']);
expect($result['success'])->toBeTrue();

$lead = Lead::find($result['id']);
expect($lead)->not->toBeNull();
expect($lead->Last_Name)->toBe('Test');

// Test instance approach
$lead = new Lead(['Last_Name' => 'Instance Test']);
$result = $lead->save();
expect($result['success'])->toBeTrue();
expect($lead->exists())->toBeTrue();

// Test convenience methods
$qualifiedLeads = Lead::qualified()->get();
expect($qualifiedLeads)->toBeCollection();
```

The Model API provides a much more intuitive, Laravel-like experience while maintaining all the powerful features of the original package!
