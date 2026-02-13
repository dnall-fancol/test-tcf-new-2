<?php
/*
Dan Nall
dnall@rex3.com
2011-06-22
Utility to parse a date (or array of dates) using PHP's strtotime.
Returns each formatted date on a new line for easy parsing via AJAX.
A blank return line indicates date could not be parsed (no error will
be given as non is returned from strtotime.)
Output format may also be specified.
Will support parsing time as well.
*/

//the default format if
define("DEFAULT_FORMAT", "Y-m-d");

//init vars
$dateIn = ""; //holds the input date(s)
$dateFormat = DEFAULT_FORMAT; //holds the format (if specified, otherwise default)

//set return type as plain text
header("Content-Type: text/plain");

//check if date input exists and store it
if (!empty($_REQUEST["date"])) {
    $dateIn = $_REQUEST["date"];
}
else {
    //exit otherwise (no input means no output)
    exit;
}

//check if format input exists and store it
if (!empty($_REQUEST["format"])) {
    $dateFormat = $_REQUEST["format"];
}

//convert date input to an array if it's not already
if (is_array($dateIn)) {
    $dateArr = $dateIn;
}
else {
    $dateArr[] = $dateIn;
}

$tsArr = array();

//attempt to convert each date to timestamp
foreach ($dateArr as $date) {
    //if the date string is just six numeric characters,
    //then insert slashes between each two characters for correct parsing with strtotime
    if (strlen($date) == 6 && is_numeric($date)) {
        $date = substr($date, 0, 2) . "/" . substr($date, 2, 2) . "/" . substr($date, 4, 2);
    }

    //strtotime does not like dashes in a 6 digit date format,
    //so replace with slashes
    if (strpos($date, "-") != -1) {
        $date = str_replace("-", "/", $date);
    }

    //convert date string to timestamp
    $tsArr[] = strtotime($date);
}

//output result of each timestamp conversion (formatted as specified)
foreach ($tsArr as $key => $ts) {
    //display empty line if conversion failed
    if ($ts === false) {
        echo "";
    }
    else {
        //display formatted date from timestamp
        echo date($dateFormat, $ts);
    }

    //separate output by new line
    //but don't add trailing new line character,
    //so that when split for parsing, there is not a blank line at the end
    if ($key < (count($tsArr) - 1)) {
        echo "\n";
    }
}
