# Advanced Features

This guide covers advanced features of the Laravel Zoho CRM package including caching, performance optimization, error handling, and direct SDK access.

## Caching

### Automatic Caching

The package includes built-in caching for API responses to improve performance and reduce API calls.

#### Configuration

```php
// config/zoho-crm.php
'cache' => [
    'enabled' => env('ZOHO_CRM_CACHE_ENABLED', true),
    'ttl' => env('ZOHO_CRM_CACHE_TTL', 3600), // seconds
    'prefix' => env('ZOHO_CRM_CACHE_PREFIX', 'zoho_crm_'),
],
```

#### Environment Variables

```env
ZOHO_CRM_CACHE_ENABLED=true
ZOHO_CRM_CACHE_TTL=3600
ZOHO_CRM_CACHE_PREFIX=zoho_crm_
```

### Manual Caching

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Cache API call for 1 hour
$leads = ZohoCrm::cached('leads_all', function () {
    return ZohoCrm::Leads()->all();
}, 3600);

// Cache with custom key
$qualifiedLeads = ZohoCrm::cached('qualified_leads', function () {
    return ZohoCrm::Leads()
        ->where('Lead_Status', '=', 'Qualified')
        ->get();
});

// Cache organization info
$orgInfo = ZohoCrm::cached('org_info', function () {
    return ZohoCrm::org()->getOrganizations();
}, 7200); // 2 hours
```

### Cache Management

```php
// Clear specific cache
ZohoCrm::clearCache('leads_all');

// Clear all Zoho CRM cache
ZohoCrm::clearCache();

// Check if caching is enabled
$config = ZohoCrm::getConfig();
if ($config['cache']['enabled']) {
    echo "Caching is enabled";
}
```

### Cache Strategies

#### Time-based Caching

```php
class LeadService
{
    public function getRecentLeads()
    {
        return ZohoCrm::cached('recent_leads', function () {
            return ZohoCrm::Leads()
                ->orderBy('Created_Time', 'desc')
                ->limit(50)
                ->get();
        }, 300); // 5 minutes
    }
    
    public function getLeadStats()
    {
        return ZohoCrm::cached('lead_stats', function () {
            $leads = ZohoCrm::Leads()->all();
            
            return [
                'total' => $leads->count(),
                'qualified' => $leads->where('Lead_Status', 'Qualified')->count(),
                'contacted' => $leads->where('Lead_Status', 'Contacted')->count(),
            ];
        }, 1800); // 30 minutes
    }
}
```

#### Event-based Cache Invalidation

```php
class LeadManager
{
    public function createLead(array $data)
    {
        $result = ZohoCrm::Lead($data);
        
        if ($result['success']) {
            // Clear relevant caches
            ZohoCrm::clearCache('recent_leads');
            ZohoCrm::clearCache('lead_stats');
            ZohoCrm::clearCache('leads_all');
        }
        
        return $result;
    }
    
    public function updateLead($leadId, array $data)
    {
        $result = ZohoCrm::updateRecord('Leads', $leadId, $data);
        
        if ($result['success']) {
            // Clear caches that might be affected
            ZohoCrm::clearCache('recent_leads');
            ZohoCrm::clearCache('lead_stats');
            ZohoCrm::clearCache("lead_{$leadId}");
        }
        
        return $result;
    }
}
```

## Rate Limiting

### Configuration

```php
// config/zoho-crm.php
'rate_limiting' => [
    'enabled' => env('ZOHO_CRM_RATE_LIMITING_ENABLED', true),
    'requests_per_minute' => env('ZOHO_CRM_REQUESTS_PER_MINUTE', 100),
],
```

### Handling Rate Limits

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

class BulkLeadProcessor
{
    public function processLeads(array $leadData)
    {
        $results = [];
        $requestCount = 0;
        $startTime = time();
        
        foreach ($leadData as $data) {
            // Check rate limit
            if ($requestCount >= 90) { // Leave some buffer
                $elapsed = time() - $startTime;
                if ($elapsed < 60) {
                    sleep(60 - $elapsed); // Wait until next minute
                }
                $requestCount = 0;
                $startTime = time();
            }
            
            $result = ZohoCrm::Lead($data);
            $results[] = $result;
            $requestCount++;
        }
        
        return $results;
    }
}
```

## Error Handling

### Exception Types

```php
use Asciisd\LaravelZohoCrm\ZohoCrmException;

try {
    $leads = ZohoCrm::Leads()->all();
} catch (ZohoCrmException $e) {
    // Zoho CRM specific errors
    echo "Zoho CRM Error: " . $e->getMessage();
} catch (\Exception $e) {
    // General errors
    echo "General Error: " . $e->getMessage();
}
```

### Retry Logic

```php
class ResilientZohoCrmService
{
    public function createLeadWithRetry(array $data, int $maxRetries = 3)
    {
        $attempt = 0;
        
        while ($attempt < $maxRetries) {
            try {
                $result = ZohoCrm::Lead($data);
                
                if ($result['success']) {
                    return $result;
                }
                
                // If not successful but no exception, don't retry
                return $result;
                
            } catch (\Exception $e) {
                $attempt++;
                
                if ($attempt >= $maxRetries) {
                    throw $e;
                }
                
                // Exponential backoff
                sleep(pow(2, $attempt));
            }
        }
    }
    
    public function getLeadsWithFallback()
    {
        try {
            return ZohoCrm::Leads()->all();
        } catch (\Exception $e) {
            // Log error
            \Log::error('Failed to fetch leads from Zoho CRM', [
                'error' => $e->getMessage()
            ]);
            
            // Return cached data or empty collection
            return ZohoCrm::cached('leads_fallback', function () {
                return collect([]);
            });
        }
    }
}
```

### Error Response Handling

```php
class ZohoCrmErrorHandler
{
    public function handleCreateResponse(array $response)
    {
        if (!$response['success']) {
            switch ($response['message']) {
                case 'DUPLICATE_DATA':
                    throw new \InvalidArgumentException('Record already exists');
                    
                case 'MANDATORY_NOT_FOUND':
                    throw new \InvalidArgumentException('Required fields missing');
                    
                case 'INVALID_DATA':
                    throw new \InvalidArgumentException('Invalid data format');
                    
                case 'AUTHENTICATION_FAILURE':
                    throw new \UnauthorizedHttpException('Invalid authentication');
                    
                default:
                    throw new \RuntimeException($response['message']);
            }
        }
        
        return $response;
    }
}
```

## Logging

### Configuration

```php
// config/zoho-crm.php
'logging' => [
    'enabled' => env('ZOHO_CRM_LOGGING_ENABLED', false),
    'level' => env('ZOHO_CRM_LOG_LEVEL', 'info'),
    'channel' => env('ZOHO_CRM_LOG_CHANNEL', 'single'),
],
```

### Custom Logging

```php
use Illuminate\Support\Facades\Log;

class ZohoCrmLogger
{
    public function logApiCall(string $operation, array $data, array $response)
    {
        Log::channel('zoho-crm')->info('Zoho CRM API Call', [
            'operation' => $operation,
            'data' => $data,
            'response' => $response,
            'timestamp' => now()->toISOString()
        ]);
    }
    
    public function logError(string $operation, \Exception $e)
    {
        Log::channel('zoho-crm')->error('Zoho CRM Error', [
            'operation' => $operation,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'timestamp' => now()->toISOString()
        ]);
    }
}

// Usage
$logger = new ZohoCrmLogger();

try {
    $result = ZohoCrm::Lead($data);
    $logger->logApiCall('create_lead', $data, $result);
} catch (\Exception $e) {
    $logger->logError('create_lead', $e);
}
```

## Direct SDK Access

### Accessing Original SDK

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Get original SDK operations
$recordOperations = ZohoCrm::records('Leads');
$moduleOperations = ZohoCrm::modules();
$userOperations = ZohoCrm::users();
$orgOperations = ZohoCrm::org();
```

### Advanced Record Operations

```php
use com\zoho\crm\api\record\GetRecordsParam;
use com\zoho\crm\api\HeaderMap;
use com\zoho\crm\api\ParameterMap;

// Advanced record retrieval with original SDK
$paramInstance = new ParameterMap();
$headerInstance = new HeaderMap();

// Set parameters
$paramInstance->add(GetRecordsParam::fields(), "First_Name,Last_Name,Email");
$paramInstance->add(GetRecordsParam::page(), 1);
$paramInstance->add(GetRecordsParam::perPage(), 200);

// Make API call
$recordOperations = ZohoCrm::records('Leads');
$response = $recordOperations->getRecords($paramInstance, $headerInstance);

if ($response->isExpected()) {
    $responseWrapper = $response->getObject();
    $records = $responseWrapper->getData();
    
    foreach ($records as $record) {
        echo $record->getKeyValue('First_Name');
    }
}
```

### Module Information

```php
// Get module details
$moduleOperations = ZohoCrm::modules();
$response = $moduleOperations->getModules();

if ($response->isExpected()) {
    $responseWrapper = $response->getObject();
    $modules = $responseWrapper->getModules();
    
    foreach ($modules as $module) {
        echo "Module: " . $module->getAPIName();
        echo "Plural Label: " . $module->getPluralLabel();
        echo "Creatable: " . ($module->getCreatable() ? 'Yes' : 'No');
    }
}
```

### Field Information

```php
use com\zoho\crm\api\fields\FieldsOperations;

// Get field information for a module
$fieldsOperations = ZohoCrm::fields();
$response = $fieldsOperations->getFields('Leads');

if ($response->isExpected()) {
    $responseWrapper = $response->getObject();
    $fields = $responseWrapper->getFields();
    
    foreach ($fields as $field) {
        echo "Field: " . $field->getAPIName();
        echo "Type: " . $field->getDataType();
        echo "Required: " . ($field->getSystemMandatory() ? 'Yes' : 'No');
    }
}
```

## Performance Optimization

### Batch Operations

```php
class BatchLeadProcessor
{
    public function createLeadsBatch(array $leadsData)
    {
        // Process in batches of 100 (Zoho's limit)
        $batches = array_chunk($leadsData, 100);
        $results = [];
        
        foreach ($batches as $batch) {
            $batchResults = $this->processBatch($batch);
            $results = array_merge($results, $batchResults);
            
            // Small delay between batches to respect rate limits
            usleep(100000); // 0.1 seconds
        }
        
        return $results;
    }
    
    private function processBatch(array $batch)
    {
        $results = [];
        
        foreach ($batch as $leadData) {
            try {
                $result = ZohoCrm::Lead($leadData);
                $results[] = $result;
            } catch (\Exception $e) {
                $results[] = [
                    'success' => false,
                    'error' => $e->getMessage(),
                    'data' => $leadData
                ];
            }
        }
        
        return $results;
    }
}
```

### Efficient Querying

```php
class OptimizedLeadService
{
    public function getLeadsEfficiently()
    {
        // Select only needed fields
        return ZohoCrm::Leads()
            ->select(['First_Name', 'Last_Name', 'Email', 'Lead_Status'])
            ->limit(100) // Limit results
            ->get();
    }
    
    public function getLeadsPaginated($page = 1, $perPage = 50)
    {
        // Use pagination for large datasets
        return ZohoCrm::Leads()
            ->select(['First_Name', 'Last_Name', 'Email'])
            ->paginate($perPage);
    }
    
    public function getFilteredLeads($status)
    {
        // Filter at API level, not in PHP
        return ZohoCrm::Leads()
            ->where('Lead_Status', '=', $status)
            ->select(['First_Name', 'Last_Name', 'Email'])
            ->get();
    }
}
```

### Memory Management

```php
class MemoryEfficientProcessor
{
    public function processLargeDataset()
    {
        $page = 1;
        $perPage = 100;
        
        do {
            // Get paginated results
            $result = ZohoCrm::Leads()
                ->select(['id', 'Email', 'Lead_Status'])
                ->paginate($perPage);
                
            $leads = $result['data'];
            
            // Process current batch
            foreach ($leads as $lead) {
                $this->processLead($lead);
            }
            
            // Clear memory
            unset($leads);
            
            $page++;
            
        } while ($result['has_more']);
    }
    
    private function processLead(array $lead)
    {
        // Process individual lead
        // Keep processing lightweight to manage memory
    }
}
```

## Configuration Management

### Dynamic Configuration

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Get current configuration
$config = ZohoCrm::getConfig();

// Update configuration at runtime
ZohoCrm::setConfig([
    'cache' => [
        'enabled' => false // Disable caching temporarily
    ]
]);

// Configuration for different environments
if (app()->environment('production')) {
    ZohoCrm::setConfig([
        'cache' => ['ttl' => 7200], // Longer cache in production
        'logging' => ['enabled' => false] // Disable verbose logging
    ]);
} else {
    ZohoCrm::setConfig([
        'cache' => ['ttl' => 300], // Shorter cache in development
        'logging' => ['enabled' => true] // Enable logging for debugging
    ]);
}
```

### Environment-Specific Settings

```php
// config/zoho-crm.php
return [
    'environment' => env('ZOHO_CRM_ENVIRONMENT', 'production'),
    
    'cache' => [
        'enabled' => env('APP_ENV') === 'production',
        'ttl' => env('APP_ENV') === 'production' ? 3600 : 300,
    ],
    
    'logging' => [
        'enabled' => env('APP_ENV') !== 'production',
        'level' => env('APP_ENV') === 'production' ? 'error' : 'debug',
    ],
    
    'rate_limiting' => [
        'enabled' => true,
        'requests_per_minute' => env('APP_ENV') === 'production' ? 100 : 50,
    ],
];
```

## Custom Extensions

### Creating Custom Modules

```php
class CustomModuleManager
{
    public function createCustomRecord(string $moduleName, array $data)
    {
        return ZohoCrm::Custom($moduleName, $data);
    }
    
    public function getCustomRecords(string $moduleName)
    {
        return ZohoCrm::Module($moduleName)->all();
    }
    
    public function updateCustomRecord(string $moduleName, string $recordId, array $data)
    {
        return ZohoCrm::updateRecord($moduleName, $recordId, $data);
    }
}

// Usage
$customManager = new CustomModuleManager();

// Work with custom module
$result = $customManager->createCustomRecord('Projects', [
    'Name' => 'New Project',
    'Status' => 'Active',
    'Budget' => 50000
]);

$projects = $customManager->getCustomRecords('Projects');
```

### Custom Field Handlers

```php
class CustomFieldHandler
{
    public function handlePicklistField($value, array $options)
    {
        if (!in_array($value, $options)) {
            throw new \InvalidArgumentException("Invalid picklist value: {$value}");
        }
        
        return $value;
    }
    
    public function handleDateField($value)
    {
        if ($value instanceof \DateTime) {
            return $value->format('Y-m-d');
        }
        
        return date('Y-m-d', strtotime($value));
    }
    
    public function handleCurrencyField($value, string $currency = 'USD')
    {
        return [
            'amount' => floatval($value),
            'currency' => $currency
        ];
    }
}
```

## Webhooks Integration

### Webhook Handler

```php
class ZohoCrmWebhookHandler
{
    public function handleWebhook(Request $request)
    {
        $payload = $request->json()->all();
        
        foreach ($payload as $record) {
            $this->processRecord($record);
        }
    }
    
    private function processRecord(array $record)
    {
        $module = $record['module'];
        $operation = $record['operation'];
        $recordData = $record['data'];
        
        switch ($operation) {
            case 'insert':
                $this->handleRecordCreated($module, $recordData);
                break;
                
            case 'update':
                $this->handleRecordUpdated($module, $recordData);
                break;
                
            case 'delete':
                $this->handleRecordDeleted($module, $recordData);
                break;
        }
    }
    
    private function handleRecordCreated(string $module, array $data)
    {
        // Sync to local database
        // Send notifications
        // Update cache
    }
}
```

## Monitoring and Analytics

### API Usage Tracking

```php
class ZohoCrmAnalytics
{
    public function trackApiCall(string $operation, string $module, bool $success)
    {
        // Store in database or analytics service
        DB::table('zoho_api_calls')->insert([
            'operation' => $operation,
            'module' => $module,
            'success' => $success,
            'timestamp' => now()
        ]);
    }
    
    public function getUsageStats()
    {
        return DB::table('zoho_api_calls')
            ->select('operation', 'module', DB::raw('COUNT(*) as count'))
            ->where('timestamp', '>=', now()->subDays(30))
            ->groupBy('operation', 'module')
            ->get();
    }
    
    public function getErrorRate()
    {
        $total = DB::table('zoho_api_calls')
            ->where('timestamp', '>=', now()->subDays(7))
            ->count();
            
        $errors = DB::table('zoho_api_calls')
            ->where('timestamp', '>=', now()->subDays(7))
            ->where('success', false)
            ->count();
            
        return $total > 0 ? ($errors / $total) * 100 : 0;
    }
}
```

## Security Considerations

### Token Security

```php
class SecureTokenManager
{
    public function rotateTokens()
    {
        try {
            // Refresh tokens
            Artisan::call('zoho-crm:token', ['action' => 'refresh']);
            
            // Log successful rotation
            Log::info('Zoho CRM tokens rotated successfully');
            
        } catch (\Exception $e) {
            // Alert on failure
            Log::error('Token rotation failed', ['error' => $e->getMessage()]);
            
            // Send notification to administrators
            $this->notifyAdministrators($e);
        }
    }
    
    public function validateTokens()
    {
        try {
            // Test API call
            ZohoCrm::org()->getOrganizations();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
```

### Data Encryption

```php
class EncryptedZohoCrmService
{
    public function storeEncryptedData(array $data)
    {
        $encrypted = encrypt(json_encode($data));
        
        // Store encrypted data
        Cache::put('zoho_data', $encrypted, 3600);
    }
    
    public function getDecryptedData()
    {
        $encrypted = Cache::get('zoho_data');
        
        if ($encrypted) {
            return json_decode(decrypt($encrypted), true);
        }
        
        return null;
    }
}
```

## Next Steps

- **API Reference**: Complete method reference → [API Reference](08-api-reference.md)
- **Examples**: Real-world usage examples → [Examples](09-examples.md)
- **Troubleshooting**: Common issues and solutions → [Troubleshooting](10-troubleshooting.md)
