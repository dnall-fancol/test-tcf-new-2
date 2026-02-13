<?php

require_once('../login/loginChecker.php');
require_once('../includes/function.createExternalRequest.php');

$files = array();
$files[] = 'cloudflow://TOPPS_Cards/25TSBB/25TSBB_PDF_Hybrid/25TSBB_STERLING_SETS_AUTOGRAPHED_BOOK_CARD/25TSBB_2201A_FR/v 3/25TSBB_2201A_FR.pdf';
$files[] = 'cloudflow://TOPPS_Cards/25TSBB/25TSBB_PDF_Hybrid/25TSBB_STERLING_SETS_AUTOGRAPHED_BOOK_CARD/25TSBB_2202A_FR/v 1/25TSBB_2202A_FR.pdf';

$variables = array(
    'moveToLocation' => 'cloudflow://TOPPS_Cards/TEST_LOCATION/25TSBB_' . date('Y-m-d_H-i-s') . uniqid("_", true) . '.pdf',
);

$dataRequest = array(
    'whitepaper_name' => CLOUDFLOW_WHITEPAPER_NAME_STITCHER,
    'input_name' => CLOUDFLOW_INPUT_NAME_STITCHER,
    'variables' => $variables,
    'time_out' => CLOUDFLOW_TIME_OUT_STITCHER,
    'files' => $files,
    'cf' => array(
        'notifications' => array(
            'emails' => array(
                array('email' => $User->email, 'name' => $User->getFullName()),
            ),
        ),
    ),
);

createExternalRequest(
    'CloudHybridStitcher',
    $dataRequest,
    $User->username,
    'CloudHybridStitcherCheck'
);
