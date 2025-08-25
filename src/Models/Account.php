<?php

namespace Asciisd\LaravelZohoCrm\Models;

class Account extends ZohoCrmModel
{
    /**
     * The Zoho CRM module name
     */
    protected static string $module = 'Accounts';

    /**
     * Create a new account instance
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    /**
     * Get accounts by type
     */
    public static function byType(string $type)
    {
        return static::where('Account_Type', '=', $type);
    }

    /**
     * Get accounts by industry
     */
    public static function byIndustry(string $industry)
    {
        return static::where('Industry', '=', $industry);
    }

    /**
     * Get large accounts (above specified revenue)
     */
    public static function large(int $minRevenue = 10000000)
    {
        return static::where('Annual_Revenue', '>=', $minRevenue);
    }

    /**
     * Get enterprise accounts (above specified employee count)
     */
    public static function enterprise(int $minEmployees = 500)
    {
        return static::where('Employees', '>=', $minEmployees);
    }

    /**
     * Get customers
     */
    public static function customers()
    {
        return static::where('Account_Type', '=', 'Customer');
    }

    /**
     * Get prospects
     */
    public static function prospects()
    {
        return static::where('Account_Type', '=', 'Prospect');
    }

    /**
     * Get partners
     */
    public static function partners()
    {
        return static::where('Account_Type', '=', 'Partner');
    }

    /**
     * Get all contacts for this account
     */
    public function contacts()
    {
        if (! $this->exists) {
            throw new \RuntimeException('Cannot get contacts for unsaved account');
        }

        return Contact::byAccount($this->getId());
    }

    /**
     * Get all deals for this account
     */
    public function deals()
    {
        if (! $this->exists) {
            throw new \RuntimeException('Cannot get deals for unsaved account');
        }

        return Deal::byAccount($this->getId());
    }
}
