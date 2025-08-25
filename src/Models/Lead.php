<?php

namespace Asciisd\LaravelZohoCrm\Models;

class Lead extends ZohoCrmModel
{
    /**
     * The Zoho CRM module name
     */
    protected static string $module = 'Leads';

    /**
     * Create a new lead instance
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    /**
     * Convert the lead to a contact
     */
    public function convertToContact(array $accountData = []): array
    {
        if (! $this->exists) {
            throw new \RuntimeException('Cannot convert unsaved lead');
        }

        // Create account if data provided
        $accountId = null;
        if (! empty($accountData)) {
            $accountResult = Account::create($accountData);
            if ($accountResult['success']) {
                $accountId = $accountResult['id'];
            }
        }

        // Create contact from lead data
        $contactData = [
            'Last_Name' => $this->Last_Name,
            'First_Name' => $this->First_Name ?? '',
            'Email' => $this->Email ?? '',
            'Phone' => $this->Phone ?? '',
            'Title' => $this->Designation ?? '',
        ];

        if ($accountId) {
            $contactData['Account_Name'] = $accountId;
        }

        $contactResult = Contact::create($contactData);

        if ($contactResult['success']) {
            // Update lead status to converted
            $this->Lead_Status = 'Converted';
            $this->save();

            return [
                'success' => true,
                'contact_id' => $contactResult['id'],
                'account_id' => $accountId,
                'lead_id' => $this->getId(),
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to create contact',
        ];
    }

    /**
     * Get qualified leads
     */
    public static function qualified()
    {
        return static::where('Lead_Status', '=', 'Qualified');
    }

    /**
     * Get leads by source
     */
    public static function bySource(string $source)
    {
        return static::where('Lead_Source', '=', $source);
    }

    /**
     * Get leads by industry
     */
    public static function byIndustry(string $industry)
    {
        return static::where('Industry', '=', $industry);
    }

    /**
     * Get high-value leads (above specified revenue)
     */
    public static function highValue(int $minRevenue = 1000000)
    {
        return static::where('Annual_Revenue', '>=', $minRevenue);
    }
}
