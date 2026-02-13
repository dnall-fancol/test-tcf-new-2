<?php

require_once('../includes/class.Subsets.php');
require_once('../includes/class.Milestones.php');
require_once('../includes/class.ProjectBoards.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');
require_once('TWSRGroupInfo.php');
require_once('TWSRProjectInfo.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

class TWSRGenerator
{
    /**
     * @var PHPExcel $objPHPExcel
     */
    private $objPHPExcel;

    /**
     * @var PHPExcel_Worksheet $currentSheet
     */
    private $currentSheet;

    private $rowN = 1;
    private $saveFileName;
    private $plus1Month;
    private $plus6Weeks;

    private static $pathFolder = 'RequestReports\misc-files\ToppsWeeklyStatusReports\\';

    public function __construct()
    {
        $this->plus1Month = strtotime('+1 month');
        $this->plus6Weeks = strtotime('+6 weeks');
    }

    public function generate()
    {
        $this->openDocument();
        $this->addGroupData();
        $this->closeDocument();
    }

    public function getSaveFileName()
    {
        return $this->saveFileName;
    }

    private function openDocument()
    {
        $objReader = new PHPExcel_Reader_Excel5();
        $this->objPHPExcel = $objReader->load("../info/SubjectGroups.xls");
    }

    private function closeDocument()
    {
        $objWriter = new PHPExcel_Writer_Excel5($this->objPHPExcel);

        $this->saveFileName = 'TWSR_' .
            date('Y-m-d') .
            '_' .
            uniqid("", true) .
            '.xls';

        $saveFileLocation = PATH_APPLICATION_BASE . self::$pathFolder . $this->saveFileName;
        $objWriter->save($saveFileLocation);
    }

    private function setGlobalSheetStyles()
    {
        $style = array(
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
            ),
        );

        $this->currentSheet->getDefaultStyle()->applyFromArray($style);
        $this->currentSheet->getColumnDimension('A')->setWidth(15);
        $this->currentSheet->getColumnDimension('B')->setWidth(15);
        $this->currentSheet->getColumnDimension('C')->setWidth(12);
        $this->currentSheet->getColumnDimension('D')->setWidth(6);
        $this->currentSheet->getColumnDimension('E')->setWidth(6);
        $this->currentSheet->getColumnDimension('F')->setWidth(6);
        $this->currentSheet->getColumnDimension('G')->setWidth(12);
        $this->currentSheet->getColumnDimension('H')->setWidth(45);
        $this->currentSheet->getColumnDimension('I')->setWidth(60);
        $this->currentSheet->getColumnDimension('J')->setWidth(60);
        $this->currentSheet->getColumnDimension('K')->setWidth(15);
        $this->currentSheet->getColumnDimension('L')->setWidth(15);
        $this->currentSheet->getColumnDimension('M')->setWidth(15);
        $this->currentSheet->getColumnDimension('N')->setWidth(15);
        $this->currentSheet->getColumnDimension('O')->setWidth(20);
        $this->currentSheet->getColumnDimension('P')->setWidth(60);
        $this->currentSheet->getColumnDimension('Q')->setWidth(60);
    }

    /**
     * @return TWSRProjectInfo[]
     */
    private function groupInfoProjectInfo()
    {
        $subsetsProjectsList = array();

        /**
         * @var TWSRProjectInfo|null $lastProjectInfo
         */
        $lastProjectInfo = null;
        $groupsResult = $this->findGroupsResult();
        $PBT = new ProjectBoards();

        while ($subRow = mysql_fetch_object($groupsResult)) {
            if ($subRow->group_type === TWSRGroupInfo::GROUP_TYPE_BOARD) {
                $projectBoard = $PBT->fetchByProjectIdAndBoard($subRow->project_id, $subRow->group_id, true);

                if (!count($projectBoard->fetchSubsets()) || $projectBoard->getNumCardPanels() === 0) {
                    continue; // this board has no active subsets or card panels
                }
            }

            /**
             * @var TWSRGroupInfo|TWSRSubsetInfo|TWSRBoardInfo $subsetInfo
             */
            $subsetInfo = new $subRow->group_type(
                $subRow->project_id,
                $subRow->group_id,
                $subRow->group_name,
                $subRow->tds_row_id,
                $subRow->tds_front_approved,
                $subRow->tds_back_approved,
                $subRow->tds_front_out_for_proof,
                $subRow->tds_back_out_for_proof
            );

            $subsetInfo->fillScheduleDates();

            if (!$subsetInfo->filesPrintEstimateDateTime && !$subsetInfo->r1EstimateDateTime) {
                continue; // Group needs either a file to printer estimate or r1 estimate.
            }

            $hasDateInTimeFrame = false;

            if ($subsetInfo->filesPrintEstimateDateTime && $subsetInfo->filesPrintEstimateDateTime <= $this->plus1Month) {
                $hasDateInTimeFrame = true;
            }

            if ($subsetInfo->r1EstimateDateTime && $subsetInfo->r1EstimateDateTime <= $this->plus6Weeks) {
                $hasDateInTimeFrame = true;
            }

            if (!$hasDateInTimeFrame) {
                continue; // Neither f2p nor r1 is within the designated timeframes.
            }

            $subsetInfo->fillNotes();
            $subsetInfo->fillETA();
            $subsetInfo->fillStickerType();
            $subsetInfo->fillPrePro();

            if ($lastProjectInfo === null
                || $lastProjectInfo->projectCode !== $subRow->project_code) {
                if ($lastProjectInfo !== null) {
                    usort($lastProjectInfo->subsetInfos, function ($a, $b) {
                        return $a->filesPrintDateTime - $b->filesPrintDateTime;
                    });
                }

                $projectInfo = new TWSRProjectInfo(
                    $subRow->project_id,
                    $subRow->project_code,
                    $this->getBaseProjectCategory($subRow->project_category_name),
                    $subRow->rex_coordinator_initials,
                    $subRow->abm_initials,
                    $subRow->editor_initials
                );

                //$projectInfo->fillProjectNameBackground();
                //$subsetsProjectsList[$this->getBaseProjectCategory($subRow->project_category_name)][] = $projectInfo;
                $subsetsProjectsList['Projects'][] = $projectInfo;
                $lastProjectInfo = $projectInfo;
            }

            if ($subsetInfo->filesPrintDateTime
                && (!$lastProjectInfo->earliestFilesPrintDateTime
                    || $lastProjectInfo->earliestFilesPrintDateTime > $subsetInfo->filesPrintDateTime)) {
                $lastProjectInfo->earliestFilesPrintDateTime = $subsetInfo->filesPrintDateTime;
            }

            $lastProjectInfo->subsetInfos[] = $subsetInfo;
        }

        ksort($subsetsProjectsList);

        foreach ($subsetsProjectsList as &$subsetsProjectsListCat) {
            usort($subsetsProjectsListCat, function ($a, $b) {
                return $a->earliestFilesPrintDateTime - $b->earliestFilesPrintDateTime;
            });
        }

        return $subsetsProjectsList;
    }

    private static $categoriesT = null;

    private function getBaseProjectCategory($categoryName)
    {
        if (!self::$categoriesT) {
            self::$categoriesT = new ProjectCategories();
        }

        $projectCategory = self::$categoriesT->fetchByName($categoryName, true);
        $baseProjectCategory = $projectCategory;

        while ($baseProjectCategory->parent_project_category_id !== null) {
            $baseProjectCategory = $baseProjectCategory->getParentProjectCategory();
        }

        return $baseProjectCategory->name;
    }

    private function addGroupData()
    {
        $projectsCatInfo = $this->groupInfoProjectInfo();
        $firstRowProductSectionApplied = false;

        foreach ($projectsCatInfo as $projectCategoryName => $projectsInfo) {
            $this->rowN = 1;
            $this->currentSheet = $this->objPHPExcel->createSheet();
            $this->currentSheet->setTitle($projectCategoryName);
            $this->setGlobalSheetStyles();

            foreach ($projectsInfo as $projectInfo) {
                if ($firstRowProductSectionApplied === false) {
                    $this->startNewProjectSection($projectInfo);
                    $firstRowProductSectionApplied = true;
                }

                foreach ($projectInfo->subsetInfos as $subsetInfo) {
                    $this->setRowValues(array(
                        $subsetInfo->groupIdDisplay(),
                        $projectInfo->projectName,
                        $projectInfo->projectCode,
                        $projectInfo->rexCoordInitials,
                        $projectInfo->abmInitials,
                        $projectInfo->editorInitials,
                        $subsetInfo->prePro,
                        $subsetInfo->displayGroupName(),
                        $subsetInfo->fNotes,
                        $subsetInfo->bNotes,
                        $subsetInfo->r1Date,
                        $subsetInfo->filesPrintDate,
                        $subsetInfo->fEta,
                        $subsetInfo->bEta,
                        $subsetInfo->stickerType,
                    ));

                    $projectColorStyle = array(
                        'font' => array(
                            'color' => array('rgb' => $projectInfo->projectNameTextColor),
                        ),
                        'fill' => array(
                            'type' => PHPExcel_Style_Fill::FILL_SOLID,
                            'color' => array('rgb' => $projectInfo->projectNameBackgroundColor)
                        ),
                    );

                    $this->currentSheet
                        ->getStyle("C{$this->rowN}")
                        ->applyFromArray($projectColorStyle);

                    $this->currentSheet->getStyle('H' . $this->rowN)->getAlignment()->setWrapText(true);
                    $this->currentSheet->getStyle('I' . $this->rowN)->getAlignment()->setWrapText(true);
                    $this->currentSheet->getStyle('J' . $this->rowN)->getAlignment()->setWrapText(true);
                    $this->currentSheet->getStyle('P' . $this->rowN)->getAlignment()->setWrapText(true);
                    $this->currentSheet->getStyle('Q' . $this->rowN)->getAlignment()->setWrapText(true);
                    $this->currentSheet->getRowDimension($this->rowN)->setRowHeight(-1);
                    $this->rowN++;
                }
            }
        }

        $this->objPHPExcel->removeSheetByIndex(0);
        $this->currentSheet = $this->objPHPExcel->setActiveSheetIndex(0);
    }

    private function startNewProjectSection(TWSRProjectInfo $projectInfo)
    {
        /*$this->setRowValues(array($projectInfo->projectName));
        $this->currentSheet->mergeCells("A{$this->rowN}:K{$this->rowN}");

        $style = array(
            'font' => array(
                'bold' => true,
                'size' => 15,
                'color' => array('rgb' => $projectInfo->projectNameTextColor),
            ),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' => $projectInfo->projectNameBackgroundColor)
            ),
        );

        $this->currentSheet
            ->getStyle("A{$this->rowN}:M{$this->rowN}")
            ->applyFromArray($style);

        $this->currentSheet->getRowDimension($this->rowN)->setRowHeight(28);
        $this->rowN++;*/

        $this->setRowValues(array(
            'SUBSET ID',
            'SPORT',
            'PRODUCT',
            'REX',
            'ABM',
            'EDT',
            'PREPRO',
            'GROUP',
            'FRONT NOTES',
            'BACK NOTES',
            'R1 DATE',
            'FILE DATE',
            'FRONT ETA',
            'BACK ETA',
            'AUTO TYPE',
            'NOTES',
            'TOPPS UPDATES',
        ));

        $style = array(
            'font' => array(
                'bold' => true,
            ),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' => 'D3D3D3')
            ),
        );

        $this->currentSheet
            ->getStyle("A{$this->rowN}:Q{$this->rowN}")
            ->applyFromArray($style);

        $this->rowN++;
    }

    private function getCell($col, $row)
    {
        return $this->currentSheet
            ->getCellByColumnAndRow($col, $row);
    }

    private function setRowValues($data)
    {
        $colIndex = 0;

        foreach ($data as $datum) {
            $this->getCell($colIndex, $this->rowN)
                ->setValue($datum);

            $colIndex++;
        }
    }

    private function findGroupsResult()
    {
        $subInfoType = TWSRGroupInfo::GROUP_TYPE_SUBSET;
        $brdInfoType = TWSRGroupInfo::GROUP_TYPE_BOARD;

        $q = "
                (SELECT
                    su.id AS group_id,
                    su.name AS group_name,
                    p.id AS project_id,
                    p.code AS project_code,
                    pc.name AS project_category_name,
                    tdsr.id AS tds_row_id,
                    tdsr.front_approved AS tds_front_approved,
                    tdsr.back_approved AS tds_back_approved,
                    tdsr.front_out_for_proof AS tds_front_out_for_proof,
                    tdsr.back_out_for_proof AS tds_back_out_for_proof,
                    CONCAT(LEFT(rex_coord_u.first_name, 1), LEFT(rex_coord_u.last_name, 1)) AS rex_coordinator_initials,
                    CONCAT(LEFT(abm_u.first_name, 1), LEFT(abm_u.last_name, 1)) AS abm_initials,
                    CONCAT(LEFT(editor_u.first_name, 1), LEFT(editor_u.last_name, 1)) AS editor_initials,
                    '{$subInfoType}' as group_type 
                FROM subsets su
                INNER JOIN components c on su.component_id = c.id
                INNER JOIN projects p on c.project_id = p.id
                INNER JOIN project_categories pc ON p.project_category_id = pc.id
                INNER JOIN topps_daily_schedule_rows tdsr on su.id = tdsr.subset_id
                LEFT JOIN users rex_coord_u ON rex_coord_u.id = p.production_coordinator
                LEFT JOIN users abm_u ON abm_u.id = p.assistant_brand_manager
                LEFT JOIN users editor_u ON editor_u.id = p.subject_list_editor
                WHERE
                    p.active = 1
                    AND p.shipped_product = 0
                    AND p.is_test_project = 0
                    AND p.code NOT LIKE 'T%'
                    AND su.proof_by_board = 0
                    AND tdsr.manually_hidden = 0
                    AND tdsr.front_back_impo_complete = 0
                    AND (tdsr.front_approved = 0 OR tdsr.back_approved = 0)
                    AND LEFT(LOWER(su.name), 4) != 'zzz_'
                GROUP BY su.id)
            
            UNION ALL
            
                (SELECT
                    tdsr.board AS group_id,
                    CONCAT('Board ', tdsr.board) AS group_name,
                    p.id AS project_id,
                    p.code AS project_code,
                    pc.name AS project_category_name,
                    tdsr.id AS tds_row_id,
                    tdsr.front_approved AS tds_front_approved,
                    tdsr.back_approved AS tds_back_approved,
                    tdsr.front_out_for_proof AS tds_front_out_for_proof,
                    tdsr.back_out_for_proof AS tds_back_out_for_proof,
                    CONCAT(LEFT(rex_coord_u.first_name, 1), LEFT(rex_coord_u.last_name, 1)) AS rex_coordinator_initials,
                    CONCAT(LEFT(abm_u.first_name, 1), LEFT(abm_u.last_name, 1)) AS abm_initials,
                    CONCAT(LEFT(editor_u.first_name, 1), LEFT(editor_u.last_name, 1)) AS editor_initials,
                    '{$brdInfoType}' as group_type 
                FROM topps_daily_schedule_rows tdsr
                INNER JOIN projects p ON tdsr.project_id = p.id
                INNER JOIN project_categories pc ON p.project_category_id = pc.id
                LEFT JOIN users rex_coord_u ON rex_coord_u.id = p.production_coordinator
                LEFT JOIN users abm_u ON abm_u.id = p.assistant_brand_manager
                LEFT JOIN users editor_u ON editor_u.id = p.subject_list_editor
                WHERE
                    tdsr.board != 0
                    AND p.active = 1
                    AND p.shipped_product = 0
                    AND p.is_test_project = 0
                    AND p.code NOT LIKE 'T%'
                    AND tdsr.manually_hidden = 0
                    AND tdsr.front_back_impo_complete = 0
                    AND (tdsr.front_approved = 0 OR tdsr.back_approved = 0)
                GROUP BY p.id, tdsr.board)
         
            ORDER BY project_category_name, project_code, group_name";

        return mysql_query($q);
    }
}
