<?php

class GlobalListProcessor
{
    protected $projects;
    protected $currentRow = 1;
    protected $currentSheet;
    protected $currentBook;
    protected $saveFileName;
    protected $milestones;
    protected $backgroundColors;

    const DEFAULT_MILESTONE_DATE_COLOR = '000000';
    const COMPLETED_MILESTONE_DATE_COLOR = '00941f';
    const PAST_DUE_MILESTONE_DATE_COLOR = 'ab1538';

    protected $DEFAULT_BACKGROUND_COLORS = array(
        'F0F7AF',
        'DDDDDD',
        'FCE4D6',
        'BAD8D7',
        'FFCC00',
        '99FF99',
        'FFCCFF',
        'C6E0B4',
        'FF7C80',
        '00B0F0',
        'FF9966',
        '00FFFF',
        '3399FF',
    );

    public function __construct($projects)
    {
        $this->projects = $projects;
        $this->backgroundColors = array_unique($this->DEFAULT_BACKGROUND_COLORS);
    }

    public function handle()
    {
        $this->setupDoc();
        $this->addHeaders();
        $this->addProjects();
        return $this->saveDoc();
    }

    public function saveFileDownloadPath()
    {
        return URL_APPLICATION_BASE . 'RequestReports/misc-files/delayed/' . $this->saveFileName;
    }

    protected function addHeaders()
    {
        $data = array(
            'Project',
            'Subset/Board',
        );

        $milestonesT = new Milestones();
        $this->milestones = $milestonesT->fetchAllMilestones();

        foreach ($this->milestones as $milestone) {
            $data[] = $milestone->name;
        }

        $data[] = 'Billed';
        $data[] = 'Cancelled';

        $this->addRow($data);
    }

    protected function addProjects()
    {
        $colorIndex = 0;

        foreach ($this->projects as $project) {
            $this->addProject($project, $colorIndex);

            $colorIndex++;
            if (!isset($this->backgroundColors[$colorIndex])) {
                $colorIndex = 0;
            }
        }
    }

    protected function numCardsForSubset($subsetId)
    {
        $cardsT = new Cards();
        $select = $cardsT->getAdapter()->select()
            ->from('cards', array('no_of_cards' => 'count(*)'))
            ->join('card_panels', 'cards.id=card_panels.card_id', array())
            ->join('subsets', 'subsets.id=cards.subset_id', array())
            ->join('components', 'components.id=subsets.component_id', array())
            ->join('projects', 'projects.id=components.project_id', array())
            ->where('subsets.id = ?', $subsetId);

        $results = $cardsT->getAdapter()->fetchAll($select);

        return $results[0]['no_of_cards'];
    }

    protected function numCardsForBoard($projectId, $boardNumber)
    {
        $cardsT = new Cards();
        $select = $cardsT->getAdapter()->select()
            ->from('cards', array('no_of_cards' => 'count(*)'))
            ->join('card_panels', 'cards.id=card_panels.card_id', array())
            ->join('subsets', 'subsets.id=cards.subset_id', array())
            ->join('components', 'components.id=subsets.component_id', array())
            ->join('projects', 'projects.id=components.project_id', array())
            ->where('projects.id = ?', $projectId)
            ->where('card_panels.board = ?', $boardNumber);

        $results = $cardsT->getAdapter()->fetchAll($select);

        return $results[0]['no_of_cards'];
    }

    protected function addProject(Project $project, $colorIndex)
    {
        $projectMilestonesT = new ProjectMilestones();
        $groupRows = array();

        foreach ($projectMilestonesT->fetchByProjectId($project->id) as $projectMilestone) {
            foreach ($projectMilestone->getProofgroupMilestones() as $proofGroupMilestone) {
                if ($proofGroupMilestone->subset_id) {
                    $groupStr = "subset_{$proofGroupMilestone->subset_id}";
                } else if ($proofGroupMilestone->board_number) {
                    $groupStr = "board_{$proofGroupMilestone->board_number}";
                } else {
                    continue;
                }

                if (!isset($groupRows[$groupStr])) {
                    $billedVal = '';
                    if ($project->billed) {
                        $billedVal = $project->formatBilledDate();
                        if (empty($billedVal)) {
                            $billedVal = 'Y';
                        }
                    }

                    $groupName = $proofGroupMilestone->getName();

                    if ($proofGroupMilestone->subset_id) {
                        if (stripos($groupName, 'zzz') === 0 || $groupName === 'PACKAGING' || $groupName === 'SELL SHEET' || $groupName === 'SELLSHEET') {
                            continue;
                        }

                        $groupName .= " ({$this->numCardsForSubset($proofGroupMilestone->subset_id)})";
                    } else if ($proofGroupMilestone->board_number) {
                        $groupName .= " ({$this->numCardsForBoard($project->id, $proofGroupMilestone->board_number)})";
                    }

                    $cancelledVal = '';

                    $groupRows[$groupStr] = array(
                        'project_code' => $project->code,
                        'group' => $groupName,
                        'billed' => $billedVal,
                        'cancelled' => $cancelledVal,
                    );
                }

                $milestone = $projectMilestone->getMilestone();

                if ($proofGroupMilestone->actual_date) {
                    $date = $proofGroupMilestone->actual_date;
                    $color = self::COMPLETED_MILESTONE_DATE_COLOR;
                } else {
                    $estimateTime = strtotime($proofGroupMilestone->estimated_date);
                    $nowTime = strtotime('now');
                    $date = $proofGroupMilestone->estimated_date;

                    if ($nowTime > $estimateTime) {
                        $color = self::PAST_DUE_MILESTONE_DATE_COLOR;
                    } else {
                        $color = self::DEFAULT_MILESTONE_DATE_COLOR;
                    }
                }

                $dateFormatted = '';

                if ($date) {
                    $dateT = strtotime($date);

                    if ($dateT) {
                        $dateFormatted = date('m/d/Y', $dateT);
                    }
                }

                $groupRows[$groupStr][$milestone->id] = array(
                    'value' => $dateFormatted,
                    'color' => $color
                );
            }
        }

        foreach ($groupRows as $groupRowInfo) {
            $data = array(
                $groupRowInfo['project_code'],
                $groupRowInfo['group'],
            );

            foreach ($this->milestones as $milestone) {
                if (isset($groupRowInfo[$milestone->id])) {
                    $data[] = $groupRowInfo[$milestone->id];
                } else {
                    $data[] = '';
                }
            }

            $data[] = $groupRowInfo['billed'];
            $data[] = $groupRowInfo['cancelled'];

            $this->addRow($data, $colorIndex);
        }
    }

    protected function setupDoc()
    {
        $objReader = new PHPExcel_Reader_Excel5();
        $this->currentBook = $objReader->load("../info/SubjectGroups.xls");
        $this->currentSheet = $this->currentBook->setActiveSheetIndex(0);
        $this->currentSheet->freezePane('A2');
    }

    protected function saveDoc()
    {
        $this->currentSheet->getColumnDimension('A')->setWidth(15);
        $this->currentSheet->getColumnDimension('B')->setWidth(50);
        $this->currentSheet->getColumnDimension('C')->setWidth(0);
        $this->currentSheet->getColumnDimension('D')->setWidth(20);
        $this->currentSheet->getColumnDimension('E')->setWidth(0);
        $this->currentSheet->getColumnDimension('F')->setWidth(0);
        $this->currentSheet->getColumnDimension('G')->setWidth(0);
        $this->currentSheet->getColumnDimension('H')->setWidth(20);
        $this->currentSheet->getColumnDimension('I')->setWidth(0);
        $this->currentSheet->getColumnDimension('J')->setWidth(20);
        $this->currentSheet->getColumnDimension('K')->setWidth(0);
        $this->currentSheet->getColumnDimension('L')->setWidth(0);
        $this->currentSheet->getColumnDimension('M')->setWidth(20);
        $this->currentSheet->getColumnDimension('N')->setWidth(20);
        $this->currentSheet->getColumnDimension('O')->setWidth(20);
        $this->currentSheet->getColumnDimension('P')->setWidth(15);
        $this->currentSheet->getColumnDimension('Q')->setWidth(15);

        $this->currentSheet->setTitle('Tasks');

        $objWriter = new PHPExcel_Writer_Excel5($this->currentBook);
        $this->saveFileName = 'ProjectScheduleGlobalList_' . date('Y-m-d_H_i_s') . '.xls';
        $fileLoc = 'RequestReports/misc-files/delayed/' . $this->saveFileName;
        $objWriter->save(PATH_APPLICATION_BASE . $fileLoc);
        return $fileLoc;
    }

    protected function addRow($data, $colorIndex = null)
    {
        foreach ($data as $colI => $colContent) {
            if (is_array($colContent)) {
                $val = $colContent['value'];

                $this->currentSheet->getStyleByColumnAndRow($colI, $this->currentRow)->applyFromArray(array(
                    'font' => array(
                        'bold' => true,
                        'color' => array('rgb' => $colContent['color'])
                    )
                ));
            } else {
                $val = $colContent;
            }

            $this->currentSheet->getCellByColumnAndRow($colI, $this->currentRow)->setValue($val);
        }

        if ($colorIndex !== null) {
            $this->currentSheet->getStyle("A{$this->currentRow}:T{$this->currentRow}")->applyFromArray(
                array(
                    'fill' => array(
                        'type' => PHPExcel_Style_Fill::FILL_SOLID,
                        'color' => array('rgb' => $this->backgroundColors[$colorIndex])
                    )
                )
            );
        }

        $this->currentRow++;
    }
}
