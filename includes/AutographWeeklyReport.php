<?php

require_once('../includes/class.Projects.php');
require_once('../includes/class.ProofgroupMilestones.php');
require_once('../includes/class.Board.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

abstract class AutographWeeklyReport
{
    protected $currentRow = 1;
    protected $objPHPExcel;
    protected $currentSheet;
    protected $milestone;
    protected $fileName;
    protected $fileLocation;
    protected $milestoneSystemName;
    protected $filePrepend = '';

    public function __construct()
    {
        $milestonesT = new Milestones();
        $this->milestone = $milestonesT->fetchBySystemName($this->milestoneSystemName);
    }

    public function invoke()
    {
        $this->beginDocument();
        $this->gatherMilestones();
        $this->save();
    }

    public function getFileName()
    {
        return $this->fileName;
    }

    public function getFileLocation()
    {
        return $this->fileLocation;
    }

    protected function save()
    {
        $objWriter = new PHPExcel_Writer_Excel5($this->objPHPExcel);

        $this->fileName = $this->filePrepend .
            '_' .
            date('Y_m_d_H_i_s') .
            '_' .
            uniqid("", true) .
            '.xls';

        $this->fileLocation = PATH_APPLICATION_BASE . 'RequestReports\misc-files\\' . $this->fileName;

        $objWriter->save($this->fileLocation);
    }

    protected function gatherMilestones()
    {
        $subsetsT = new Subsets();

        $query = "SELECT
                pgm.estimated_date,
                pgm.subset_id,
                pgm.board_number,
                pr.code project_code,
                pr.id project_id,
                pr.name project_name
            FROM proofgroup_milestones pgm
            INNER JOIN project_milestones pm ON pm.id = pgm.project_milestone_id
            INNER JOIN projects pr ON pm.project_id = pr.id
            WHERE
                pr.active
                AND NOT pr.is_test_project
                AND NOT pr.shipped_product
                AND NOT pr.billed
                AND pgm.applicable
                AND pm.milestone_id = {$this->milestone->id}
                AND (pgm.subset_id IS NOT NULL OR pgm.board_number IS NOT NULL)
                AND pgm.actual_date IS NULL
                AND pgm.estimated_date IS NOT NULL
                {$this->estimateDateSearchSql()}
            ORDER BY pr.code, pgm.estimated_date";

        $resPgm = mysql_query($query);

        while ($rowPgm = mysql_fetch_assoc($resPgm)) {
            $allSubsetNames = array();

            if ($rowPgm['subset_id']) {
                $subset = $subsetsT->fetchById($rowPgm['subset_id']);
                $groupName = $subset->name;
                $allSubsetNames[] = $subset->name;
                $allSubsetNames[] = $subset->getComponent()->name;

                if ($rowPgm['board_number']) {
                    $groupName .= " Board: {$rowPgm['board_number']}";
                }
            } else if ($rowPgm['board_number']) {
                $groupName = "Board: {$rowPgm['board_number']}";
                $board = new Board($rowPgm['project_id'], $rowPgm['board_number']);
                $subsetsInBoard = $board->get_subsets();

                foreach ($subsetsInBoard as $subsetInBoard) {
                    $allSubsetNames[] = $subsetInBoard->name;
                    $allSubsetNames[] = $subsetInBoard->getComponent()->name;
                }
            }

            $hasAuto = false;

            foreach ($allSubsetNames as $subName) {
                $subName_ = strtolower($subName);

                if (strpos($subName_, 'autograph') !== false) {
                    $hasAuto = true;
                    break;
                } else if (strpos($subName_, 'autos') !== false) {
                    $hasAuto = true;
                    break;
                } else if (self::containsWord($subName_, 'auto')) {
                    $hasAuto = true;
                    break;
                }
            }

            if (!$hasAuto) {
                continue;
            }

            $dueDate = '';

            if ($rowPgm['estimated_date']) {
                $dueDate = date('m/d/Y', strtotime($rowPgm['estimated_date']));
            }

            $this->currentSheet->getCellByColumnAndRow(0, $this->currentRow)->setValue($rowPgm['project_code']);
            $this->currentSheet->getCellByColumnAndRow(1, $this->currentRow)->setValue($rowPgm['project_name']);
            $this->currentSheet->getCellByColumnAndRow(2, $this->currentRow)->setValue($groupName);
            $this->currentSheet->getCellByColumnAndRow(3, $this->currentRow)->setValue($this->milestone->name);
            $this->currentSheet->getCellByColumnAndRow(4, $this->currentRow)->setValue($dueDate);

            $this->currentRow++;
        }
    }

    protected function beginDocument()
    {
        $objReader = new PHPExcel_Reader_Excel5();
        $this->objPHPExcel = $objReader->load("../info/SubjectGroups.xls");
        $this->currentSheet = $this->objPHPExcel->setActiveSheetIndex(0);

        $this->currentSheet->setTitle('Tasks');

        $this->currentSheet->getColumnDimension('A')->setWidth(15);
        $this->currentSheet->getColumnDimension('B')->setWidth(40);
        $this->currentSheet->getColumnDimension('C')->setWidth(45);
        $this->currentSheet->getColumnDimension('D')->setWidth(25);
        $this->currentSheet->getColumnDimension('E')->setWidth(30);

        $this->currentSheet->getCellByColumnAndRow(0, $this->currentRow)->setValue('Project Code');
        $this->currentSheet->getCellByColumnAndRow(1, $this->currentRow)->setValue('Project Name');
        $this->currentSheet->getCellByColumnAndRow(2, $this->currentRow)->setValue('Group Subset/Board');
        $this->currentSheet->getCellByColumnAndRow(3, $this->currentRow)->setValue('Milestone');
        $this->currentSheet->getCellByColumnAndRow(4, $this->currentRow)->setValue('Due');

        $this->currentRow++;
    }

    abstract protected function estimateDateSearchSql();

    protected static function containsWord($str, $word)
    {
        return (bool)preg_match('#\\b' . preg_quote($word, '#') . '\\b#i', $str);
    }
}

class AutographWeeklyReportSLUp extends AutographWeeklyReport
{
    protected $milestoneSystemName = 'sl_up';
    protected $filePrepend = 'AutographWeeklyReport_SLUp';

    protected function estimateDateSearchSql()
    {
        $sunNextWeek = date('Y-m-d', strtotime('sunday next week'));

        return "AND pgm.estimated_date BETWEEN DATE_SUB(NOW(), INTERVAL 365 DAY) AND '{$sunNextWeek}'";
    }
}

class AutographWeeklyReportFilesPrint extends AutographWeeklyReport
{
    protected $milestoneSystemName = 'files_print';
    protected $filePrepend = 'AutographWeeklyReport_FilesPrint';

    protected function estimateDateSearchSql()
    {
        $dt = new DateTime();
        $dt->modify('+3 week');
        $dt->modify('monday this week');
        $monday = $dt->format('Y-m-d');
        $dt->modify('sunday this week');
        $sunday = $dt->format('Y-m-d');

        return "AND pgm.estimated_date BETWEEN '{$monday}' AND '{$sunday}'";
    }
}
