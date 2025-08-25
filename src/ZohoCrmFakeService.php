<?php

namespace Asciisd\LaravelZohoCrm;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ZohoCrmFakeService
{
    protected static bool $faking = false;
    protected static array $fakeResponses = [];
    protected static array $recordStorage = [];
    protected static int $recordIdCounter = 1000000000000000000;

    /**
     * Enable faking mode
     */
    public static function fake(array $responses = []): void
    {
        static::$faking = true;
        static::$fakeResponses = $responses;
        static::$recordStorage = [];
        static::$recordIdCounter = 1000000000000000000;
    }

    /**
     * Disable faking mode
     */
    public static function stopFaking(): void
    {
        static::$faking = false;
        static::$fakeResponses = [];
        static::$recordStorage = [];
    }

    /**
     * Check if faking is enabled
     */
    public static function isFaking(): bool
    {
        return static::$faking;
    }

    /**
     * Get fake response for create operations
     */
    public static function fakeCreateResponse(string $module, array $data): array
    {
        $recordId = (string) static::$recordIdCounter++;
        
        // Store the record for later retrieval
        static::$recordStorage[$module][$recordId] = array_merge($data, [
            'id' => $recordId,
            'Created_Time' => now()->toISOString(),
            'Modified_Time' => now()->toISOString(),
            'Created_By' => ['name' => 'Test User', 'id' => '123456789'],
            'Modified_By' => ['name' => 'Test User', 'id' => '123456789'],
        ]);

        // Check for custom response
        if (isset(static::$fakeResponses['create'][$module])) {
            $customResponse = static::$fakeResponses['create'][$module];
            if (is_callable($customResponse)) {
                return $customResponse($data, $recordId);
            }
            return $customResponse;
        }

        return [
            'success' => true,
            'id' => $recordId,
            'message' => 'Record created successfully',
            'data' => $data,
        ];
    }

    /**
     * Get fake response for update operations
     */
    public static function fakeUpdateResponse(string $module, string $recordId, array $data): array
    {
        // Check for custom response
        if (isset(static::$fakeResponses['update'][$module])) {
            $customResponse = static::$fakeResponses['update'][$module];
            if (is_callable($customResponse)) {
                return $customResponse($recordId, $data);
            }
            return $customResponse;
        }

        // Update stored record if it exists
        if (isset(static::$recordStorage[$module][$recordId])) {
            static::$recordStorage[$module][$recordId] = array_merge(
                static::$recordStorage[$module][$recordId],
                $data,
                ['Modified_Time' => now()->toISOString()]
            );
        }

        return [
            'success' => true,
            'id' => $recordId,
            'message' => 'Record updated successfully',
            'data' => $data,
        ];
    }

    /**
     * Get fake response for delete operations
     */
    public static function fakeDeleteResponse(string $module, string $recordId): array
    {
        // Check for custom response
        if (isset(static::$fakeResponses['delete'][$module])) {
            $customResponse = static::$fakeResponses['delete'][$module];
            if (is_callable($customResponse)) {
                return $customResponse($recordId);
            }
            return $customResponse;
        }

        // Remove from storage
        unset(static::$recordStorage[$module][$recordId]);

        return [
            'success' => true,
            'id' => $recordId,
            'message' => 'Record deleted successfully',
        ];
    }

    /**
     * Get fake response for retrieve operations
     */
    public static function fakeRetrieveResponse(string $module, array $params = []): Collection
    {
        // Check for custom response
        if (isset(static::$fakeResponses['retrieve'][$module])) {
            $customResponse = static::$fakeResponses['retrieve'][$module];
            if (is_callable($customResponse)) {
                return collect($customResponse($params));
            }
            return collect($customResponse);
        }

        // Get stored records for this module
        $records = static::$recordStorage[$module] ?? [];
        
        // Apply filters if any
        if (isset($params['where']) && !empty($params['where'])) {
            $records = array_filter($records, function ($record) use ($params) {
                foreach ($params['where'] as $condition) {
                    // Handle both array formats: ['field', 'operator', 'value'] and ['field' => ..., 'operator' => ..., 'value' => ...]
                    if (is_array($condition) && isset($condition['field'])) {
                        $field = $condition['field'];
                        $operator = $condition['operator'];
                        $value = $condition['value'];
                    } elseif (is_array($condition) && count($condition) === 3) {
                        [$field, $operator, $value] = $condition;
                    } else {
                        continue; // Skip invalid conditions
                    }
                    
                    if (!isset($record[$field])) {
                        return false;
                    }
                    
                    switch ($operator) {
                        case '=':
                        case 'equals':
                            if ($record[$field] !== $value) {
                                return false;
                            }
                            break;
                        case '!=':
                        case 'not_equals':
                            if ($record[$field] === $value) {
                                return false;
                            }
                            break;
                        case 'contains':
                            if (strpos($record[$field], $value) === false) {
                                return false;
                            }
                            break;
                    }
                }
                return true;
            });
        }

        // Apply field selection (always include id)
        if (isset($params['fields'])) {
            $records = array_map(function ($record) use ($params) {
                $fieldsWithId = array_merge($params['fields'], ['id']);
                return array_intersect_key($record, array_flip($fieldsWithId));
            }, $records);
        }

        // Apply limit
        if (isset($params['limit'])) {
            $records = array_slice($records, 0, $params['limit'], true);
        }

        return collect(array_values($records));
    }

    /**
     * Get fake response for find operations
     */
    public static function fakeFindResponse(string $module, string $recordId, array $fields = []): ?array
    {
        // Check for custom response
        if (isset(static::$fakeResponses['find'][$module])) {
            $customResponse = static::$fakeResponses['find'][$module];
            if (is_callable($customResponse)) {
                return $customResponse($recordId, $fields);
            }
            return $customResponse;
        }

        // Get record from storage
        if (!isset(static::$recordStorage[$module]) || !isset(static::$recordStorage[$module][$recordId])) {
            return null;
        }
        
        $record = static::$recordStorage[$module][$recordId];
        
        if (!$record) {
            return null;
        }

        // Apply field selection (always include id)
        if (!empty($fields)) {
            $fieldsWithId = array_merge($fields, ['id']);
            $record = array_intersect_key($record, array_flip($fieldsWithId));
        }

        return $record;
    }

    /**
     * Generate fake records for testing
     */
    public static function generateFakeRecords(string $module, int $count = 10): array
    {
        $records = [];
        
        for ($i = 0; $i < $count; $i++) {
            $recordId = (string) static::$recordIdCounter++;
            
            $record = static::generateFakeRecordData($module, $recordId);
            
            $records[$recordId] = $record;
            static::$recordStorage[$module][$recordId] = $record;
        }
        
        return $records;
    }

    /**
     * Generate fake record data based on module
     */
    protected static function generateFakeRecordData(string $module, string $recordId): array
    {
        $baseData = [
            'id' => $recordId,
            'Created_Time' => now()->subDays(rand(1, 30))->toISOString(),
            'Modified_Time' => now()->subDays(rand(0, 5))->toISOString(),
            'Created_By' => ['name' => 'Test User', 'id' => '123456789'],
            'Modified_By' => ['name' => 'Test User', 'id' => '123456789'],
        ];

        switch ($module) {
            case 'Leads':
                return array_merge($baseData, [
                    'Last_Name' => 'Fake Lead ' . $recordId,
                    'First_Name' => 'Test',
                    'Email' => 'fake' . $recordId . '@example.com',
                    'Company' => 'Fake Company ' . $recordId,
                    'Phone' => '+1234567890',
                    'Lead_Status' => 'Not Contacted',
                    'Lead_Source' => 'Web Form',
                ]);

            case 'Contacts':
                return array_merge($baseData, [
                    'Last_Name' => 'Fake Contact ' . $recordId,
                    'First_Name' => 'Test',
                    'Email' => 'contact' . $recordId . '@example.com',
                    'Phone' => '+1234567890',
                ]);

            case 'Accounts':
                return array_merge($baseData, [
                    'Account_Name' => 'Fake Account ' . $recordId,
                    'Phone' => '+1234567890',
                    'Website' => 'https://fake' . $recordId . '.example.com',
                ]);

            case 'Deals':
                return array_merge($baseData, [
                    'Deal_Name' => 'Fake Deal ' . $recordId,
                    'Amount' => rand(1000, 100000),
                    'Stage' => 'Qualification',
                    'Closing_Date' => now()->addDays(30)->toDateString(),
                ]);

            default:
                return array_merge($baseData, [
                    'Name' => 'Fake ' . $module . ' ' . $recordId,
                ]);
        }
    }

    /**
     * Add custom fake response
     */
    public static function addFakeResponse(string $operation, string $module, $response): void
    {
        static::$fakeResponses[$operation][$module] = $response;
    }

    /**
     * Get all stored records for a module
     */
    public static function getStoredRecords(string $module): array
    {
        return static::$recordStorage[$module] ?? [];
    }

    /**
     * Clear all stored records
     */
    public static function clearStoredRecords(): void
    {
        static::$recordStorage = [];
    }

    /**
     * Assert that a record was created
     */
    public static function assertRecordCreated(string $module, array $data = []): bool
    {
        $records = static::getStoredRecords($module);
        
        if (empty($data)) {
            return !empty($records);
        }
        
        foreach ($records as $record) {
            $matches = true;
            foreach ($data as $key => $value) {
                if (!isset($record[$key]) || $record[$key] !== $value) {
                    $matches = false;
                    break;
                }
            }
            if ($matches) {
                return true;
            }
        }
        
        return false;
    }
}
