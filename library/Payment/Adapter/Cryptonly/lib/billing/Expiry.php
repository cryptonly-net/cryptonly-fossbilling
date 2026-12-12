<?php

namespace Cryptonly\Billing;

class Expiry
{
    const MIN_MINUTES = 15;
    const MAX_MINUTES = 43200;

    /**
     * Minutes until the end of the due date, clamped to 15 minutes .. 30 days.
     * Null leaves the expiry to the API default (24 hours): no usable due date,
     * or the due date has passed. Billing panels keep overdue invoices payable,
     * so an overdue invoice must still get a payment link.
     *
     * @param string   $dueDate YYYY-MM-DD
     * @param int|null $now
     * @return int|null
     */
    public static function fromDueDate($dueDate, $now = null)
    {
        $dueDate = trim((string) $dueDate);

        if ($dueDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            return null;
        }

        $dueEnd = strtotime($dueDate . ' 23:59:59');

        if ($dueEnd === false) {
            return null;
        }

        $nowTs = $now !== null ? (int) $now : time();

        if ($dueEnd < $nowTs) {
            return null;
        }

        $minutes = (int) ceil(($dueEnd - $nowTs) / 60);

        return max(self::MIN_MINUTES, min(self::MAX_MINUTES, $minutes));
    }

    /**
     * @param string[] $dueDates
     * @param int|null $now
     * @return int|null
     */
    public static function fromEarliestDueDate(array $dueDates, $now = null)
    {
        $earliest = null;

        foreach ($dueDates as $dueDate) {
            $dueDate = trim((string) $dueDate);

            if ($dueDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
                continue;
            }

            if ($earliest === null || $dueDate < $earliest) {
                $earliest = $dueDate;
            }
        }

        if ($earliest === null) {
            return null;
        }

        return self::fromDueDate($earliest, $now);
    }
}
