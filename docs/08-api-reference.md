# API Reference

This is a comprehensive reference for all methods and classes available in the Laravel Zoho CRM package.

## ZohoCrm Facade

### Authentication & Setup Methods

#### `fake(array $responses = []): void`
Enable fake mode for testing.

```php
ZohoCrm::fake();

// With custom responses
ZohoCrm::fake([
    'create' => [
        'Leads' => ['success' => true, 'id' => 'custom-id']
    ]
]);
```

#### `stopFaking(): void`
Disable fake mode.

```php
ZohoCrm::stopFaking();
```

#### `isFaking(): bool`
Check if fake mode is enabled.

```php
if (ZohoCrm::isFaking()) {
    echo "Faking is enabled";
}
```

#### `getConfig(): array`
Get current configuration.

```php
$config = ZohoCrm::getConfig();
```

#### `setConfig(array $config): void`
Update configuration at runtime.

```php
ZohoCrm::setConfig([
    'cache' => ['enabled' => false]
]);
```

### CRUD Methods

#### `Lead(array $data): array`
Create a new lead.

```php
$result = ZohoCrm::Lead([
    'Last_Name' => 'Smith',
    'Email' => 'john@example.com'
]);
```

#### `Contact(array $data): array`
Create a new contact.

```php
$result = ZohoCrm::Contact([
    'Last_Name' => 'Johnson',
    'Email' => 'sarah@example.com'
]);
```

#### `Account(array $data): array`
Create a new account.

```php
$result = ZohoCrm::Account([
    'Account_Name' => 'Acme Corp'
]);
```

#### `Deal(array $data): array`
Create a new deal.

```php
$result = ZohoCrm::Deal([
    'Deal_Name' => 'Q1 Deal',
    'Amount' => 50000
]);
```

#### `Task(array $data): array`
Create a new task.

```php
$result = ZohoCrm::Task([
    'Subject' => 'Follow up call'
]);
```

#### `Event(array $data): array`
Create a new event.

```php
$result = ZohoCrm::Event([
    'Event_Title' => 'Meeting'
]);
```

#### `Call(array $data): array`
Create a new call.

```php
$result = ZohoCrm::Call([
    'Subject' => 'Sales call'
]);
```

#### `Custom(string $module, array $data): array`
Create a record in a custom module.

```php
$result = ZohoCrm::Custom('Projects', [
    'Name' => 'New Project'
]);
```

#### `updateRecord(string $module, string $recordId, array $data): array`
Update an existing record.

```php
$result = ZohoCrm::updateRecord('Leads', $id, [
    'Lead_Status' => 'Qualified'
]);
```

#### `deleteRecord(string $module, string $recordId): array`
Delete a record.

```php
$result = ZohoCrm::deleteRecord('Leads', $id);
```

### Query Builder Methods

#### `Leads(): ZohoCrmQueryBuilder`
Start a query for leads.

```php
$leads = ZohoCrm::Leads()->all();
```

#### `Contacts(): ZohoCrmQueryBuilder`
Start a query for contacts.

```php
$contacts = ZohoCrm::Contacts()->all();
```

#### `Accounts(): ZohoCrmQueryBuilder`
Start a query for accounts.

```php
$accounts = ZohoCrm::Accounts()->all();
```

#### `Deals(): ZohoCrmQueryBuilder`
Start a query for deals.

```php
$deals = ZohoCrm::Deals()->all();
```

#### `Tasks(): ZohoCrmQueryBuilder`
Start a query for tasks.

```php
$tasks = ZohoCrm::Tasks()->all();
```

#### `Events(): ZohoCrmQueryBuilder`
Start a query for events.

```php
$events = ZohoCrm::Events()->all();
```

#### `Calls(): ZohoCrmQueryBuilder`
Start a query for calls.

```php
$calls = ZohoCrm::Calls()->all();
```

#### `Module(string $moduleName): ZohoCrmQueryBuilder`
Start a query for a custom module.

```php
$records = ZohoCrm::Module('Projects')->all();
```

### Testing Methods

#### `generateFakeRecords(string $module, int $count = 10): array`
Generate fake records for testing.

```php
ZohoCrm::generateFakeRecords('Leads', 5);
```

#### `assertRecordCreated(string $module, array $data = []): bool`
Assert that a record was created.

```php
$created = ZohoCrm::assertRecordCreated('Leads', [
    'Email' => 'test@example.com'
]);
```

#### `getStoredRecords(string $module): array`
Get stored fake records.

```php
$records = ZohoCrm::getStoredRecords('Leads');
```

#### `clearStoredRecords(): void`
Clear all stored fake records.

```php
ZohoCrm::clearStoredRecords();
```

### Cache Methods

#### `cached(string $key, callable $callback, ?int $ttl = null): mixed`
Cache an API call.

```php
$leads = ZohoCrm::cached('all_leads', function () {
    return ZohoCrm::Leads()->all();
}, 3600);
```

#### `clearCache(?string $key = null): void`
Clear cache.

```php
ZohoCrm::clearCache('all_leads'); // Clear specific
ZohoCrm::clearCache();           // Clear all
```

### SDK Access Methods

#### `records(?string $moduleApiName = null): RecordOperations`
Get SDK record operations.

```php
$recordOps = ZohoCrm::records('Leads');
```

#### `modules(): ModulesOperations`
Get SDK module operations.

```php
$moduleOps = ZohoCrm::modules();
```

#### `users(): UsersOperations`
Get SDK user operations.

```php
$userOps = ZohoCrm::users();
```

#### `org(): OrgOperations`
Get SDK organization operations.

```php
$orgOps = ZohoCrm::org();
```

## ZohoCrmQueryBuilder Class

### Field Selection

#### `select(array $fields): self`
Select specific fields.

```php
$leads = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->get();
```

### Filtering

#### `where(string $field, string $operator, mixed $value): self`
Add a where condition.

```php
$leads = ZohoCrm::Leads()
    ->where('Lead_Status', '=', 'Qualified')
    ->get();
```

**Supported operators:**
- `=`, `equals` - Equal
- `!=`, `not_equals` - Not equal
- `>` - Greater than
- `<` - Less than
- `>=` - Greater than or equal
- `<=` - Less than or equal
- `contains` - Contains substring
- `starts_with` - Starts with
- `ends_with` - Ends with
- `is_null` - Field is null
- `is_not_null` - Field is not null

### Sorting

#### `orderBy(string $field, string $direction = 'asc'): self`
Order results.

```php
$leads = ZohoCrm::Leads()
    ->orderBy('Created_Time', 'desc')
    ->get();
```

### Limiting

#### `limit(int $limit): self`
Limit number of results.

```php
$leads = ZohoCrm::Leads()
    ->limit(10)
    ->get();
```

### Execution Methods

#### `get(): Collection`
Execute query and return Collection.

```php
$leads = ZohoCrm::Leads()
    ->where('Lead_Status', '=', 'Qualified')
    ->get();
```

#### `all(): Collection`
Get all records with default fields.

```php
$leads = ZohoCrm::Leads()->all();
```

#### `first(): ?array`
Get first record as array.

```php
$lead = ZohoCrm::Leads()
    ->orderBy('Created_Time', 'desc')
    ->first();
```

#### `find(string $id): ?ZohoCrmRecord`
Find record by ID, returns ZohoCrmRecord object.

```php
$lead = ZohoCrm::Leads()->find('4226666000002658001');
```

#### `paginate(int $perPage = 10, int $page = 1): array`
Get paginated results.

```php
$result = ZohoCrm::Leads()->paginate(25);
// Returns: ['data' => Collection, 'per_page' => 25, 'current_page' => 1, ...]
```

## ZohoCrmRecord Class

### Properties

#### `getId(): string`
Get record ID.

```php
$id = $record->getId();
```

#### `getModule(): string`
Get module name.

```php
$module = $record->getModule();
```

#### `exists(): bool`
Check if record exists in CRM.

```php
if ($record->exists()) {
    echo "Record exists";
}
```

### Data Access

#### Property Access
Access fields as properties.

```php
echo $record->First_Name;
echo $record->Email;
```

#### Array Access
Access fields as array elements.

```php
echo $record['First_Name'];
echo $record['Email'];
```

#### `toArray(): array`
Convert to array.

```php
$data = $record->toArray();
```

#### `toJson(int $options = 0): string`
Convert to JSON.

```php
$json = $record->toJson();
$prettyJson = $record->toJson(JSON_PRETTY_PRINT);
```

### Operations

#### `update(array $data): bool`
Update the record.

```php
$success = $record->update([
    'Lead_Status' => 'Qualified',
    'Rating' => 'Hot'
]);
```

#### `delete(): bool`
Delete the record.

```php
$success = $record->delete();
```

#### `refresh(): ?self`
Refresh record data from CRM.

```php
$refreshed = $record->refresh();
```

## Response Formats

### Create Response
```php
[
    'success' => true,           // boolean
    'id' => '4226666000002658001', // string
    'message' => 'Record created successfully', // string
    'data' => [...],            // array: original data
]

// On failure:
[
    'success' => false,
    'message' => 'Error message',
    'errors' => [...],          // array: error details
]
```

### Update Response
```php
[
    'success' => true,
    'id' => '4226666000002658001',
    'message' => 'Record updated successfully',
    'data' => [...],            // array: updated data
]
```

### Delete Response
```php
[
    'success' => true,
    'id' => '4226666000002658001',
    'message' => 'Record deleted successfully',
]
```

### Paginated Response
```php
[
    'data' => Collection,        // Illuminate\Support\Collection
    'per_page' => 25,           // int
    'current_page' => 1,        // int
    'total' => 150,             // int (if available)
    'has_more' => true          // bool
]
```

## Configuration Options

### OAuth Configuration
```php
'oauth' => [
    'client_id' => env('ZOHO_CRM_CLIENT_ID'),
    'client_secret' => env('ZOHO_CRM_CLIENT_SECRET'),
    'redirect_uri' => env('ZOHO_CRM_REDIRECT_URI'),
    'scope' => env('ZOHO_CRM_SCOPE', 'ZohoCRM.modules.ALL'),
],
```

### Environment Configuration
```php
'environment' => env('ZOHO_CRM_ENVIRONMENT', 'production'),
'domain' => env('ZOHO_CRM_DOMAIN', 'com'),
```

### Token Storage Configuration
```php
'token_storage' => [
    'type' => env('ZOHO_CRM_TOKEN_STORAGE', 'file'),
    'path' => storage_path('app/zoho-crm-tokens'),
    'table' => 'zoho_crm_tokens',
],
```

### Cache Configuration
```php
'cache' => [
    'enabled' => env('ZOHO_CRM_CACHE_ENABLED', true),
    'ttl' => env('ZOHO_CRM_CACHE_TTL', 3600),
    'prefix' => env('ZOHO_CRM_CACHE_PREFIX', 'zoho_crm_'),
],
```

### Logging Configuration
```php
'logging' => [
    'enabled' => env('ZOHO_CRM_LOGGING_ENABLED', false),
    'level' => env('ZOHO_CRM_LOG_LEVEL', 'info'),
    'channel' => env('ZOHO_CRM_LOG_CHANNEL', 'single'),
],
```

### Rate Limiting Configuration
```php
'rate_limiting' => [
    'enabled' => env('ZOHO_CRM_RATE_LIMITING_ENABLED', true),
    'requests_per_minute' => env('ZOHO_CRM_REQUESTS_PER_MINUTE', 100),
],
```

## Artisan Commands

### `zoho-crm:token`
Manage OAuth tokens.

```bash
# Generate authorization URL
php artisan zoho-crm:token generate-url

# Generate tokens from authorization code
php artisan zoho-crm:token generate --code=YOUR_CODE

# Refresh expired tokens
php artisan zoho-crm:token refresh

# Show token information
php artisan zoho-crm:token info

# Revoke tokens
php artisan zoho-crm:token revoke
```

## Exception Classes

### `ZohoCrmException`
Base exception for Zoho CRM related errors.

```php
try {
    $result = ZohoCrm::Lead($data);
} catch (ZohoCrmException $e) {
    echo "Zoho CRM Error: " . $e->getMessage();
}
```

## Constants and Enums

### Environments
- `production` - Live Zoho CRM
- `sandbox` - Sandbox environment
- `developer` - Developer environment

### Domains
- `com` - United States
- `eu` - Europe
- `in` - India
- `com.cn` - China
- `com.au` - Australia
- `jp` - Japan
- `ca` - Canada

### Standard Modules
- `Leads`
- `Contacts`
- `Accounts`
- `Deals`
- `Tasks`
- `Events`
- `Calls`
- `Solutions`
- `Products`
- `Vendors`
- `Quotes`
- `Sales_Orders`
- `Purchase_Orders`
- `Invoices`
- `Campaigns`
- `Cases`
- `Price_Books`

## Migration Guide

### From Version 1.x to 2.x
If upgrading from an older version, see the [Migration Guide](migration.md) for breaking changes and upgrade instructions.

---

For more detailed examples and usage patterns, see the main [Documentation Index](index.md).
