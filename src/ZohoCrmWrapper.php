<?php

namespace Asciisd\LaravelZohoCrm;

use com\zoho\crm\api\record\Record;
use com\zoho\crm\api\record\BodyWrapper;
use com\zoho\crm\api\record\GetRecordsParam;
use com\zoho\crm\api\record\DeleteRecordsParam;
use com\zoho\crm\api\HeaderMap;
use com\zoho\crm\api\ParameterMap;
use Illuminate\Support\Collection;

class ZohoCrmWrapper
{
    protected ZohoCrmService $service;
    protected ?string $module = null;
    protected array $defaultModules = [
        'Leads', 'Accounts', 'Contacts', 'Deals', 'Tasks', 'Events', 'Calls',
        'Solutions', 'Products', 'Vendors', 'Quotes', 'Sales_Orders',
        'Purchase_Orders', 'Invoices', 'Campaigns', 'Cases', 'Price_Books'
    ];

    public function __construct(ZohoCrmService $service)
    {
        $this->service = $service;
    }

    /**
     * Create a new lead record
     */
    public static function Lead(array $data): array
    {
        return self::createRecord('Leads', $data);
    }

    /**
     * Create a new account record
     */
    public static function Account(array $data): array
    {
        return self::createRecord('Accounts', $data);
    }

    /**
     * Create a new contact record
     */
    public static function Contact(array $data): array
    {
        return self::createRecord('Contacts', $data);
    }

    /**
     * Create a new deal record
     */
    public static function Deal(array $data): array
    {
        return self::createRecord('Deals', $data);
    }

    /**
     * Create a new task record
     */
    public static function Task(array $data): array
    {
        return self::createRecord('Tasks', $data);
    }

    /**
     * Create a new event record
     */
    public static function Event(array $data): array
    {
        return self::createRecord('Events', $data);
    }

    /**
     * Create a new call record
     */
    public static function Call(array $data): array
    {
        return self::createRecord('Calls', $data);
    }

    /**
     * Create a record in a custom module
     */
    public static function Custom(string $moduleName, array $data): array
    {
        return self::createRecord($moduleName, $data);
    }

    /**
     * Get leads query builder
     */
    public static function Leads(): ZohoCrmQueryBuilder
    {
        return new ZohoCrmQueryBuilder('Leads');
    }

    /**
     * Get accounts query builder
     */
    public static function Accounts(): ZohoCrmQueryBuilder
    {
        return new ZohoCrmQueryBuilder('Accounts');
    }

    /**
     * Get contacts query builder
     */
    public static function Contacts(): ZohoCrmQueryBuilder
    {
        return new ZohoCrmQueryBuilder('Contacts');
    }

    /**
     * Get deals query builder
     */
    public static function Deals(): ZohoCrmQueryBuilder
    {
        return new ZohoCrmQueryBuilder('Deals');
    }

    /**
     * Get tasks query builder
     */
    public static function Tasks(): ZohoCrmQueryBuilder
    {
        return new ZohoCrmQueryBuilder('Tasks');
    }

    /**
     * Get events query builder
     */
    public static function Events(): ZohoCrmQueryBuilder
    {
        return new ZohoCrmQueryBuilder('Events');
    }

    /**
     * Get calls query builder
     */
    public static function Calls(): ZohoCrmQueryBuilder
    {
        return new ZohoCrmQueryBuilder('Calls');
    }

    /**
     * Get custom module query builder
     */
    public static function Module(string $moduleName): ZohoCrmQueryBuilder
    {
        return new ZohoCrmQueryBuilder($moduleName);
    }

    /**
     * Create a record in the specified module
     */
    public static function createRecord(string $module, array $data): array
    {
        // Check if faking is enabled
        if (ZohoCrmFakeService::isFaking()) {
            return ZohoCrmFakeService::fakeCreateResponse($module, $data);
        }

        try {
            $service = app(ZohoCrmService::class);
            $service->initialize();

            // Create the record
            $record = new Record;
            foreach ($data as $field => $value) {
                $record->addKeyValue($field, $value);
            }

            // Prepare the request
            $bodyWrapper = new BodyWrapper;
            $bodyWrapper->setData([$record]);
            $headerInstance = new HeaderMap;

            // Make the API call
            $response = $service->records($module)->createRecords($bodyWrapper, $headerInstance);

            if ($response->isExpected()) {
                $actionWrapper = $response->getObject();

                if ($actionWrapper && method_exists($actionWrapper, 'getData')) {
                    $actionResponses = $actionWrapper->getData();

                    if (!empty($actionResponses)) {
                        $actionResponse = $actionResponses[0];
                        if ($actionResponse->getStatus()->getValue() === 'success') {
                            return [
                                'success' => true,
                                'id' => $actionResponse->getDetails()['id'],
                                'message' => 'Record created successfully',
                                'data' => $data
                            ];
                        } else {
                            return [
                                'success' => false,
                                'message' => $actionResponse->getMessage()->getValue(),
                                'errors' => $actionResponse->getDetails() ?? []
                            ];
                        }
                    }
                }
            } else {
                $errorObject = $response->getObject();
                $errorMessage = 'Failed to create record';

                if ($errorObject && method_exists($errorObject, 'getMessage')) {
                    $message = $errorObject->getMessage();
                    $errorMessage = is_object($message) && method_exists($message, 'getValue') 
                        ? $message->getValue() 
                        : (string) $message;
                }

                return [
                    'success' => false,
                    'message' => $errorMessage,
                    'errors' => []
                ];
            }

            return [
                'success' => false,
                'message' => 'Unexpected response format',
                'errors' => []
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'errors' => []
            ];
        }
    }

    /**
     * Update a record in Zoho CRM
     */
    public static function updateRecord(string $module, string $recordId, array $data): array
    {
        // Check if faking is enabled
        if (ZohoCrmFakeService::isFaking()) {
            return ZohoCrmFakeService::fakeUpdateResponse($module, $recordId, $data);
        }

        try {
            $service = app(ZohoCrmService::class);
            $service->initialize();

            // Create record instance
            $record = new \com\zoho\crm\api\record\Record();
            
            // Set the record ID
            $record->setId($recordId);
            
            // Add field values
            foreach ($data as $field => $value) {
                $record->addKeyValue($field, $value);
            }

            // Create request wrapper
            $request = new \com\zoho\crm\api\record\BodyWrapper();
            $request->setData([$record]);

            // Update the record
            $response = $service->records($module)->updateRecords($request);

            if ($response->isExpected()) {
                $responseWrapper = $response->getObject();
                
                if ($responseWrapper && method_exists($responseWrapper, 'getData')) {
                    $records = $responseWrapper->getData();
                    
                    if (!empty($records)) {
                        $recordResponse = $records[0];
                        
                        if (method_exists($recordResponse, 'getCode')) {
                            $code = $recordResponse->getCode();
                            
                            // Handle Choice object for response codes
                            $codeValue = is_object($code) && method_exists($code, 'getValue') ? $code->getValue() : $code;
                            
                            if ($codeValue === 'SUCCESS') {
                                return [
                                    'success' => true,
                                    'id' => $recordId,
                                    'message' => 'Record updated successfully',
                                    'data' => $data
                                ];
                            }
                        }
                    }
                }
            }

            return [
                'success' => false,
                'message' => 'Failed to update record',
                'errors' => []
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Update failed: ' . $e->getMessage(),
                'errors' => [$e->getMessage()]
            ];
        }
    }

    /**
     * Delete a record from Zoho CRM
     */
    public static function deleteRecord(string $module, string $recordId): array
    {
        // Check if faking is enabled
        if (ZohoCrmFakeService::isFaking()) {
            return ZohoCrmFakeService::fakeDeleteResponse($module, $recordId);
        }

        try {
            $service = app(ZohoCrmService::class);
            $service->initialize();

            // Create parameter map with record ID
            $paramInstance = new \com\zoho\crm\api\ParameterMap();
            $paramInstance->add(\com\zoho\crm\api\record\DeleteRecordsParam::ids(), $recordId);

            // Delete the record
            $response = $service->records($module)->deleteRecords($paramInstance);

            if ($response->isExpected()) {
                $responseWrapper = $response->getObject();
                
                if ($responseWrapper && method_exists($responseWrapper, 'getData')) {
                    $records = $responseWrapper->getData();
                    
                    if (!empty($records)) {
                        $recordResponse = $records[0];
                        
                        if (method_exists($recordResponse, 'getCode') && 
                            $recordResponse->getCode() === 'SUCCESS') {
                            return [
                                'success' => true,
                                'id' => $recordId,
                                'message' => 'Record deleted successfully'
                            ];
                        }
                    }
                }
            }

            return [
                'success' => false,
                'message' => 'Failed to delete record',
                'errors' => []
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Delete failed: ' . $e->getMessage(),
                'errors' => [$e->getMessage()]
            ];
        }
    }
}
