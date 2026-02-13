<?php

class DateHelpers
{
    const DEFAULT_FORMAT = "m/d/Y";
    const DEFAULT_DATE_DAY_MONTH = "01/01";

    public static function parseDate($date, $dateFormat = null, $dateDayMonthDefault = null)
    {
        if (!$dateFormat) $dateFormat = self::DEFAULT_FORMAT;
        if (!$dateDayMonthDefault) $dateDayMonthDefault = self::DEFAULT_DATE_DAY_MONTH;
        $date = trim($date);
        $date_len = strlen($date);

        // if the date string is just six numeric characters,
        // then insert slashes between each two characters for correct parsing with strtotime
        if (is_numeric($date) && ($date_len == 6 || $date_len == 8)) {
            $to_get_year = ($date_len == 6) ? 2 : 4;
            $date = substr($date, 0, 2) . "/" . substr($date, 2, 2) . "/" . substr($date, 4, $to_get_year);
        } else if ($date_len == 4 && is_numeric($date)) {
            $date = "{$dateDayMonthDefault}/{$date}";
        }

        // strtotime does not like dashes in a 6 digit date format
        if (strpos($date, "-") !== false)
            $date = str_replace("-", "/", $date);

        $ts = strtotime($date);

        if ($ts === false)
            return '';
        else
            return date($dateFormat, $ts);
    }
}
