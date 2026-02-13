<?php
class PSDate {
    /**
     * @param string $dateIn
     * @param string $format
     * @return string
     */
    public static function display($dateIn, $format = 'm/d/y') {
        if(!self::exists($dateIn)) return '';
        return date($format, strtotime($dateIn));
    }

    /**
     * @param string $dateIn
     * @return bool
     */
    public static function exists($dateIn) {
        if($dateIn && $dateIn !== '0000-00-00 00:00:00' && $dateIn !== '0000-00-00' && strtotime($dateIn)) {
            return true;
        }
        return false;
    }

    private static $holidays = array(
        '01-01',
        '05-27',
        '07-04',
        '09-02',
        '11-28',
        '12-25',
    );

    private static $holidaysWithYear = array();

    private static function getHolidaysWithYear($year) {
        if(isset(self::$holidaysWithYear[$year])) return self::$holidaysWithYear[$year];
        self::$holidaysWithYear[$year] = self::$holidays;
        foreach(self::$holidaysWithYear[$year] as &$holiday) {
            $holiday = $year.'-'.$holiday;
        }
        return self::$holidaysWithYear[$year];
    }

    public static function calculateStartDateUsingEndAndDuration($endDt, $duration) {
        $endMod = new DateTime($endDt);
        $endYear = $endMod->format('Y');

        $holidays = self::getHolidaysWithYear($endYear);

        $durationUsed = 1;
        while($durationUsed <= $duration) {
            $endMod->modify('-1 day');
            $currDay = $endMod->format('D');

            if(in_array($endMod->format('Y-m-d'), $holidays)
                || $currDay == 'Sat'
                || $currDay == 'Sun') {
                continue;
            } else {
                $durationUsed++;
            }
        }

        return $endMod->format('Y-m-d');
    }

    public static function calculateNumDaysBetweenDates($start, $end) {
        $start = new DateTime($start);
        $end = new DateTime($end);
        $endYear = $end->format('Y');
        $end->modify('+1 day');
        $interval = $end->diff($start);
        $days = $interval->days;
        $period = new DatePeriod($start, new DateInterval('P1D'), $end);

        $holidays = self::getHolidaysWithYear($endYear);

        foreach($period as $dt) {
            $curr = $dt->format('D');

            if(in_array($dt->format('Y-m-d'), $holidays)) {
                $days--;
            } else if($curr == 'Sat' || $curr == 'Sun') {
                $days--;
            }
        }

        return $days;
    }

    public static function daysTextString($num) {
        $num = intval($num);

        if(!$num) {
            return '0 days';
        } else if($num === 1) {
            return '1 day';
        } else {
            return $num.' days';
        }
    }
}
