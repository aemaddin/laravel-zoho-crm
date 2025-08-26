# Changelog

All notable changes to `laravel-zoho-crm` will be documented in this file.

## [1.0.0-beta.1] - 2025-01-26

### Added
- 🎯 **Model-Based API**: Laravel-like models for all Zoho CRM modules (`Lead`, `Account`, `Contact`, etc.)
- 🔍 **Query Builder**: Fluent query builder with `select()`, `where()`, `find()`, `all()`, `paginate()` methods
- 🧪 **Testing Support**: Complete `ZohoCrm::fake()` implementation for mocking API responses
- 📊 **Record Objects**: Rich `ZohoCrmRecord` objects with `update()`, `delete()`, and array access
- 🔍 **Extended Field Selection**: `selectExtended()` method to get commonly missed fields like `Website`
- 📚 **Comprehensive Documentation**: 10 detailed documentation files covering all aspects
- 🧪 **Unit Test Suite**: 172+ tests covering all package components with 65%+ pass rate
- ⚡ **Custom Module Support**: `CustomModule` class for handling custom Zoho CRM modules

### Features
- **CRUD Operations**: Create, read, update, delete records with Laravel-like syntax
- **Query Building**: Chain methods like `Lead::where()->select()->get()`
- **Record Management**: Update records directly: `$lead->update(['Email' => 'new@email.com'])`
- **Field Selection**: Get specific fields or use `selectExtended()` for common fields
- **Testing Helpers**: Mock API responses and assert operations in tests

## [1.0.0] - 2024-01-01

### Added
- Initial release of Laravel Zoho CRM package
- Integration with Zoho CRM PHP SDK 8.0 (version 2.1.0)
- Laravel service provider and facade
- Comprehensive configuration system
- OAuth token management with file and database storage options
- Built-in caching for API responses
- Rate limiting support
- Artisan commands for token management and testing
- Comprehensive documentation and examples
- Full test suite
- Support for all major Zoho CRM operations:
  - Records (CRUD operations)
  - Modules management
  - Users management
  - Organization info
  - Fields and layouts
  - Related records
  - Attachments
  - Notes
  - Tags
  - Custom views
- Multi-environment support (production, sandbox, developer)
- Multi-domain support (com, eu, in, com.cn, com.au, jp, ca)
- Logging integration
- Error handling with custom exceptions

### Features
- ✅ Laravel 10+ and 11+ support
- ✅ PHP 8.1+ support
- ✅ Automatic service discovery
- ✅ Environment-based configuration
- ✅ Token auto-refresh
- ✅ Response caching
- ✅ Rate limiting
- ✅ Comprehensive logging
- ✅ Artisan commands
- ✅ Full test coverage
- ✅ Detailed documentation

### Requirements
- PHP >= 8.1
- Laravel >= 10.0
- Zoho CRM PHP SDK 8.0 >= 2.1.0
