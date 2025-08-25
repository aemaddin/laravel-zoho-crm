# Laravel Zoho CRM Documentation

Welcome to the comprehensive documentation for the Laravel Zoho CRM package. This package provides a simplified, Laravel-like interface for integrating Zoho CRM with your Laravel applications.

## 🚀 Quick Start

```php
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;

// Create a lead
$result = ZohoCrm::Lead([
    'Last_Name' => 'Smith',
    'Email' => 'john.smith@example.com',
    'Company' => 'Acme Corp'
]);

// Retrieve leads
$leads = ZohoCrm::Leads()->all();

// Find specific lead
$lead = ZohoCrm::Leads()->find('4226666000002658001');

// Update lead
$lead->update(['Lead_Status' => 'Qualified']);

// Query with conditions
$qualifiedLeads = ZohoCrm::Leads()
    ->where('Lead_Status', '=', 'Qualified')
    ->orderBy('Created_Time', 'desc')
    ->get();
```

## 📚 Documentation Sections

### 🔧 Getting Started

#### [1. Installation & Setup](01-installation.md)
Complete installation guide, configuration options, and initial setup requirements.

**What you'll learn:**
- Package installation via Composer
- Environment configuration
- Zoho CRM app setup
- Configuration file options
- Directory structure

**Key topics:**
- Requirements and dependencies
- Environment variables
- OAuth app creation
- Regional configuration
- Troubleshooting installation

---

#### [2. Authentication & Token Management](02-authentication.md)
OAuth setup, token generation, and authentication management.

**What you'll learn:**
- OAuth 2.0 flow implementation
- Token generation and refresh
- Multi-environment setup
- Security best practices

**Key topics:**
- Authorization URL generation
- Callback handling
- Token storage options (file/database)
- Regional OAuth endpoints
- Token validation and refresh

---

### 📊 Core Functionality

#### [3. CRUD Operations](03-crud-operations.md)
Complete guide to Create, Read, Update, and Delete operations using the simplified API.

**What you'll learn:**
- Creating records in all modules
- Reading and retrieving data
- Updating existing records
- Deleting records
- Response formats and error handling

**Key topics:**
- Lead, Contact, Account, Deal operations
- Custom module support
- Batch operations
- Response format consistency
- Error handling patterns

---

#### [4. Query Builder](04-query-builder.md)
Advanced querying with a Laravel-like fluent interface for filtering and retrieving records.

**What you'll learn:**
- Fluent query construction
- Field selection and filtering
- Sorting and pagination
- Complex query conditions

**Key topics:**
- Where clauses and operators
- Field selection optimization
- Ordering and limiting
- Pagination strategies
- Performance optimization

---

#### [5. Record Objects](05-record-objects.md)
Working with individual record objects for convenient data manipulation.

**What you'll learn:**
- ZohoCrmRecord object functionality
- Property access methods
- Update and delete operations
- Data conversion methods

**Key topics:**
- Object properties and methods
- Array and property access
- Record updates and deletion
- Data serialization
- Record refresh functionality

---

### 🧪 Testing & Development

#### [6. Testing Guide](06-testing.md)
Comprehensive testing strategies using the fake functionality for mocking API responses.

**What you'll learn:**
- Fake API responses for testing
- Pest and PHPUnit integration
- Custom response scenarios
- Test data generation

**Key topics:**
- ZohoCrm::fake() functionality
- Test assertions and helpers
- Custom fake responses
- Performance testing
- Integration testing patterns

---

### ⚡ Advanced Topics

#### [7. Advanced Features](07-advanced-features.md)
Performance optimization, caching, error handling, and direct SDK access.

**What you'll learn:**
- Caching strategies
- Rate limiting management
- Error handling patterns
- Direct SDK access
- Performance optimization

**Key topics:**
- Automatic and manual caching
- Rate limit handling
- Retry logic implementation
- Memory management
- Security considerations

---

## 🎯 Feature Overview

### ✨ Simplified API
- **Laravel-like syntax** for familiar development experience
- **Fluent query builder** with method chaining
- **Consistent response formats** across all operations
- **Automatic error handling** with meaningful messages

### 🔍 Query Capabilities
- **Field selection** for optimized API calls
- **Where clauses** with multiple operators
- **Sorting and ordering** by any field
- **Pagination support** for large datasets
- **Multiple modules** including custom modules

### 🎭 Testing Support
- **Complete fake functionality** for testing without API calls
- **Custom response scenarios** for edge case testing
- **Assertion helpers** for verifying operations
- **Performance testing** capabilities

### ⚡ Performance Features
- **Automatic caching** with configurable TTL
- **Rate limit management** to prevent API throttling
- **Batch operations** for bulk processing
- **Memory optimization** for large datasets

### 🔐 Security & Reliability
- **OAuth 2.0 authentication** with automatic token refresh
- **Secure token storage** (file or database)
- **Error retry logic** for resilient operations
- **Comprehensive logging** for debugging

## 🏗️ Architecture

### Package Structure
```
src/
├── Console/Commands/          # Artisan commands
├── Facades/                   # Laravel facades
├── ZohoCrmService.php        # Core service class
├── ZohoCrmWrapper.php        # Simplified API wrapper
├── ZohoCrmQueryBuilder.php   # Fluent query builder
├── ZohoCrmRecord.php         # Record object class
├── ZohoCrmFakeService.php    # Testing fake service
└── ZohoCrmServiceProvider.php # Laravel service provider
```

### Key Classes

- **ZohoCrmService**: Core service managing SDK initialization and configuration
- **ZohoCrmWrapper**: Simplified API for CRUD operations
- **ZohoCrmQueryBuilder**: Fluent interface for building queries
- **ZohoCrmRecord**: Object-oriented interface for individual records
- **ZohoCrmFakeService**: Complete fake implementation for testing

## 🎨 Usage Patterns

### Basic CRUD Operations
```php
// Create
$lead = ZohoCrm::Lead($data);

// Read
$leads = ZohoCrm::Leads()->all();
$lead = ZohoCrm::Leads()->find($id);

// Update
$lead->update($data);
ZohoCrm::updateRecord('Leads', $id, $data);

// Delete
$lead->delete();
ZohoCrm::deleteRecord('Leads', $id);
```

### Advanced Querying
```php
$results = ZohoCrm::Leads()
    ->select(['First_Name', 'Last_Name', 'Email'])
    ->where('Lead_Status', '=', 'Qualified')
    ->where('Industry', '=', 'Technology')
    ->orderBy('Created_Time', 'desc')
    ->limit(50)
    ->get();
```

### Testing with Fakes
```php
// Enable faking
ZohoCrm::fake();

// Generate test data
ZohoCrm::generateFakeRecords('Leads', 10);

// Test your application
$leads = ZohoCrm::Leads()->all();
expect($leads)->toHaveCount(10);

// Assert operations
expect(ZohoCrm::assertRecordCreated('Leads'))->toBeTrue();
```

## 🔧 Configuration

### Environment Variables
```env
# OAuth Credentials
ZOHO_CRM_CLIENT_ID=your_client_id
ZOHO_CRM_CLIENT_SECRET=your_client_secret
ZOHO_CRM_REDIRECT_URI=https://your-app.com/zoho/callback

# Environment & Region
ZOHO_CRM_ENVIRONMENT=production  # production, sandbox, developer
ZOHO_CRM_DOMAIN=com             # com, eu, in, com.cn, com.au, jp, ca

# Features
ZOHO_CRM_CACHE_ENABLED=true
ZOHO_CRM_LOGGING_ENABLED=false
ZOHO_CRM_TOKEN_STORAGE=file     # file, database
```

### Supported Modules
- **Standard Modules**: Leads, Contacts, Accounts, Deals, Tasks, Events, Calls
- **Custom Modules**: Any custom module created in your Zoho CRM
- **System Modules**: Users, Roles, Profiles (read-only access)

### Supported Operations
- ✅ **Create**: All standard and custom modules
- ✅ **Read**: With field selection, filtering, sorting, pagination
- ✅ **Update**: Individual fields or bulk updates
- ✅ **Delete**: Single record deletion
- ✅ **Search**: Advanced search with multiple criteria
- ✅ **Relationships**: Lookup fields and related records

## 🚦 Getting Help

### Documentation Navigation
- **New to the package?** Start with [Installation](01-installation.md)
- **Need authentication?** Check [Authentication Guide](02-authentication.md)
- **Want to create records?** See [CRUD Operations](03-crud-operations.md)
- **Building complex queries?** Read [Query Builder](04-query-builder.md)
- **Working with individual records?** Learn [Record Objects](05-record-objects.md)
- **Testing your code?** Follow [Testing Guide](06-testing.md)
- **Need advanced features?** Explore [Advanced Features](07-advanced-features.md)

### Support Resources
- **GitHub Repository**: [asciisd/laravel-zoho-crm](https://github.com/asciisd/laravel-zoho-crm)
- **Issues & Bug Reports**: [GitHub Issues](https://github.com/asciisd/laravel-zoho-crm/issues)
- **Feature Requests**: [GitHub Discussions](https://github.com/asciisd/laravel-zoho-crm/discussions)
- **Community Support**: [Laravel Community](https://laravel.com/community)

### Quick Reference

#### Common Commands
```bash
# Generate authorization URL
php artisan zoho-crm:token generate-url

# Generate tokens from code
php artisan zoho-crm:token generate --code=YOUR_CODE

# Refresh tokens
php artisan zoho-crm:token refresh

# Check token status
php artisan zoho-crm:token info
```

#### Common Methods
```php
// Service methods
ZohoCrm::fake()                    // Enable testing mode
ZohoCrm::isFaking()               // Check if faking
ZohoCrm::getConfig()              // Get configuration
ZohoCrm::clearCache()             // Clear cache

// CRUD methods
ZohoCrm::Lead($data)              // Create lead
ZohoCrm::Leads()->all()           // Get all leads
ZohoCrm::Leads()->find($id)       // Find by ID
ZohoCrm::updateRecord($module, $id, $data)  // Update record
ZohoCrm::deleteRecord($module, $id)         // Delete record

// Query methods
->select($fields)                 // Select fields
->where($field, $op, $value)      // Add condition
->orderBy($field, $direction)     // Sort results
->limit($count)                   // Limit results
->get()                          // Execute query
->paginate($perPage)             // Get paginated results
```

---

**Ready to get started?** Begin with the [Installation Guide](01-installation.md) to set up the package in your Laravel application.

**Have questions?** Check out our [GitHub repository](https://github.com/asciisd/laravel-zoho-crm) or open an issue for support.
