<?php
class PSIsBool {
    private static $defaultResultOptions = array('Yes', 'No');

    /**
     * @param int|string|null|bool $value
     * @param array|null $resultOptions
     * @return string
     */
    public static function boolText($value, $resultOptions = null) {
        if(!$resultOptions || count($resultOptions) !== 2 || !isset($resultOptions[0]) || !isset($resultOptions[1])) {
            $resultOptions = self::$defaultResultOptions;
        }

        if(empty($value)) {
            return $resultOptions[1];
        } else {
            return $resultOptions[0];
        }
    }
}
