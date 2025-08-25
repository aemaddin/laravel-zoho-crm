# Authentication & Token Management

This guide covers OAuth authentication setup, token generation, and token management for the Laravel Zoho CRM package.

## Overview

Zoho CRM uses OAuth 2.0 for authentication. The package handles token management automatically, but you need to complete the initial OAuth flow to generate tokens.

## OAuth Flow

### 1. Generate Authorization URL

Use the Artisan command to generate the authorization URL:

```bash
php artisan zoho-crm:token generate-url
```

**Output:**
```
Zoho CRM Authorization URL:
https://accounts.zoho.com/oauth/v2/auth?scope=ZohoCRM.modules.ALL&client_id=YOUR_CLIENT_ID&response_type=code&access_type=offline&redirect_uri=YOUR_REDIRECT_URI
```

### 2. Visit Authorization URL

1. Copy the generated URL
2. Open it in your browser
3. Log in to your Zoho account
4. Grant permissions to your application
5. You'll be redirected to your callback URL with an authorization code

### 3. Handle Callback

Create a route to handle the OAuth callback:

```php
// routes/web.php
Route::get('/zoho/callback', function (Request $request) {
    $code = $request->get('code');
    
    if (!$code) {
        return response()->json(['error' => 'Authorization code not provided'], 400);
    }
    
    try {
        // Generate tokens using the authorization code
        Artisan::call('zoho-crm:token', [
            'action' => 'generate',
            '--code' => $code
        ]);
        
        return response()->json([
            'status' => 'success',
            'message' => 'Tokens generated successfully'
        ]);
    } catch (Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'Failed to generate tokens: ' . $e->getMessage()
        ], 500);
    }
});
```

## Token Management Commands

### Generate Tokens

```bash
# Generate tokens from authorization code
php artisan zoho-crm:token generate --code=YOUR_AUTHORIZATION_CODE
```

### Refresh Tokens

```bash
# Refresh expired access tokens
php artisan zoho-crm:token refresh
```

### Check Token Status

```bash
# Display current token information
php artisan zoho-crm:token info
```

### Revoke Tokens

```bash
# Revoke and delete tokens
php artisan zoho-crm:token revoke
```

## Programmatic Token Management

### Check Token Status

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Check if tokens exist and are valid
try {
    $service = ZohoCrm::org();
    $response = $service->getOrganizations();
    
    if ($response->isExpected()) {
        echo "Tokens are valid";
    }
} catch (Exception $e) {
    echo "Token validation failed: " . $e->getMessage();
}
```

### Automatic Token Refresh

The package automatically refreshes tokens when they expire. You can also manually trigger refresh:

```php
use Illuminate\Support\Facades\Artisan;

try {
    Artisan::call('zoho-crm:token', ['action' => 'refresh']);
    echo "Tokens refreshed successfully";
} catch (Exception $e) {
    echo "Token refresh failed: " . $e->getMessage();
}
```

## Token Storage

### File Storage (Default)

Tokens are stored in a file at `storage/app/zoho-crm-tokens`.

**File Format:**
```csv
user_name,client_id,client_secret,refresh_token,access_token,grant_token,expiry_time,redirect_url,api_domain
```

**Advantages:**
- Simple setup
- No database required
- Fast access

**Disadvantages:**
- Single user only
- File permissions required
- Not suitable for multi-tenant applications

### Database Storage

For multi-user applications, use database storage:

1. **Publish and run migration:**
```bash
php artisan vendor:publish --provider="Asciisd\LaravelZohoCrm\ZohoCrmServiceProvider" --tag="migrations"
php artisan migrate
```

2. **Update configuration:**
```env
ZOHO_CRM_TOKEN_STORAGE=database
```

3. **Database table structure:**
```sql
CREATE TABLE zoho_crm_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_name VARCHAR(255),
    client_id VARCHAR(255),
    client_secret VARCHAR(255),
    refresh_token TEXT,
    access_token TEXT,
    grant_token TEXT,
    expiry_time BIGINT,
    redirect_url VARCHAR(255),
    api_domain VARCHAR(255),
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL
);
```

**Advantages:**
- Multi-user support
- Better for production
- Easier backup and restore

**Disadvantages:**
- Requires database
- Slightly slower access

## Environment-Specific Setup

### Production Environment

```env
ZOHO_CRM_ENVIRONMENT=production
ZOHO_CRM_DOMAIN=com  # or your region
```

**Authorization URL:**
```
https://accounts.zoho.com/oauth/v2/auth
```

### Sandbox Environment

```env
ZOHO_CRM_ENVIRONMENT=sandbox
ZOHO_CRM_DOMAIN=com  # or your region
```

**Authorization URL:**
```
https://accounts.zoho.com/oauth/v2/auth
```

**Note:** Sandbox uses the same OAuth endpoints but connects to sandbox data.

### Developer Environment

```env
ZOHO_CRM_ENVIRONMENT=developer
ZOHO_CRM_DOMAIN=com  # or your region
```

## Regional Configuration

### United States (.com)
```env
ZOHO_CRM_DOMAIN=com
```
- **Accounts URL:** `https://accounts.zoho.com`
- **API URL:** `https://www.zohoapis.com`

### Europe (.eu)
```env
ZOHO_CRM_DOMAIN=eu
```
- **Accounts URL:** `https://accounts.zoho.eu`
- **API URL:** `https://www.zohoapis.eu`

### India (.in)
```env
ZOHO_CRM_DOMAIN=in
```
- **Accounts URL:** `https://accounts.zoho.in`
- **API URL:** `https://www.zohoapis.in`

### China (.com.cn)
```env
ZOHO_CRM_DOMAIN=com.cn
```
- **Accounts URL:** `https://accounts.zoho.com.cn`
- **API URL:** `https://www.zohoapis.com.cn`

### Australia (.com.au)
```env
ZOHO_CRM_DOMAIN=com.au
```
- **Accounts URL:** `https://accounts.zoho.com.au`
- **API URL:** `https://www.zohoapis.com.au`

## Complete Setup Example

### 1. Controller for OAuth Flow

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

class ZohoCrmAuthController extends Controller
{
    /**
     * Generate and display authorization URL
     */
    public function generateAuthUrl()
    {
        try {
            // Generate authorization URL
            Artisan::call('zoho-crm:token', ['action' => 'generate-url']);
            $output = Artisan::output();
            
            // Extract URL from output
            preg_match('/https:\/\/[^\s]+/', $output, $matches);
            $authUrl = $matches[0] ?? null;
            
            if (!$authUrl) {
                throw new \Exception('Failed to generate authorization URL');
            }
            
            return response()->json([
                'status' => 'success',
                'auth_url' => $authUrl,
                'message' => 'Visit this URL to authorize the application'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Handle OAuth callback
     */
    public function handleCallback(Request $request)
    {
        $code = $request->get('code');
        $error = $request->get('error');
        
        if ($error) {
            return response()->json([
                'status' => 'error',
                'message' => 'Authorization failed: ' . $error
            ], 400);
        }
        
        if (!$code) {
            return response()->json([
                'status' => 'error',
                'message' => 'Authorization code not provided'
            ], 400);
        }
        
        try {
            // Generate tokens
            Artisan::call('zoho-crm:token', [
                'action' => 'generate',
                '--code' => $code
            ]);
            
            // Verify tokens work
            $this->verifyTokens();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Authentication successful! Tokens generated and verified.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token generation failed: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Check token status
     */
    public function checkTokenStatus()
    {
        try {
            $this->verifyTokens();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Tokens are valid and working',
                'authenticated' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token validation failed: ' . $e->getMessage(),
                'authenticated' => false
            ], 401);
        }
    }
    
    /**
     * Refresh tokens
     */
    public function refreshTokens()
    {
        try {
            Artisan::call('zoho-crm:token', ['action' => 'refresh']);
            
            // Verify refreshed tokens
            $this->verifyTokens();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Tokens refreshed successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token refresh failed: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Revoke tokens
     */
    public function revokeTokens()
    {
        try {
            Artisan::call('zoho-crm:token', ['action' => 'revoke']);
            
            return response()->json([
                'status' => 'success',
                'message' => 'Tokens revoked successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token revocation failed: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Verify tokens by making a test API call
     */
    private function verifyTokens()
    {
        $service = ZohoCrm::org();
        $response = $service->getOrganizations();
        
        if (!$response->isExpected()) {
            throw new \Exception('API call failed - tokens may be invalid');
        }
    }
}
```

### 2. Routes

```php
// routes/web.php
use App\Http\Controllers\ZohoCrmAuthController;

Route::prefix('zoho-crm/auth')->group(function () {
    Route::get('/authorize', [ZohoCrmAuthController::class, 'generateAuthUrl']);
    Route::get('/callback', [ZohoCrmAuthController::class, 'handleCallback']);
    Route::get('/status', [ZohoCrmAuthController::class, 'checkTokenStatus']);
    Route::post('/refresh', [ZohoCrmAuthController::class, 'refreshTokens']);
    Route::delete('/revoke', [ZohoCrmAuthController::class, 'revokeTokens']);
});
```

### 3. Frontend Integration

```javascript
// Get authorization URL
fetch('/zoho-crm/auth/authorize')
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Redirect user to authorization URL
            window.location.href = data.auth_url;
        }
    });

// Check token status
fetch('/zoho-crm/auth/status')
    .then(response => response.json())
    .then(data => {
        if (data.authenticated) {
            console.log('Zoho CRM is authenticated');
        } else {
            console.log('Authentication required');
        }
    });

// Refresh tokens
fetch('/zoho-crm/auth/refresh', { method: 'POST' })
    .then(response => response.json())
    .then(data => {
        console.log(data.message);
    });
```

## Security Considerations

### 1. Secure Token Storage

**File Storage:**
```bash
# Set proper permissions
chmod 600 storage/app/zoho-crm-tokens
chown www-data:www-data storage/app/zoho-crm-tokens
```

**Database Storage:**
- Use encrypted database connections
- Regular database backups
- Proper user permissions

### 2. Environment Variables

```bash
# Never commit these to version control
ZOHO_CRM_CLIENT_SECRET=your_secret_here
```

### 3. HTTPS Requirements

Always use HTTPS for:
- Redirect URIs
- Production applications
- Token exchanges

### 4. Token Rotation

```php
// Implement automatic token refresh
use Illuminate\Console\Scheduling\Schedule;

// In app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    // Refresh tokens daily
    $schedule->command('zoho-crm:token refresh')
             ->daily()
             ->onFailure(function () {
                 // Log failure or send notification
             });
}
```

## Troubleshooting

### Common Authentication Issues

**1. Invalid Client Credentials**
```
Error: invalid_client
```
- Verify `ZOHO_CRM_CLIENT_ID` and `ZOHO_CRM_CLIENT_SECRET`
- Check Zoho Developer Console settings

**2. Invalid Redirect URI**
```
Error: redirect_uri_mismatch
```
- Ensure `ZOHO_CRM_REDIRECT_URI` matches exactly in Zoho Console
- Include protocol (https://) and exact path

**3. Invalid Scope**
```
Error: invalid_scope
```
- Check `ZOHO_CRM_SCOPE` configuration
- Verify scopes are enabled in Zoho Console

**4. Token Expired**
```
Error: INVALID_TOKEN
```
- Run `php artisan zoho-crm:token refresh`
- Check token expiry times

**5. Wrong Environment**
```
Error: API calls failing
```
- Verify `ZOHO_CRM_ENVIRONMENT` setting
- Check `ZOHO_CRM_DOMAIN` for your region

### Debug Token Issues

```php
// Enable logging
// config/zoho-crm.php
'logging' => [
    'enabled' => true,
    'level' => 'debug',
],

// Check logs
tail -f storage/logs/zoho-crm.log
```

### Manual Token Verification

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

try {
    // Test API call
    $service = ZohoCrm::org();
    $response = $service->getOrganizations();
    
    if ($response->isExpected()) {
        $organizations = $response->getObject();
        dd($organizations->getOrg());
    } else {
        dd('API call failed', $response);
    }
} catch (Exception $e) {
    dd('Exception:', $e->getMessage());
}
```

## Next Steps

After successful authentication:

1. **CRUD Operations**: Start creating and managing records → [CRUD Operations](03-crud-operations.md)
2. **Query Builder**: Learn advanced querying → [Query Builder](04-query-builder.md)
3. **Record Objects**: Work with record objects → [Record Objects](05-record-objects.md)
