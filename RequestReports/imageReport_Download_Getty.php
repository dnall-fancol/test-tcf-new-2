<?php

if (isset($_GET['file']) && !empty($_GET['file'])) {
    $filename = basename($_GET['file']);
    $filepath = './misc-files/getty-reports/' . $filename;

    if (pathinfo($filename, PATHINFO_EXTENSION) !== 'xls') {
        http_response_code(403);
        die('Invalid file type');
    }

    if (file_exists($filepath)) {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');

        readfile($filepath);

        //-- unlink($filepath);

        exit;
    } else {
        http_response_code(404);
        die('File not found');
    }
} else {
    http_response_code(400);
    die('No file specified');
}
?>