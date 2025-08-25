<?php

namespace Asciisd\LaravelZohoCrm\Models;

class Deal extends ZohoCrmModel
{
    /**
     * The Zoho CRM module name
     */
    protected static string $module = 'Deals';

    /**
     * Create a new deal instance
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    /**
     * Get deals by stage
     */
    public static function byStage(string $stage)
    {
        return static::where('Stage', '=', $stage);
    }

    /**
     * Get deals by account
     */
    public static function byAccount(string $accountId)
    {
        return static::where('Account_Name', '=', $accountId);
    }

    /**
     * Get deals above specified amount
     */
    public static function aboveAmount(float $amount)
    {
        return static::where('Amount', '>=', $amount);
    }

    /**
     * Get deals closing in date range
     */
    public static function closingBetween(string $startDate, string $endDate)
    {
        return static::query()
            ->where('Closing_Date', '>=', $startDate)
            ->where('Closing_Date', '<=', $endDate);
    }

    /**
     * Get open deals
     */
    public static function open()
    {
        return static::query()
            ->where('Stage', '!=', 'Closed Won')
            ->where('Stage', '!=', 'Closed Lost');
    }

    /**
     * Get won deals
     */
    public static function won()
    {
        return static::where('Stage', '=', 'Closed Won');
    }

    /**
     * Get lost deals
     */
    public static function lost()
    {
        return static::where('Stage', '=', 'Closed Lost');
    }

    /**
     * Get deals in qualification stage
     */
    public static function qualification()
    {
        return static::where('Stage', '=', 'Qualification');
    }

    /**
     * Get deals in proposal stage
     */
    public static function proposal()
    {
        return static::where('Stage', '=', 'Proposal/Price Quote');
    }

    /**
     * Advance deal to next stage
     */
    public function advanceStage(string $newStage): array
    {
        $stageProgression = [
            'Qualification' => 25,
            'Needs Analysis' => 50,
            'Value Proposition' => 60,
            'Proposal/Price Quote' => 75,
            'Negotiation/Review' => 90,
            'Closed Won' => 100,
            'Closed Lost' => 0,
        ];

        if (! isset($stageProgression[$newStage])) {
            return ['success' => false, 'message' => 'Invalid stage'];
        }

        $this->Stage = $newStage;
        $this->Probability = $stageProgression[$newStage];

        // Add closing date for won deals
        if ($newStage === 'Closed Won') {
            $this->Closing_Date = date('Y-m-d');
        }

        return $this->save();
    }

    /**
     * Calculate weighted value (amount * probability)
     */
    public function getWeightedValue(): float
    {
        $amount = $this->Amount ?? 0;
        $probability = $this->Probability ?? 0;

        return ($amount * $probability) / 100;
    }

    /**
     * Mark deal as won
     */
    public function markAsWon(): array
    {
        return $this->advanceStage('Closed Won');
    }

    /**
     * Mark deal as lost
     */
    public function markAsLost(): array
    {
        return $this->advanceStage('Closed Lost');
    }
}
