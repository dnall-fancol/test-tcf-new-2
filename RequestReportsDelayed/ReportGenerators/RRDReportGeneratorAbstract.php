<?php

abstract class RRDReportGeneratorAbstract
{
    protected $delayedRequestReport;
    protected $filePathFromCF;
    protected $_settings = null;

    protected $fileNameAppend = null;

    protected $ccEmails = array();

    public function __construct(DelayedRequestReport $delayedRequestReport)
    {
        $this->delayedRequestReport = $delayedRequestReport;
    }

    public function getFilePathFromCF()
    {
        return $this->filePathFromCF;
    }

    public function getSettings()
    {
        if ($this->_settings === null) {
            $this->_settings = json_decode($this->delayedRequestReport->settings, true);
        }

        return $this->_settings;
    }

    public function getCcEmails()
    {
        return $this->ccEmails;
    }

    abstract function generate();

    protected function outputCsv(&$res)
    {
        $fp = $this->outputCsvBegin();
        $rowNum = 1;

        while ($row = mysql_fetch_assoc($res)) {
            $this->outputCsvLoop($row, $rowNum, $fp);
        }

        $this->outputCsvEnd($fp);
    }

    protected function outputCsvMap($map)
    {
        $fp = $this->outputCsvBegin();
        $rowNum = 1;

        foreach ($map as $row) {
            $this->outputCsvLoop($row, $rowNum, $fp);
        }

        $this->outputCsvEnd($fp);
    }

    protected function outputCsvLoop($row, &$rowNum, $fp)
    {
        if ($rowNum === 1) {
            fputcsv($fp, array_keys($row));
        }

        //$this->transformRow($row);
        fputcsv($fp, array_values($row));
        $rowNum++;
    }

    protected function transformRow(&$row)
    {

    }

    protected function outputCsvBegin()
    {
        $fileName = $this->delayedRequestReport->humanGeneratorName() . "_{$this->delayedRequestReport->id}_" . date('Y-m-d_H-i');

        if ($this->fileNameAppend) {
            $fileName .= "_" . $this->fileNameAppend;
        }

        $fileName .= ".csv";
        $this->filePathFromCF = "RequestReports/misc-files/delayed/" . $fileName;
        $fullPath = PATH_APPLICATION_BASE . $this->filePathFromCF;
        $fp = fopen($fullPath, 'w');
        fprintf($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));
        return $fp;
    }

    protected function outputCsvEnd($fp)
    {
        fclose($fp);
    }
}
