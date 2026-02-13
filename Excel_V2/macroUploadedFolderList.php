<?php

if ($handle = opendir('excel-files-macro-uploaded')) {
    while (false !== ($entry = readdir($handle))) {
        if ($entry != "." && $entry != "..") {
            echo "{$entry} <br/>";
        }
    }
    closedir($handle);
}