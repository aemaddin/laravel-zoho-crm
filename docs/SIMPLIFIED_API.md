# Zoho CRM Simplified API

This package now includes a **dramatically simplified API** that reduces the complexity of Zoho CRM operations by up to **90%**. Instead of dealing with complex SDK objects, you can now use clean, Laravel-like syntax.

## 🚀 Quick Comparison

### Before (Complex SDK)
```php
use com\zoho\crm\api\record\Record;
use com\zoho\crm\api\record\BodyWrapper;
use com\zoho\crm\api\HeaderMap;

$record = new Record;
$record->addKeyValue('Last_Name', 'Doe');
$record->addKeyValue('Company', 'ACME Corp');

$bodyWrapper = new BodyWrapper;
$bodyWrapper->setData([$record]);
$headerInstance = new HeaderMap;

$response = ZohoCrm::records('Leads')->createRecords($bodyWrapper, $headerInstance);
// ... complex response parsing (20+ lines)
```

### After (Simplified API)
```php
$result = ZohoCrm::Lead([
    'Last_Name' => 'Doe',
    'Company' => 'ACME Corp'
]);
```

## 📋 Table of Contents

- [Creating Records](#creating-records)
- [Querying Records](#querying-records)
- [Updating Records](#updating-records)
- [Deleting Records](#deleting-records)
- [Custom Modules](#custom-modules)
- [Advanced Usage](#advanced-usage)
- [Error Handling](#error-handling)
- [Migration Guide](#migration-guide)

## 🎯 Creating Records

### Standard Modules

Create records in standard Zoho CRM modules using simple method calls:

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Create a Lead
$lead = ZohoCrm::Lead([
    'Last_Name' => 'Smith',
    'First_Name' => 'John',
    'Company' => 'Tech Solutions Inc',
    'Email' => 'john.smith@techsolutions.com',
    'Phone' => '+1-555-0123'
]);

// Create an Account
$account = ZohoCrm::Account([
    'Account_Name' => 'ACME Corporation',
    'Website' => 'https://acme.com',
    'Industry' => 'Technology'
]);

// Create a Contact
$contact = ZohoCrm::Contact([
    'Last_Name' => 'Johnson',
    'First_Name' => 'Sarah',
    'Email' => 'sarah@example.com',
    'Account_Name' => 'ACME Corporation'
]);

// Create a Deal
$deal = ZohoCrm::Deal([
    'Deal_Name' => 'Q4 Enterprise License',
    'Stage' => 'Qualification',
    'Amount' => 50000,
    'Closing_Date' => '2024-12-31'
]);

// Create a Task
$task = ZohoCrm::Task([
    'Subject' => 'Follow up with lead',
    'Status' => 'Not Started',
    'Priority' => 'High',
    'Due_Date' => '2024-09-01'
]);

// Create an Event
$event = ZohoCrm::Event([
    'Event_Title' => 'Product Demo',
    'Start_DateTime' => '2024-09-01 14:00:00',
    'End_DateTime' => '2024-09-01 15:00:00'
]);

// Create a Call
$call = ZohoCrm::Call([
    'Subject' => 'Discovery Call',
    'Call_Type' => 'Outbound',
    'Call_Start_Time' => '2024-09-01 10:00:00'
]);
```

### Response Format

All create methods return a consistent response format:

```php
$result = ZohoCrm::Lead(['Last_Name' => 'Test']);

// Success Response
[
    'success' => true,
    'id' => '4226666000002655001',
    'message' => 'Record created successfully',
    'data' => ['Last_Name' => 'Test', ...]
]

// Error Response
[
    'success' => false,
    'message' => 'Validation failed: Last_Name is required',
    'errors' => [...]
]
```

## 🔍 Querying Records

### Basic Queries

```php
// Get all leads
$leads = ZohoCrm::Leads()->all();

// Get all accounts
$accounts = ZohoCrm::Accounts()->all();

// Get all contacts
$contacts = ZohoCrm::Contacts()->all();

// Get all deals
$deals = ZohoCrm::Deals()->all();
```

### Pagination

```php
// Get paginated results
$paginatedLeads = ZohoCrm::Leads()->paginate(10); // 10 per page
$paginatedLeads = ZohoCrm::Leads()->paginate(20, 2); // 20 per page, page 2

// Response format
[
    'data' => Collection, // Laravel Collection of records
    'current_page' => 1,
    'per_page' => 10,
    'total' => 150,
    'has_more' => true
]
```

### Field Selection

```php
// Select specific fields
$leads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email', 'Company'])
    ->get();

// Limit results
$recentLeads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Created_Time'])
    ->limit(5)
    ->get();
```

### Finding Records

```php
// Find by ID
$lead = ZohoCrm::Leads()->find('4226666000002655001');

// Get first record
$firstLead = ZohoCrm::Leads()->first();

// Get first record with specific fields
$firstLead = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->first();
```

### Sorting

```php
// Sort by field (ascending)
$leads = ZohoCrm::Leads()
    ->orderBy('Created_Time')
    ->get();

// Sort descending
$leads = ZohoCrm::Leads()
    ->orderBy('Created_Time', 'desc')
    ->get();
```

### Method Chaining

```php
// Combine multiple methods
$qualifiedDeals = ZohoCrm::Deals()
    ->select(['Deal_Name', 'Amount', 'Stage', 'Closing_Date'])
    ->orderBy('Amount', 'desc')
    ->limit(10)
    ->get();

// Paginated with sorting and field selection
$topLeads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Company', 'Email'])
    ->orderBy('Created_Time', 'desc')
    ->paginate(25);
```

## ✏️ Updating Records

```php
// Update a lead
$result = ZohoCrm::Leads()->update('4226666000002655001', [
    'Lead_Status' => 'Qualified',
    'Rating' => 'Hot',
    'Description' => 'Updated via simplified API'
]);

// Update an account
$result = ZohoCrm::Accounts()->update('4226666000002655002', [
    'Industry' => 'Software',
    'Annual_Revenue' => 1000000
]);

// Response format (same as create)
[
    'success' => true,
    'id' => '4226666000002655001',
    'message' => 'Record updated successfully',
    'data' => [...]
]
```

## 🗑️ Deleting Records

```php
// Delete a record
$result = ZohoCrm::Leads()->delete('4226666000002655001');

// Response format
[
    'success' => true,
    'id' => '4226666000002655001',
    'message' => 'Record deleted successfully'
]
```

## 🔧 Custom Modules

For custom modules that aren't part of the standard CRM modules:

```php
// Create record in custom module
$result = ZohoCrm::Custom('Custom_Products', [
    'Product_Name' => 'Enterprise License',
    'Price' => 5000,
    'Category' => 'Software'
]);

// Query custom module
$customRecords = ZohoCrm::Module('Custom_Products')->all();

// All query methods work with custom modules
$customRecord = ZohoCrm::Module('Custom_Products')
    ->select(['Product_Name', 'Price'])
    ->orderBy('Price', 'desc')
    ->first();

// Update custom module record
$result = ZohoCrm::Module('Custom_Products')->update('record_id', [
    'Price' => 6000
]);
```

## 🚀 Advanced Usage

### Working with Collections

All query methods return Laravel Collections, giving you access to powerful collection methods:

```php
$leads = ZohoCrm::Leads()->all();

// Filter leads by company
$acmeLeads = $leads->filter(function ($lead) {
    return $lead['Company'] === 'ACME Corp';
});

// Get unique companies
$companies = $leads->pluck('Company')->unique();

// Group by lead status
$groupedLeads = $leads->groupBy('Lead_Status');

// Calculate total deal amount
$totalAmount = ZohoCrm::Deals()->all()->sum('Amount');
```

### Batch Operations

```php
// Create multiple records
$leads = [
    ['Last_Name' => 'Smith', 'Company' => 'Tech Corp'],
    ['Last_Name' => 'Johnson', 'Company' => 'Software Inc'],
    ['Last_Name' => 'Williams', 'Company' => 'Data Solutions']
];

$results = [];
foreach ($leads as $leadData) {
    $results[] = ZohoCrm::Lead($leadData);
}
```

### Conditional Logic

```php
// Create lead only if it doesn't exist
$existingLead = ZohoCrm::Leads()
    ->select(['Email'])
    ->get()
    ->firstWhere('Email', 'john@example.com');

if (!$existingLead) {
    $result = ZohoCrm::Lead([
        'Last_Name' => 'Doe',
        'Email' => 'john@example.com',
        'Company' => 'New Company'
    ]);
}
```

## ⚠️ Error Handling

The simplified API provides consistent error handling:

```php
try {
    $result = ZohoCrm::Lead([
        'Last_Name' => 'Test Lead',
        'Company' => 'Test Company'
    ]);
    
    if ($result['success']) {
        echo "Lead created with ID: " . $result['id'];
    } else {
        echo "Error: " . $result['message'];
    }
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
}
```

### Common Error Scenarios

```php
// Handle validation errors
$result = ZohoCrm::Lead(['Company' => 'Test']); // Missing required Last_Name

if (!$result['success']) {
    echo $result['message']; // "Validation failed: Last_Name is required"
}

// Handle API errors
$result = ZohoCrm::Leads()->find('invalid_id');

if (!$result) {
    echo "Lead not found";
}
```

## 📚 Migration Guide

### From Complex SDK to Simplified API

#### Creating Records

**Before:**
```php
$record = new Record;
$record->addKeyValue('Last_Name', 'Smith');
$record->addKeyValue('Company', 'ACME');

$bodyWrapper = new BodyWrapper;
$bodyWrapper->setData([$record]);

$headerInstance = new HeaderMap;
$response = ZohoCrm::records('Leads')->createRecords($bodyWrapper, $headerInstance);

if ($response->isExpected()) {
    $actionWrapper = $response->getObject();
    // ... complex parsing
}
```

**After:**
```php
$result = ZohoCrm::Lead([
    'Last_Name' => 'Smith',
    'Company' => 'ACME'
]);
```

#### Querying Records

**Before:**
```php
$paramInstance = new ParameterMap;
$paramInstance->add(GetRecordsParam::perPage(), 10);
$paramInstance->add(GetRecordsParam::fields(), 'First_Name,Last_Name,Email');

$headerInstance = new HeaderMap;
$response = ZohoCrm::records('Leads')->getRecords($paramInstance, $headerInstance);

if ($response->isExpected()) {
    $responseWrapper = $response->getObject();
    $records = $responseWrapper->getData();
    // ... complex parsing
}
```

**After:**
```php
$leads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->paginate(10);
```

## 🎯 Best Practices

### 1. Use Field Selection
Always specify the fields you need to improve performance:

```php
// Good
$leads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->get();

// Avoid (loads all fields)
$leads = ZohoCrm::Leads()->all();
```

### 2. Handle Errors Gracefully
Always check the success status:

```php
$result = ZohoCrm::Lead($data);

if ($result['success']) {
    // Handle success
    $leadId = $result['id'];
} else {
    // Handle error
    Log::error('Lead creation failed: ' . $result['message']);
}
```

### 3. Use Pagination for Large Datasets
```php
// Good for large datasets
$leads = ZohoCrm::Leads()->paginate(50);

// Avoid for large datasets
$allLeads = ZohoCrm::Leads()->all(); // Could be thousands of records
```

### 4. Leverage Collections
```php
$leads = ZohoCrm::Leads()
    ->select(['Lead_Status', 'Company'])
    ->get();

// Use collection methods for data manipulation
$qualifiedLeads = $leads->where('Lead_Status', 'Qualified');
$companies = $leads->pluck('Company')->unique();
```

## 🔄 Backward Compatibility

The simplified API is **fully backward compatible**. All existing SDK methods continue to work:

```php
// New simplified API
$result = ZohoCrm::Lead(['Last_Name' => 'Test']);

// Original SDK (still works)
$response = ZohoCrm::records('Leads')->getRecords($paramInstance, $headerInstance);
$modules = ZohoCrm::modules()->getModules();
$org = ZohoCrm::org()->getOrganization();
```

## 🎉 Benefits Summary

- **90% Less Code**: Reduce complex operations to single method calls
- **Laravel-like Syntax**: Familiar patterns for Laravel developers  
- **Automatic Error Handling**: Built-in exception handling and response formatting
- **Type Safety**: Proper return types and IDE autocompletion
- **Consistent Results**: Standardized response format across all operations
- **Collection Support**: Full Laravel Collection integration
- **Backward Compatible**: Original SDK methods still available
- **Performance**: Optimized queries with automatic field selection
- **Developer Experience**: Clean, readable, maintainable code

---

**Ready to simplify your Zoho CRM integration?** Start using the new API today and experience the difference! 🚀
