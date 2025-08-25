<?php

namespace Asciisd\LaravelZohoCrm\Console\Commands;

use Illuminate\Console\Command;
use Asciisd\LaravelZohoCrm\ZohoCrmService;
use com\zoho\api\authenticator\OAuthBuilder;
use com\zoho\api\logger\Logger;
use com\zoho\api\logger\Levels;
use com\zoho\crm\api\SDKConfigBuilder;

class ZohoCrmTokenCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'zoho-crm:token 
                            {action : The action to perform (generate-url, refresh, revoke, info)}
                            {--grant-token= : The grant token for initial authorization}
                            {--user-email= : The user email for token operations}';

    /**
     * The console command description.
     */
    protected $description = 'Manage Zoho CRM OAuth tokens';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $action = $this->argument('action');

        try {
            switch ($action) {
                case 'generate-url':
                    return $this->generateAuthUrl();
                case 'refresh':
                    return $this->refreshToken();
                case 'revoke':
                    return $this->revokeToken();
                case 'info':
                    return $this->tokenInfo();
                default:
                    $this->error("Unknown action: {$action}");
                    $this->line('Available actions: generate-url, refresh, revoke, info');
                    return 1;
            }
        } catch (\Exception $e) {
            $this->error("Error: {$e->getMessage()}");
            return 1;
        }
    }

    /**
     * Generate authorization URL
     */
    protected function generateAuthUrl(): int
    {
        $config = config('zoho-crm');
        
        if (!$config['oauth']['client_id'] || !$config['oauth']['redirect_uri']) {
            $this->error('Client ID and Redirect URI must be configured in config/zoho-crm.php');
            return 1;
        }

        $scopes = $config['oauth']['scope'] ?? 'ZohoCRM.modules.ALL,ZohoCRM.settings.ALL';
        $domain = $config['domain'] ?? 'com';
        
        $baseUrl = match ($domain) {
            'eu' => 'https://accounts.zoho.eu',
            'in' => 'https://accounts.zoho.in',
            'com.cn' => 'https://accounts.zoho.com.cn',
            'com.au' => 'https://accounts.zoho.com.au',
            'jp' => 'https://accounts.zoho.jp',
            'ca' => 'https://accounts.zoho.ca',
            default => 'https://accounts.zoho.com',
        };

        $authUrl = $baseUrl . '/oauth/v2/auth?' . http_build_query([
            'scope' => $scopes,
            'client_id' => $config['oauth']['client_id'],
            'response_type' => 'code',
            'access_type' => 'offline',
            'redirect_uri' => $config['oauth']['redirect_uri'],
        ]);

        $this->info('Zoho CRM Authorization URL:');
        $this->line($authUrl);
        $this->newLine();
        $this->info('Steps to get your grant token:');
        $this->line('1. Visit the URL above');
        $this->line('2. Authorize your application');
        $this->line('3. Copy the grant token from the redirect URL');
        $this->line('4. Run: php artisan zoho-crm:token refresh --grant-token=YOUR_GRANT_TOKEN');

        return 0;
    }

    /**
     * Refresh or generate access token
     */
    protected function refreshToken(): int
    {
        $grantToken = $this->option('grant-token');
        
        if (!$grantToken) {
            $this->error('Grant token is required. Use --grant-token option.');
            return 1;
        }

        $config = config('zoho-crm');

        try {
            // Create the OAuth token with grant token
            $token = (new OAuthBuilder())
                ->clientId($config['oauth']['client_id'])
                ->clientSecret($config['oauth']['client_secret'])
                ->redirectURL($config['oauth']['redirect_uri'])
                ->grantToken($grantToken)
                ->build();

            // Create environment and user
            $zohoCrm = app(ZohoCrmService::class);
            $environment = $zohoCrm->getEnvironment();
            $user = $zohoCrm->createUser();
            $store = $zohoCrm->createTokenStore();

            // Initialize SDK with the grant token
            $resourcePath = storage_path('app/zoho-crm');
            if (!file_exists($resourcePath)) {
                mkdir($resourcePath, 0755, true);
            }
            
            // Create a logger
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
            
            \com\zoho\crm\api\Initializer::initialize($environment, $token, $store, $sdkConfig, $resourcePath, $logger);

            $this->info('Token generated and stored successfully!');
            $this->info('You can now use the Zoho CRM API endpoints.');
            return 0;
        } catch (\Exception $e) {
            $this->error("Failed to generate token: {$e->getMessage()}");
            return 1;
        }
    }

    /**
     * Revoke token
     */
    protected function revokeToken(): int
    {
        $userEmail = $this->option('user-email');
        
        if (!$userEmail) {
            $this->error('User email is required. Use --user-email option.');
            return 1;
        }

        try {
            $config = config('zoho-crm');
            
            $token = (new OAuthBuilder())
                ->clientId($config['oauth']['client_id'])
                ->clientSecret($config['oauth']['client_secret'])
                ->redirectURL($config['oauth']['redirect_uri'])
                ->build();

            $token->revoke($userEmail);
            
            $this->info("Token revoked successfully for user: {$userEmail}");
            return 0;
        } catch (\Exception $e) {
            $this->error("Failed to revoke token: {$e->getMessage()}");
            return 1;
        }
    }

    /**
     * Show token information
     */
    protected function tokenInfo(): int
    {
        $config = config('zoho-crm');
        
        $this->info('Zoho CRM Token Configuration:');
        $this->table(
            ['Setting', 'Value'],
            [
                ['Environment', $config['environment'] ?? 'production'],
                ['Domain', $config['domain'] ?? 'com'],
                ['Client ID', $config['oauth']['client_id'] ? '***' . substr($config['oauth']['client_id'], -4) : 'Not set'],
                ['Redirect URI', $config['oauth']['redirect_uri'] ?? 'Not set'],
                ['Scope', $config['oauth']['scope'] ?? 'Not set'],
                ['Token Storage', $config['token_storage']['type'] ?? 'file'],
                ['Storage Path', $config['token_storage']['path'] ?? 'Not set'],
            ]
        );

        // Check if token file exists
        $tokenPath = $config['token_storage']['path'] ?? storage_path('app/zoho-crm-tokens');
        if (file_exists($tokenPath)) {
            $this->info("✓ Token file exists at: {$tokenPath}");
        } else {
            $this->warn("✗ Token file not found at: {$tokenPath}");
        }

        return 0;
    }
}
