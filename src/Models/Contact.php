<?php

namespace Asciisd\LaravelZohoCrm\Models;

class Contact extends ZohoCrmModel
{
    /**
     * The Zoho CRM module name
     */
    protected static string $module = 'Contacts';

    /**
     * Create a new contact instance
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    /**
     * Get contacts by account
     */
    public static function byAccount(string $accountId)
    {
        return static::where('Account_Name', '=', $accountId);
    }

    /**
     * Get contacts by title
     */
    public static function byTitle(string $title)
    {
        return static::where('Title', 'contains', $title);
    }

    /**
     * Get decision makers
     */
    public static function decisionMakers()
    {
        return static::query()
            ->where('Title', 'contains', 'Director')
            ->where('Title', 'contains', 'VP')
            ->where('Title', 'contains', 'President')
            ->where('Title', 'contains', 'CEO');
    }

    /**
     * Get contacts in specific city
     */
    public static function inCity(string $city)
    {
        return static::where('Mailing_City', '=', $city);
    }

    /**
     * Get contacts by department
     */
    public static function byDepartment(string $department)
    {
        return static::where('Department', '=', $department);
    }

    /**
     * Update contact role
     */
    public function updateRole(string $role): array
    {
        $roleMapping = [
            'decision_maker' => [
                'Title' => 'Decision Maker',
                'Contact_Role' => 'Decision Maker',
                'Priority' => 'High',
            ],
            'influencer' => [
                'Title' => 'Influencer',
                'Contact_Role' => 'Influencer',
                'Priority' => 'Medium',
            ],
            'user' => [
                'Title' => 'End User',
                'Contact_Role' => 'End User',
                'Priority' => 'Low',
            ],
        ];

        if (! isset($roleMapping[$role])) {
            return ['success' => false, 'message' => 'Invalid role'];
        }

        foreach ($roleMapping[$role] as $field => $value) {
            $this->setAttribute($field, $value);
        }

        return $this->save();
    }
}
