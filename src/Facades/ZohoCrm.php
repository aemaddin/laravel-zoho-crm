<?php

namespace Asciisd\LaravelZohoCrm\Facades;

use Illuminate\Support\Facades\Facade;

/**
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
