<?php

require_once("../includes/class.Users.php");
require_once("../includes/class.Projects.php");
require_once("../includes/class.ProjectMilestones.php");
require_once("../includes/class.Milestones.php");
require_once("../includes/class.ProofgroupMilestones.php");
require_once("../includes/class.Subsets.php");
require_once("../includes/class.ToppsDailyScheduleColumns.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

class CoordinatorR1Processor
{
    private $user;
    private $saveFileName;
    private $currentSheet;
    private $currentRow = 1;
    private $cutoffDate;

    public function __construct(User $user, $cutoffDate)
    {
        $this->user = $user;
        $this->cutoffDate = $cutoffDate;
    }

    public function saveFileDownloadPath()
    {
        return URL_APPLICATION_BASE . 'RequestReports/misc-files/' . $this->saveFileName;
    }

    public function invoke()
    {
        $objReader = new PHPExcel_Reader_Excel5();
        $currentBook = $objReader->load("../info/SubjectGroups.xls");
        $this->currentSheet = $currentBook->setActiveSheetIndex(0);
        $this->currentSheet->freezePane('A2');

        $this->addHeaders();
        $this->generateRows();

        $this->currentSheet->getColumnDimension('A')->setWidth(15);
        $this->currentSheet->getColumnDimension('B')->setWidth(50);
        $this->currentSheet->getColumnDimension('C')->setWidth(15);
        $this->currentSheet->getColumnDimension('D')->setWidth(20);
        $this->currentSheet->getColumnDimension('E')->setWidth(20);
        $this->currentSheet->getColumnDimension('F')->setWidth(20);
        $this->currentSheet->getColumnDimension('G')->setWidth(200);

        $this->currentSheet->setTitle('Groups');

        $objWriter = new PHPExcel_Writer_Excel5($currentBook);
        $this->saveFileName = 'CoordinatorR1Report_' . date('Y-m-d_H_i_s') . '.xls';
        $objWriter->save('..\RequestReports\misc-files\\' . $this->saveFileName);
    }

    private function addHeaders()
    {
        $data = array(
            'Project',
            'Subset/Board',
            'Side',
            'Due',
            'Manual Comp',
            'Cur. Loc.',
            'Note',
        );

        $this->addRow($data);
    }

    private function addRow($data)
    {
        foreach ($data as $colI => $colContent) {
            $this->currentSheet->getCellByColumnAndRow($colI, $this->currentRow)->setValue($colContent);
        }

        $this->currentRow++;
    }

    private function generateRows()
    {
        $pgMT = new Proofgroupmilestones();
        $milestonesT = new Milestones();
        $r1Milestone = $milestonesT->fetchBySystemName('r1_proofs');
        $subsetsT = new Subsets();

        $sel = $pgMT->select()->setIntegrityCheck(false)
            ->from(array('pm' => 'project_milestones'), array())
            ->join(array('pr' => 'projects'), 'pr.id = pm.project_id', array('project_code' => 'pr.code', 'project_id' => 'pr.id'))
            ->join(array('pgm' => 'proofgroup_milestones'), 'pm.id = pgm.project_milestone_id')
            ->where("pgm.estimated_date IS NOT NULL")
            ->where("pgm.actual_date IS NULL")
            ->where("NOT pr.is_test_project")
            ->where("pr.active")
            ->where("NOT pr.shipped_product")
            ->where("NOT pr.billed")
            ->where('pm.milestone_id = ?', $r1Milestone->id)
            ->where('pr.production_coordinator = ?', $this->user->id)
            ->where("DATE(pgm.estimated_date) < ?", $this->cutoffDate)
            ->order(array('pgm.estimated_date'));

        /**
         * @var Proofgroupmilestone[] $pgInfos
         */
        $pgInfos = $pgMT->fetchAll($sel);

        foreach ($pgInfos as $proofGroupMilestone) {
            if (!$proofGroupMilestone->subset_id && !$proofGroupMilestone->board_number) {
                continue;
            }

            $isManualCompFront = false;
            $isManualCompBack = false;

            if ($proofGroupMilestone->subset_id) {
                $subset = $subsetsT->fetchById($proofGroupMilestone->subset_id);

                if ($subset) {
                    if (stripos($subset->name, 'ZZZ') === 0) {
                        continue;
                    }

                    $compMethodFront = $subset->get_composition_method('front');
                    $compMethodBack = $subset->get_composition_method('back');

                    if ($compMethodFront && stripos($compMethodFront->method, 'manual') !== false) {
                        $isManualCompFront = true;
                    }

                    if ($compMethodBack && stripos($compMethodBack->method, 'manual') !== false) {
                        $isManualCompBack = true;
                    }

                    if ($subset->all_dnc()) {
                        continue;
                    }
                }
            }

            $name = $proofGroupMilestone->getName();
            $due = date('m/d/Y', strtotime($proofGroupMilestone->estimated_date));

            foreach (array('F', 'B') as $side) {
                if (!$this->hasProofsPublished($proofGroupMilestone, $side)) {
                    $notes = $this->latestTDSSideNote($proofGroupMilestone, $side);

                    if ($side === 'F' && $isManualCompFront) {
                        $manual = 'Manual';
                    } else if ($side === 'B' && $isManualCompBack) {
                        $manual = 'Manual';
                    } else {
                        $manual = '';
                    }

                    $this->addRow(array(
                        $proofGroupMilestone->project_code,
                        $name,
                        $side,
                        $due,
                        $manual,
                        $notes['location'],
                        $notes['general'],
                    ));
                }
            }
        }
    }

    private function latestTDSSideNote($proofGroupMilestone, $side)
    {
        $colsT = new ToppsDailyScheduleColumns();

        if ($side === 'F') {
            $colName = 'front';
        } else {
            $colName = 'back';
        }

        $col = $colsT->fetchByName($colName);

        if ($proofGroupMilestone->board_number) {
            $rowSearch = " AND ro.project_id = {$proofGroupMilestone->project_id} AND ro.board = {$proofGroupMilestone->board_number} ";
        } else {
            $rowSearch = " AND ro.subset_id = {$proofGroupMilestone->subset_id} ";
        }

        $res = mysql_query("SELECT cp.raw_value
            FROM
                topps_daily_schedule_cells ce
                INNER JOIN topps_daily_schedule_cell_parts cp ON ce.id = cp.cell_id
                INNER JOIN topps_daily_schedule_rows ro ON ro.id = ce.row_id
            WHERE
                cp.is_hidden = 0
                AND ce.column_id = {$col->id}
                {$rowSearch}
            ORDER BY cp.dt_insert DESC");

        $generalNotes = array();
        $locationNotes = array();

        while ($row = mysql_fetch_assoc($res)) {
            if (stripos($row['raw_value'], 'Cur.Loc.:') !== false) {
                $locationNotes[] = trim(str_replace('Cur.Loc.:', '', $row['raw_value']));
            } else {
                $generalNotes[] = trim($row['raw_value']);
            }
        }

        return array(
            'general' => implode(" | ", $generalNotes),
            'location' => implode(" | ", $locationNotes),
        );
    }

    private function hasProofsPublished($proofGroupMilestone, $side)
    {
        if ($proofGroupMilestone->board_number) {
            $res = mysql_query("SELECT COUNT(DISTINCT ps.id) AS total_rounds
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$$proofGroupMilestone->board_number}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$side}'
                                                        AND psp.is_blank='0'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num='0'
                                                         AND ps.imposition_id='0'
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.robot_round_letter=''
                                WHERE
                                    p.code='{$proofGroupMilestone->project_code}'
                                    AND ca.active=1");
        } else {
            $res = mysql_query("SELECT COUNT(DISTINCT ps.id) AS total_rounds
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board=0
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$side}'
                                                              AND psp.is_blank=0
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.robot_round_letter=''
                                WHERE
                                    s.id='{$proofGroupMilestone->subset_id}'
                                    AND ca.active=1");
        }

        $row = mysql_fetch_assoc($res);
        $hasProofsPublished = false;

        if ($row && $row['total_rounds'] > 0) {
            $hasProofsPublished = true;
        }

        return $hasProofsPublished;
    }
}
