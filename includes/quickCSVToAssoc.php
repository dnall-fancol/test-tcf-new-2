<?php

function quickCSVToAssoc($filePath)
{
    $csv = array_map('str_getcsv', file($filePath));

    if (isset($csv[0]) && isset($csv[0][0])) {
        if (mb_detect_encoding($csv[0][0]) === 'UTF-8') {
            // delete possible BOM
            // not all UTF-8 files start with these three bytes
            $csv[0][0] = preg_replace('/\x{EF}\x{BB}\x{BF}/', '', $csv[0][0]);
        }
    }

    array_walk($csv, function (&$a) use ($csv) {
        $a = array_combine($csv[0], $a);
    });

    array_shift($csv);
    return $csv;
}
