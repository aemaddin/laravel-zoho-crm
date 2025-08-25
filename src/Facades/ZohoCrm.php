<?php

namespace Asciisd\LaravelZohoCrm\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * Simplified Zoho CRM API - Create Records (Legacy - Use Model Classes Instead)
 * @method static array Lead(array $data) Create a new lead
 * @method static array Account(array $data) Create a new account
 * @method static array Contact(array $data) Create a new contact
 * @method static array Deal(array $data) Create a new deal
 * @method static array Task(array $data) Create a new task
 * @method static array Event(array $data) Create a new event
 * @method static array Call(array $data) Create a new call
 * @method static array Custom(string $moduleName, array $data) Create a record in custom module
 * @method static array createRecord(string $module, array $data) Create a record in any module
 * @method static array updateRecord(string $module, string $id, array $data) Update a record
 * @method static array deleteRecord(string $module, string $id) Delete a record
 * 
 * Simplified Zoho CRM API - Query Records
 * @method static \Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder Leads() Query leads
 * @method static \Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder Accounts() Query accounts
 * @method static \Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder Contacts() Query contacts
 * @method static \Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder Deals() Query deals
 * @method static \Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder Tasks() Query tasks
 * @method static \Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder Events() Query events
 * @method static \Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder Calls() Query calls
 * @method static \Asciisd\LaravelZohoCrm\ZohoCrmQueryBuilder Module(string $moduleName) Query custom module
 * 
 * Testing Methods
 * @method static void fake(array $responses = []) Enable faking for testing
 * @method static void stopFaking() Disable faking
 * @method static bool isFaking() Check if faking is enabled
 * @method static array generateFakeRecords(string $module, int $count = 10) Generate fake records
 * @method static bool assertRecordCreated(string $module, array $data = []) Assert record was created
 * @method static array getStoredRecords(string $module) Get stored fake records
 * @method static void clearStoredRecords() Clear stored fake records
 * 
 * Advanced Zoho CRM API (Original SDK Methods)
 * @method static \com\zoho\crm\api\record\RecordOperations records()
 * @method static \com\zoho\crm\api\modules\ModulesOperations modules()
 * @method static \com\zoho\crm\api\users\UsersOperations users()
 * @method static \com\zoho\crm\api\org\OrgOperations org()
 * @method static \com\zoho\crm\api\fields\FieldsOperations fields()
 * @method static \com\zoho\crm\api\layouts\LayoutsOperations layouts()
 * @method static \com\zoho\crm\api\relatedrecords\RelatedRecordsOperations relatedRecords()
 * @method static \com\zoho\crm\api\attachments\AttachmentsOperations attachments()
 * @method static \com\zoho\crm\api\notes\NotesOperations notes()
 * @method static \com\zoho\crm\api\tags\TagsOperations tags()
 * @method static \com\zoho\crm\api\customviews\CustomViewsOperations customViews()
 * @method static mixed cached(string $key, callable $callback, ?int $ttl = null)
 * @method static void clearCache(?string $key = null)
 * @method static array getConfig()
 * @method static void setConfig(array $config)
 * @method static bool isInitialized()
 * @method static void initialize()
 *
 * @see \Asciisd\LaravelZohoCrm\ZohoCrmService
 */
class ZohoCrm extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'zoho-crm';
    }
}
