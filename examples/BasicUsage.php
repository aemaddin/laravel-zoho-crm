<?php

/**
 * Basic usage examples for Laravel Zoho CRM package
 */

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use com\zoho\crm\api\record\GetRecordsParam;
use com\zoho\crm\api\record\Record;
use com\zoho\crm\api\record\BodyWrapper;
use com\zoho\crm\api\HeaderMap;
use com\zoho\crm\api\ParameterMap;

class BasicUsageExamples
{
    /**
     * Get all leads
     */
    public function getAllLeads()
    {
        $paramInstance = new ParameterMap();
        $paramInstance->add(GetRecordsParam::perPage(), 200);
        
        $headerInstance = new HeaderMap();
        
        $response = ZohoCrm::records()->getRecords('Leads', $paramInstance, $headerInstance);
        
        if ($response->isExpected()) {
            $records = $response->getObject();
            return $records->getData();
        }
        
        return [];
    }

    /**
     * Get a specific lead by ID
     */
    public function getLeadById($leadId)
    {
        $paramInstance = new ParameterMap();
        $headerInstance = new HeaderMap();
        
        $response = ZohoCrm::records()->getRecord($leadId, 'Leads', $paramInstance, $headerInstance);
        
        if ($response->isExpected()) {
            $record = $response->getObject();
            return $record->getData()[0] ?? null;
        }
        
        return null;
    }

    /**
     * Create a new lead
     */
    public function createLead($leadData)
    {
        $record = new Record();
        
        foreach ($leadData as $field => $value) {
            $record->addFieldValue($field, $value);
        }
        
        $bodyWrapper = new BodyWrapper();
        $bodyWrapper->setData([$record]);
        
        $headerInstance = new HeaderMap();
        
        $response = ZohoCrm::records()->createRecords('Leads', $bodyWrapper, $headerInstance);
        
        if ($response->isExpected()) {
            $actionWrapper = $response->getObject();
            $actionResponses = $actionWrapper->getData();
            
            if (!empty($actionResponses)) {
                $actionResponse = $actionResponses[0];
                if ($actionResponse->getStatus()->getValue() === 'success') {
                    return $actionResponse->getDetails()['id'];
                }
            }
        }
        
        return false;
    }

    /**
     * Update a lead
     */
    public function updateLead($leadId, $updateData)
    {
        $record = new Record();
        $record->setId($leadId);
        
        foreach ($updateData as $field => $value) {
            $record->addFieldValue($field, $value);
        }
        
        $bodyWrapper = new BodyWrapper();
        $bodyWrapper->setData([$record]);
        
        $headerInstance = new HeaderMap();
        
        $response = ZohoCrm::records()->updateRecords('Leads', $bodyWrapper, $headerInstance);
        
        if ($response->isExpected()) {
            $actionWrapper = $response->getObject();
            $actionResponses = $actionWrapper->getData();
            
            if (!empty($actionResponses)) {
                $actionResponse = $actionResponses[0];
                return $actionResponse->getStatus()->getValue() === 'success';
            }
        }
        
        return false;
    }

    /**
     * Delete a lead
     */
    public function deleteLead($leadId)
    {
        $paramInstance = new ParameterMap();
        $headerInstance = new HeaderMap();
        
        $response = ZohoCrm::records()->deleteRecord($leadId, 'Leads', $paramInstance, $headerInstance);
        
        if ($response->isExpected()) {
            $actionWrapper = $response->getObject();
            $actionResponses = $actionWrapper->getData();
            
            if (!empty($actionResponses)) {
                $actionResponse = $actionResponses[0];
                return $actionResponse->getStatus()->getValue() === 'success';
            }
        }
        
        return false;
    }

    /**
     * Search records
     */
    public function searchLeads($searchCriteria)
    {
        $paramInstance = new ParameterMap();
        $paramInstance->add(\com\zoho\crm\api\record\SearchRecordsParam::criteria(), $searchCriteria);
        
        $headerInstance = new HeaderMap();
        
        $response = ZohoCrm::records()->searchRecords('Leads', $paramInstance, $headerInstance);
        
        if ($response->isExpected()) {
            $records = $response->getObject();
            return $records->getData();
        }
        
        return [];
    }

    /**
     * Get organization info with caching
     */
    public function getOrganizationInfo()
    {
        return ZohoCrm::cached('organization_info', function () {
            $response = ZohoCrm::org()->getOrganizations();
            
            if ($response->isExpected()) {
                $organizations = $response->getObject();
                return $organizations[0] ?? null;
            }
            
            return null;
        }, 3600); // Cache for 1 hour
    }

    /**
     * Get all modules
     */
    public function getAllModules()
    {
        return ZohoCrm::cached('all_modules', function () {
            $response = ZohoCrm::modules()->getModules();
            
            if ($response->isExpected()) {
                return $response->getObject();
            }
            
            return [];
        }, 7200); // Cache for 2 hours
    }

    /**
     * Get fields for a module
     */
    public function getModuleFields($module)
    {
        return ZohoCrm::cached("fields_{$module}", function () use ($module) {
            $response = ZohoCrm::fields()->getFields($module);
            
            if ($response->isExpected()) {
                $responseWrapper = $response->getObject();
                return $responseWrapper->getFields();
            }
            
            return [];
        }, 3600);
    }
}
