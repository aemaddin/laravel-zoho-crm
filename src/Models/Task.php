<?php

namespace Asciisd\LaravelZohoCrm\Models;

class Task extends ZohoCrmModel
{
    /**
     * The Zoho CRM module name
     */
    protected static string $module = 'Tasks';

    /**
     * Create a new task instance
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    /**
     * Get tasks by status
     */
    public static function byStatus(string $status)
    {
        return static::where('Status', '=', $status);
    }

    /**
     * Get tasks by priority
     */
    public static function byPriority(string $priority)
    {
        return static::where('Priority', '=', $priority);
    }

    /**
     * Get overdue tasks
     */
    public static function overdue()
    {
        return static::query()
            ->where('Due_Date', '<', date('Y-m-d'))
            ->where('Status', '!=', 'Completed');
    }

    /**
     * Get tasks due today
     */
    public static function dueToday()
    {
        return static::where('Due_Date', '=', date('Y-m-d'));
    }

    /**
     * Get tasks due this week
     */
    public static function dueThisWeek()
    {
        $startOfWeek = date('Y-m-d');
        $endOfWeek = date('Y-m-d', strtotime('+7 days'));

        return static::query()
            ->where('Due_Date', '>=', $startOfWeek)
            ->where('Due_Date', '<=', $endOfWeek);
    }

    /**
     * Get high priority tasks
     */
    public static function highPriority()
    {
        return static::where('Priority', '=', 'High');
    }

    /**
     * Get completed tasks
     */
    public static function completed()
    {
        return static::where('Status', '=', 'Completed');
    }

    /**
     * Get pending tasks
     */
    public static function pending()
    {
        return static::query()
            ->where('Status', '!=', 'Completed')
            ->where('Status', '!=', 'Cancelled');
    }

    /**
     * Mark task as completed
     */
    public function markAsCompleted(): array
    {
        $this->Status = 'Completed';

        return $this->save();
    }

    /**
     * Mark task as in progress
     */
    public function markAsInProgress(): array
    {
        $this->Status = 'In Progress';

        return $this->save();
    }
}
