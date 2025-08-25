<?php

namespace Asciisd\LaravelZohoCrm\Models;

class Call extends ZohoCrmModel
{
    /**
     * The Zoho CRM module name
     */
    protected static string $module = 'Calls';

    /**
     * Create a new call instance
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    /**
     * Get calls by type
     */
    public static function byType(string $type)
    {
        return static::where('Call_Type', '=', $type);
    }

    /**
     * Get outbound calls
     */
    public static function outbound()
    {
        return static::where('Call_Type', '=', 'Outbound');
    }

    /**
     * Get inbound calls
     */
    public static function inbound()
    {
        return static::where('Call_Type', '=', 'Inbound');
    }

    /**
     * Get calls by result
     */
    public static function byResult(string $result)
    {
        return static::where('Call_Result', '=', $result);
    }

    /**
     * Get successful calls
     */
    public static function successful()
    {
        return static::where('Call_Result', '=', 'Interested');
    }

    /**
     * Get calls scheduled for today
     */
    public static function scheduledToday()
    {
        $today = date('Y-m-d');
        return static::query()
            ->where('Call_Start_Time', '>=', $today . ' 00:00:00')
            ->where('Call_Start_Time', '<=', $today . ' 23:59:59');
    }

    /**
     * Get completed calls
     */
    public static function completed()
    {
        return static::where('Call_Result', '!=', '');
    }
}
