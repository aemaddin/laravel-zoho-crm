# Laravel Zoho CRM

[![Latest Version on Packagist](https://img.shields.io/packagist/v/asciisd/laravel-zoho-crm.svg?style=flat-square)](https://packagist.org/packages/asciisd/laravel-zoho-crm)
[![Total Downloads](https://img.shields.io/packagist/dt/asciisd/laravel-zoho-crm.svg?style=flat-square)](https://packagist.org/packages/asciisd/laravel-zoho-crm)
[![License](https://img.shields.io/packagist/l/asciisd/laravel-zoho-crm.svg?style=flat-square)](https://packagist.org/packages/asciisd/laravel-zoho-crm)

> **🚀 Beta Release**: This package is currently in beta. Please test thoroughly before using in production.

A comprehensive Laravel package for Zoho CRM integration using the official [Zoho CRM PHP SDK 8.0](https://github.com/zoho/zohocrm-php-sdk-8.0). This package provides a Laravel-friendly wrapper with Model-based API, query builder, testing helpers, and comprehensive documentation.

## Features

- 🚀 **Laravel Integration**: Seamless integration with Laravel applications
- 🎯 **Model-Based API**: Intuitive Laravel-like models for Zoho CRM modules (`Lead::create()`, `Account::find()`, etc.)
- 🔍 **Query Builder**: Fluent query builder with `select()`, `where()`, `find()`, `all()` methods
- 🧪 **Testing Support**: Built-in `ZohoCrm::fake()` for mocking API responses in tests
- 🔧 **Easy Configuration**: Environment-based configuration with sensible defaults
- 💾 **Token Management**: Automated OAuth token handling with multiple storage options
- 🛠️ **Artisan Commands**: Command-line tools for token management and testing
- 📊 **Record Objects**: Rich record objects with `update()`, `delete()`, and array access
- 🔍 **Field Selection**: Extended field selection with `selectExtended()` for commonly missed fields
- 📚 **Comprehensive Documentation**: Extensive documentation with real-world examples

## Requirements

- PHP 8.1 or higher
- Laravel 10.0 or higher
- Zoho CRM account with API access

## Installation

### Beta Installation

Install the beta version via Composer:

```bash
composer require asciisd/laravel-zoho-crm:^1.0.0-beta
```

### Stable Installation (Coming Soon)

```bash
composer require asciisd/laravel-zoho-crm
```

Publish the configuration file:

```bash
php artisan vendor:publish --tag=zoho-crm-config
```

If you plan to use database token storage, publish and run the migrations:

```bash
php artisan vendor:publish --tag=zoho-crm-migrations
php artisan migrate
```

## Configuration

### Environment Variables

Add the following variables to your `.env` file:

```env
# Zoho CRM Configuration
ZOHO_CRM_CLIENT_ID=your_client_id
ZOHO_CRM_CLIENT_SECRET=your_client_secret
ZOHO_CRM_REDIRECT_URI=https://yourapp.com/zoho/callback
ZOHO_CRM_ENVIRONMENT=production
ZOHO_CRM_DOMAIN=com
ZOHO_CRM_SCOPE="ZohoCRM.modules.ALL,ZohoCRM.settings.ALL"

# Optional Configuration
ZOHO_CRM_TOKEN_STORAGE=file
ZOHO_CRM_CACHE_ENABLED=true
ZOHO_CRM_CACHE_TTL=3600
ZOHO_CRM_LOGGING_ENABLED=false
ZOHO_CRM_RATE_LIMITING_ENABLED=true
ZOHO_CRM_REQUESTS_PER_MINUTE=100
```

### Configuration Options

| Option | Description | Default |
|--------|-------------|---------|
| `ZOHO_CRM_ENVIRONMENT` | Environment (production, sandbox, developer) | `production` |
| `ZOHO_CRM_DOMAIN` | Domain (com, eu, in, com.cn, com.au, jp, ca) | `com` |
| `ZOHO_CRM_TOKEN_STORAGE` | Token storage type (file, database) | `file` |
| `ZOHO_CRM_CACHE_ENABLED` | Enable response caching | `true` |
| `ZOHO_CRM_CACHE_TTL` | Cache TTL in seconds | `3600` |
| `ZOHO_CRM_LOGGING_ENABLED` | Enable logging | `false` |

## Authentication Setup

### 1. Create Zoho CRM Application

1. Go to [Zoho Developer Console](https://api-console.zoho.com/)
2. Create a new application
3. Choose "Server-based Applications"
4. Set your redirect URI (e.g., `https://yourapp.com/zoho/callback`)
5. Note down your Client ID and Client Secret

### 2. Generate Authorization URL

```bash
php artisan zoho-crm:token generate-url
```

### 3. Get Grant Token

1. Visit the generated URL
2. Authorize your application
3. Copy the grant token from the redirect URL

### 4. Generate Access Token

```bash
php artisan zoho-crm:token refresh --grant-token=YOUR_GRANT_TOKEN
```

## Quick Start

### Model-Based API (Recommended)

```php
use Asciisd\LaravelZohoCrm\Models\Lead;
use Asciisd\LaravelZohoCrm\Models\Account;
use Asciisd\LaravelZohoCrm\Models\Contact;

// Create a new lead
$lead = Lead::create([
    'First_Name' => 'John',
    'Last_Name' => 'Doe',
    'Email' => 'john.doe@example.com',
    'Company' => 'Acme Corp'
]);

// Find a lead and get all fields including Website
$lead = Lead::selectExtended()->find('lead_id');
echo $lead->Website; // https://example.com

// Query leads with conditions
$leads = Lead::where('Email', '=', 'john@example.com')
             ->select(['First_Name', 'Last_Name', 'Email'])
             ->get();

// Update a lead
$lead = Lead::find('lead_id');
$lead->update(['Email' => 'newemail@example.com']);

// Get all leads with pagination
$leads = Lead::paginate(50);
```

### Testing with Fake API

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// In your tests
ZohoCrm::fake();

$lead = Lead::create(['First_Name' => 'Test', 'Last_Name' => 'User']);
$this->assertNotNull($lead->id);

ZohoCrm::assertRecordCreated('Leads', ['First_Name' => 'Test']);
```

## Usage

### Basic Usage

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use com\zoho\crm\api\record\GetRecordsParam;
use com\zoho\crm\api\HeaderMap;
use com\zoho\crm\api\ParameterMap;

// Get all leads
$paramInstance = new ParameterMap();
$paramInstance->add(GetRecordsParam::perPage(), 200);

$headerInstance = new HeaderMap();

$response = ZohoCrm::records()->getRecords('Leads', $paramInstance, $headerInstance);

if ($response->isExpected()) {
    $records = $response->getObject();
    $leads = $records->getData();
}
```

### Creating Records

```php
use com\zoho\crm\api\record\Record;
use com\zoho\crm\api\record\BodyWrapper;

$record = new Record();
$record->addFieldValue('Last_Name', 'Doe');
$record->addFieldValue('First_Name', 'John');
$record->addFieldValue('Email', 'john.doe@example.com');
$record->addFieldValue('Company', 'Acme Corp');

$bodyWrapper = new BodyWrapper();
$bodyWrapper->setData([$record]);

$response = ZohoCrm::records()->createRecords('Leads', $bodyWrapper, new HeaderMap());

if ($response->isExpected()) {
    $actionWrapper = $response->getObject();
    $actionResponses = $actionWrapper->getData();
    
    if (!empty($actionResponses)) {
        $actionResponse = $actionResponses[0];
        if ($actionResponse->getStatus()->getValue() === 'success') {
            $leadId = $actionResponse->getDetails()['id'];
            echo "Lead created with ID: {$leadId}";
        }
    }
}
```

### Updating Records

```php
$record = new Record();
$record->setId('lead_id_here');
$record->addFieldValue('Email', 'newemail@example.com');

$bodyWrapper = new BodyWrapper();
$bodyWrapper->setData([$record]);

$response = ZohoCrm::records()->updateRecords('Leads', $bodyWrapper, new HeaderMap());
```

### Searching Records

```php
$paramInstance = new ParameterMap();
$paramInstance->add(\com\zoho\crm\api\record\SearchRecordsParam::criteria(), 
    '(Email:equals:john.doe@example.com)');

$response = ZohoCrm::records()->searchRecords('Leads', $paramInstance, new HeaderMap());
```

### Using Cache

```php
// Cache organization info for 1 hour
$orgInfo = ZohoCrm::cached('organization_info', function () {
    $response = ZohoCrm::org()->getOrganizations();
    return $response->isExpected() ? $response->getObject()[0] : null;
}, 3600);

// Clear specific cache
ZohoCrm::clearCache('organization_info');

// Clear all Zoho CRM cache
ZohoCrm::clearCache();
```

### Working with Different Modules

```php
// Get all modules
$response = ZohoCrm::modules()->getModules();

// Get fields for a module
$response = ZohoCrm::fields()->getFields('Leads');

// Get layouts for a module
$response = ZohoCrm::layouts()->getLayouts('Leads');

// Get users
$response = ZohoCrm::users()->getUsers();

// Get organization info
$response = ZohoCrm::org()->getOrganizations();
```

### Working with Related Records

```php
// Get related records
$response = ZohoCrm::relatedRecords()->getRelatedRecords('record_id', 'Leads', 'Contacts');

// Create related record
$response = ZohoCrm::relatedRecords()->createRelatedRecord('record_id', 'Leads', 'Contacts', $bodyWrapper);
```

### Working with Attachments

```php
// Get attachments
$response = ZohoCrm::attachments()->getAttachments('record_id', 'Leads');

// Upload attachment
$response = ZohoCrm::attachments()->uploadAttachment('record_id', 'Leads', $fileBodyWrapper);
```

## Artisan Commands

### Token Management

```bash
# Generate authorization URL
php artisan zoho-crm:token generate-url

# Generate/refresh access token
php artisan zoho-crm:token refresh --grant-token=YOUR_GRANT_TOKEN

# Revoke token
php artisan zoho-crm:token revoke --user-email=user@example.com

# Show token information
php artisan zoho-crm:token info
```

### Testing Connection

```bash
# Test connection with default settings
php artisan zoho-crm:test

# Test specific module
php artisan zoho-crm:test --module=Contacts --limit=10
```

## Advanced Configuration

### Database Token Storage

To use database storage for tokens, set `ZOHO_CRM_TOKEN_STORAGE=database` and run:

```bash
php artisan vendor:publish --tag=zoho-crm-migrations
php artisan migrate
```

### Custom Token Storage

You can implement custom token storage by extending the Zoho SDK's token store classes.

### Rate Limiting

The package includes built-in rate limiting support:

```php
// Configure in config/zoho-crm.php
'rate_limiting' => [
    'enabled' => true,
    'requests_per_minute' => 100,
],
```

### Logging

Enable logging for debugging:

```php
// Configure in config/zoho-crm.php
'logging' => [
    'enabled' => true,
    'level' => 'info',
    'channel' => 'single',
],
```

## Error Handling

```php
use Asciisd\LaravelZohoCrm\ZohoCrmException;

try {
    $response = ZohoCrm::records()->getRecords('Leads', $paramInstance, $headerInstance);
    
    if (!$response->isExpected()) {
        // Handle API errors
        $statusCode = $response->getStatusCode();
        $model = $response->getModel();
        // Log or handle error appropriately
    }
} catch (ZohoCrmException $e) {
    // Handle package-specific errors
    Log::error('Zoho CRM Error: ' . $e->getMessage());
} catch (\Exception $e) {
    // Handle general errors
    Log::error('General Error: ' . $e->getMessage());
}
```

## Testing

Run the test suite:

```bash
composer test
```

Run tests with coverage:

```bash
composer test-coverage
```

## Examples

Check the `examples/` directory for more detailed usage examples:

- `BasicUsage.php` - Common operations (CRUD, search, etc.)
- More examples coming soon...

## Scopes and Permissions

Different operations require different scopes. Here are the common ones:

| Operation | Required Scopes |
|-----------|----------------|
| Basic CRUD | `ZohoCRM.modules.ALL` |
| Fields Access | `ZohoCRM.modules.ALL`, `ZohoCRM.settings.fields.ALL` |
| Related Records | `ZohoCRM.modules.ALL`, `ZohoCRM.settings.fields.ALL`, `ZohoCRM.settings.related_lists.ALL` |
| Mass Convert | `ZohoCRM.mass_convert.leads.CREATE`, `ZohoCRM.mass_convert.leads.READ`, `ZohoCRM.settings.fields.ALL` |

## Troubleshooting

### Common Issues

1. **Token Errors**: Ensure your tokens are environment and domain-specific
2. **Scope Mismatch**: Verify you have the required scopes for your operations
3. **Rate Limiting**: Check if you're hitting API rate limits
4. **SSL Issues**: Ensure your server supports SSL/TLS

### Debug Mode

Enable logging to debug issues:

```env
ZOHO_CRM_LOGGING_ENABLED=true
ZOHO_CRM_LOG_LEVEL=debug
```

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## Security

If you discover any security-related issues, please email security@example.com instead of using the issue tracker.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

## Credits

- Built on top of the official [Zoho CRM PHP SDK 8.0](https://github.com/zoho/zohocrm-php-sdk-8.0)
- Inspired by the Laravel ecosystem and best practices

## Support

- 📖 [Documentation](https://github.com/asciisd/laravel-zoho-crm)
- 🐛 [Issue Tracker](https://github.com/asciisd/laravel-zoho-crm/issues)
- 💬 [Discussions](https://github.com/asciisd/laravel-zoho-crm/discussions)

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.
