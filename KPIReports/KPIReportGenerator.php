<?php

require_once('../includes/class.KPIReports.php');

require_once('KPIRepGenPrepress.php');
require_once('KPIRepGenDesign.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

class KPIReportExportGenerator
{
    private $exportFile;
    private $saveFileName;
    private $currentSheet;
    private $currentRow;
    private $options;

    private static $pathFolder = 'RequestReports\misc-files\KPIReports\\';

    public function __construct(KPIReport $exportFile)
    {
        $this->exportFile = $exportFile;
        $this->options = json_decode($this->exportFile->options, true);
    }

    public function getSaveFileName()
    {
        return $this->saveFileName;
    }

    public function generate()
    {
        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/SubjectGroups.xls");
        $this->currentSheet = $objPHPExcel->setActiveSheetIndex(0);
        $this->currentRow = 1;

        $this->currentSheet->getCellByColumnAndRow(0, $this->currentRow)->setValue('Project');
        $this->currentSheet->getCellByColumnAndRow(1, $this->currentRow)->setValue('Group');
        $this->currentSheet->getCellByColumnAndRow(2, $this->currentRow)->setValue('Milestone');
        $this->currentSheet->getCellByColumnAndRow(3, $this->currentRow)->setValue('Estimate');
        $this->currentSheet->getCellByColumnAndRow(4, $this->currentRow)->setValue('Actual');

        $this->currentRow++;

        $this->addPrepress();
        $this->addDesign();

        $this->currentSheet->getColumnDimension('A')->setWidth(15);
        $this->currentSheet->getColumnDimension('B')->setWidth(45);
        $this->currentSheet->getColumnDimension('C')->setWidth(30);
        $this->currentSheet->getColumnDimension('D')->setWidth(15);
        $this->currentSheet->getColumnDimension('E')->setWidth(15);

        $this->currentSheet->setTitle('KPI Report');

        $objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);

        $this->saveFileName =
            $this->exportFile->username() .
            '_KPIReport_' .
            date('Y-m-d_H_i_s') .
            '_' .
            $this->exportFile->id .
            '.xls';

        $saveFileLocation = PATH_APPLICATION_BASE . self::$pathFolder . $this->saveFileName;

        $objWriter->save($saveFileLocation);
    }

    private function addPrepress()
    {
        if (!count($this->options['prepressMilestoneIds'])) {
            return;
        }

        $sched = new KPIRepGenPrepress(
            $this->options['projectIds'],
            $this->options['prepressMilestoneIds'],
            $this->options['start'],
            $this->options['end']
        );

        $table = $sched->search();

        foreach ($table as $row) {
            $this->addRow($row);
        }
    }

    private function addDesign()
    {
        if (!count($this->options['designTaskKeys'])) {
            return;
        }

        $sched = new KPIRepGenDesign(
            $this->options['projectIds'],
            $this->options['designTaskKeys'],
            $this->options['start'],
            $this->options['end']
        );

        $table = $sched->search();

        foreach ($table as $row) {
            $this->addRow($row);
        }
    }

    private function addRow($row)
    {
        $this->currentSheet->getCellByColumnAndRow(0, $this->currentRow)->setValue($row['projectCode']);
        $this->currentSheet->getCellByColumnAndRow(1, $this->currentRow)->setValue($row['groupName']);
        $this->currentSheet->getCellByColumnAndRow(2, $this->currentRow)->setValue($row['milestone']);
        $this->currentSheet->getCellByColumnAndRow(3, $this->currentRow)->setValue($row['estimate']);
        $this->currentSheet->getCellByColumnAndRow(4, $this->currentRow)->setValue($row['actual']);

        $this->currentRow++;
    }
}
