<?php

require_once('lib.CloudFlow.php');
require_once('class.SubsetLicensorSeparations.php');

class CreateLicensors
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

    public static function getCreateLicensorsId(Array $inputFilePaths) {
      self::init();

      $jobJacketId = '';
      $subsetsT = new Subsets();
      $slsT = new SubsetLicensorSeparations();

      foreach ($inputFilePaths as $inputFilePath) {
        $inputFilename = pathinfo(basename($inputFilePath), PATHINFO_FILENAME);
        $projectCode = substr($inputFilename, 0, 6);
        $toppsCardId = substr($inputFilename, 7, 4);
        $panelSide = substr($inputFilename, -2, 1);
        $subset = $subsetsT->fetchByProjectCodeAndToppsCardId($projectCode, $toppsCardId);

        if (!isset($subsetSides[$subset->id][$panelSide])) $subsetSides[$subset->id][$panelSide] = array();

        $subsetSides[$subset->id][$panelSide][] = $inputFilePath;
      }

      foreach ($subsetSides as $subsetId => $panelSides) {
        foreach ($panelSides as $panelSide => $filePaths) {
          $removeSeparations = $slsT->getRemovedBySubsetSide($subsetId, $panelSide);
          $createLicensorsResponse = self::getCreateLicensorsResponse($filePaths, $removeSeparations, $jobJacketId);
          //todo: handle catastrophic failure
          if (empty($createLicensorsResponse['jacket_id'])) {
            throw new Exception('CreateLicensors Response Error: ' . print_r($createLicensorsResponse, 1));
          }
          $jobJacketId = $createLicensorsResponse['jacket_id'];
        }
      }

      return $jobJacketId;
    }

    public static function getCreateLicensorsResponse(Array $inputFilePaths, Array $removeSeparations, $jobJacketId = '') {
      self::init();

      $variables['jobJacketId'] = $jobJacketId;
      $variables['removeSeparations'] = $removeSeparations;

      $files = array();
      foreach ($inputFilePaths as $inputFilePath) {
        $inputFilePath = 'file:' . str_replace('\\', '/', $inputFilePath);
        $files[] = $inputFilePath;
      }

      $createLicensorsResponse = \cloudflow\hub
          \start_from_whitepaper_with_files_and_variables(CLOUDFLOW_WHITEPAPER_NAME_LICENSORS, 
                                    CLOUDFLOW_INPUT_NAME_LICENSORS, 
                                    $files, $variables, 
                                    CLOUDFLOW_TIME_OUT_LICENSORS);

      return $createLicensorsResponse;
    }

    public static function getCreateLicensorsStatus($createlicensorsId) {
      self::init();

      self::$jacket = \cloudflow\jacket\get($createlicensorsId);

      $status = 'running';

      if (isset(self::$jacket['error'])) {
        $status = 'error';
        self::$error = self::$jacket['error'];
      } else if (isset(self::$jacket['done']) && self::$jacket['done']) {
        if (self::$jacket['state'] == 'error') {
          $status = 'error';
          self::$error = 'Unspecified Workable Processing Error - See CloudFlow';
        } else {
          $status = 'done';
        }
      }

      return $status;
    }

}