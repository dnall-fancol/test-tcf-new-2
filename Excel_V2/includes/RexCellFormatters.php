<?php

class RexCellFormatters
{
    public static function decimalToPercent($num, $decimals = 0)
    {
        return number_format($num * 100, $decimals);
    }

    public static function numberAddComma($num, $decimals = 0)
    {
        return number_format($num, $decimals);
    }
}
