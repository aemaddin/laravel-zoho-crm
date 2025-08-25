<?php

namespace Asciisd\LaravelZohoCrm;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use com\zoho\crm\api\Initializer;
use com\zoho\crm\api\dc\DataCenter;
use com\zoho\crm\api\dc\USDataCenter;
use com\zoho\crm\api\dc\EUDataCenter;
use com\zoho\crm\api\dc\INDataCenter;
use com\zoho\crm\api\dc\CNDataCenter;
use com\zoho\crm\api\dc\AUDataCenter;
use com\zoho\crm\api\dc\JPDataCenter;
use com\zoho\crm\api\dc\CADataCenter;
use com\zoho\api\authenticator\OAuthBuilder;
use com\zoho\api\authenticator\store\DBBuilder;
use com\zoho\api\authenticator\store\FileStore;
use com\zoho\api\logger\Logger;
use com\zoho\api\logger\Levels;
use com\zoho\crm\api\SDKConfigBuilder;
use com\zoho\crm\api\record\RecordOperations;
use com\zoho\crm\api\modules\ModulesOperations;
use com\zoho\crm\api\users\UsersOperations;
use com\zoho\crm\api\org\OrgOperations;
use com\zoho\crm\api\fields\FieldsOperations;
use com\zoho\crm\api\layouts\LayoutsOperations;
use com\zoho\crm\api\relatedrecords\RelatedRecordsOperations;
use com\zoho\crm\api\attachments\AttachmentsOperations;
use com\zoho\crm\api\notes\NotesOperations;
use com\zoho\crm\api\tags\TagsOperations;
use com\zoho\crm\api\customviews\CustomViewsOperations;

class ZohoCrmService
{
    protected array $config;
    protected bool $initialized = false;

    public function __construct(array $config = [])
    {
        $this->config = array_merge(config('zoho-crm', []), $config);
    }

    /**
     * Initialize the Zoho CRM SDK
     */
    public function initialize(): void
    {
        if ($this->initialized) {
            return;
        }

        // Check if SDK is already initialized globally
        try {
            $existingInitializer = Initializer::getInitializer();
            if ($existingInitializer !== null) {
                // Force re-initialization if environment is sandbox to ensure correct URL
                $configEnvironment = $this->config['environment'] ?? 'production';
                if ($configEnvironment !== 'sandbox') {
                    $this->initialized = true;
                    return;
                }
            }
        } catch (Exception $e) {
            // SDK not initialized yet, continue with initialization
        }

        try {
            $environment = $this->getEnvironment();
            $token = $this->createToken();
            $store = $this->createTokenStore();
            
            // Force sandbox environment if configured
            $configEnvironment = $this->config['environment'] ?? 'production';
            if ($configEnvironment === 'sandbox') {
                $environment = $this->createSandboxEnvironment($this->config['domain'] ?? 'com');
            }

            // Create resource path
            $resourcePath = storage_path('app/zoho-crm');
            if (!file_exists($resourcePath)) {
                mkdir($resourcePath, 0755, true);
            }

            // Create logger
            $logPath = storage_path('logs/zoho-crm.log');
            $logger = Logger::getInstance(Levels::INFO, $logPath);

            // Create SDK config
            $sdkConfig = (new SDKConfigBuilder())
                ->autoRefreshFields(true)
                ->pickListValidation(false)
                ->sslVerification(true)
                ->connectionTimeout(30)
                ->timeout(30)
                ->build();

            Initializer::initialize($environment, $token, $store, $sdkConfig, $resourcePath, $logger);
            
            $this->initialized = true;
            
            if ($this->config['logging']['enabled'] ?? false) {
                Log::channel($this->config['logging']['channel'] ?? 'single')
                    ->info('Zoho CRM SDK initialized successfully');
            }
        } catch (Exception $e) {
            if ($this->config['logging']['enabled'] ?? false) {
                Log::channel($this->config['logging']['channel'] ?? 'single')
                    ->error('Failed to initialize Zoho CRM SDK: ' . $e->getMessage());
            }
            throw new ZohoCrmException('Failed to initialize Zoho CRM SDK: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Get Records Operations instance
     */
    public function records(?string $moduleApiName = null): RecordOperations
    {
        $this->ensureInitialized();
        return new RecordOperations($moduleApiName);
    }

    /**
     * Get Modules Operations instance
     */
    public function modules(): ModulesOperations
    {
        $this->ensureInitialized();
        return new ModulesOperations();
    }

    /**
     * Get Users Operations instance
     */
    public function users(): UsersOperations
    {
        $this->ensureInitialized();
        return new UsersOperations();
    }

    /**
     * Get Organization Operations instance
     */
    public function org(): OrgOperations
    {
        $this->ensureInitialized();
        return new OrgOperations();
    }

    /**
     * Get Fields Operations instance
     */
    public function fields(): FieldsOperations
    {
        $this->ensureInitialized();
        return new FieldsOperations();
    }

    /**
     * Get Layouts Operations instance
     */
    public function layouts(): LayoutsOperations
    {
        $this->ensureInitialized();
        return new LayoutsOperations();
    }

    /**
     * Get Related Records Operations instance
     */
    public function relatedRecords(): RelatedRecordsOperations
    {
        $this->ensureInitialized();
        return new RelatedRecordsOperations();
    }

    /**
     * Get Attachments Operations instance
     */
    public function attachments(): AttachmentsOperations
    {
        $this->ensureInitialized();
        return new AttachmentsOperations();
    }

    /**
     * Get Notes Operations instance
     */
    public function notes(): NotesOperations
    {
        $this->ensureInitialized();
        return new NotesOperations();
    }

    /**
     * Get Tags Operations instance
     */
    public function tags(): TagsOperations
    {
        $this->ensureInitialized();
        return new TagsOperations();
    }

    /**
     * Get Custom Views Operations instance
     */
    public function customViews(): CustomViewsOperations
    {
        $this->ensureInitialized();
        return new CustomViewsOperations();
    }

    /**
     * Execute a cached API call
     */
    public function cached(string $key, callable $callback, ?int $ttl = null)
    {
        if (!($this->config['cache']['enabled'] ?? true)) {
            return $callback();
        }

        $cacheKey = ($this->config['cache']['prefix'] ?? 'zoho_crm_') . $key;
        $ttl = $ttl ?? ($this->config['cache']['ttl'] ?? 3600);

        return Cache::remember($cacheKey, $ttl, $callback);
    }

    /**
     * Clear cache for a specific key or all Zoho CRM cache
     */
    public function clearCache(?string $key = null): void
    {
        if ($key) {
            $cacheKey = ($this->config['cache']['prefix'] ?? 'zoho_crm_') . $key;
            Cache::forget($cacheKey);
        } else {
            // Clear all Zoho CRM cache (implementation depends on cache driver)
            $prefix = $this->config['cache']['prefix'] ?? 'zoho_crm_';
            Cache::flush(); // Note: This clears all cache, not just Zoho CRM
        }
    }

    /**
     * Get the current configuration
     */
    public function getConfig(): array
    {
        return $this->config;
    }

    /**
     * Update configuration
     */
    public function setConfig(array $config): void
    {
        $this->config = array_merge($this->config, $config);
        $this->initialized = false; // Force re-initialization
    }

    /**
     * Check if SDK is initialized
     */
    public function isInitialized(): bool
    {
        return $this->initialized;
    }

    /**
     * Ensure SDK is initialized
     */
    protected function ensureInitialized(): void
    {
        if (!$this->initialized) {
            $this->initialize();
        }
    }

    /**
     * Create environment instance based on configuration
     */
    public function getEnvironment()
    {
        $domain = $this->config['domain'] ?? 'com';
        $environment = $this->config['environment'] ?? 'production';

        // For sandbox environment, create custom DataCenter with sandbox URL
        if ($environment === 'sandbox') {
            // Create custom sandbox environment with explicit sandbox URL
            return $this->createSandboxEnvironment($domain);
        }

        // Map domain to DataCenter class for non-sandbox environments
        $dataCenter = match ($domain) {
            'com' => $environment === 'developer' ? USDataCenter::DEVELOPER() : USDataCenter::PRODUCTION(),
            'eu' => $environment === 'developer' ? EUDataCenter::DEVELOPER() : EUDataCenter::PRODUCTION(),
            'in' => $environment === 'developer' ? INDataCenter::DEVELOPER() : INDataCenter::PRODUCTION(),
            'com.cn' => $environment === 'developer' ? CNDataCenter::DEVELOPER() : CNDataCenter::PRODUCTION(),
            'com.au' => $environment === 'developer' ? AUDataCenter::DEVELOPER() : AUDataCenter::PRODUCTION(),
            'jp' => $environment === 'developer' ? JPDataCenter::DEVELOPER() : JPDataCenter::PRODUCTION(),
            'ca' => $environment === 'developer' ? CADataCenter::DEVELOPER() : CADataCenter::PRODUCTION(),
            default => $environment === 'developer' ? USDataCenter::DEVELOPER() : USDataCenter::PRODUCTION(),
        };

        return $dataCenter;
    }

    /**
     * Create custom sandbox environment with explicit sandbox URL
     */
    private function createSandboxEnvironment($domain)
    {
        // For sandbox, we need to use a different approach
        // Let's use the existing sandbox DataCenters but modify the approach
        return match ($domain) {
            'eu' => EUDataCenter::SANDBOX(),
            'in' => INDataCenter::SANDBOX(),
            'com.cn' => CNDataCenter::SANDBOX(),
            'com.au' => AUDataCenter::SANDBOX(),
            'jp' => JPDataCenter::SANDBOX(),
            'ca' => CADataCenter::SANDBOX(),
            default => EUDataCenter::SANDBOX(), // Try EU sandbox for US region
        };
    }

    /**
     * Create user instance
     */
    public function createUser()
    {
        return new \com\zoho\crm\api\UserSignature($this->config['oauth']['client_id']);
    }

    /**
     * Create OAuth token instance
     */
    protected function createToken()
    {
        $builder = (new OAuthBuilder())
            ->clientId($this->config['oauth']['client_id'])
            ->clientSecret($this->config['oauth']['client_secret'])
            ->redirectURL($this->config['oauth']['redirect_uri']);

        // Try to load existing tokens from storage
        $storageType = $this->config['token_storage']['type'] ?? 'file';
        
        if ($storageType === 'file') {
            $tokenPath = $this->config['token_storage']['path'] ?? storage_path('app/zoho-crm-tokens');
            if (file_exists($tokenPath)) {
                // Load tokens manually from file
                $tokenData = $this->loadTokensFromFile($tokenPath);
                if ($tokenData && !empty($tokenData['access_token'])) {
                    return $builder
                        ->accessToken($tokenData['access_token'])
                        ->refreshToken($tokenData['refresh_token'])
                        ->build();
                }
            }
        }

        return $builder->build();
    }

    /**
     * Load tokens from file storage
     */
    protected function loadTokensFromFile(string $filePath): ?array
    {
        try {
            $content = file_get_contents($filePath);
            $lines = explode("\n", $content);
            
            if (count($lines) < 2) {
                return null;
            }

            $headers = str_getcsv($lines[0]);
            
            // Find the most recent token (last non-empty line)
            $tokenData = null;
            for ($i = count($lines) - 1; $i >= 1; $i--) {
                $line = trim($lines[$i]);
                if (!empty($line)) {
                    $data = str_getcsv($line);
                    if (count($headers) === count($data)) {
                        $tokenData = array_combine($headers, $data);
                        break;
                    }
                }
            }
            
            if (!$tokenData) {
                return null;
            }
            
            // Check if token is expired
            $expiryTime = $tokenData['expiry_time'] ?? 0;
            if ($expiryTime && $expiryTime < (time() * 1000)) {
                // Token expired, return null to trigger refresh
                return null;
            }

            // Override API URL based on current environment setting
            $environment = $this->config['environment'] ?? 'production';
            $domain = $this->config['domain'] ?? 'com';
            
            if ($environment === 'sandbox') {
                // Force sandbox URL based on domain
                $sandboxUrl = match ($domain) {
                    'eu' => 'https://sandbox.zohoapis.eu',
                    'in' => 'https://sandbox.zohoapis.in',
                    'com.cn' => 'https://sandbox.zohoapis.com.cn',
                    'com.au' => 'https://sandbox.zohoapis.com.au',
                    'jp' => 'https://sandbox.zohoapis.jp',
                    'ca' => 'https://sandbox.zohoapis.ca',
                    default => 'https://sandbox.zohoapis.com', // US and default
                };
                $tokenData['api_domain'] = $sandboxUrl;
            }

            return $tokenData;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Create token store instance
     */
    public function createTokenStore()
    {
        $storageType = $this->config['token_storage']['type'] ?? 'file';

        if ($storageType === 'database') {
            return (new DBBuilder())
                ->host(config('database.connections.mysql.host'))
                ->databaseName(config('database.connections.mysql.database'))
                ->userName(config('database.connections.mysql.username'))
                ->password(config('database.connections.mysql.password'))
                ->portNumber(config('database.connections.mysql.port', 3306))
                ->tableName($this->config['token_storage']['table'] ?? 'zoho_crm_tokens')
                ->build();
        }

        // Default to file storage
        $tokenPath = $this->config['token_storage']['path'] ?? storage_path('app/zoho-crm-tokens');
        
        // Ensure directory exists
        if (!file_exists(dirname($tokenPath))) {
            mkdir(dirname($tokenPath), 0755, true);
        }

        return new FileStore($tokenPath);
    }

    /**
     * Enable faking for testing
     */
    public static function fake(array $responses = []): void
    {
        ZohoCrmFakeService::fake($responses);
    }

    /**
     * Stop faking
     */
    public static function stopFaking(): void
    {
        ZohoCrmFakeService::stopFaking();
    }

    /**
     * Check if faking is enabled
     */
    public static function isFaking(): bool
    {
        return ZohoCrmFakeService::isFaking();
    }

    /**
     * Generate fake records for testing
     */
    public static function generateFakeRecords(string $module, int $count = 10): array
    {
        return ZohoCrmFakeService::generateFakeRecords($module, $count);
    }

    /**
     * Assert that a record was created (for testing)
     */
    public static function assertRecordCreated(string $module, array $data = []): bool
    {
        return ZohoCrmFakeService::assertRecordCreated($module, $data);
    }

    /**
     * Get stored fake records (for testing)
     */
    public static function getStoredRecords(string $module): array
    {
        return ZohoCrmFakeService::getStoredRecords($module);
    }

    /**
     * Clear stored fake records (for testing)
     */
    public static function clearStoredRecords(): void
    {
        ZohoCrmFakeService::clearStoredRecords();
    }

    /**
     * Handle dynamic method calls for simplified API
     */
    public function __call($method, $parameters)
    {
        // Check if it's a create method (Lead, Account, Contact, etc.)
        $createMethods = ['Lead', 'Account', 'Contact', 'Deal', 'Task', 'Event', 'Call'];
        if (in_array($method, $createMethods)) {
            $moduleName = $method . 's'; // Convert Lead to Leads, Account to Accounts, etc.
            return ZohoCrmWrapper::createRecord($moduleName, $parameters[0] ?? []);
        }

        // Check if it's the Custom method
        if ($method === 'Custom') {
            return ZohoCrmWrapper::createRecord($parameters[0] ?? '', $parameters[1] ?? []);
        }

        // Check if it's a query method (Leads, Accounts, Contacts, etc.)
        $queryMethods = ['Leads', 'Accounts', 'Contacts', 'Deals', 'Tasks', 'Events', 'Calls'];
        if (in_array($method, $queryMethods)) {
            return new ZohoCrmQueryBuilder($method);
        }

        // Check if it's the Module method
        if ($method === 'Module') {
            return new ZohoCrmQueryBuilder($parameters[0] ?? '');
        }

        // Check if it's updateRecord, deleteRecord, or createRecord
        if ($method === 'createRecord') {
            return ZohoCrmWrapper::createRecord($parameters[0] ?? '', $parameters[1] ?? []);
        }

        if ($method === 'updateRecord') {
            return ZohoCrmWrapper::updateRecord($parameters[0] ?? '', $parameters[1] ?? '', $parameters[2] ?? []);
        }

        if ($method === 'deleteRecord') {
            return ZohoCrmWrapper::deleteRecord($parameters[0] ?? '', $parameters[1] ?? '');
        }

        throw new \BadMethodCallException("Method {$method} does not exist.");
    }

    /**
     * Handle static method calls for simplified API
     */
    public static function __callStatic($method, $parameters)
    {
        // Handle fake method
        if ($method === 'fake') {
            return static::fake($parameters[0] ?? []);
        }

        // Handle other static methods
        if (in_array($method, ['stopFaking', 'isFaking', 'generateFakeRecords', 'assertRecordCreated', 'getStoredRecords', 'clearStoredRecords'])) {
            return static::$method(...$parameters);
        }

        $instance = app(static::class);
        return $instance->__call($method, $parameters);
    }
}
