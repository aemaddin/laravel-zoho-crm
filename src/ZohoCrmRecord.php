<?php

namespace Asciisd\LaravelZohoCrm;

use ArrayAccess;
use JsonSerializable;

class ZohoCrmRecord implements ArrayAccess, JsonSerializable
{
    protected array $attributes = [];
    protected string $module;
    protected string $id;
    protected bool $exists = false;

    public function __construct(array $attributes = [], string $module = '', bool $exists = false)
    {
        $this->attributes = $attributes;
        $this->module = $module;
        $this->exists = $exists;
        
        if (isset($attributes['id'])) {
            $this->id = $attributes['id'];
        }
    }

    /**
     * Get an attribute value
     */
    public function __get(string $key)
    {
        return $this->getAttribute($key);
    }

    /**
     * Set an attribute value
     */
    public function __set(string $key, $value): void
    {
        $this->setAttribute($key, $value);
    }

    /**
     * Check if an attribute exists
     */
    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    /**
     * Get an attribute value
     */
    public function getAttribute(string $key)
    {
        return $this->attributes[$key] ?? null;
    }

    /**
     * Set an attribute value
     */
    public function setAttribute(string $key, $value): void
    {
        $this->attributes[$key] = $value;
    }

    /**
     * Get all attributes
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * Get the record ID
     */
    public function getId(): ?string
    {
        return $this->id ?? null;
    }

    /**
     * Get the module name
     */
    public function getModule(): string
    {
        return $this->module;
    }

    /**
     * Check if the record exists in Zoho
     */
    public function exists(): bool
    {
        return $this->exists;
    }

    /**
     * Update the record in Zoho CRM
     */
    public function update(array $data): bool
    {
        try {
            if (!$this->exists || !$this->getId()) {
                throw new \Exception('Cannot update a record that does not exist in Zoho CRM');
            }

            $result = ZohoCrmWrapper::updateRecord($this->module, $this->getId(), $data);

            if ($result['success']) {
                // Update local attributes
                foreach ($data as $key => $value) {
                    $this->setAttribute($key, $value);
                }
                return true;
            }

            return false;
        } catch (\Exception $e) {
            \Log::error('Record update failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete the record from Zoho CRM
     */
    public function delete(): bool
    {
        try {
            if (!$this->exists || !$this->getId()) {
                throw new \Exception('Cannot delete a record that does not exist in Zoho CRM');
            }

            $result = ZohoCrmWrapper::deleteRecord($this->module, $this->getId());

            if ($result['success']) {
                $this->exists = false;
                return true;
            }

            return false;
        } catch (\Exception $e) {
            \Log::error('Record deletion failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Refresh the record from Zoho CRM
     */
    public function refresh(): self
    {
        try {
            if (!$this->getId()) {
                return $this;
            }

            $queryBuilder = new ZohoCrmQueryBuilder($this->module);
            $freshData = $queryBuilder->find($this->getId());

            if ($freshData) {
                $this->attributes = $freshData;
                $this->exists = true;
            }

            return $this;
        } catch (\Exception $e) {
            \Log::error('Record refresh failed: ' . $e->getMessage());
            return $this;
        }
    }

    /**
     * Convert the record to an array
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    /**
     * Convert the record to JSON
     */
    public function toJson(int $options = 0): string
    {
        return json_encode($this->jsonSerialize(), $options);
    }

    /**
     * Convert the record to its JSON representation
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * ArrayAccess implementation
     */
    public function offsetExists($offset): bool
    {
        return isset($this->attributes[$offset]);
    }

    public function offsetGet($offset)
    {
        return $this->getAttribute($offset);
    }

    public function offsetSet($offset, $value): void
    {
        $this->setAttribute($offset, $value);
    }

    public function offsetUnset($offset): void
    {
        unset($this->attributes[$offset]);
    }

    /**
     * Convert to string
     */
    public function __toString(): string
    {
        return $this->toJson();
    }
}
