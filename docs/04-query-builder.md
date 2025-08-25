# Query Builder

This guide covers the advanced query builder functionality for retrieving and filtering Zoho CRM records with a Laravel-like fluent interface.

## Overview

The query builder provides a fluent, chainable interface for constructing complex queries to retrieve records from Zoho CRM. It supports field selection, filtering, ordering, pagination, and more.

## Basic Usage

### Getting Started

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Start a query for leads
$query = ZohoCrm::Leads();

// Chain methods and execute
$results = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->where('Lead_Status', '=', 'Qualified')
    ->orderBy('Created_Time', 'desc')
    ->limit(10)
    ->get();
```

### Available Modules

```php
// Standard modules
ZohoCrm::Leads()      // Leads module
ZohoCrm::Contacts()   // Contacts module  
ZohoCrm::Accounts()   // Accounts module
ZohoCrm::Deals()      // Deals module
ZohoCrm::Tasks()      // Tasks module
ZohoCrm::Events()     // Events module
ZohoCrm::Calls()      // Calls module

// Custom modules
ZohoCrm::Module('Custom_Module_Name')
```

## Field Selection

### Select Specific Fields

```php
// Select specific fields
$leads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email', 'Company'])
    ->get();

// Each record will only contain the selected fields
foreach ($leads as $lead) {
    echo $lead['First_Name'] . ' ' . $lead['Last_Name'];
    echo $lead['Email'];
    // $lead['Phone'] would not be available
}
```

### Default Fields

If no fields are selected, the query builder automatically includes common fields:

```php
// Without select() - uses default fields
$leads = ZohoCrm::Leads()->all();

// Default fields for Leads:
// ['First_Name', 'Last_Name', 'Email', 'Company', 'Created_Time']
```

### All Available Fields

To get all fields, don't use `select()` or use a comprehensive field list:

```php
// Get all available fields (may be slower)
$leads = ZohoCrm::Leads()->get();

// Or specify all fields you need
$leads = ZohoCrm::Leads()
    ->select([
        'First_Name', 'Last_Name', 'Email', 'Company', 'Phone', 
        'Mobile', 'Lead_Status', 'Lead_Source', 'Industry', 
        'Annual_Revenue', 'Created_Time', 'Modified_Time'
    ])
    ->get();
```

## Filtering with Where Clauses

### Basic Where Conditions

```php
// Equal comparison
$leads = ZohoCrm::Leads()
    ->where('Lead_Status', '=', 'Qualified')
    ->get();

// Not equal comparison  
$leads = ZohoCrm::Leads()
    ->where('Lead_Status', '!=', 'Junk Lead')
    ->get();

// Contains comparison
$leads = ZohoCrm::Leads()
    ->where('Company', 'contains', 'Tech')
    ->get();
```

### Multiple Where Conditions

```php
// Multiple conditions (AND logic)
$leads = ZohoCrm::Leads()
    ->where('Lead_Status', '=', 'Qualified')
    ->where('Industry', '=', 'Technology')
    ->where('Annual_Revenue', '>', 1000000)
    ->get();

// All conditions must be true
```

### Supported Operators

```php
// Equality operators
->where('field', '=', 'value')      // Equal
->where('field', '!=', 'value')     // Not equal
->where('field', 'equals', 'value') // Equal (alternative)

// Comparison operators  
->where('field', '>', 'value')      // Greater than
->where('field', '<', 'value')      // Less than
->where('field', '>=', 'value')     // Greater than or equal
->where('field', '<=', 'value')     // Less than or equal

// String operators
->where('field', 'contains', 'value')     // Contains substring
->where('field', 'starts_with', 'value')  // Starts with
->where('field', 'ends_with', 'value')    // Ends with

// Null checks
->where('field', 'is_null')         // Field is null
->where('field', 'is_not_null')     // Field is not null
```

### Where Examples by Module

#### Leads

```php
// Find qualified leads in technology industry
$techLeads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email', 'Company'])
    ->where('Lead_Status', '=', 'Qualified')
    ->where('Industry', '=', 'Technology')
    ->get();

// Find leads with high revenue potential
$highValueLeads = ZohoCrm::Leads()
    ->where('Annual_Revenue', '>=', 5000000)
    ->where('Lead_Status', '!=', 'Junk Lead')
    ->orderBy('Annual_Revenue', 'desc')
    ->get();

// Find leads from specific source
$webLeads = ZohoCrm::Leads()
    ->where('Lead_Source', '=', 'Web Form')
    ->where('Created_Time', '>=', '2024-01-01')
    ->get();
```

#### Contacts

```php
// Find contacts by title
$managers = ZohoCrm::Contacts()
    ->where('Title', 'contains', 'Manager')
    ->select(['First_Name', 'Last_Name', 'Title', 'Email'])
    ->get();

// Find contacts in specific city
$nyContacts = ZohoCrm::Contacts()
    ->where('Mailing_City', '=', 'New York')
    ->where('Mailing_State', '=', 'NY')
    ->get();
```

#### Accounts

```php
// Find large accounts
$largeAccounts = ZohoCrm::Accounts()
    ->where('Annual_Revenue', '>=', 10000000)
    ->where('Employees', '>=', 500)
    ->orderBy('Annual_Revenue', 'desc')
    ->get();

// Find accounts by type
$customers = ZohoCrm::Accounts()
    ->where('Account_Type', '=', 'Customer')
    ->where('Industry', '=', 'Technology')
    ->get();
```

#### Deals

```php
// Find deals in specific stage
$qualificationDeals = ZohoCrm::Deals()
    ->where('Stage', '=', 'Qualification')
    ->where('Amount', '>=', 50000)
    ->orderBy('Amount', 'desc')
    ->get();

// Find deals closing this quarter
$q1Deals = ZohoCrm::Deals()
    ->where('Closing_Date', '>=', '2024-01-01')
    ->where('Closing_Date', '<=', '2024-03-31')
    ->where('Stage', '!=', 'Closed Lost')
    ->get();
```

## Ordering and Sorting

### Basic Ordering

```php
// Order by single field (ascending by default)
$leads = ZohoCrm::Leads()
    ->orderBy('Last_Name')
    ->get();

// Order by single field (descending)
$leads = ZohoCrm::Leads()
    ->orderBy('Created_Time', 'desc')
    ->get();

// Order by multiple fields
$leads = ZohoCrm::Leads()
    ->orderBy('Lead_Status', 'asc')
    ->orderBy('Created_Time', 'desc')
    ->get();
```

### Common Ordering Examples

```php
// Most recent records first
$recentLeads = ZohoCrm::Leads()
    ->orderBy('Created_Time', 'desc')
    ->limit(20)
    ->get();

// Alphabetical by name
$sortedContacts = ZohoCrm::Contacts()
    ->orderBy('Last_Name', 'asc')
    ->orderBy('First_Name', 'asc')
    ->get();

// Highest value deals first
$topDeals = ZohoCrm::Deals()
    ->orderBy('Amount', 'desc')
    ->limit(10)
    ->get();

// Oldest tasks first (by due date)
$urgentTasks = ZohoCrm::Tasks()
    ->where('Status', '!=', 'Completed')
    ->orderBy('Due_Date', 'asc')
    ->get();
```

## Limiting and Pagination

### Basic Limiting

```php
// Get first 10 records
$leads = ZohoCrm::Leads()
    ->limit(10)
    ->get();

// Get top 5 deals by amount
$topDeals = ZohoCrm::Deals()
    ->orderBy('Amount', 'desc')
    ->limit(5)
    ->get();
```

### Pagination

```php
// Get paginated results
$result = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->paginate(25); // 25 records per page

// Pagination result structure
[
    'data' => Collection,        // The actual records
    'per_page' => 25,           // Records per page
    'current_page' => 1,        // Current page number
    'total' => 150,             // Total records (if available)
    'has_more' => true          // Whether more pages exist
]

// Access the data
$records = $result['data'];
foreach ($records as $record) {
    echo $record['First_Name'] . ' ' . $record['Last_Name'];
}

// Check if more pages exist
if ($result['has_more']) {
    echo "More records available";
}
```

### Pagination with Filters

```php
// Paginated filtered results
$result = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email', 'Lead_Status'])
    ->where('Lead_Status', '=', 'Qualified')
    ->orderBy('Created_Time', 'desc')
    ->paginate(20);
```

## Execution Methods

### get() - Execute Query

```php
// Execute query and return Collection
$results = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->where('Lead_Status', '=', 'Qualified')
    ->get();

// Returns: Illuminate\Support\Collection
foreach ($results as $record) {
    echo $record['First_Name'];
}
```

### all() - Get All Records

```php
// Get all records (with default fields)
$allLeads = ZohoCrm::Leads()->all();

// Equivalent to:
$allLeads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email', 'Company', 'Created_Time'])
    ->get();
```

### first() - Get First Record

```php
// Get first record as array
$firstLead = ZohoCrm::Leads()
    ->orderBy('Created_Time', 'desc')
    ->first();

// Returns: array or null
if ($firstLead) {
    echo $firstLead['First_Name'];
}
```

### find() - Get Specific Record

```php
// Find record by ID (returns ZohoCrmRecord object)
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Returns: ZohoCrmRecord or null
if ($lead) {
    echo $lead->First_Name;
    echo $lead->getId();
}

// Find with specific fields
$lead = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->find('4226666000002658001');
```

### paginate() - Get Paginated Results

```php
// Get paginated results
$result = ZohoCrm::Leads()->paginate(15);

// Returns: array with pagination info
```

## Advanced Query Examples

### Complex Lead Queries

```php
// High-value qualified leads from this year
$premiumLeads = ZohoCrm::Leads()
    ->select([
        'First_Name', 'Last_Name', 'Email', 'Company', 
        'Annual_Revenue', 'Lead_Status', 'Created_Time'
    ])
    ->where('Lead_Status', '=', 'Qualified')
    ->where('Annual_Revenue', '>=', 1000000)
    ->where('Created_Time', '>=', '2024-01-01')
    ->orderBy('Annual_Revenue', 'desc')
    ->orderBy('Created_Time', 'desc')
    ->limit(50)
    ->get();

// Technology leads needing follow-up
$techFollowUp = ZohoCrm::Leads()
    ->where('Industry', '=', 'Technology')
    ->where('Lead_Status', '=', 'Contacted')
    ->where('Last_Activity_Time', '<', date('Y-m-d', strtotime('-7 days')))
    ->orderBy('Last_Activity_Time', 'asc')
    ->get();
```

### Sales Pipeline Analysis

```php
// Active deals by stage
$pipelineAnalysis = [];
$stages = ['Qualification', 'Needs Analysis', 'Value Proposition', 'Proposal/Price Quote'];

foreach ($stages as $stage) {
    $deals = ZohoCrm::Deals()
        ->select(['Deal_Name', 'Amount', 'Probability', 'Closing_Date'])
        ->where('Stage', '=', $stage)
        ->where('Closing_Date', '>=', date('Y-m-d'))
        ->orderBy('Amount', 'desc')
        ->get();
        
    $pipelineAnalysis[$stage] = [
        'count' => $deals->count(),
        'total_amount' => $deals->sum('Amount'),
        'deals' => $deals
    ];
}

// Deals closing this month
$thisMonthDeals = ZohoCrm::Deals()
    ->where('Closing_Date', '>=', date('Y-m-01'))
    ->where('Closing_Date', '<=', date('Y-m-t'))
    ->where('Stage', '!=', 'Closed Lost')
    ->orderBy('Closing_Date', 'asc')
    ->orderBy('Amount', 'desc')
    ->get();
```

### Contact Management

```php
// Decision makers at large accounts
$decisionMakers = ZohoCrm::Contacts()
    ->select([
        'First_Name', 'Last_Name', 'Title', 'Email', 
        'Phone', 'Account_Name', 'Department'
    ])
    ->where('Title', 'contains', 'Director')
    ->where('Title', 'contains', 'VP')
    ->where('Title', 'contains', 'President')
    ->where('Title', 'contains', 'CEO')
    ->orderBy('Account_Name', 'asc')
    ->orderBy('Title', 'asc')
    ->get();

// Contacts without recent activity
$staleContacts = ZohoCrm::Contacts()
    ->where('Last_Activity_Time', '<', date('Y-m-d', strtotime('-90 days')))
    ->where('Email', 'is_not_null')
    ->orderBy('Last_Activity_Time', 'asc')
    ->limit(100)
    ->get();
```

### Task and Activity Management

```php
// Overdue tasks
$overdueTasks = ZohoCrm::Tasks()
    ->select(['Subject', 'Due_Date', 'Priority', 'Status', 'What_Id'])
    ->where('Due_Date', '<', date('Y-m-d'))
    ->where('Status', '!=', 'Completed')
    ->orderBy('Due_Date', 'asc')
    ->orderBy('Priority', 'desc')
    ->get();

// High priority tasks due this week
$urgentTasks = ZohoCrm::Tasks()
    ->where('Priority', '=', 'High')
    ->where('Due_Date', '>=', date('Y-m-d'))
    ->where('Due_Date', '<=', date('Y-m-d', strtotime('+7 days')))
    ->where('Status', '!=', 'Completed')
    ->orderBy('Due_Date', 'asc')
    ->get();

// Upcoming events
$upcomingEvents = ZohoCrm::Events()
    ->where('Start_DateTime', '>=', date('Y-m-d H:i:s'))
    ->where('Start_DateTime', '<=', date('Y-m-d H:i:s', strtotime('+30 days')))
    ->orderBy('Start_DateTime', 'asc')
    ->get();
```

## Performance Optimization

### Field Selection Best Practices

```php
// Good: Select only needed fields
$leads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->get();

// Avoid: Getting all fields when not needed
$leads = ZohoCrm::Leads()->all(); // Gets many fields
```

### Limiting Results

```php
// Good: Limit results for large datasets
$recentLeads = ZohoCrm::Leads()
    ->orderBy('Created_Time', 'desc')
    ->limit(100)
    ->get();

// Avoid: Getting all records without limit
$allLeads = ZohoCrm::Leads()->get(); // Could be thousands of records
```

### Efficient Filtering

```php
// Good: Filter at the API level
$qualifiedLeads = ZohoCrm::Leads()
    ->where('Lead_Status', '=', 'Qualified')
    ->get();

// Avoid: Getting all records and filtering in PHP
$allLeads = ZohoCrm::Leads()->all();
$qualifiedLeads = $allLeads->where('Lead_Status', 'Qualified'); // Inefficient
```

## Query Builder Chaining

### Method Chaining Order

The order of method calls doesn't matter for most operations:

```php
// These are equivalent:
$leads1 = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name'])
    ->where('Lead_Status', '=', 'Qualified')
    ->orderBy('Created_Time', 'desc')
    ->limit(10)
    ->get();

$leads2 = ZohoCrm::Leads()
    ->where('Lead_Status', '=', 'Qualified')
    ->limit(10)
    ->select(['First_Name', 'Last_Name'])
    ->orderBy('Created_Time', 'desc')
    ->get();
```

### Reusing Query Objects

```php
// Build base query
$baseQuery = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email', 'Lead_Status'])
    ->where('Industry', '=', 'Technology');

// Use base query for different purposes
$qualifiedLeads = clone $baseQuery;
$qualifiedLeads->where('Lead_Status', '=', 'Qualified')->get();

$contactedLeads = clone $baseQuery;
$contactedLeads->where('Lead_Status', '=', 'Contacted')->get();
```

## Error Handling

### Query Execution Errors

```php
try {
    $leads = ZohoCrm::Leads()
        ->where('Invalid_Field', '=', 'value')
        ->get();
} catch (\Exception $e) {
    echo "Query failed: " . $e->getMessage();
}
```

### Empty Results

```php
$leads = ZohoCrm::Leads()
    ->where('Lead_Status', '=', 'Qualified')
    ->get();

if ($leads->isEmpty()) {
    echo "No qualified leads found";
} else {
    echo "Found " . $leads->count() . " qualified leads";
}
```

### Null Record Handling

```php
$lead = ZohoCrm::Leads()->find('invalid-id');

if ($lead === null) {
    echo "Lead not found";
} else {
    echo "Found lead: " . $lead->First_Name;
}
```

## Integration with Laravel Collections

### Collection Methods

```php
$leads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email', 'Annual_Revenue'])
    ->get();

// Use Laravel Collection methods
$totalRevenue = $leads->sum('Annual_Revenue');
$emails = $leads->pluck('Email');
$groupedByRevenue = $leads->groupBy(function ($lead) {
    return $lead['Annual_Revenue'] > 1000000 ? 'High' : 'Low';
});

// Filter in PHP (after API call)
$highValueLeads = $leads->filter(function ($lead) {
    return $lead['Annual_Revenue'] > 5000000;
});

// Transform data
$leadNames = $leads->map(function ($lead) {
    return $lead['First_Name'] . ' ' . $lead['Last_Name'];
});
```

### Combining API and Collection Filtering

```php
// Filter at API level first (more efficient)
$techLeads = ZohoCrm::Leads()
    ->where('Industry', '=', 'Technology')
    ->where('Lead_Status', '=', 'Qualified')
    ->get();

// Then use Collection methods for complex logic
$priorityLeads = $techLeads->filter(function ($lead) {
    return $lead['Annual_Revenue'] > 1000000 || 
           str_contains($lead['Company'], 'Enterprise');
});
```

## Next Steps

- **Record Objects**: Learn about working with individual records → [Record Objects](05-record-objects.md)
- **Testing**: Test your queries with fake data → [Testing Guide](06-testing.md)
- **Advanced Features**: Explore caching and performance → [Advanced Features](07-advanced-features.md)
