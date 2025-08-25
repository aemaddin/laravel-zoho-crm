# CRUD Operations

This guide covers all Create, Read, Update, and Delete operations using the Laravel Zoho CRM package's simplified API.

## Overview

The package provides a simplified, Laravel-like API for interacting with Zoho CRM records. All operations return consistent response formats and handle errors gracefully.

## Create Operations

### Basic Syntax

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Create a lead
$result = ZohoCrm::Lead($data);

// Create a contact  
$result = ZohoCrm::Contact($data);

// Create an account
$result = ZohoCrm::Account($data);

// Create a deal
$result = ZohoCrm::Deal($data);

// Create in custom module
$result = ZohoCrm::Custom('Module_Name', $data);
```

### Create Response Format

All create operations return an array with this structure:

```php
[
    'success' => true,           // boolean: operation success status
    'id' => '4226666000002658001', // string: created record ID
    'message' => 'Record created successfully', // string: status message
    'data' => [...],            // array: the data that was sent
]

// On failure:
[
    'success' => false,
    'message' => 'Error message',
    'errors' => [...],          // array: detailed error information
]
```

### Lead Creation

```php
$leadData = [
    'Last_Name' => 'Smith',
    'First_Name' => 'John',
    'Email' => 'john.smith@example.com',
    'Company' => 'Acme Corporation',
    'Phone' => '+1-555-123-4567',
    'Lead_Status' => 'Not Contacted',
    'Lead_Source' => 'Web Form',
    'Industry' => 'Technology',
    'Annual_Revenue' => 1000000,
    'No_of_Employees' => 50,
    'Website' => 'https://acme.com',
    'Description' => 'Potential client from website inquiry'
];

$result = ZohoCrm::Lead($leadData);

if ($result['success']) {
    $leadId = $result['id'];
    echo "Lead created with ID: {$leadId}";
} else {
    echo "Failed to create lead: " . $result['message'];
}
```

### Contact Creation

```php
$contactData = [
    'Last_Name' => 'Johnson',
    'First_Name' => 'Sarah',
    'Email' => 'sarah.johnson@example.com',
    'Phone' => '+1-555-987-6543',
    'Mobile' => '+1-555-123-9876',
    'Title' => 'Marketing Director',
    'Department' => 'Marketing',
    'Account_Name' => 'Acme Corporation', // Link to existing account
    'Mailing_Street' => '123 Business Ave',
    'Mailing_City' => 'New York',
    'Mailing_State' => 'NY',
    'Mailing_Zip' => '10001',
    'Mailing_Country' => 'USA'
];

$result = ZohoCrm::Contact($contactData);
```

### Account Creation

```php
$accountData = [
    'Account_Name' => 'Global Tech Solutions',
    'Website' => 'https://globaltech.com',
    'Phone' => '+1-555-456-7890',
    'Fax' => '+1-555-456-7891',
    'Account_Type' => 'Customer',
    'Industry' => 'Technology',
    'Annual_Revenue' => 5000000,
    'Employees' => 250,
    'Account_Site' => 'Headquarters',
    'Billing_Street' => '456 Corporate Blvd',
    'Billing_City' => 'San Francisco',
    'Billing_State' => 'CA',
    'Billing_Code' => '94105',
    'Billing_Country' => 'USA',
    'Description' => 'Leading technology solutions provider'
];

$result = ZohoCrm::Account($accountData);
```

### Deal Creation

```php
$dealData = [
    'Deal_Name' => 'Q1 Software License Deal',
    'Account_Name' => 'Global Tech Solutions', // Link to existing account
    'Amount' => 75000,
    'Closing_Date' => '2024-03-31',
    'Stage' => 'Qualification',
    'Probability' => 25,
    'Lead_Source' => 'Partner Referral',
    'Next_Step' => 'Schedule product demo',
    'Description' => 'Annual software licensing opportunity',
    'Campaign_Source' => 'Q1 Campaign'
];

$result = ZohoCrm::Deal($dealData);
```

### Task Creation

```php
$taskData = [
    'Subject' => 'Follow up with lead',
    'Status' => 'Not Started',
    'Priority' => 'High',
    'Due_Date' => '2024-02-15',
    'What_Id' => '4226666000002658001', // Related record ID (Lead, Contact, etc.)
    'Who_Id' => '4226666000002658002',  // Contact or Lead ID
    'Description' => 'Call to discuss product requirements'
];

$result = ZohoCrm::Task($taskData);
```

### Event Creation

```php
$eventData = [
    'Event_Title' => 'Product Demo Meeting',
    'Start_DateTime' => '2024-02-20 14:00:00',
    'End_DateTime' => '2024-02-20 15:00:00',
    'What_Id' => '4226666000002658001', // Related record ID
    'Who_Id' => '4226666000002658002',  // Contact or Lead ID
    'Location' => 'Conference Room A',
    'Description' => 'Product demonstration for potential client'
];

$result = ZohoCrm::Event($eventData);
```

### Custom Module Creation

```php
// For custom modules, use the exact API name
$customData = [
    'Name' => 'Custom Record Name',
    'Custom_Field_1' => 'Value 1',
    'Custom_Field_2' => 'Value 2',
    'Custom_Lookup' => '4226666000002658001' // ID of related record
];

$result = ZohoCrm::Custom('Custom_Module_API_Name', $customData);
```

## Read Operations

### Basic Retrieval Methods

```php
// Get all records (with pagination)
$leads = ZohoCrm::Leads()->all();

// Get first record
$firstLead = ZohoCrm::Leads()->first();

// Get records with pagination
$paginatedLeads = ZohoCrm::Leads()->paginate(10);

// Get specific record by ID
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Get records with conditions
$filteredLeads = ZohoCrm::Leads()->where('Email', '=', 'john@example.com')->get();
```

### Field Selection

```php
// Select specific fields
$leads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email', 'Company'])
    ->all();

// Select fields for a specific record
$lead = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->find('4226666000002658001');
```

### Response Formats

#### Collection Response (all, get, paginate)

```php
$leads = ZohoCrm::Leads()->all();

// $leads is an Illuminate\Support\Collection
foreach ($leads as $lead) {
    echo $lead['First_Name'] . ' ' . $lead['Last_Name'];
    echo $lead['Email'];
}

// Collection methods available
$count = $leads->count();
$filtered = $leads->where('Lead_Status', 'Qualified');
$emails = $leads->pluck('Email');
```

#### Array Response (first)

```php
$lead = ZohoCrm::Leads()->first();

// $lead is an array or null
if ($lead) {
    echo $lead['First_Name'] . ' ' . $lead['Last_Name'];
    echo $lead['Email'];
}
```

#### Record Object Response (find)

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// $lead is a ZohoCrmRecord object or null
if ($lead) {
    echo $lead->First_Name . ' ' . $lead->Last_Name;
    echo $lead->Email;
    echo $lead->getId(); // Get record ID
    echo $lead->getModule(); // Get module name
}
```

#### Paginated Response

```php
$result = ZohoCrm::Leads()->paginate(10);

// $result is an array with pagination info
[
    'data' => Collection,        // The actual records
    'per_page' => 10,           // Records per page
    'current_page' => 1,        // Current page number
    'total' => 150,             // Total records (if available)
    'has_more' => true          // Whether more pages exist
]

$records = $result['data'];
foreach ($records as $record) {
    // Process each record
}
```

### Query Examples

```php
// Get all leads
$allLeads = ZohoCrm::Leads()->all();

// Get leads with specific fields
$leadsWithFields = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email', 'Lead_Status'])
    ->all();

// Get first 10 leads
$limitedLeads = ZohoCrm::Leads()->limit(10)->get();

// Get leads ordered by creation date
$orderedLeads = ZohoCrm::Leads()
    ->orderBy('Created_Time', 'desc')
    ->limit(20)
    ->get();

// Get paginated contacts
$contacts = ZohoCrm::Contacts()->paginate(25);

// Get specific account
$account = ZohoCrm::Accounts()->find('4226666000002658001');

// Get deals with filters
$qualifiedDeals = ZohoCrm::Deals()
    ->select(['Deal_Name', 'Amount', 'Stage', 'Closing_Date'])
    ->where('Stage', '=', 'Qualification')
    ->orderBy('Amount', 'desc')
    ->get();
```

## Update Operations

### Using Wrapper Methods

```php
// Update using module and record ID
$updateResult = ZohoCrm::updateRecord('Leads', $recordId, $updateData);

// Update response format
[
    'success' => true,
    'id' => '4226666000002658001',
    'message' => 'Record updated successfully',
    'data' => [...] // Updated data
]
```

### Update Examples

```php
// Update lead information
$leadId = '4226666000002658001';
$updateData = [
    'Lead_Status' => 'Qualified',
    'Phone' => '+1-555-999-8888',
    'Annual_Revenue' => 2000000,
    'Rating' => 'Hot'
];

$result = ZohoCrm::updateRecord('Leads', $leadId, $updateData);

if ($result['success']) {
    echo "Lead updated successfully";
} else {
    echo "Update failed: " . $result['message'];
}

// Update contact
$contactId = '4226666000002658002';
$contactUpdate = [
    'Title' => 'Senior Marketing Director',
    'Department' => 'Marketing & Sales',
    'Mobile' => '+1-555-111-2222'
];

$result = ZohoCrm::updateRecord('Contacts', $contactId, $contactUpdate);

// Update account
$accountId = '4226666000002658003';
$accountUpdate = [
    'Annual_Revenue' => 10000000,
    'Employees' => 500,
    'Account_Type' => 'Strategic Customer'
];

$result = ZohoCrm::updateRecord('Accounts', $accountId, $accountUpdate);

// Update deal
$dealId = '4226666000002658004';
$dealUpdate = [
    'Stage' => 'Proposal/Price Quote',
    'Probability' => 75,
    'Amount' => 85000,
    'Next_Step' => 'Send proposal document'
];

$result = ZohoCrm::updateRecord('Deals', $dealId, $dealUpdate);
```

### Using Record Objects

```php
// Find and update using record object (more convenient)
$lead = ZohoCrm::Leads()->find('4226666000002658001');

if ($lead) {
    $updateResult = $lead->update([
        'Lead_Status' => 'Qualified',
        'Rating' => 'Hot',
        'Annual_Revenue' => 2500000
    ]);
    
    if ($updateResult) {
        echo "Lead updated successfully";
        // The record object is automatically updated with new values
        echo "New status: " . $lead->Lead_Status;
    }
}
```

## Delete Operations

### Using Wrapper Methods

```php
// Delete using module and record ID
$deleteResult = ZohoCrm::deleteRecord('Leads', $recordId);

// Delete response format
[
    'success' => true,
    'id' => '4226666000002658001',
    'message' => 'Record deleted successfully'
]
```

### Delete Examples

```php
// Delete lead
$leadId = '4226666000002658001';
$result = ZohoCrm::deleteRecord('Leads', $leadId);

if ($result['success']) {
    echo "Lead deleted successfully";
} else {
    echo "Delete failed: " . $result['message'];
}

// Delete contact
$contactId = '4226666000002658002';
$result = ZohoCrm::deleteRecord('Contacts', $contactId);

// Delete account
$accountId = '4226666000002658003';
$result = ZohoCrm::deleteRecord('Accounts', $accountId);

// Delete deal
$dealId = '4226666000002658004';
$result = ZohoCrm::deleteRecord('Deals', $dealId);

// Delete from custom module
$customRecordId = '4226666000002658005';
$result = ZohoCrm::deleteRecord('Custom_Module_Name', $customRecordId);
```

### Using Record Objects

```php
// Find and delete using record object
$lead = ZohoCrm::Leads()->find('4226666000002658001');

if ($lead) {
    $deleteResult = $lead->delete();
    
    if ($deleteResult) {
        echo "Lead deleted successfully";
        // Record object now shows as non-existent
        echo "Exists: " . ($lead->exists() ? 'Yes' : 'No'); // Will show 'No'
    }
}
```

## Complete CRUD Workflow Examples

### Lead Management Workflow

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

class LeadManager
{
    public function createLead(array $data)
    {
        // Create new lead
        $result = ZohoCrm::Lead([
            'Last_Name' => $data['last_name'],
            'First_Name' => $data['first_name'],
            'Email' => $data['email'],
            'Company' => $data['company'],
            'Phone' => $data['phone'],
            'Lead_Source' => 'Website'
        ]);
        
        if ($result['success']) {
            return [
                'success' => true,
                'lead_id' => $result['id'],
                'message' => 'Lead created successfully'
            ];
        }
        
        return [
            'success' => false,
            'message' => $result['message']
        ];
    }
    
    public function getLeadDetails($leadId)
    {
        $lead = ZohoCrm::Leads()
            ->select(['First_Name', 'Last_Name', 'Email', 'Company', 'Phone', 'Lead_Status'])
            ->find($leadId);
            
        return $lead ? $lead->toArray() : null;
    }
    
    public function updateLeadStatus($leadId, $status)
    {
        $lead = ZohoCrm::Leads()->find($leadId);
        
        if (!$lead) {
            return ['success' => false, 'message' => 'Lead not found'];
        }
        
        $result = $lead->update(['Lead_Status' => $status]);
        
        return [
            'success' => $result,
            'message' => $result ? 'Status updated' : 'Update failed'
        ];
    }
    
    public function convertLeadToContact($leadId, $accountData = [])
    {
        // Get lead details
        $lead = ZohoCrm::Leads()->find($leadId);
        
        if (!$lead) {
            return ['success' => false, 'message' => 'Lead not found'];
        }
        
        // Create account if data provided
        $accountId = null;
        if (!empty($accountData)) {
            $accountResult = ZohoCrm::Account($accountData);
            if ($accountResult['success']) {
                $accountId = $accountResult['id'];
            }
        }
        
        // Create contact from lead data
        $contactData = [
            'Last_Name' => $lead->Last_Name,
            'First_Name' => $lead->First_Name,
            'Email' => $lead->Email,
            'Phone' => $lead->Phone,
            'Title' => $lead->Designation ?? '',
        ];
        
        if ($accountId) {
            $contactData['Account_Name'] = $accountId;
        }
        
        $contactResult = ZohoCrm::Contact($contactData);
        
        if ($contactResult['success']) {
            // Update lead status to converted
            $lead->update(['Lead_Status' => 'Converted']);
            
            return [
                'success' => true,
                'contact_id' => $contactResult['id'],
                'account_id' => $accountId,
                'message' => 'Lead converted successfully'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to create contact'
        ];
    }
    
    public function deleteLead($leadId)
    {
        $result = ZohoCrm::deleteRecord('Leads', $leadId);
        
        return [
            'success' => $result['success'],
            'message' => $result['message']
        ];
    }
    
    public function getLeadsByStatus($status, $limit = 50)
    {
        return ZohoCrm::Leads()
            ->select(['First_Name', 'Last_Name', 'Email', 'Company', 'Created_Time'])
            ->where('Lead_Status', '=', $status)
            ->orderBy('Created_Time', 'desc')
            ->limit($limit)
            ->get();
    }
}
```

### Sales Pipeline Management

```php
class SalesPipelineManager
{
    public function createOpportunity(array $data)
    {
        return ZohoCrm::Deal([
            'Deal_Name' => $data['deal_name'],
            'Account_Name' => $data['account_id'],
            'Amount' => $data['amount'],
            'Closing_Date' => $data['closing_date'],
            'Stage' => 'Qualification',
            'Probability' => 25,
            'Lead_Source' => $data['source'] ?? 'Direct'
        ]);
    }
    
    public function updateDealStage($dealId, $stage, $probability = null)
    {
        $deal = ZohoCrm::Deals()->find($dealId);
        
        if (!$deal) {
            return ['success' => false, 'message' => 'Deal not found'];
        }
        
        $updateData = ['Stage' => $stage];
        if ($probability !== null) {
            $updateData['Probability'] = $probability;
        }
        
        return $deal->update($updateData);
    }
    
    public function getPipelineReport()
    {
        $deals = ZohoCrm::Deals()
            ->select(['Deal_Name', 'Amount', 'Stage', 'Probability', 'Closing_Date'])
            ->orderBy('Amount', 'desc')
            ->get();
            
        $pipeline = [];
        foreach ($deals as $deal) {
            $stage = $deal['Stage'];
            if (!isset($pipeline[$stage])) {
                $pipeline[$stage] = [
                    'count' => 0,
                    'total_amount' => 0,
                    'deals' => []
                ];
            }
            
            $pipeline[$stage]['count']++;
            $pipeline[$stage]['total_amount'] += $deal['Amount'];
            $pipeline[$stage]['deals'][] = $deal;
        }
        
        return $pipeline;
    }
}
```

## Error Handling

### Common Error Scenarios

```php
try {
    $result = ZohoCrm::Lead($leadData);
    
    if (!$result['success']) {
        // Handle business logic errors
        switch ($result['message']) {
            case 'DUPLICATE_DATA':
                echo "Lead with this email already exists";
                break;
            case 'MANDATORY_NOT_FOUND':
                echo "Required fields are missing";
                break;
            case 'INVALID_DATA':
                echo "Invalid data provided";
                break;
            default:
                echo "Error: " . $result['message'];
        }
    }
} catch (\Exception $e) {
    // Handle system errors
    echo "System error: " . $e->getMessage();
}
```

### Validation Before Operations

```php
function createLeadSafely(array $data)
{
    // Validate required fields
    $required = ['Last_Name', 'Email'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return [
                'success' => false,
                'message' => "Field {$field} is required"
            ];
        }
    }
    
    // Validate email format
    if (!filter_var($data['Email'], FILTER_VALIDATE_EMAIL)) {
        return [
            'success' => false,
            'message' => 'Invalid email format'
        ];
    }
    
    // Check for duplicates
    $existing = ZohoCrm::Leads()
        ->where('Email', '=', $data['Email'])
        ->get();
        
    if ($existing->count() > 0) {
        return [
            'success' => false,
            'message' => 'Lead with this email already exists'
        ];
    }
    
    // Create lead
    return ZohoCrm::Lead($data);
}
```

## Best Practices

### 1. Always Check Success Status

```php
$result = ZohoCrm::Lead($data);

if ($result['success']) {
    // Handle success
    $recordId = $result['id'];
} else {
    // Handle failure
    $error = $result['message'];
}
```

### 2. Use Specific Field Selection

```php
// Good: Select only needed fields
$leads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->get();

// Avoid: Getting all fields when not needed
$leads = ZohoCrm::Leads()->all();
```

### 3. Handle Null Responses

```php
$lead = ZohoCrm::Leads()->find($id);

if ($lead) {
    // Record exists
    echo $lead->First_Name;
} else {
    // Record not found
    echo "Lead not found";
}
```

### 4. Use Record Objects for Updates

```php
// Preferred: Using record objects
$lead = ZohoCrm::Leads()->find($id);
if ($lead) {
    $lead->update($data);
}

// Alternative: Using wrapper method
ZohoCrm::updateRecord('Leads', $id, $data);
```

### 5. Batch Operations for Multiple Records

```php
// For multiple operations, consider batching
$leadIds = ['id1', 'id2', 'id3'];
$results = [];

foreach ($leadIds as $id) {
    $result = ZohoCrm::updateRecord('Leads', $id, $updateData);
    $results[] = $result;
}
```

## Next Steps

- **Query Builder**: Learn advanced querying techniques → [Query Builder](04-query-builder.md)
- **Record Objects**: Deep dive into record object functionality → [Record Objects](05-record-objects.md)
- **Testing**: Test your CRUD operations → [Testing Guide](06-testing.md)
