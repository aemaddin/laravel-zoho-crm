# Installation & Setup

This guide covers the complete installation and initial setup of the Laravel Zoho CRM package.

## Requirements

- PHP 8.2 or higher
- Laravel 11.0 or higher
- Composer
- Zoho CRM account (Developer, Sandbox, or Production)

## Installation

### 1. Install via Composer

```bash
composer require asciisd/laravel-zoho-crm
```

### 2. Publish Configuration

```bash
php artisan vendor:publish --provider="Asciisd\LaravelZohoCrm\ZohoCrmServiceProvider" --tag="config"
```

This creates `config/zoho-crm.php` with all configuration options.

### 3. Publish Migration (Optional)

If you want to use database token storage:

```bash
php artisan vendor:publish --provider="Asciisd\LaravelZohoCrm\ZohoCrmServiceProvider" --tag="migrations"
php artisan migrate
```

## Configuration

### Environment Variables

Add these variables to your `.env` file:

```env
# Zoho CRM OAuth Credentials
ZOHO_CRM_CLIENT_ID=your_client_id_here
ZOHO_CRM_CLIENT_SECRET=your_client_secret_here
ZOHO_CRM_REDIRECT_URI=https://your-domain.com/zoho/callback

# Environment Settings
ZOHO_CRM_ENVIRONMENT=production  # Options: production, sandbox, developer
ZOHO_CRM_DOMAIN=com              # Options: com, eu, in, com.cn, com.au, jp, ca

# Scope (what permissions your app needs)
ZOHO_CRM_SCOPE=ZohoCRM.modules.ALL,ZohoCRM.settings.ALL

# Token Storage
ZOHO_CRM_TOKEN_STORAGE=file      # Options: file, database

# Optional: Logging and Caching
ZOHO_CRM_LOGGING_ENABLED=false
ZOHO_CRM_CACHE_ENABLED=true
ZOHO_CRM_CACHE_TTL=3600
```

### Configuration File Options

The `config/zoho-crm.php` file contains detailed configuration options:

#### Environment Configuration

```php
'environment' => env('ZOHO_CRM_ENVIRONMENT', 'production'),
'domain' => env('ZOHO_CRM_DOMAIN', 'com'),
```

**Environment Options:**
- `production` - Live Zoho CRM environment
- `sandbox` - Zoho CRM sandbox for testing
- `developer` - Developer environment

**Domain Options:**
- `com` - United States (zohoapis.com)
- `eu` - Europe (zohoapis.eu)
- `in` - India (zohoapis.in)
- `com.cn` - China (zohoapis.com.cn)
- `com.au` - Australia (zohoapis.com.au)
- `jp` - Japan (zohoapis.jp)
- `ca` - Canada (zohoapis.ca)

#### OAuth Configuration

```php
'oauth' => [
    'client_id' => env('ZOHO_CRM_CLIENT_ID'),
    'client_secret' => env('ZOHO_CRM_CLIENT_SECRET'),
    'redirect_uri' => env('ZOHO_CRM_REDIRECT_URI'),
    'scope' => env('ZOHO_CRM_SCOPE', 'ZohoCRM.modules.ALL,ZohoCRM.settings.ALL'),
],
```

#### Token Storage Configuration

```php
'token_storage' => [
    'type' => env('ZOHO_CRM_TOKEN_STORAGE', 'file'),
    'path' => storage_path('app/zoho-crm-tokens'),
    'table' => 'zoho_crm_tokens', // Used when type is 'database'
],
```

**Storage Types:**
- `file` - Store tokens in a file (default)
- `database` - Store tokens in database (requires migration)

#### API Configuration

```php
'api' => [
    'timeout' => env('ZOHO_CRM_TIMEOUT', 30),
    'retry_attempts' => env('ZOHO_CRM_RETRY_ATTEMPTS', 3),
    'retry_delay' => env('ZOHO_CRM_RETRY_DELAY', 1000), // milliseconds
],
```

#### Logging Configuration

```php
'logging' => [
    'enabled' => env('ZOHO_CRM_LOGGING_ENABLED', false),
    'level' => env('ZOHO_CRM_LOG_LEVEL', 'info'),
    'channel' => env('ZOHO_CRM_LOG_CHANNEL', 'single'),
],
```

#### Cache Configuration

```php
'cache' => [
    'enabled' => env('ZOHO_CRM_CACHE_ENABLED', true),
    'ttl' => env('ZOHO_CRM_CACHE_TTL', 3600), // seconds
    'prefix' => env('ZOHO_CRM_CACHE_PREFIX', 'zoho_crm_'),
],
```

#### Rate Limiting Configuration

```php
'rate_limiting' => [
    'enabled' => env('ZOHO_CRM_RATE_LIMITING_ENABLED', true),
    'requests_per_minute' => env('ZOHO_CRM_REQUESTS_PER_MINUTE', 100),
],
```

## Zoho CRM App Setup

### 1. Create Zoho CRM App

1. Go to [Zoho Developer Console](https://api-console.zoho.com/)
2. Click "Add Client"
3. Choose "Server-based Applications"
4. Fill in the details:
   - **Client Name**: Your application name
   - **Homepage URL**: Your application URL
   - **Authorized Redirect URIs**: Your callback URL (e.g., `https://your-domain.com/zoho/callback`)

### 2. Get Credentials

After creating the app, you'll receive:
- **Client ID**: Use for `ZOHO_CRM_CLIENT_ID`
- **Client Secret**: Use for `ZOHO_CRM_CLIENT_SECRET`

### 3. Set Scopes

Configure the required scopes for your application:

**Common Scopes:**
- `ZohoCRM.modules.ALL` - Access to all modules
- `ZohoCRM.settings.ALL` - Access to settings
- `ZohoCRM.modules.leads.ALL` - Access to leads only
- `ZohoCRM.modules.contacts.ALL` - Access to contacts only
- `ZohoCRM.modules.accounts.ALL` - Access to accounts only
- `ZohoCRM.modules.deals.ALL` - Access to deals only

**Granular Permissions:**
- `ZohoCRM.modules.leads.READ` - Read leads
- `ZohoCRM.modules.leads.CREATE` - Create leads
- `ZohoCRM.modules.leads.UPDATE` - Update leads
- `ZohoCRM.modules.leads.DELETE` - Delete leads

## Directory Structure

After installation, your project will have:

```
config/
├── zoho-crm.php                 # Configuration file

storage/
├── app/
│   └── zoho-crm-tokens          # Token storage (if using file storage)
└── logs/
    └── zoho-crm.log             # Zoho CRM logs (if logging enabled)

database/
└── migrations/
    └── create_zoho_crm_tokens_table.php  # Token table migration (if using database storage)
```

## Verification

To verify your installation is correct:

### 1. Check Configuration

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Check if configuration is loaded
$config = ZohoCrm::getConfig();
dd($config);
```

### 2. Test Service Provider

```php
// Check if service is registered
$service = app('zoho-crm');
dd($service instanceof \Asciisd\LaravelZohoCrm\ZohoCrmService);
```

### 3. Check Artisan Commands

```bash
php artisan list | grep zoho
```

You should see:
- `zoho-crm:token`

## Next Steps

1. **Authentication**: Set up OAuth tokens → [Authentication Guide](02-authentication.md)
2. **Basic Usage**: Start creating and retrieving records → [CRUD Operations](03-crud-operations.md)
3. **Testing**: Set up fake responses for testing → [Testing Guide](06-testing.md)

## Troubleshooting

### Common Issues

**1. Configuration not found**
```bash
# Re-publish configuration
php artisan vendor:publish --provider="Asciisd\LaravelZohoCrm\ZohoCrmServiceProvider" --tag="config" --force
```

**2. Service provider not registered**
```php
// Add to config/app.php providers array (Laravel < 11)
'providers' => [
    // ...
    Asciisd\LaravelZohoCrm\ZohoCrmServiceProvider::class,
],
```

**3. Facade not working**
```php
// Add to config/app.php aliases array (Laravel < 11)
'aliases' => [
    // ...
    'ZohoCrm' => Asciisd\LaravelZohoCrm\Facades\ZohoCrm::class,
],
```

**4. Storage directory permissions**
```bash
# Ensure storage directory is writable
chmod -R 755 storage/app/
```

**5. Database migration issues**
```bash
# Check migration status
php artisan migrate:status

# Run specific migration
php artisan migrate --path=database/migrations/create_zoho_crm_tokens_table.php
```

## Support

- **Documentation**: [Full Documentation](index.md)
- **Issues**: [GitHub Issues](https://github.com/asciisd/laravel-zoho-crm/issues)
- **Discussions**: [GitHub Discussions](https://github.com/asciisd/laravel-zoho-crm/discussions)
