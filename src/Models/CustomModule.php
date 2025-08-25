<?php

namespace Asciisd\LaravelZohoCrm\Models;

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\ZohoCrmRecord;
use Illuminate\Support\Collection;

class CustomModule extends ZohoCrmModel
{
    /**
     * The Zoho CRM module name (dynamic)
     */
    protected static string $module;

    /**
     * The current instance module name
     */
    protected string $instanceModule;

    /**
     * Create a new custom module instance
     */
    public function __construct(string $moduleName, array $attributes = [])
    {
        $this->instanceModule = $moduleName;
        static::$module = $moduleName;
        parent::__construct($attributes);
    }

    /**
     * Get the module name for this instance
     */
    public function getInstanceModule(): string
    {
        return $this->instanceModule;
    }

    /**
     * Get the module name for static calls
     */
    public static function getModule(): string
    {
        if (!isset(static::$module)) {
            throw new \RuntimeException('Module name not set for CustomModule');
        }
        return static::$module;
    }

    /**
     * Create a new record in the specified custom module
     */
    public static function createIn(string $moduleName, array $data): array
    {
        return ZohoCrm::createRecord($moduleName, $data);
    }

    /**
     * Find a record by ID in the specified module
     */
    public static function findIn(string $moduleName, string $id): ?ZohoCrmRecord
    {
        return ZohoCrm::Module($moduleName)->find($id);
    }

    /**
     * Get all records from the specified module
     */
    public static function allFrom(string $moduleName): Collection
    {
        return ZohoCrm::Module($moduleName)->all();
    }

    /**
     * Get the first record from the specified module
     */
    public static function firstFrom(string $moduleName): ?array
    {
        return ZohoCrm::Module($moduleName)->first();
    }

    /**
     * Start a query for the specified module
     */
    public static function queryModule(string $moduleName)
    {
        return ZohoCrm::Module($moduleName);
    }

    /**
     * Select specific fields for the specified module
     */
    public static function selectFrom(string $moduleName, array $fields)
    {
        return ZohoCrm::Module($moduleName)->select($fields);
    }

    /**
     * Add a where condition for the specified module
     */
    public static function whereIn(string $moduleName, string $field, string $operator, mixed $value)
    {
        return ZohoCrm::Module($moduleName)->where($field, $operator, $value);
    }

    /**
     * Order by a field for the specified module
     */
    public static function orderByIn(string $moduleName, string $field, string $direction = 'asc')
    {
        return ZohoCrm::Module($moduleName)->orderBy($field, $direction);
    }

    /**
     * Limit the number of results for the specified module
     */
    public static function limitIn(string $moduleName, int $limit)
    {
        return ZohoCrm::Module($moduleName)->limit($limit);
    }

    /**
     * Get paginated results for the specified module
     */
    public static function paginateFrom(string $moduleName, int $perPage = 10, int $page = 1): array
    {
        return ZohoCrm::Module($moduleName)->paginate($perPage, $page);
    }

    /**
     * Update a record in the specified module
     */
    public static function updateIn(string $moduleName, string $id, array $data): array
    {
        return ZohoCrm::updateRecord($moduleName, $id, $data);
    }

    /**
     * Delete a record from the specified module
     */
    public static function deleteFrom(string $moduleName, string $id): array
    {
        return ZohoCrm::deleteRecord($moduleName, $id);
    }

    /**
     * Save the model to Zoho CRM (override to use instance module)
     */
    public function save(): array
    {
        if ($this->exists) {
            return $this->performUpdate();
        }

        return $this->performInsert();
    }

    /**
     * Perform a model insert operation (override to use instance module)
     */
    protected function performInsert(): array
    {
        $result = ZohoCrm::createRecord($this->instanceModule, $this->attributes);

        if ($result['success']) {
            $this->exists = true;
            $this->id = $result['id'];
            $this->syncOriginal();
        }

        return $result;
    }

    /**
     * Perform a model update operation (override to use instance module)
     */
    protected function performUpdate(): array
    {
        if (!$this->id) {
            throw new \RuntimeException('Cannot update model without ID');
        }

        $dirty = $this->getDirty();
        
        if (empty($dirty)) {
            return ['success' => true, 'message' => 'No changes to save'];
        }

        $result = ZohoCrm::updateRecord($this->instanceModule, $this->id, $dirty);

        if ($result['success']) {
            $this->syncOriginal();
        }

        return $result;
    }

    /**
     * Create a new instance for a specific module
     */
    public static function for(string $moduleName): self
    {
        return new static($moduleName);
    }

    /**
     * Magic method to handle module-specific static calls
     */
    public static function __callStatic(string $method, array $parameters)
    {
        // If first parameter is a string, treat it as module name
        if (isset($parameters[0]) && is_string($parameters[0]) && !in_array($method, ['create', 'find', 'all', 'first', 'query', 'select', 'where', 'orderBy', 'limit', 'paginate', 'update', 'delete'])) {
            $moduleName = array_shift($parameters);
            return (new static($moduleName))->$method(...$parameters);
        }

        return parent::__callStatic($method, $parameters);
    }
}
