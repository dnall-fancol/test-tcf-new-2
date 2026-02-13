<?php

require_once('function.createExternalRequest.php');

class StitcherERQ
{
    public static $error = '';
    private static $cancelStatusEnumVal = 'cancel';
    private static $completeStatusEnumVal = 'complete';

    private static function init()
    {

    }

    public static function getStitcherId(array $inputFilePaths, $outputFilePath)
    {
        return self::getStitcherResponse($inputFilePaths, $outputFilePath);
    }

    private static function getStitcherResponse(array $inputFilePaths, $outputFilePath, $user = null)
    {
        self::init();
        $variables = array();
        $files = array();
        $emails = array();
        if ($user) $emails[] = array('email' => $user->email, 'name' => $user->getFullName());

        $variables['moveToLocation'] = $outputFilePath;

        foreach ($inputFilePaths as $inputFilePath) {
            $files[] = $inputFilePath;
        }

        $dataRequest = array(
            'whitepaper_name' => CLOUDFLOW_WHITEPAPER_NAME_STITCHER,
            'input_name' => CLOUDFLOW_INPUT_NAME_STITCHER,
            'variables' => $variables,
            'time_out' => CLOUDFLOW_TIME_OUT_STITCHER,
            'files' => $files,
            'cf' => array('notifications' => array('emails' => $emails)),
        );

        return createExternalRequest(
            'CloudHybridStitcher',
            $dataRequest,
            ($user) ? $user->username : 'TCF StitcherERQ::getStitcherResponse',
            'CloudHybridStitcherCheck'
        );
    }

    public static function getStitcherStatus($stitcherId)
    {
        self::init();
        $status = 'running';
        $ERQRes = mysql_query("SELECT status FROM external_requests WHERE id={$stitcherId}");
        $ERQRow = mysql_fetch_assoc($ERQRes);

        if (!$ERQRow) {
            throw new Exception('ERQ row not found for stitcherId: ' . $stitcherId);
        }

        if ($ERQRow['status'] === self::$cancelStatusEnumVal) {
            $status = 'error';
            self::$error = self::getLastERQNote($stitcherId, self::$cancelStatusEnumVal);
        } else if ($ERQRow['status'] === self::$completeStatusEnumVal) {
            $status = 'done';
        }

        return $status;
    }

    private static function getLastERQNote($ERQId, $status)
    {
        $ERQRes = mysql_query("SELECT note FROM external_request_histories WHERE external_request_id={$ERQId} and status='{$status}' ORDER BY id DESC LIMIT 1");
        $ERQRow = mysql_fetch_assoc($ERQRes);

        if ($ERQRow && $ERQRow['note']) {
            $note = $ERQRow['note'];
        } else {
            $note = '';
        }

        return $note;
    }
}
