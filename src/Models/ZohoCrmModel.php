<?php

namespace Asciisd\LaravelZohoCrm\Models;

use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use Asciisd\LaravelZohoCrm\ZohoCrmRecord;
use Illuminate\Support\Collection;

abstract class ZohoCrmModel
{
    /**
     * The Zoho CRM module name
     */
    protected static string $module;

    /**
     * The attributes for the model
     */
    protected array $attributes = [];

    /**
     * The original attributes for the model
     */
    protected array $original = [];

    /**
     * Indicates if the model exists in Zoho CRM
     */
    protected bool $exists = false;

    /**
     * The model's record ID
     */
    protected ?string $id = null;

    /**
     * Create a new model instance
     */
    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    /**
     * Get the module name for this model
     */
    public static function getModule(): string
    {
        return static::$module;
    }

    /**
     * Create a new record in Zoho CRM
     */
    public static function create(array $data): array
    {
        return ZohoCrm::createRecord(static::getModule(), $data);
    }

    /**
     * Find a record by ID
     */
    public static function find(string $id): ?ZohoCrmRecord
    {
        return ZohoCrm::Module(static::getModule())->find($id);
    }

    /**
     * Get all records
     */
    public static function all(): Collection
    {
        return ZohoCrm::Module(static::getModule())->all();
    }

    /**
     * Get the first record
     */
    public static function first(): ?array
    {
        return ZohoCrm::Module(static::getModule())->first();
    }

    /**
     * Start a query for this module
     */
    public static function query()
    {
        return ZohoCrm::Module(static::getModule());
    }

    /**
     * Select specific fields
     */
    public static function select(array $fields)
    {
        return ZohoCrm::Module(static::getModule())->select($fields);
    }

    /**
     * Select extended fields (includes commonly missed fields like Website)
     */
    public static function selectExtended()
    {
        return ZohoCrm::Module(static::getModule())->selectExtended();
    }

    /**
     * Add a where condition
     */
    public static function where(string $field, string $operator, mixed $value)
    {
        return ZohoCrm::Module(static::getModule())->where($field, $operator, $value);
    }

    /**
     * Order by a field
     */
    public static function orderBy(string $field, string $direction = 'asc')
    {
        return ZohoCrm::Module(static::getModule())->orderBy($field, $direction);
    }

    /**
     * Limit the number of results
     */
    public static function limit(int $limit)
    {
        return ZohoCrm::Module(static::getModule())->limit($limit);
    }

    /**
     * Get paginated results
     */
    public static function paginate(int $perPage = 10, int $page = 1): array
    {
        return ZohoCrm::Module(static::getModule())->paginate($perPage, $page);
    }

    /**
     * Update a record
     */
    public static function update(string $id, array $data): array
    {
        return ZohoCrm::updateRecord(static::getModule(), $id, $data);
    }

    /**
     * Delete a record
     */
    public static function delete(string $id): array
    {
        return ZohoCrm::deleteRecord(static::getModule(), $id);
    }

    /**
     * Fill the model with an array of attributes
     */
    public function fill(array $attributes): self
    {
        foreach ($attributes as $key => $value) {
            $this->setAttribute($key, $value);
        }

        return $this;
    }

    /**
     * Set a given attribute on the model
     */
    public function setAttribute(string $key, mixed $value): self
    {
        $this->attributes[$key] = $value;

        return $this;
    }

    /**
     * Get an attribute from the model
     */
    public function getAttribute(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    /**
     * Dynamically retrieve attributes on the model
     */
    public function __get(string $key): mixed
    {
        return $this->getAttribute($key);
    }

    /**
     * Dynamically set attributes on the model
     */
    public function __set(string $key, mixed $value): void
    {
        $this->setAttribute($key, $value);
    }

    /**
     * Determine if an attribute exists on the model
     */
    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    /**
     * Unset an attribute on the model
     */
    public function __unset(string $key): void
    {
        unset($this->attributes[$key]);
    }

    /**
     * Save the model to Zoho CRM
     */
    public function save(): array
    {
        if ($this->exists) {
            return $this->performUpdate();
        }

        return $this->performInsert();
    }

    /**
     * Perform a model insert operation
     */
    protected function performInsert(): array
    {
        $result = static::create($this->attributes);

        if ($result['success']) {
            $this->exists = true;
            $this->id = $result['id'];
            $this->syncOriginal();
        }

        return $result;
    }

    /**
     * Perform a model update operation
     */
    protected function performUpdate(): array
    {
        if (! $this->id) {
            throw new \RuntimeException('Cannot update model without ID');
        }

        $dirty = $this->getDirty();

        if (empty($dirty)) {
            return ['success' => true, 'message' => 'No changes to save'];
        }

        $result = static::update($this->id, $dirty);

        if ($result['success']) {
            $this->syncOriginal();
        }

        return $result;
    }

    /**
     * Get the attributes that have been changed since last sync
     */
    public function getDirty(): array
    {
        $dirty = [];

        foreach ($this->attributes as $key => $value) {
            if (! array_key_exists($key, $this->original) || $value !== $this->original[$key]) {
                $dirty[$key] = $value;
            }
        }

        return $dirty;
    }

    /**
     * Sync the original attributes with the current
     */
    public function syncOriginal(): self
    {
        $this->original = $this->attributes;

        return $this;
    }

    /**
     * Determine if the model exists in Zoho CRM
     */
    public function exists(): bool
    {
        return $this->exists;
    }

    /**
     * Get the model's ID
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * Set the model's ID
     */
    public function setId(string $id): self
    {
        $this->id = $id;
        $this->exists = true;

        return $this;
    }

    /**
     * Convert the model to an array
     */
    public function toArray(): array
    {
        $array = $this->attributes;

        if ($this->id) {
            $array['id'] = $this->id;
        }

        return $array;
    }

    /**
     * Convert the model to JSON
     */
    public function toJson(int $options = 0): string
    {
        return json_encode($this->toArray(), $options);
    }

    /**
     * Handle dynamic static method calls into the model
     */
    public static function __callStatic(string $method, array $parameters)
    {
        return (new static)->$method(...$parameters);
    }
}
