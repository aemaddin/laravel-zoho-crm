<?php

namespace Asciisd\LaravelZohoCrm\Models;

class Event extends ZohoCrmModel
{
    /**
     * The Zoho CRM module name
     */
    protected static string $module = 'Events';

    /**
     * Create a new event instance
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    /**
     * Get upcoming events
     */
    public static function upcoming()
    {
        return static::where('Start_DateTime', '>=', date('Y-m-d H:i:s'));
    }

    /**
     * Get past events
     */
    public static function past()
    {
        return static::where('End_DateTime', '<', date('Y-m-d H:i:s'));
    }

    /**
     * Get events for today
     */
    public static function today()
    {
        $today = date('Y-m-d');
        return static::query()
            ->where('Start_DateTime', '>=', $today . ' 00:00:00')
            ->where('Start_DateTime', '<=', $today . ' 23:59:59');
    }

    /**
     * Get events for this week
     */
    public static function thisWeek()
    {
        $startOfWeek = date('Y-m-d H:i:s');
        $endOfWeek = date('Y-m-d H:i:s', strtotime('+7 days'));

        return static::query()
            ->where('Start_DateTime', '>=', $startOfWeek)
            ->where('Start_DateTime', '<=', $endOfWeek);
    }

    /**
     * Get events in date range
     */
    public static function between(string $startDate, string $endDate)
    {
        return static::query()
            ->where('Start_DateTime', '>=', $startDate)
            ->where('End_DateTime', '<=', $endDate);
    }

    /**
     * Get events by location
     */
    public static function atLocation(string $location)
    {
        return static::where('Location', 'contains', $location);
    }
}
