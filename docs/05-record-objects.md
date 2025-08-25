# Record Objects

This guide covers the `ZohoCrmRecord` object functionality, which provides an Eloquent-like interface for working with individual Zoho CRM records.

## Overview

When you use the `find()` method, you get back a `ZohoCrmRecord` object instead of a plain array. This object provides convenient methods for updating, deleting, and manipulating individual records.

## Getting Record Objects

### Using find() Method

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Find a record by ID - returns ZohoCrmRecord or null
$lead = ZohoCrm::Leads()->find('4226666000002658001');

if ($lead) {
    echo "Found lead: " . $lead->First_Name . " " . $lead->Last_Name;
} else {
    echo "Lead not found";
}
```

### With Field Selection

```php
// Find with specific fields
$lead = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email', 'Company'])
    ->find('4226666000002658001');

// Only selected fields will be available
echo $lead->First_Name; // Available
echo $lead->Email;      // Available
// echo $lead->Phone;   // Not available (not selected)
```

## Record Object Properties

### Basic Properties

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Get record ID
$id = $lead->getId();

// Get module name
$module = $lead->getModule(); // Returns 'Leads'

// Check if record exists in CRM
$exists = $lead->exists(); // Returns true/false
```

### Record Information

```php
// Check record status
if ($lead->exists()) {
    echo "Record exists in Zoho CRM";
} else {
    echo "Record has been deleted or doesn't exist";
}

// Get all record data as array
$data = $lead->toArray();

// Get record data as JSON
$json = $lead->toJson();

// For JSON serialization
$jsonData = json_encode($lead);
```

## Accessing Record Data

### Property Access

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Access fields as properties
echo $lead->First_Name;
echo $lead->Last_Name;
echo $lead->Email;
echo $lead->Company;
echo $lead->Lead_Status;

// Access custom fields
echo $lead->Custom_Field_Name;
```

### Array Access

```php
// Access fields as array elements
echo $lead['First_Name'];
echo $lead['Last_Name'];
echo $lead['Email'];

// Check if field exists
if (isset($lead['Phone'])) {
    echo $lead['Phone'];
}

// Set values (for local changes)
$lead['Lead_Status'] = 'Qualified';
```

### Magic Methods

```php
// Check if property is set
if (isset($lead->Email)) {
    echo "Email is set: " . $lead->Email;
}

// Set property value (local only)
$lead->Lead_Status = 'Qualified';
$lead->Rating = 'Hot';
```

## Updating Records

### Basic Update

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

if ($lead) {
    $result = $lead->update([
        'Lead_Status' => 'Qualified',
        'Rating' => 'Hot',
        'Annual_Revenue' => 2500000
    ]);
    
    if ($result) {
        echo "Lead updated successfully";
        // Record object is automatically updated with new values
        echo "New status: " . $lead->Lead_Status;
    } else {
        echo "Update failed";
    }
}
```

### Update Response

The `update()` method returns a boolean:
- `true` - Update successful
- `false` - Update failed

```php
$updateResult = $lead->update($data);

if ($updateResult) {
    // Success - record object now contains updated data
    echo "Updated successfully";
} else {
    // Failure - record object unchanged
    echo "Update failed";
}
```

### Multiple Field Updates

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Update multiple fields at once
$result = $lead->update([
    'First_Name' => 'John',
    'Last_Name' => 'Smith',
    'Email' => 'john.smith@newcompany.com',
    'Company' => 'New Company Inc',
    'Phone' => '+1-555-999-8888',
    'Lead_Status' => 'Qualified',
    'Lead_Source' => 'Referral',
    'Industry' => 'Technology',
    'Annual_Revenue' => 3000000,
    'Rating' => 'Hot'
]);

if ($result) {
    echo "All fields updated successfully";
}
```

### Conditional Updates

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Only update if certain conditions are met
if ($lead->Lead_Status === 'Not Contacted') {
    $lead->update([
        'Lead_Status' => 'Contacted',
        'Last_Activity_Time' => date('Y-m-d H:i:s')
    ]);
}

// Update based on current values
if ($lead->Annual_Revenue > 1000000) {
    $lead->update(['Rating' => 'Hot']);
} else {
    $lead->update(['Rating' => 'Warm']);
}
```

## Deleting Records

### Basic Delete

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

if ($lead) {
    $result = $lead->delete();
    
    if ($result) {
        echo "Lead deleted successfully";
        // Record object now shows as non-existent
        echo "Exists: " . ($lead->exists() ? 'Yes' : 'No'); // Will show 'No'
    } else {
        echo "Delete failed";
    }
}
```

### Delete Response

The `delete()` method returns a boolean:
- `true` - Delete successful
- `false` - Delete failed

```php
$deleteResult = $lead->delete();

if ($deleteResult) {
    // Success - record deleted from CRM
    // Record object still contains data but exists() returns false
    echo "Deleted successfully";
    echo "Record still has data: " . $lead->First_Name;
    echo "But exists() returns: " . ($lead->exists() ? 'true' : 'false');
} else {
    // Failure - record still exists
    echo "Delete failed";
}
```

### Conditional Delete

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Only delete if certain conditions are met
if ($lead->Lead_Status === 'Junk Lead') {
    $result = $lead->delete();
    if ($result) {
        echo "Junk lead deleted";
    }
}

// Confirm before delete
if ($lead->Lead_Status === 'Unqualified' && 
    strtotime($lead->Created_Time) < strtotime('-90 days')) {
    $result = $lead->delete();
    if ($result) {
        echo "Old unqualified lead deleted";
    }
}
```

## Refreshing Records

### Basic Refresh

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Record might have been updated externally
// Refresh to get latest data from Zoho CRM
$refreshedLead = $lead->refresh();

if ($refreshedLead) {
    echo "Record refreshed successfully";
    // $lead object now contains latest data
    // $refreshedLead is the same object as $lead
} else {
    echo "Refresh failed - record might have been deleted";
}
```

### When to Refresh

```php
// Scenario 1: After external updates
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Some external process might have updated the lead
// Refresh to get latest data
$lead->refresh();

// Scenario 2: Before important operations
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Refresh before making decisions based on current data
$lead->refresh();

if ($lead->Lead_Status === 'Qualified') {
    // Proceed with qualified lead logic
}

// Scenario 3: In long-running processes
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// ... long processing time ...

// Refresh before final operations
$lead->refresh();
$lead->update(['Status' => 'Processed']);
```

## Data Conversion Methods

### Array Conversion

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Convert to array
$array = $lead->toArray();

// Example output:
[
    'id' => '4226666000002658001',
    'First_Name' => 'John',
    'Last_Name' => 'Smith',
    'Email' => 'john.smith@example.com',
    'Company' => 'Acme Corp',
    'Lead_Status' => 'Qualified',
    'Created_Time' => '2024-01-15T10:30:00Z',
    'Modified_Time' => '2024-01-20T14:45:00Z'
]

// Use array data
foreach ($array as $field => $value) {
    echo "{$field}: {$value}\n";
}
```

### JSON Conversion

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Convert to JSON string
$json = $lead->toJson();

// Example output:
// {"id":"4226666000002658001","First_Name":"John","Last_Name":"Smith",...}

// Pretty JSON
$prettyJson = $lead->toJson(JSON_PRETTY_PRINT);

// Use in API responses
return response()->json($lead);

// Store in database
$leadData = $lead->toJson();
DB::table('cached_leads')->insert(['data' => $leadData]);
```

### Serialization

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// JSON encode (uses jsonSerialize method)
$json = json_encode($lead);

// Serialize for caching
$serialized = serialize($lead);
$unserialized = unserialize($serialized);
```

## Working with Different Modules

### Contacts

```php
$contact = ZohoCrm::Contacts()->find('4226666000002658002');

// Access contact-specific fields
echo $contact->First_Name;
echo $contact->Last_Name;
echo $contact->Title;
echo $contact->Department;
echo $contact->Account_Name;

// Update contact
$contact->update([
    'Title' => 'Senior Manager',
    'Mobile' => '+1-555-123-4567'
]);

// Delete contact
$contact->delete();
```

### Accounts

```php
$account = ZohoCrm::Accounts()->find('4226666000002658003');

// Access account-specific fields
echo $account->Account_Name;
echo $account->Website;
echo $account->Industry;
echo $account->Annual_Revenue;

// Update account
$account->update([
    'Annual_Revenue' => 5000000,
    'Employees' => 250
]);
```

### Deals

```php
$deal = ZohoCrm::Deals()->find('4226666000002658004');

// Access deal-specific fields
echo $deal->Deal_Name;
echo $deal->Amount;
echo $deal->Stage;
echo $deal->Closing_Date;

// Update deal stage
$deal->update([
    'Stage' => 'Proposal/Price Quote',
    'Probability' => 75
]);

// Close deal
$deal->update([
    'Stage' => 'Closed Won',
    'Probability' => 100
]);
```

### Custom Modules

```php
$customRecord = ZohoCrm::Module('Custom_Module')->find('4226666000002658005');

// Access custom fields
echo $customRecord->Custom_Field_1;
echo $customRecord->Custom_Field_2;

// Update custom record
$customRecord->update([
    'Custom_Field_1' => 'New Value',
    'Status' => 'Active'
]);
```

## Advanced Usage Examples

### Lead Conversion Workflow

```php
class LeadConverter
{
    public function convertLead($leadId, $accountData = null)
    {
        // Find the lead
        $lead = ZohoCrm::Leads()->find($leadId);
        
        if (!$lead) {
            return ['success' => false, 'message' => 'Lead not found'];
        }
        
        // Check if lead is qualified
        if ($lead->Lead_Status !== 'Qualified') {
            return ['success' => false, 'message' => 'Lead must be qualified first'];
        }
        
        // Create account if data provided
        $accountId = null;
        if ($accountData) {
            $accountResult = ZohoCrm::Account($accountData);
            if ($accountResult['success']) {
                $accountId = $accountResult['id'];
            }
        }
        
        // Create contact from lead
        $contactData = [
            'First_Name' => $lead->First_Name,
            'Last_Name' => $lead->Last_Name,
            'Email' => $lead->Email,
            'Phone' => $lead->Phone,
            'Title' => $lead->Designation ?? '',
        ];
        
        if ($accountId) {
            $contactData['Account_Name'] = $accountId;
        }
        
        $contactResult = ZohoCrm::Contact($contactData);
        
        if ($contactResult['success']) {
            // Update lead status
            $lead->update(['Lead_Status' => 'Converted']);
            
            return [
                'success' => true,
                'contact_id' => $contactResult['id'],
                'account_id' => $accountId,
                'lead_id' => $lead->getId()
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to create contact'];
    }
}
```

### Deal Pipeline Management

```php
class DealManager
{
    public function advanceDeal($dealId, $newStage)
    {
        $deal = ZohoCrm::Deals()->find($dealId);
        
        if (!$deal) {
            return ['success' => false, 'message' => 'Deal not found'];
        }
        
        $stageProgression = [
            'Qualification' => 25,
            'Needs Analysis' => 50,
            'Value Proposition' => 60,
            'Proposal/Price Quote' => 75,
            'Negotiation/Review' => 90,
            'Closed Won' => 100,
            'Closed Lost' => 0
        ];
        
        if (!isset($stageProgression[$newStage])) {
            return ['success' => false, 'message' => 'Invalid stage'];
        }
        
        $updateData = [
            'Stage' => $newStage,
            'Probability' => $stageProgression[$newStage]
        ];
        
        // Add closing date for won deals
        if ($newStage === 'Closed Won') {
            $updateData['Closing_Date'] = date('Y-m-d');
        }
        
        $result = $deal->update($updateData);
        
        return [
            'success' => $result,
            'message' => $result ? 'Deal stage updated' : 'Update failed',
            'deal_id' => $deal->getId(),
            'new_stage' => $newStage,
            'probability' => $stageProgression[$newStage]
        ];
    }
    
    public function calculateDealValue($dealId)
    {
        $deal = ZohoCrm::Deals()->find($dealId);
        
        if (!$deal) {
            return null;
        }
        
        $amount = $deal->Amount ?? 0;
        $probability = $deal->Probability ?? 0;
        
        return [
            'deal_id' => $deal->getId(),
            'amount' => $amount,
            'probability' => $probability,
            'weighted_value' => ($amount * $probability) / 100
        ];
    }
}
```

### Contact Relationship Management

```php
class ContactManager
{
    public function updateContactRole($contactId, $newRole)
    {
        $contact = ZohoCrm::Contacts()->find($contactId);
        
        if (!$contact) {
            return ['success' => false, 'message' => 'Contact not found'];
        }
        
        // Update title and related fields based on role
        $roleMapping = [
            'decision_maker' => [
                'Title' => 'Decision Maker',
                'Contact_Role' => 'Decision Maker',
                'Priority' => 'High'
            ],
            'influencer' => [
                'Title' => 'Influencer',
                'Contact_Role' => 'Influencer',
                'Priority' => 'Medium'
            ],
            'user' => [
                'Title' => 'End User',
                'Contact_Role' => 'End User',
                'Priority' => 'Low'
            ]
        ];
        
        if (!isset($roleMapping[$newRole])) {
            return ['success' => false, 'message' => 'Invalid role'];
        }
        
        $result = $contact->update($roleMapping[$newRole]);
        
        return [
            'success' => $result,
            'message' => $result ? 'Contact role updated' : 'Update failed',
            'contact_id' => $contact->getId(),
            'new_role' => $newRole
        ];
    }
}
```

## Error Handling

### Update Errors

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

if ($lead) {
    try {
        $result = $lead->update([
            'Invalid_Field' => 'value',
            'Email' => 'invalid-email'
        ]);
        
        if (!$result) {
            echo "Update failed - check field names and values";
        }
    } catch (\Exception $e) {
        echo "Update error: " . $e->getMessage();
    }
}
```

### Delete Errors

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

if ($lead) {
    try {
        $result = $lead->delete();
        
        if (!$result) {
            echo "Delete failed - record might be referenced by other records";
        }
    } catch (\Exception $e) {
        echo "Delete error: " . $e->getMessage();
    }
}
```

### Refresh Errors

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');

try {
    $refreshed = $lead->refresh();
    
    if (!$refreshed) {
        echo "Refresh failed - record might have been deleted";
    }
} catch (\Exception $e) {
    echo "Refresh error: " . $e->getMessage();
}
```

## Best Practices

### 1. Always Check for Null

```php
$lead = ZohoCrm::Leads()->find($id);

if ($lead) {
    // Safe to use record methods
    $lead->update($data);
} else {
    // Handle missing record
    echo "Record not found";
}
```

### 2. Use Exists Check After Delete

```php
$lead = ZohoCrm::Leads()->find($id);

if ($lead) {
    $result = $lead->delete();
    
    if ($result && !$lead->exists()) {
        echo "Successfully deleted";
    }
}
```

### 3. Refresh Before Important Operations

```php
$lead = ZohoCrm::Leads()->find($id);

// Refresh to get latest data
$lead->refresh();

// Now make decisions based on current data
if ($lead->Lead_Status === 'Qualified') {
    // Proceed with logic
}
```

### 4. Handle Update Failures

```php
$lead = ZohoCrm::Leads()->find($id);

$result = $lead->update($data);

if ($result) {
    echo "Update successful";
} else {
    echo "Update failed - check your data";
    // Maybe refresh and try again
    $lead->refresh();
}
```

### 5. Use Array Access for Dynamic Fields

```php
$lead = ZohoCrm::Leads()->find($id);

// When field names are dynamic
$fieldName = 'Custom_Field_' . $suffix;
$value = $lead[$fieldName] ?? 'default';

// Set dynamic fields
$lead[$fieldName] = $newValue;
```

## Next Steps

- **Testing**: Test record object functionality → [Testing Guide](06-testing.md)
- **Advanced Features**: Learn about caching and performance → [Advanced Features](07-advanced-features.md)
- **API Reference**: Complete method reference → [API Reference](08-api-reference.md)
