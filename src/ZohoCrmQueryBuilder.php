<?php

namespace Asciisd\LaravelZohoCrm;

use com\zoho\crm\api\record\GetRecordsParam;
use com\zoho\crm\api\HeaderMap;
use com\zoho\crm\api\ParameterMap;
use Illuminate\Support\Collection;

class ZohoCrmQueryBuilder
{
    protected string $module;
    protected ?int $perPage = null;
    protected ?int $page = null;
    protected ?string $sortBy = null;
    protected ?string $sortOrder = null;
    protected array $fields = [];
    protected array $conditions = [];

    public function __construct(string $module)
    {
        $this->module = $module;
    }

    /**
     * Get all records from the module
     */
    public function all(): Collection
    {
        // If no fields are specified, set some basic fields to ensure we get data
        if (empty($this->fields)) {
            $this->fields = ['First_Name', 'Last_Name', 'Email', 'Company', 'Created_Time'];
        }
        return $this->get();
    }

    /**
     * Get paginated records
     */
    public function paginate(int $perPage = 10, int $page = 1): array
    {
        $this->perPage = $perPage;
        $this->page = $page;

        // If no fields are specified, set some basic fields to ensure we get data
        if (empty($this->fields)) {
            $this->fields = ['First_Name', 'Last_Name', 'Email', 'Company', 'Created_Time'];
        }

        $records = $this->get();

        return [
            'data' => $records,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $records->count(),
            'has_more' => $records->count() === $perPage
        ];
    }

    /**
     * Find a record by ID
     */
    public function find(string $id): ?array
    {
        try {
            $service = app(ZohoCrmService::class);
            $service->initialize();

            $paramInstance = new ParameterMap;
            $headerInstance = new HeaderMap;
            
            // Set fields if specified, otherwise use default fields
            $fieldsToRetrieve = !empty($this->fields) ? $this->fields : [
                'First_Name', 'Last_Name', 'Email', 'Company', 'Created_Time'
            ];
            $paramInstance->add(GetRecordsParam::fields(), implode(',', $fieldsToRetrieve));

            $response = $service->records($this->module)->getRecord($id, $paramInstance, $headerInstance);

            if ($response->isExpected()) {
                $responseWrapper = $response->getObject();
                
                if ($responseWrapper && method_exists($responseWrapper, 'getData')) {
                    $records = $responseWrapper->getData();
                    
                    if (!empty($records)) {
                        return $this->formatRecord($records[0]);
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            \Log::error('Find method error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Specify fields to retrieve
     */
    public function select(array $fields): self
    {
        $this->fields = $fields;
        return $this;
    }

    /**
     * Add where condition (basic implementation)
     */
    public function where(string $field, string $operator, $value): self
    {
        $this->conditions[] = [
            'field' => $field,
            'operator' => $operator,
            'value' => $value
        ];
        return $this;
    }

    /**
     * Sort by field
     */
    public function orderBy(string $field, string $direction = 'asc'): self
    {
        $this->sortBy = $field;
        $this->sortOrder = $direction;
        return $this;
    }

    /**
     * Limit the number of records
     */
    public function limit(int $limit): self
    {
        $this->perPage = $limit;
        return $this;
    }

    /**
     * Get the first record
     */
    public function first(): ?array
    {
        // If no fields are specified, set some basic fields to ensure we get data
        if (empty($this->fields)) {
            $this->fields = ['First_Name', 'Last_Name', 'Email', 'Company', 'Created_Time'];
        }
        $records = $this->limit(1)->get();
        return $records->first();
    }

    /**
     * Execute the query and get records
     */
    public function get(): Collection
    {
        try {
            $service = app(ZohoCrmService::class);
            $service->initialize();

            $paramInstance = new ParameterMap;
            $headerInstance = new HeaderMap;

            // Set pagination
            if ($this->perPage) {
                $paramInstance->add(GetRecordsParam::perPage(), $this->perPage);
            }

            if ($this->page) {
                $paramInstance->add(GetRecordsParam::page(), $this->page);
            }

            // Set fields
            if (!empty($this->fields)) {
                $paramInstance->add(GetRecordsParam::fields(), implode(',', $this->fields));
            }

            // Set sorting
            if ($this->sortBy) {
                $sortField = $this->sortBy;
                if ($this->sortOrder === 'desc') {
                    $sortField = '-' . $sortField;
                }
                $paramInstance->add(GetRecordsParam::sortBy(), $sortField);
            }

            // Make the API call
            $response = $service->records($this->module)->getRecords($paramInstance, $headerInstance);

            if ($response->isExpected()) {
                $responseWrapper = $response->getObject();
                
                if ($responseWrapper && method_exists($responseWrapper, 'getData')) {
                    $records = $responseWrapper->getData();
                    
                    if ($records) {
                        return collect(array_map([$this, 'formatRecord'], $records));
                    }
                }
            }

            return collect([]);
        } catch (\Exception $e) {
            return collect([]);
        }
    }

    /**
     * Update a record by ID
     */
    public function update(string $id, array $data): array
    {
        try {
            $service = app(ZohoCrmService::class);
            $service->initialize();

            // Create the record with updated data
            $record = new \com\zoho\crm\api\record\Record;
            $record->setId($id);
            
            foreach ($data as $field => $value) {
                $record->addKeyValue($field, $value);
            }

            // Prepare the request
            $bodyWrapper = new \com\zoho\crm\api\record\BodyWrapper;
            $bodyWrapper->setData([$record]);
            $headerInstance = new HeaderMap;

            // Make the API call
            $response = $service->records($this->module)->updateRecords($bodyWrapper, $headerInstance);

            if ($response->isExpected()) {
                $actionWrapper = $response->getObject();

                if ($actionWrapper && method_exists($actionWrapper, 'getData')) {
                    $actionResponses = $actionWrapper->getData();

                    if (!empty($actionResponses)) {
                        $actionResponse = $actionResponses[0];
                        if ($actionResponse->getStatus()->getValue() === 'success') {
                            return [
                                'success' => true,
                                'id' => $id,
                                'message' => 'Record updated successfully',
                                'data' => $data
                            ];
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
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'errors' => []
            ];
        }
    }

    /**
     * Delete a record by ID
     */
    public function delete(string $id): array
    {
        try {
            $service = app(ZohoCrmService::class);
            $service->initialize();

            $paramInstance = new ParameterMap;
            $paramInstance->add(\com\zoho\crm\api\record\DeleteRecordsParam::ids(), $id);

            $headerInstance = new HeaderMap;

            // Make the API call
            $response = $service->records($this->module)->deleteRecords($paramInstance, $headerInstance);

            if ($response->isExpected()) {
                $actionWrapper = $response->getObject();

                if ($actionWrapper && method_exists($actionWrapper, 'getData')) {
                    $actionResponses = $actionWrapper->getData();

                    if (!empty($actionResponses)) {
                        $actionResponse = $actionResponses[0];
                        if ($actionResponse->getStatus()->getValue() === 'success') {
                            return [
                                'success' => true,
                                'id' => $id,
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
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'errors' => []
            ];
        }
    }

    /**
     * Format a record for consistent output
     */
    protected function formatRecord($record): array
    {
        $formatted = [
            'id' => $record->getId()
        ];

        // If specific fields were requested, only get those fields
        if (!empty($this->fields)) {
            foreach ($this->fields as $field) {
                try {
                    $value = $record->getKeyValue($field);
                    $formatted[$field] = $value;
                } catch (\Exception $e) {
                    // Field doesn't exist or can't be accessed, set as null
                    $formatted[$field] = null;
                }
            }
        } else {
            // If no specific fields requested, try to get all available fields
            // This is a fallback - we'll try common fields but also attempt to get any field that exists
            $commonFields = [
                'First_Name', 'Last_Name', 'Email', 'Phone', 'Company', 'Account_Name',
                'Deal_Name', 'Stage', 'Amount', 'Closing_Date', 'Lead_Status', 'Lead_Source',
                'Description', 'Created_Time', 'Modified_Time', 'Owner'
            ];

            foreach ($commonFields as $field) {
                try {
                    $value = $record->getKeyValue($field);
                    if ($value !== null) {
                        $formatted[$field] = $value;
                    }
                } catch (\Exception $e) {
                    // Field doesn't exist or can't be accessed, skip it
                }
            }
        }

        return $formatted;
    }
}
