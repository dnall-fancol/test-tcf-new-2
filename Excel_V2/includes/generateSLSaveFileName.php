<?php

function generateSLSaveFileName($project, $extension, $addRandom = false)
{
    $fileName = trim("{$project['code']} {$project['coa_code']}") . ' ' . date('Ymd Hi');

    if ($addRandom === true) {
        $fileName .= " d" . rand(1, 9999);
    } else if ($addRandom) {
        $fileName .= " {$addRandom}";
    }

    return trim($fileName) . "." . $extension;
}
