# Installation Guide

This guide will walk you through the complete installation and setup process for the Laravel Zoho CRM package.

## Prerequisites

Before installing the package, ensure you have:

- PHP 8.1 or higher
- Laravel 10.0 or higher
- Composer installed
- A Zoho CRM account with API access
- Basic understanding of OAuth 2.0 flow

## Step 1: Install the Package

Install the package via Composer:

```bash
composer require asciisd/laravel-zoho-crm
```

The package will be automatically discovered by Laravel thanks to the auto-discovery feature.

## Step 2: Publish Configuration

Publish the configuration file to customize the package settings:

```bash
php artisan vendor:publish --tag=zoho-crm-config
```

This will create a `config/zoho-crm.php` file in your Laravel application.

## Step 3: Set Up Zoho CRM Application

### 3.1 Create a Zoho Developer Account

1. Go to [Zoho Developer Console](https://api-console.zoho.com/)
2. Sign in with your Zoho account or create a new one
3. Click on "Add Client" to create a new application

### 3.2 Configure Your Application

1. Choose "Server-based Applications"
2. Fill in the application details:
   - **Client Name**: Your application name
   - **Homepage URL**: Your application's homepage
   - **Authorized Redirect URIs**: Add your callback URL (e.g., `https://yourapp.com/zoho/callback`)
3. Click "Create"
4. Note down your **Client ID** and **Client Secret**

### 3.3 Set Required Scopes

Depending on your needs, you may require different scopes:

- **Basic Operations**: `ZohoCRM.modules.ALL`
- **Settings Access**: `ZohoCRM.settings.ALL`
- **Fields Access**: `ZohoCRM.settings.fields.ALL`
- **Related Records**: `ZohoCRM.settings.related_lists.ALL`
- **Mass Operations**: `ZohoCRM.mass_convert.leads.CREATE`, `ZohoCRM.mass_convert.leads.READ`

## Step 4: Configure Environment Variables

Add the following variables to your `.env` file:

```env
# Required Configuration
ZOHO_CRM_CLIENT_ID=your_client_id_here
ZOHO_CRM_CLIENT_SECRET=your_client_secret_here
ZOHO_CRM_REDIRECT_URI=https://yourapp.com/zoho/callback

# Environment Configuration
ZOHO_CRM_ENVIRONMENT=production  # Options: production, sandbox, developer
ZOHO_CRM_DOMAIN=com             # Options: com, eu, in, com.cn, com.au, jp, ca

# Scope Configuration
ZOHO_CRM_SCOPE="ZohoCRM.modules.ALL,ZohoCRM.settings.ALL"

# Optional Configuration
ZOHO_CRM_TOKEN_STORAGE=file     # Options: file, database
ZOHO_CRM_CACHE_ENABLED=true
ZOHO_CRM_CACHE_TTL=3600
ZOHO_CRM_LOGGING_ENABLED=false
ZOHO_CRM_RATE_LIMITING_ENABLED=true
ZOHO_CRM_REQUESTS_PER_MINUTE=100
```

### Environment Options Explained

| Variable | Description | Options |
|----------|-------------|---------|
| `ZOHO_CRM_ENVIRONMENT` | Zoho environment to use | `production`, `sandbox`, `developer` |
| `ZOHO_CRM_DOMAIN` | Zoho domain based on your location | `com` (Global), `eu` (Europe), `in` (India), `com.cn` (China), `com.au` (Australia), `jp` (Japan), `ca` (Canada) |
| `ZOHO_CRM_TOKEN_STORAGE` | Where to store OAuth tokens | `file` (default), `database` |

## Step 5: Set Up Token Storage (Optional)

### File Storage (Default)

No additional setup required. Tokens will be stored in `storage/app/zoho-crm-tokens`.

### Database Storage

If you prefer to store tokens in the database:

1. Set `ZOHO_CRM_TOKEN_STORAGE=database` in your `.env`
2. Publish and run the migrations:

```bash
php artisan vendor:publish --tag=zoho-crm-migrations
php artisan migrate
```

## Step 6: Generate OAuth Tokens

### 6.1 Generate Authorization URL

Run the following command to generate the authorization URL:

```bash
php artisan zoho-crm:token generate-url
```

This will output a URL that you need to visit in your browser.

### 6.2 Authorize Your Application

1. Visit the generated URL
2. Sign in to your Zoho account
3. Authorize your application
4. You'll be redirected to your callback URL with a grant token in the URL parameters

### 6.3 Extract Grant Token

From the redirect URL, extract the grant token. The URL will look like:
```
https://yourapp.com/zoho/callback?code=GRANT_TOKEN_HERE&location=us&accounts-server=https%3A%2F%2Faccounts.zoho.com
```

Copy the value of the `code` parameter.

### 6.4 Generate Access Token

Use the grant token to generate your access and refresh tokens:

```bash
php artisan zoho-crm:token refresh --grant-token=YOUR_GRANT_TOKEN_HERE
```

If successful, you'll see a confirmation message, and your tokens will be stored according to your configuration.

## Step 7: Test Your Setup

Test your configuration and connection:

```bash
php artisan zoho-crm:test
```

This command will:
- Test the connection to Zoho CRM
- Fetch organization information
- List available modules
- Fetch sample records from the Leads module

If everything is configured correctly, you should see success messages.

## Step 8: Verify Installation

Create a simple test in your application:

```php
<?php

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Test in a controller or tinker
try {
    $response = ZohoCrm::org()->getOrganizations();
    
    if ($response->isExpected()) {
        $organizations = $response->getObject();
        dd($organizations[0]->getCompanyName());
    }
} catch (\Exception $e) {
    dd('Error: ' . $e->getMessage());
}
```

Or use Laravel Tinker:

```bash
php artisan tinker
```

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
$response = ZohoCrm::org()->getOrganizations();
$response->isExpected() ? $response->getObject()[0]->getCompanyName() : 'Error';
```

## Troubleshooting

### Common Issues

1. **Invalid Client Error**
   - Verify your Client ID and Client Secret
   - Ensure your redirect URI matches exactly

2. **Scope Mismatch Error**
   - Check that your requested scopes match what's configured in Zoho
   - Regenerate tokens if you've changed scopes

3. **Token Not Found Error**
   - Ensure you've completed the OAuth flow
   - Check token storage path permissions (for file storage)
   - Verify database connection (for database storage)

4. **SSL/TLS Errors**
   - Ensure your server supports modern SSL/TLS
   - Check if curl is properly configured

### Debug Mode

Enable debug mode to get more detailed error information:

```env
ZOHO_CRM_LOGGING_ENABLED=true
ZOHO_CRM_LOG_LEVEL=debug
```

Check your Laravel logs for detailed error messages.

### Token Information

Check your current token configuration:

```bash
php artisan zoho-crm:token info
```

## Next Steps

Once installation is complete:

1. Read the [Usage Guide](USAGE.md) for detailed API usage examples
2. Check the [Examples](../examples/) directory for practical implementations
3. Review the [Configuration Guide](CONFIGURATION.md) for advanced settings
4. Set up proper error handling and logging for production use

## Production Considerations

Before deploying to production:

1. **Security**: Never commit your `.env` file or expose your client credentials
2. **Token Storage**: Consider using database storage for better scalability
3. **Caching**: Enable caching to improve performance
4. **Rate Limiting**: Configure appropriate rate limits
5. **Monitoring**: Set up logging and monitoring for API calls
6. **Backup**: Ensure your token storage is included in backups

## Support

If you encounter any issues during installation:

1. Check the [Troubleshooting Guide](TROUBLESHOOTING.md)
2. Review the [FAQ](FAQ.md)
3. Open an issue on [GitHub](https://github.com/asciisd/laravel-zoho-crm/issues)
4. Join the [Discussions](https://github.com/asciisd/laravel-zoho-crm/discussions)
