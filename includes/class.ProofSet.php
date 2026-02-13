<?php

require_once('class.Stitcher.php');
require_once('class.StitcherERQ.php');
require_once('class.CreateLicensors.php');
require_once('class.Forms.php');

/**
 * @property int $id
 * @property int $proof_set_type
 * @property int $event_published
 * @property int $event_imposition_shipped
 * @property string $file_name
 */
class ProofSet extends Zend_Db_Table_Row_Abstract
{
    protected $proofSetType = null;
    protected $proofReviewProof = null;
    protected $pages = null;
    protected $dataRepositorySet = null;

	/**
	 * @param bool $cacheIt
	 *
	 * @return null|ProofSetType
	 */
    public function getProofSetType($cacheIt = true) {
        if($this->proofSetType !== null) return $this->proofSetType;
        $pstT = new ProofSetTypes();
        $proofSetType = $pstT->fetchById($this->proof_set_type);
	    if($cacheIt) {
		    $this->proofSetType = $proofSetType;
	    }
        return $proofSetType;
    }

    /**
     * @return Proof
     */
    public function getProofReviewCenterProof() {
        if($this->proofReviewProof !== null) return $this->proofReviewProof;
        $this->proofReviewProof = Proof::load($this->id);
        return $this->proofReviewProof;
    }

	/**
	 * @param bool $cacheIt
	 *
	 * @return ProofSetPage[]
	 */
    public function getPages($cacheIt = true) {
        if($this->pages !== null) return $this->pages;
        $pspT = new ProofSetPages();
        $pages = $pspT->fetchByProofSetId($this->id);
	    if($cacheIt) {
		    $this->pages = $pages;
	    }
        return $pages;
    }

    public function getDataRepositorySet() {
        if($this->data_repository_set_id && $this->dataRepositorySet === null) {
            $dataRepoSetT = new DataRepositorySets();
            $this->dataRepositorySet = $dataRepoSetT->fetchById($this->data_repository_set_id);
        }

        return $this->dataRepositorySet;
    }

    public function setStitcherId($overwriteOutput = false) {
      if (!$this->shouldUseERQ()) {
          if (file_exists($this->file_path)) {
              if ($overwriteOutput) {
                  if (!unlink($this->file_path)) {
                      throw new Exception('Could not delete existing Stitcher output file.');
                  }
              } else {
                  throw new Exception('Stitcher output file already exists.');
              }
          }

          if (!is_dir(dirname($this->file_path))) {
              if (!mkdir(dirname($this->file_path))) {
                  throw new Exception('Could not create Stitcher output path.');
              }
          }
      }

      //todo: verify pages exist
      $inputFilePaths = array();
      foreach ($this->parseStitcherContents() as $vars) {
        $inputFilePath = $vars['RDM'];
        $inputFilePath = str_replace('\\\\', '\\', $inputFilePath);
        $inputFilePaths[] = $inputFilePath;
      }

      try {
          //todo: verify output path exists
          if ($this->shouldUseERQ()) {
              throw new Exception("Project is set to use cloud-based Hybrid Cloudflow. Proofs should be created in the Annotation Center.");
              //$this->stitcher_id = StitcherERQ::getStitcherId($inputFilePaths, $this->file_path);
          } else {
              $this->stitcher_id = Stitcher::getStitcherId($inputFilePaths, $this->file_path);
          }

          $this->stitcher_num_attempts++;
          $this->save();
      } catch (Exception $e) {
          $this->stitcher_last_error = $e->getMessage();
          $this->save();
          throw $e;
      }
    }

    public function isFilePathERQ()
    {
        return strpos($this->file_path, 'cloudflow://') === 0;
    }

    public function shouldUseERQ()
    {
        return self::shouldProjectUseERQ(substr($this->file_name, 0, 6));
    }

    public static function shouldProjectUseERQ($projectCode)
    {
        $resProject = mysql_query("select composition_system from projects where code='{$projectCode}'");
        $rowProject = mysql_fetch_assoc($resProject);

        if ($rowProject) {
            return $rowProject['composition_system'] === 'CLOUDFLOW_CLOUD';
        } else {
            return false;
            //throw new Exception("Project code '{$projectCode}' not found.");
        }
    }

    public static function projectERQList()
    {
        $resProject = mysql_query("select code from projects where composition_system='CLOUDFLOW_CLOUD'");
        $projects = array();

        while ($rowProject = mysql_fetch_assoc($resProject)) {
            $projects[] = $rowProject['code'];
        }

        return $projects;
    }

    public function setCreateLicensorsId() {
      //todo: verify pages exist
      $inputFilePaths = array();
      foreach ($this->parseStitcherContents() as $vars) {
        $inputFilePath = $vars['RDM'];
        $inputFilePath = str_replace('\\\\', '\\', $inputFilePath);
        $inputFilePaths[] = $inputFilePath;
      }

      try {
        $this->create_licensors_id = CreateLicensors::getCreateLicensorsId($inputFilePaths);
        $this->create_licensors_num_attempts++;
        $this->save();
      } catch (Exception $e) {
          $this->create_licensors_last_error = $e->getMessage();
          $this->save();
          throw $e;
      }
    }

    private function parseStitcherContents() {
      $stitcherContents = $this->stitcher_contents;
      // remove first line from stitcher contents if path
      if (substr($stitcherContents, 0, 2) == '\\\\') {
        $stitcherContents = trim(str_replace($this->file_path, '', $stitcherContents));
      }

      $contentLines = explode("|", $stitcherContents);
      $result = array();

      foreach ($contentLines as $lineKey => $contentLine) {
        $contentVars = explode('!', $contentLine);
        foreach ($contentVars as $contentVar) {
          $var = explode(':', $contentVar, 2);
          $result[$lineKey][$var[0]] = $var[1];
        }
      }

      return $result;
    }

    public function setStitcherStatus()
    {
        if ($this->shouldUseERQ()) {
            $status = StitcherERQ::getStitcherStatus($this->stitcher_id);
        } else {
            $status = Stitcher::getStitcherStatus($this->stitcher_id);
        }

      if ($status == 'done') {
        if ($this->shouldUseERQ() || file_exists($this->file_path)) {
          $this->setStitcherDone();
        } else {
          $this->stitcher_last_error = "Stitcher done, but output file does not exist at 'file_path'";
          $this->stitcher_id = ''; // reset to retry
          $this->save();
        }
      } else if ($status == 'error') {
        $this->stitcher_last_error = Stitcher::$error;
        $this->stitcher_id = ''; // reset to retry
        $this->save();
      }
      // else status = 'running' so ignore

      return $status;
    }

    private function setStitcherDone() {
      // check to make sure pages have not already been added, which can happen if the stitcher status is updated in two separate calls before completing
      $this->refresh();
      if ($this->queue == 'Stitching') {
        $this->getTable()->getAdapter()->beginTransaction();
        $pspT = new ProofSetPages();
        try {
          //todo: separate table for licensors
          foreach ($this->parseStitcherContents() as $vars) {
            $proofSetPage['proof_set_id'] = $this->id;
            $proofSetPage['status'] = 'P';
            $proofSetPage['page_number'] = $vars['PageNumber'];
            $proofSetPage['project_code'] = $vars['ProjectCode'];
            $proofSetPage['topps_card_id'] = $vars['ToppsCardID'];
            $proofSetPage['card_panel_id'] = $vars['CardPanelID'];
            $proofSetPage['alternate'] = $vars['Alternate'];
            $proofSetPage['common'] = $vars['Common'];
            $proofSetPage['card_panel_side'] = $vars['Side'];
            $proofSetPage['version'] = $vars['Version'];
            $proofSetPage['card_panel_code'] = $vars['PanelCode'];
            $proofSetPage['error_log'] = $vars['ErrorLog'];

            $pspT->insert($proofSetPage);

            $this->queue = 'Stitched';
            $this->save();
          }

          $this->getTable()->getAdapter()->commit();
        } catch (Exception $e) {
          $this->getTable()->getAdapter()->rollback();
          throw $e;
        }
      }
    }

    public function setCreateLicensorsStatus()
    {
      $status = CreateLicensors::getCreateLicensorsStatus($this->create_licensors_id);
      if ($status == 'done') {
        $this->create_licensors_done = 1;
      } else if ($status == 'error') {
        $this->create_licensors_last_error = CreateLicensors::$error;
      }
      // else status = 'running' so ignore
      $this->save();

      return $status;
    }

    public function getLatestERQ($processorRequest = "CloudHybridImpoStitcher")
    {
        $erqRequestsRes = Form::getExternalRequestsForModuleKey("proof_set_id_{$this->id}", $processorRequest);
        return mysql_fetch_assoc($erqRequestsRes);
    }

    public function getFullERQDetails($erqId)
    {
        $ERQRes = mysql_query("SELECT * FROM external_requests WHERE id={$erqId}");
        return mysql_fetch_assoc($ERQRes);
    }
}
