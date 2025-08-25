<?php

namespace Asciisd\LaravelZohoCrm;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use com\zoho\crm\api\Initializer;
use com\zoho\crm\api\dc\DataCenter;
use com\zoho\crm\api\authenticator\OAuthBuilder;
use com\zoho\crm\api\authenticator\store\FileStore;
use com\zoho\crm\api\authenticator\store\DBBuilder;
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

        try {
            $environment = $this->getEnvironment();
            $user = $this->createUser();
            $token = $this->createToken();
            $store = $this->createTokenStore();

            Initializer::initialize($user, $environment, $token, $store);
            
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
    public function records(): RecordOperations
    {
        $this->ensureInitialized();
        return new RecordOperations();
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
    protected function getEnvironment()
    {
        $domain = $this->config['domain'] ?? 'com';
        $environment = $this->config['environment'] ?? 'production';

        // Map domain to DataCenter class
        $dataCenter = match ($domain) {
            'com' => DataCenter::PRODUCTION(),
            'eu' => DataCenter::EUROPE(),
            'in' => DataCenter::INDIA(),
            'com.cn' => DataCenter::CHINA(),
            'com.au' => DataCenter::AUSTRALIA(),
            'jp' => DataCenter::JAPAN(),
            'ca' => DataCenter::CANADA(),
            default => DataCenter::PRODUCTION(),
        };

        // Adjust for sandbox/developer environments
        if ($environment === 'sandbox') {
            return $dataCenter->getSandboxEnvironment();
        } elseif ($environment === 'developer') {
            return $dataCenter->getDeveloperEnvironment();
        }

        return $dataCenter->getProductionEnvironment();
    }

    /**
     * Create user instance
     */
    protected function createUser()
    {
        return new \com\zoho\crm\api\UserSignature($this->config['oauth']['client_id']);
    }

    /**
     * Create OAuth token instance
     */
    protected function createToken()
    {
        return (new OAuthBuilder())
            ->clientId($this->config['oauth']['client_id'])
            ->clientSecret($this->config['oauth']['client_secret'])
            ->redirectURL($this->config['oauth']['redirect_uri'])
            ->build();
    }

    /**
     * Create token store instance
     */
    protected function createTokenStore()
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
}
