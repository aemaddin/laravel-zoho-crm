# Laravel Zoho CRM Package Summary

## Overview

This Laravel package provides a comprehensive integration with Zoho CRM using the official Zoho CRM PHP SDK 8.0. It offers a Laravel-friendly wrapper with additional features for enterprise-grade applications.

## Package Structure

```
laravel-zoho-crm/
├── config/
│   └── zoho-crm.php                    # Configuration file
├── database/
│   └── migrations/
│       └── 2024_01_01_000000_create_zoho_crm_tokens_table.php
├── docs/
│   └── INSTALLATION.md                 # Detailed installation guide
├── examples/
│   └── BasicUsage.php                  # Usage examples
├── src/
│   ├── Console/
│   │   └── Commands/
│   │       ├── ZohoCrmTokenCommand.php # Token management commands
│   │       └── ZohoCrmTestCommand.php  # Connection testing
│   ├── Facades/
│   │   └── ZohoCrm.php                 # Laravel facade
│   ├── ZohoCrmService.php              # Main service class
│   ├── ZohoCrmServiceProvider.php      # Laravel service provider
│   └── ZohoCrmException.php            # Custom exception class
├── tests/
│   ├── Unit/
│   │   └── ZohoCrmServiceTest.php      # Unit tests
│   └── TestCase.php                    # Base test case
├── composer.json                       # Package dependencies
├── phpunit.xml                         # PHPUnit configuration
├── pint.json                          # Laravel Pint configuration
├── README.md                          # Main documentation
├── CHANGELOG.md                       # Version history
├── LICENSE.md                         # MIT license
└── .gitignore                         # Git ignore rules
```

## Key Features

### ✅ Core Features
- **Laravel Integration**: Seamless integration with Laravel 10+ and 11+
- **Zoho CRM SDK 8.0**: Built on the latest official SDK (v2.1.0)
- **OAuth Management**: Automated token handling with refresh capabilities
- **Multi-Storage**: File and database token storage options
- **Caching**: Built-in response caching for improved performance
- **Rate Limiting**: API rate limiting support
- **Multi-Environment**: Production, sandbox, and developer environment support
- **Multi-Domain**: Support for all Zoho domains (com, eu, in, com.cn, etc.)

### ✅ Developer Experience
- **Facade Support**: Clean Laravel facade for easy access
- **Artisan Commands**: CLI tools for token management and testing
- **Configuration**: Environment-based configuration with sensible defaults
- **Logging**: Comprehensive logging integration
- **Error Handling**: Custom exceptions and proper error handling
- **Documentation**: Extensive documentation and examples
- **Testing**: Full test suite included

### ✅ API Coverage
- **Records**: Full CRUD operations for all modules
- **Modules**: Module management and metadata
- **Users**: User management operations
- **Organization**: Organization information
- **Fields & Layouts**: Field and layout management
- **Related Records**: Related record operations
- **Attachments**: File attachment handling
- **Notes**: Notes management
- **Tags**: Tag operations
- **Custom Views**: Custom view management

## Installation Quick Start

1. **Install Package**:
   ```bash
   composer require asciisd/laravel-zoho-crm
   ```

2. **Publish Configuration**:
   ```bash
   php artisan vendor:publish --tag=zoho-crm-config
   ```

3. **Configure Environment**:
   ```env
   ZOHO_CRM_CLIENT_ID=your_client_id
   ZOHO_CRM_CLIENT_SECRET=your_client_secret
   ZOHO_CRM_REDIRECT_URI=https://yourapp.com/callback
   ```

4. **Generate Authorization URL**:
   ```bash
   php artisan zoho-crm:token generate-url
   ```

5. **Get Access Token**:
   ```bash
   php artisan zoho-crm:token refresh --grant-token=YOUR_GRANT_TOKEN
   ```

6. **Test Connection**:
   ```bash
   php artisan zoho-crm:test
   ```

## Usage Examples

### Basic Record Operations
```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Get records
$response = ZohoCrm::records()->getRecords('Leads', $params, $headers);

// Create record
$response = ZohoCrm::records()->createRecords('Leads', $bodyWrapper, $headers);

// Update record
$response = ZohoCrm::records()->updateRecords('Leads', $bodyWrapper, $headers);
```

### Caching Support
```php
// Cache API responses
$orgInfo = ZohoCrm::cached('org_info', function() {
    return ZohoCrm::org()->getOrganizations();
}, 3600);
```

### Configuration Management
```php
// Get current config
$config = ZohoCrm::getConfig();

// Update config
ZohoCrm::setConfig(['cache' => ['ttl' => 7200]]);
```

## Artisan Commands

| Command | Description |
|---------|-------------|
| `zoho-crm:token generate-url` | Generate OAuth authorization URL |
| `zoho-crm:token refresh --grant-token=TOKEN` | Generate/refresh access tokens |
| `zoho-crm:token revoke --user-email=EMAIL` | Revoke user tokens |
| `zoho-crm:token info` | Show token configuration info |
| `zoho-crm:test` | Test connection and fetch sample data |

## Configuration Options

### Environment Variables
- `ZOHO_CRM_CLIENT_ID` - OAuth client ID
- `ZOHO_CRM_CLIENT_SECRET` - OAuth client secret  
- `ZOHO_CRM_REDIRECT_URI` - OAuth redirect URI
- `ZOHO_CRM_ENVIRONMENT` - Environment (production/sandbox/developer)
- `ZOHO_CRM_DOMAIN` - Domain (com/eu/in/com.cn/com.au/jp/ca)
- `ZOHO_CRM_TOKEN_STORAGE` - Token storage (file/database)
- `ZOHO_CRM_CACHE_ENABLED` - Enable caching (true/false)
- `ZOHO_CRM_LOGGING_ENABLED` - Enable logging (true/false)

### Advanced Features
- **Rate Limiting**: Configurable API rate limiting
- **Retry Logic**: Automatic retry on failures
- **Custom Storage**: Extensible token storage system
- **Multi-User**: Support for multiple user tokens
- **Environment Switching**: Easy environment switching

## Requirements

- **PHP**: 8.1 or higher
- **Laravel**: 10.0 or higher  
- **Dependencies**: Zoho CRM PHP SDK 8.0 (v2.1.0)

## Testing

```bash
# Run tests
composer test

# Run with coverage
composer test-coverage

# Run linting
./vendor/bin/pint
```

## Production Considerations

### Security
- Store credentials in environment variables
- Use HTTPS for redirect URIs
- Implement proper access controls
- Regular token rotation

### Performance
- Enable caching for frequently accessed data
- Configure appropriate cache TTL values
- Use database token storage for scalability
- Monitor API usage and rate limits

### Monitoring
- Enable logging for production debugging
- Set up error tracking and alerting
- Monitor API response times
- Track token refresh cycles

## Support & Documentation

- **Main Documentation**: README.md
- **Installation Guide**: docs/INSTALLATION.md
- **Usage Examples**: examples/BasicUsage.php
- **API Reference**: Zoho CRM API documentation
- **Issue Tracking**: GitHub Issues
- **Community**: GitHub Discussions

## License

MIT License - see LICENSE.md for details.

## Contributing

Contributions welcome! Please see contributing guidelines for details.

---

**Package Version**: 1.0.0  
**SDK Version**: Zoho CRM PHP SDK 8.0 (v2.1.0)  
**Laravel Support**: 10.x, 11.x  
**PHP Support**: 8.1+
