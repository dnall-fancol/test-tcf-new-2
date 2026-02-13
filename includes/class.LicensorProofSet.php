<?php

require_once('class.Stitcher.php');
require_once('class.LicensorProofSetPages.php');

class LicensorProofSet extends Zend_Db_Table_Row_Abstract
{
    public function setStitcherId($overwriteOutput = false) {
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

      //todo: verify pages exist
      $inputFilePaths = array();
      foreach ($this->parseStitcherContents() as $vars) {
        $inputFilePath = $vars['RDM'];
        $inputFilePath = str_replace('\\\\', '\\', $inputFilePath);
        $inputFilePaths[] = $inputFilePath;
      }

      try {
        //todo: verify output path exists
        $this->stitcher_id = Stitcher::getStitcherId($inputFilePaths, $this->file_path);
        $this->stitcher_num_attempts++;
        $this->save();
      } catch (Exception $e) {
          $this->stitcher_last_error = $e->getMessage();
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
      $status = Stitcher::getStitcherStatus($this->stitcher_id);
      if ($status == 'done') {
        if (file_exists($this->file_path)) {
          $this->setStitcherDone();
        } else {
          $this->stitcher_last_error = "Stitcher done, but output file does not exist at 'file_path'";
          $this->save();
        }
      } else if ($status == 'error') {
          $this->stitcher_last_error = Stitcher::$error;
          $this->save();
      } 
      // else status = 'running' so ignore 

      return $status;   
    }

    private function setStitcherDone() {
      $this->getTable()->getAdapter()->beginTransaction();
      $lpspT = new LicensorProofSetPages();

      try {
        //todo: separate table for licensors
        foreach ($this->parseStitcherContents() as $vars) {
          $licensorProofSetPage['licensor_id'] = $this->id;
          $licensorProofSetPage['file_stitched'] = '1';
          $licensorProofSetPage['page_number'] = $vars['PageNumber'];
          $licensorProofSetPage['project_code'] = $vars['ProjectCode'];
          $licensorProofSetPage['topps_card_id'] = $vars['ToppsCardID'];
          $licensorProofSetPage['card_panel_code'] = $vars['PanelCode'];
          $licensorProofSetPage['card_panel_side'] = $vars['Side'];
          $licensorProofSetPage['alternate'] = $vars['Alternate'];
          $licensorProofSetPage['common'] = $vars['Common'];
          $licensorProofSetPage['version'] = $vars['Version'];

          $lpspT->insert($licensorProofSetPage);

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
