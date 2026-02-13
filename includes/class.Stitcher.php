<?php

require_once('lib.CloudFlow.php');

class Stitcher
{
    public static $session = null;
    public static $jacket = null;
    public static $error = '';

    private function init() {
      if (is_null(self::$session)) {
        \cloudflow\api_helper::set_address(CLOUDFLOW_ADDRESS);
        $options = array('password' => CLOUDFLOW_PASSWORD);
        self::$session = \cloudflow\auth\create_session(CLOUDFLOW_USERNAME, $options);
        \cloudflow\api_helper::set_session(self::$session['session']);
      }
    }

    public static function getStitcherId(Array $inputFilePaths, $outputFilePath) {
      self::init();

      $stitcherResponse = self::getStitcherResponse($inputFilePaths, $outputFilePath);
      //todo: handle catastrophic failure
      if (empty($stitcherResponse['jacket_id'])) {
        throw new Exception('Stitcher Response Error: ' . print_r($stitcherResponse, 1));
      }

      return $stitcherResponse['jacket_id'];
    }

    // Stitcher::
    public static function getStitcherResponse(Array $inputFilePaths, $outputFilePath) {
      self::init();

      $variables['moveToLocation'] = 'file:' . str_replace('\\', '/', $outputFilePath);
// var_dump($variables);die();

      $files = array();
      foreach ($inputFilePaths as $inputFilePath) {
        $inputFilePath = 'file:' . str_replace('\\', '/', $inputFilePath);
        $files[] = $inputFilePath;
      }
// var_dump($files );die();

      $stitcherResponse = \cloudflow\hub
          \process_from_whitepaper_with_files_and_variables(CLOUDFLOW_WHITEPAPER_NAME_STITCHER, 
                                    CLOUDFLOW_INPUT_NAME_STITCHER, 
                                    $files, $variables, 
                                    CLOUDFLOW_TIME_OUT_STITCHER);

      return $stitcherResponse;
    }

    public static function getStitcherStatus($stitcherId) {
      self::init();

      self::$jacket = \cloudflow\jacket\get($stitcherId);

      $status = 'running';

      if (isset(self::$jacket['error'])) {
        $status = 'error';
        self::$error = self::$jacket['error'];
      } else if (self::$jacket['done']) {
        if (self::$jacket['state'] == 'error') {
          $status = 'error';
          self::$error = 'Unspecified Workable Processing Error - See CloutdFlow';
        } else {
          $status = 'done';
        }
      }

      return $status;
    }

}