<?php
require_once('../includes/class.ProjectScheduleSchedules.php');
require_once('../ProjectSchedule/helper-Date.php');
require_once('../ProjectSchedule/helper-IsBool.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel2007.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel2007.php");

abstract class PSExcelExport
{
    public $report_name = 'ReportName';
    public $report_name_display = 'Report Name Display';
    public $file_name = null;
    public $full_file_path = null;

    /**
     * @var PHPExcel_Worksheet
     */
    protected $currentSheet;

    protected $currentExcelRow;

    /**
     * @var User
     */
    protected $user;

    protected static $columnHeaderStyle = array('font' => array('bold' => true));

    protected function get_full_file_path()
    {
        $this->full_file_path =
            PATH_APPLICATION_BASE.
            'ProjectSchedule\\excel_reports\\'.
            $this->file_name;

        return $this->full_file_path;
    }

    protected function apply_column_header_styles(&$current_sheet, &$current_row)
    {
        for($coli=0;$coli<30;$coli++)
            $current_sheet->getStyleByColumnAndRow($coli, $current_row)->applyFromArray(self::$columnHeaderStyle);
    }

    protected function create_file($objPHPExcel)
    {
        $objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
        $this->generate_file_name();
        $objWriter->save($this->full_file_path);
    }

    abstract protected function generate_file_name();
}

class PSExcelProjectScheduleList extends PSExcelExport
{
    public $report_name = 'ProjectScheduleList';
    public $report_name_display = 'Project Schedule List';

    /**
     * @var ProjectScheduleSchedule[]
     */
    protected $projectScheduleSchedules;

    /**
     * @param ProjectScheduleSchedule[] $projectScheduleSchedules
     * @param User $User
     */
    public function __construct($projectScheduleSchedules, $User)
    {
        $this->user = $User;
        $this->projectScheduleSchedules = $projectScheduleSchedules;
        $this->init();
    }

    public function init()
    {
        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/ParallelsReportTemplate.xls");
        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);
        $current_sheet->setTitle($this->report_name_display);
        $objPHPExcel->getDefaultStyle()
            ->getAlignment()
            ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

        $current_sheet->setPrintGridlines(true);
        $current_sheet->getPageSetup()
            ->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(true)
            ->setPaperSize(PHPExcel_Worksheet_PageSetup::PAPERSIZE_LETTER);

        $current_sheet = $objPHPExcel->setActiveSheetIndexByName($current_sheet->getTitle());
        $current_row = 1;

        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('Project');
        $current_sheet->getColumnDimensionByColumn(0)->setWidth(12);
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Start');
        $current_sheet->getColumnDimensionByColumn(1)->setWidth(12);
        $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('End');
        $current_sheet->getColumnDimensionByColumn(2)->setWidth(12);
        $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue('Duration');
        $current_sheet->getColumnDimensionByColumn(3)->setWidth(14);
        $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue('Description');
        $current_sheet->getColumnDimensionByColumn(4)->setWidth(40);

        $this->apply_column_header_styles($current_sheet, $current_row);

        for($coli=0;$coli<30;$coli++) {
            $current_sheet->getStyleByColumnAndRow($coli, $current_row)
                ->applyFromArray(array('font' => array('size' => 11, 'bold' => true)));
            $current_sheet->getRowDimension($current_row)->setRowHeight(25);
        }
        $this->currentSheet = $current_sheet;
        $this->currentExcelRow = 2;

        foreach($this->projectScheduleSchedules as $schedule) {
            if($schedule->hasStreetDate()) {
                $schedule->setScheduleSummaryDetails();
            }
            $project = $schedule->fetchProject();

            $firstStartTask = $schedule->fetchFirstStartDate();
            $lastEndTask = $schedule->fetchLastEndDate();

            $current_sheet->getCellByColumnAndRow(0, $this->currentExcelRow)->setValue($project->code);

            if($firstStartTask) {
                $current_sheet->getCellByColumnAndRow(1, $this->currentExcelRow)->setValue(PSDate::display($firstStartTask->start_date));
            }

            if($lastEndTask) {
                $current_sheet->getCellByColumnAndRow(2, $this->currentExcelRow)->setValue(PSDate::display($lastEndTask->end_date));
            }

            if($schedule->summaryDuration) {
                $current_sheet->getCellByColumnAndRow(3, $this->currentExcelRow)->setValue(PSDate::daysTextString($schedule->summaryDuration));
            }

            $current_sheet->getCellByColumnAndRow(4, $this->currentExcelRow)->setValue($schedule->description);

            $this->currentExcelRow++;
        }

        $this->create_file($objPHPExcel);
    }

    protected function generate_file_name()
    {
        $this->file_name =
            $this->report_name.'_'.
            $this->user->username.'_'.
            strtotime('now').
            '.xls';

        $this->get_full_file_path();
    }
}

class PSExcelProjectScheduleDetails extends PSExcelExport
{
    public $report_name = 'ProjectScheduleDetails';
    public $report_name_display = 'Project Schedule Details';

    /**
     * @var ProjectScheduleSchedule
     */
    protected $projectScheduleSchedule;

    protected static $headerStyleTaskComplete = array(
        'fill' => array(
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'color' => array('rgb'=>'d5febf'),
        )
    );
    protected static $headerStyleTaskPastDue = array(
        'fill' => array(
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'color' => array('rgb'=>'fbe0e0'),
        )
    );

    /**
     * @param ProjectScheduleSchedule $projectScheduleSchedule
     * @param User $User
     */
    public function __construct($projectScheduleSchedule, $User)
    {
        $this->user = $User;
        $this->projectScheduleSchedule = $projectScheduleSchedule;
        $this->init();
    }

    public function init()
    {
        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/ParallelsReportTemplate.xls");
        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);
        $current_sheet->setTitle($this->report_name_display);
        $objPHPExcel->getDefaultStyle()
            ->getAlignment()
            ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

        $current_sheet->setPrintGridlines(true);
        $current_sheet->getPageSetup()
            ->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(true)
            ->setPaperSize(PHPExcel_Worksheet_PageSetup::PAPERSIZE_LETTER);

        $current_sheet = $objPHPExcel->setActiveSheetIndexByName($current_sheet->getTitle());
        $current_row = 1;

        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('');
        $current_sheet->getColumnDimensionByColumn(0)->setWidth(5);
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Project Timeline');
        $current_sheet->getColumnDimensionByColumn(1)->setWidth(24);
        $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('Satisfied');
        $current_sheet->getColumnDimensionByColumn(2)->setWidth(14);
        $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue('Critical');
        $current_sheet->getColumnDimensionByColumn(3)->setWidth(14);
        $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue('Milestone');
        $current_sheet->getColumnDimensionByColumn(4)->setWidth(14);
        $current_sheet->getCellByColumnAndRow(5, $current_row)->setValue('Duration');
        $current_sheet->getColumnDimensionByColumn(5)->setWidth(14);
        $current_sheet->getCellByColumnAndRow(6, $current_row)->setValue('Predecessor');
        $current_sheet->getColumnDimensionByColumn(6)->setWidth(24);
        $current_sheet->getCellByColumnAndRow(7, $current_row)->setValue('Start Date');
        $current_sheet->getColumnDimensionByColumn(7)->setWidth(14);
        $current_sheet->getCellByColumnAndRow(8, $current_row)->setValue('End Date');
        $current_sheet->getColumnDimensionByColumn(8)->setWidth(14);
        $current_sheet->getCellByColumnAndRow(9, $current_row)->setValue('Satisfied At');
        $current_sheet->getColumnDimensionByColumn(9)->setWidth(15);
        $current_sheet->getCellByColumnAndRow(10, $current_row)->setValue('Notes');
        $current_sheet->getColumnDimensionByColumn(10)->setWidth(30);
        $current_sheet->getCellByColumnAndRow(11, $current_row)->setValue('Description');
        $current_sheet->getColumnDimensionByColumn(11)->setWidth(30);
        $current_sheet->getCellByColumnAndRow(12, $current_row)->setValue('Resource');
        $current_sheet->getColumnDimensionByColumn(12)->setWidth(18);

        $this->apply_column_header_styles($current_sheet, $current_row);

        for($coli=0;$coli<30;$coli++) {
            $current_sheet->getStyleByColumnAndRow($coli, $current_row)
                ->applyFromArray(array('font' => array('size' => 11, 'bold' => true)));
            $current_sheet->getRowDimension($current_row)->setRowHeight(25);
        }

        $current_row++;
        $taskRowNum = 1;
        $this->currentSheet = $current_sheet;
        $this->currentExcelRow = $current_row;

        $project = $this->projectScheduleSchedule->fetchProject();

        $current_sheet->getCellByColumnAndRow(0, $this->currentExcelRow)->setValue($taskRowNum);
        $current_sheet->getCellByColumnAndRow(1, $this->currentExcelRow)->setValue($project->code.' - '.$project->name);

        $taskRowNum++;
        $this->currentExcelRow++;

        foreach($this->projectScheduleSchedule->findPhases(array('start_date', 'id')) as $phase) {
            $current_sheet->getCellByColumnAndRow(0, $this->currentExcelRow)->setValue($taskRowNum);
            $current_sheet->getCellByColumnAndRow(1, $this->currentExcelRow)->setValue($phase->name);
            $current_sheet->getCellByColumnAndRow(2, $this->currentExcelRow)->setValue(PSIsBool::boolText($phase->isSatisfied()));
            $current_sheet->getCellByColumnAndRow(5, $this->currentExcelRow)->setValue(PSDate::daysTextString($phase->duration_days));
            $current_sheet->getCellByColumnAndRow(7, $this->currentExcelRow)->setValue(PSDate::display($phase->start_date));
            $current_sheet->getCellByColumnAndRow(8, $this->currentExcelRow)->setValue(PSDate::display($phase->end_date));

            $taskRowNum++;
            $this->currentExcelRow++;

            foreach($phase->findCategories(array('start_date', 'id')) as $category) {
                if($category->parent_id) continue;
                $this->fetchPSCategoryInnerDetailsView($category, $taskRowNum);
            }
        }

        foreach($this->columnRowsWithAssociates as $colRowDesignator => $colRowInfo) {
            list($column_, $row_) = explode(':', $colRowDesignator);
            $predecessors = array();
            foreach($colRowInfo['predecessors'] as $predecessorId) {
                $predecessors[] = $this->projectScheduleSchedule->taskRowMapHelper[$predecessorId]['r'];
            }
            $current_sheet->setCellValueExplicitByColumnAndRow($column_, $row_, implode(',', $predecessors), PHPExcel_Cell_DataType::TYPE_STRING);
        }

        $this->create_file($objPHPExcel);
    }

    protected $columnRowsWithAssociates = array();

    /**
     * @param ProjectScheduleCategory $category
     * @param int $rowNum
     * @param int $level
     */
    protected function fetchPSCategoryInnerDetailsView($category, &$rowNum, $level = 2) {
        $forCategoryLevelSpaces = 5*$level;
        $forTaskLevelSpaces = $forCategoryLevelSpaces+10;

        $this->currentSheet->getCellByColumnAndRow(0, $this->currentExcelRow)->setValue($rowNum);
        $this->currentSheet->getCellByColumnAndRow(1, $this->currentExcelRow)->setValue(str_repeat(" ", $forCategoryLevelSpaces).$category->getName());
        $this->currentSheet->getCellByColumnAndRow(2, $this->currentExcelRow)->setValue(PSIsBool::boolText($category->isSatisfied()));
        $this->currentSheet->getCellByColumnAndRow(3, $this->currentExcelRow)->setValue(PSIsBool::boolText($category->is_critical));
        $this->currentSheet->getCellByColumnAndRow(4, $this->currentExcelRow)->setValue(PSIsBool::boolText($category->is_milestone));
        $this->currentSheet->getCellByColumnAndRow(5, $this->currentExcelRow)->setValue(PSDate::daysTextString($category->duration_days));
        $this->currentSheet->getCellByColumnAndRow(7, $this->currentExcelRow)->setValue(PSDate::display($category->start_date));
        $this->currentSheet->getCellByColumnAndRow(8, $this->currentExcelRow)->setValue(PSDate::display($category->end_date));
        $this->currentSheet->getCellByColumnAndRow(10, $this->currentExcelRow)->setValue($category->notes);

        $rowNum++;
        $this->currentExcelRow++;

        if($category->isParent()) {
            foreach($category->findChildCategories(array('start_date', 'id')) as $childCategory) {
                $this->fetchPSCategoryInnerDetailsView($childCategory, $rowNum, $level+1);
            }
        }

        foreach($category->findTasks(array('start_date', 'id')) as $task) {
            $this->projectScheduleSchedule->taskRowMapHelper[$task->id] = array('r' => $rowNum);

            $this->currentSheet->getCellByColumnAndRow(0, $this->currentExcelRow)->setValue($rowNum);
            $this->currentSheet->getCellByColumnAndRow(1, $this->currentExcelRow)->setValue(str_repeat(" ", $forTaskLevelSpaces).$task->getName());
            $this->currentSheet->getCellByColumnAndRow(2, $this->currentExcelRow)->setValue(PSIsBool::boolText($task->is_satisfied));
            $this->currentSheet->getCellByColumnAndRow(3, $this->currentExcelRow)->setValue(PSIsBool::boolText($task->is_critical));
            $this->currentSheet->getCellByColumnAndRow(4, $this->currentExcelRow)->setValue(PSIsBool::boolText($task->is_milestone));
            $this->currentSheet->getCellByColumnAndRow(5, $this->currentExcelRow)->setValue(PSDate::daysTextString($task->getDurationDays()));
            //$this->currentSheet->getCellByColumnAndRow(6, $this->currentExcelRow)->setValue($task->fetchPredecessorNameDisplay());
            $this->currentSheet->getCellByColumnAndRow(7, $this->currentExcelRow)->setValue(PSDate::display($task->getStartDateDisplay()));
            $this->currentSheet->getCellByColumnAndRow(8, $this->currentExcelRow)->setValue(PSDate::display($task->getEndDateDisplay()));
            $this->currentSheet->getCellByColumnAndRow(9, $this->currentExcelRow)->setValue(PSDate::display($task->satisfied_at));
            $this->currentSheet->getCellByColumnAndRow(10, $this->currentExcelRow)->setValue($task->notes);
            $this->currentSheet->getCellByColumnAndRow(11, $this->currentExcelRow)->setValue($task->description);
            $this->currentSheet->getCellByColumnAndRow(12, $this->currentExcelRow)->setValue($task->fetchResourceDisplay());

            if($task->isComplete()) {
                $this->currentSheet->getStyle("A{$this->currentExcelRow}:O{$this->currentExcelRow}")->applyFromArray(self::$headerStyleTaskComplete);
            } else if($task->isPastDue()) {
                $this->currentSheet->getStyle("A{$this->currentExcelRow}:O{$this->currentExcelRow}")->applyFromArray(self::$headerStyleTaskPastDue);
            }

            foreach($task->fetchPredecessors() as $predecessor) {
                if(!isset($this->columnRowsWithAssociates["6:$this->currentExcelRow"])) {
                    $this->columnRowsWithAssociates["6:$this->currentExcelRow"] = array('predecessors' => array());
                }

                $this->columnRowsWithAssociates["6:$this->currentExcelRow"]['predecessors'][] = $predecessor->id;
            }

            $rowNum++;
            $this->currentExcelRow++;
        }
    }

    protected function generate_file_name()
    {
        $this->file_name =
            $this->report_name.'_'.
                $this->projectScheduleSchedule->fetchProject()->code.'_'.
                $this->user->username.'_'.
                strtotime('now').
                '.xls';

        $this->get_full_file_path();
    }
}
