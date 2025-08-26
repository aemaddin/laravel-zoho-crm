<?php

namespace Asciisd\LaravelZohoCrm;

use com\zoho\crm\api\HeaderMap;
use com\zoho\crm\api\ParameterMap;
use com\zoho\crm\api\record\GetRecordsParam;
use com\zoho\crm\api\record\SearchRecordsParam;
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
        // Don't set default fields - let the API return all available fields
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
            'has_more' => $records->count() === $perPage,
        ];
    }

    /**
     * Find a record by ID
     */
    public function find(string $id): ?ZohoCrmRecord
    {
        // Check if faking is enabled
        if (ZohoCrmFakeService::isFaking()) {
            // Pass the selected fields (empty array means all fields)
            $fieldsToRetrieve = $this->fields;
            $recordData = ZohoCrmFakeService::fakeFindResponse($this->module, $id, $fieldsToRetrieve);

            if ($recordData) {
                return new ZohoCrmRecord($recordData, $this->module, true);
            }

            return null;
        }

        try {
            $service = app(ZohoCrmService::class);
            $service->initialize();

            $paramInstance = new ParameterMap;
            $headerInstance = new HeaderMap;

            // Set fields - if not specified, get all available fields for the module
            if (! empty($this->fields)) {
                $fieldsToRequest = implode(',', $this->fields);
                $paramInstance->add(GetRecordsParam::fields(), $fieldsToRequest);
                \Log::info('ZohoCRM find() - Using selected fields: '.$fieldsToRequest);
            } else {
                // Get all available fields for this module
                $allFields = $this->getAllModuleFields();
                if (! empty($allFields)) {
                    $fieldsToRequest = implode(',', $allFields);
                    $paramInstance->add(GetRecordsParam::fields(), $fieldsToRequest);
                    \Log::info('ZohoCRM find() - Using all common fields: '.$fieldsToRequest);
                } else {
                    \Log::info('ZohoCRM find() - No fields specified, using API defaults');
                }
            }

            $response = $service->records($this->module)->getRecord($id, $paramInstance, $headerInstance);

            if ($response->isExpected()) {
                $responseWrapper = $response->getObject();

                if ($responseWrapper && method_exists($responseWrapper, 'getData')) {
                    $records = $responseWrapper->getData();

                    if (! empty($records)) {
                        $formattedData = $this->formatRecord($records[0]);

                        return new ZohoCrmRecord($formattedData, $this->module, true);
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            \Log::error('Find method error: '.$e->getMessage());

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
            'value' => $value,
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
        // Check if faking is enabled
        if (ZohoCrmFakeService::isFaking()) {
            $params = [
                'fields' => $this->fields,
                'where' => $this->conditions,
                'limit' => $this->perPage,
                'sort_by' => $this->sortBy,
                'sort_order' => $this->sortOrder,
            ];

            return ZohoCrmFakeService::fakeRetrieveResponse($this->module, $params);
        }

        try {
            $service = app(ZohoCrmService::class);
            $service->initialize();

            $paramInstance = new ParameterMap;
            $headerInstance = new HeaderMap;

            // If we have where conditions, use searchRecords instead of getRecords
            if (! empty($this->conditions)) {
                return $this->executeSearchQuery($service, $paramInstance, $headerInstance);
            }

            // Set pagination
            if ($this->perPage) {
                $paramInstance->add(GetRecordsParam::perPage(), $this->perPage);
            }

            if ($this->page) {
                $paramInstance->add(GetRecordsParam::page(), $this->page);
            }

            // Set fields - if not specified, get all available fields for the module
            if (! empty($this->fields)) {
                $paramInstance->add(GetRecordsParam::fields(), implode(',', $this->fields));
            } else {
                // Get all available fields for this module
                $allFields = $this->getAllModuleFields();
                if (! empty($allFields)) {
                    $paramInstance->add(GetRecordsParam::fields(), implode(',', $allFields));
                }
            }

            // Set sorting
            if ($this->sortBy) {
                $sortField = $this->sortBy;
                if ($this->sortOrder === 'desc') {
                    $sortField = '-'.$sortField;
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

                    if (! empty($actionResponses)) {
                        $actionResponse = $actionResponses[0];
                        if ($actionResponse->getStatus()->getValue() === 'success') {
                            return [
                                'success' => true,
                                'id' => $id,
                                'message' => 'Record updated successfully',
                                'data' => $data,
                            ];
                        }
                    }
                }
            }

            return [
                'success' => false,
                'message' => 'Failed to update record',
                'errors' => [],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Exception occurred: '.$e->getMessage(),
                'errors' => [],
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

                    if (! empty($actionResponses)) {
                        $actionResponse = $actionResponses[0];
                        if ($actionResponse->getStatus()->getValue() === 'success') {
                            return [
                                'success' => true,
                                'id' => $id,
                                'message' => 'Record deleted successfully',
                            ];
                        }
                    }
                }
            }

            return [
                'success' => false,
                'message' => 'Failed to delete record',
                'errors' => [],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Exception occurred: '.$e->getMessage(),
                'errors' => [],
            ];
        }
    }

    /**
     * Format a record for consistent output
     */
    protected function formatRecord($record): array
    {
        $formatted = [
            'id' => $record->getId(),
        ];

        // If specific fields were requested, only get those fields
        if (! empty($this->fields)) {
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
                'Description', 'Created_Time', 'Modified_Time', 'Owner',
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

    /**
     * Execute search query with where conditions
     */
    private function executeSearchQuery($service, $paramInstance, $headerInstance): Collection
    {
        // Build search criteria from conditions
        $criteria = $this->buildSearchCriteria();
        $paramInstance->add(SearchRecordsParam::criteria(), $criteria);

        // Set fields for search - if not specified, get all available fields for the module
        if (! empty($this->fields)) {
            $paramInstance->add(SearchRecordsParam::fields(), implode(',', $this->fields));
        } else {
            // Get all available fields for this module
            $allFields = $this->getAllModuleFields();
            if (! empty($allFields)) {
                $paramInstance->add(SearchRecordsParam::fields(), implode(',', $allFields));
            }
        }

        // Set pagination for search
        if ($this->perPage) {
            $paramInstance->add(SearchRecordsParam::perPage(), $this->perPage);
        }

        if ($this->page) {
            $paramInstance->add(SearchRecordsParam::page(), $this->page);
        }

        // Make the search API call
        $response = $service->records($this->module)->searchRecords($paramInstance, $headerInstance);

        if ($response->isExpected()) {
            $responseWrapper = $response->getObject();

            if ($responseWrapper && method_exists($responseWrapper, 'getData')) {
                $records = $responseWrapper->getData();

                if (! empty($records)) {
                    $formattedRecords = [];
                    foreach ($records as $record) {
                        $formattedRecords[] = $this->formatRecord($record);
                    }

                    return collect($formattedRecords);
                }
            }
        }

        return collect([]);
    }

    /**
     * Build search criteria string from conditions
     */
    private function buildSearchCriteria(): string
    {
        $criteriaArray = [];

        foreach ($this->conditions as $condition) {
            $field = $condition['field'];
            $operator = $condition['operator'];
            $value = $condition['value'];

            // Convert operator to Zoho format
            switch ($operator) {
                case '=':
                case 'equals':
                    $criteriaArray[] = "({$field}:equals:{$value})";
                    break;
                case '!=':
                case 'not_equal':
                    $criteriaArray[] = "({$field}:not_equal:{$value})";
                    break;
                case 'like':
                case 'contains':
                    $criteriaArray[] = "({$field}:contains:{$value})";
                    break;
                case 'starts_with':
                    $criteriaArray[] = "({$field}:starts_with:{$value})";
                    break;
                case 'ends_with':
                    $criteriaArray[] = "({$field}:ends_with:{$value})";
                    break;
                case '>':
                case 'greater_than':
                    $criteriaArray[] = "({$field}:greater_than:{$value})";
                    break;
                case '<':
                case 'less_than':
                    $criteriaArray[] = "({$field}:less_than:{$value})";
                    break;
                case '>=':
                case 'greater_equal':
                    $criteriaArray[] = "({$field}:greater_equal:{$value})";
                    break;
                case '<=':
                case 'less_equal':
                    $criteriaArray[] = "({$field}:less_equal:{$value})";
                    break;
                default:
                    // Default to equals
                    $criteriaArray[] = "({$field}:equals:{$value})";
                    break;
            }
        }

        // Join multiple conditions with AND
        return implode('and', $criteriaArray);
    }

    /**
     * Select extended fields for the current module (includes commonly missed fields like Website)
     */
    public function selectExtended(): self
    {
        $extendedFields = $this->getExtendedModuleFields();

        return $this->select($extendedFields);
    }

    /**
     * Get commonly used fields for the current module (includes Website and other important fields)
     */
    protected function getAllModuleFields(): array
    {
        return $this->getExtendedModuleFields();
    }

    /**
     * Get extended field list for each module
     */
    protected function getExtendedModuleFields(): array
    {
        // Define commonly used fields for each module
        $commonFields = [
            'Leads' => [
                'First_Name', 'Last_Name', 'Email', 'Phone', 'Mobile', 'Website',
                'Company', 'Lead_Source', 'Lead_Status', 'Created_Time', 'Modified_Time', 'Owner',
            ],
            'Contacts' => [
                'Owner', 'First_Name', 'Last_Name', 'Account_Name', 'Email', 'Phone',
                'Mobile', 'Title', 'Department', 'Created_By', 'Modified_By', 'Created_Time',
                'Modified_Time',
            ],
            'Accounts' => [
                'Owner', 'Account_Name', 'Account_Type', 'Industry', 'Annual_Revenue',
                'Phone', 'Website', 'Email', 'Description', 'Created_By', 'Modified_By',
                'Created_Time', 'Modified_Time',
            ],
            'Deals' => [
                'Owner', 'Deal_Name', 'Account_Name', 'Type', 'Lead_Source', 'Amount',
                'Closing_Date', 'Stage', 'Probability', 'Expected_Revenue', 'Campaign_Source',
                'Contact_Name', 'Description', 'Created_By', 'Modified_By', 'Created_Time',
                'Modified_Time',
            ],
            'Tasks' => [
                'Owner', 'Subject', 'Due_Date', 'Contact_Name', 'Account_Name', 'Status',
                'Priority', 'Send_Notification_Email', 'Description', 'Created_By',
                'Modified_By', 'Created_Time', 'Modified_Time',
            ],
            'Events' => [
                'Owner', 'Event_Title', 'Start_DateTime', 'End_DateTime', 'Description',
                'Participants', 'Location', 'Created_By', 'Modified_By', 'Created_Time',
                'Modified_Time',
            ],
            'Calls' => [
                'Owner', 'Subject', 'Call_Type', 'Call_Start_Time', 'Call_Duration',
                'Description', 'Created_By', 'Modified_By', 'Created_Time', 'Modified_Time',
            ],
        ];

        return $commonFields[$this->module] ?? [];
    }
}
