<?php
require_once('class.Users.php');
require_once('../Scheduling/class.ScheduleAPI.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');
require_once('class.MilestoneResolutionFunctions.php');
require_once("class.PaceJobParts.php");
require_once('class.Subsets.php');
require_once('class.JobJackets.php');
require_once('class.ProjectBoards.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../ProofReviewCenter/class.Proof.php');
require_once('../Dashboard/class.CardImagesNoZ.php');
require_once('class.ProofSetAdditionalRequests.php');

abstract class ToppsDailyScheduleCellPartSystemClasses
{
    public $value = '';
    public $raw_value = '';

    /**
     * @var ToppsDailyScheduleColumn
     */
    protected $column;

    /**
     * @var ToppsDailyScheduleRow
     */
    protected $row;

    public static $subset_status_cache = array();
    public static $subset_cache = array();

    public static $subsetsClass;
    public static $tdsCellsClass;
    public static $tdsColumnsClass;

    public static $job_cache = array();

    public static $paceJobsClass = null;

    public function __construct($column, $row)
    {
        $this->column = $column;
        $this->row = $row;
        $this->init();
    }

    /**
     * @return Subset
     */
    public function get_subset()
    {
        if (isset(self::$subset_cache[$this->row->subset_id])) {
            return self::$subset_cache[$this->row->subset_id];
        } else {
            if (!self::$subsetsClass) self::$subsetsClass = new Subsets();
            self::$subset_cache[$this->row->subset_id] = self::$subsetsClass->fetchById($this->row->subset_id);
            return self::$subset_cache[$this->row->subset_id];
        }
    }

    public function get_subset_status()
    {
        if (!empty(self::$subset_status_cache[$this->row->subset_id])) {
            return self::$subset_status_cache[$this->row->subset_id];
        } else {
            $res = mysql_query("SELECT * FROM subset_status WHERE subset_id = {$this->row->subset_id}");
            $row = mysql_fetch_assoc($res);
            self::$subset_status_cache[$this->row->subset_id] = $row;
            return $row;
        }
    }

    public function insertPart($cell = null)
    {
        $cellPartsSystemClass = new ToppsDailyScheduleCellPartsSystem();
        if (!$cell) {
            $cell = $this->row->get_cell_by_column($this->column);
        }
        $cellPartsSystemClass->insert(
            array(
                'cell_id' => $cell->id,
                'value' => $this->value,
                'raw_value' => $this->raw_value
            )
        );
    }

    protected $_doesMixCardTypes;

    protected function doesGroupMixCardTypes()
    {
        if ($this->_doesMixCardTypes !== null) {
            return $this->_doesMixCardTypes;
        }

        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            $this->_doesMixCardTypes = false;
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
            $group = $this->row->getBoard();
            $this->_doesMixCardTypes = $group->doesBoardMixCardTypes();
        } else {
            $this->_doesMixCardTypes = false;
        }

        return $this->_doesMixCardTypes;
    }

    abstract public function init();

    public static function get_pace_job($project_id)
    {
        if (isset(self::$job_cache[$project_id])) return self::$job_cache[$project_id];
        if (!self::$paceJobsClass) self::$paceJobsClass = new PaceJobs();
        self::$job_cache[$project_id] = self::$paceJobsClass->fetchByProjectId($project_id);
        return self::$job_cache[$project_id];
    }

    public static $paceJobPartsClass = null;
    public static $jobJacketsClass = null;
    public static $getJobPartCache = array();

    public function getJobPart()
    {
        $paceJob = self::get_pace_job($this->row->project_id);
        $part = null;

        if ($paceJob) {
            if (!self::$paceJobPartsClass) self::$paceJobPartsClass = new PaceJobParts();

            if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
                $cacheKey = $paceJob->id . '-subset-' . $this->row->subset_id;

                if (array_key_exists($cacheKey, self::$getJobPartCache)) {
                    return self::$getJobPartCache[$cacheKey];
                }

                $part = self::$paceJobPartsClass->fetchByPaceJobAndSubsetID($paceJob->id, $this->row->subset_id);

                self::$getJobPartCache[$cacheKey] = $part;
            } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
                $cacheKey = $paceJob->id . '-board-' . $this->row->board;

                if (array_key_exists($cacheKey, self::$getJobPartCache)) {
                    return self::$getJobPartCache[$cacheKey];
                }

                $part = self::$paceJobPartsClass->fetchByPaceJobAndBoardNo($paceJob->id, $this->row->board);

                self::$getJobPartCache[$cacheKey] = $part;
            } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Imposition) {
                $cacheKey = $paceJob->id . '-imposition-' . $this->row->imposition_id;

                if (array_key_exists($cacheKey, self::$getJobPartCache)) {
                    return self::$getJobPartCache[$cacheKey];
                }

                $part = self::$paceJobPartsClass->fetchByPaceJobAndImpositionId($paceJob->id, $this->row->imposition_id);

                self::$getJobPartCache[$cacheKey] = $part;
            }
        }

        return $part;
    }

    public function getJobJacket($side)
    {
        $part = $this->getJobPart();
        $jobJacket = null;

        if ($part) {
            if (!self::$jobJacketsClass) self::$jobJacketsClass = new JobJackets();
            $jobJacket = self::$jobJacketsClass->fetchByPaceJobIdAndCardPanelSide($part->id, $side, true);
        }

        return $jobJacket;
    }

    /**
     * @return JobJacket[]
     */
    public function getJobJackets()
    {
        $jobJackets = array();

        if ($jjF = $this->getJobJacket('F')) {
            $jobJackets['F'] = $jjF;
        }

        if ($jjB = $this->getJobJacket('B')) {
            $jobJackets['B'] = $jjB;
        }

        return $jobJackets;
    }
}

class system_priority extends ToppsDailyScheduleCellPartSystemClasses
{
    protected static $priority_class_map = array(
        ToppsDailyScheduleRowPriority::Red => 'red',
        ToppsDailyScheduleRowPriority::Yellow => 'yellow',
        ToppsDailyScheduleRowPriority::Green => 'green',
        ToppsDailyScheduleRowPriority::White => 'white',
    );

    public function init()
    {
        $rowPriorityKey = $this->row->priority;

        if (!isset(self::$priority_class_map[$rowPriorityKey])) {
            $rowPriorityKey = ToppsDailyScheduleRowPriority::Red;
        }

        $image_color = self::$priority_class_map[$rowPriorityKey];
        $this->raw_value = $this->row->priority;

        $this->value = "
            <span class='priority-num-no-display'>{$this->raw_value}</span>
            <img src='../images/priority-{$image_color}.png' class='row-priority'/>
        ";
    }
}

class system_date_pt_first_entered extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
    }
}

class system_pace_info extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {

    }
}

class system_job_number extends system_pace_info
{
    public function init()
    {
        parent::init();
        $paceJob = self::get_pace_job($this->row->project_id);
        if ($paceJob) {
            $this->value = $paceJob["job_number"];
            $this->raw_value = $this->value;
        }
    }
}

class system_part extends system_pace_info
{
    public function init()
    {
        parent::init();
        $paceJobPart = $this->getJobPart();

        if ($paceJobPart) {
            $this->raw_value = $paceJobPart["job_part"];
            $this->value = "<b>{$this->raw_value}</b>";
        }
    }
}

class system_group_name extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            $subset = $this->get_subset();
            if ($subset) {
                $project = $subset->getComponent(true)->getProject();
                $projectDivision = $project->getProjectDivision();

                $this->value = $subset['name'];
                $this->raw_value = $this->value;

                $dnc_status = $subset->get_dnc_status_str();
                if (!empty($dnc_status)) {
                    $this->value .= " <span class='subset_is_dnc'>{$dnc_status}</span>";
                    $this->raw_value .= " {$dnc_status}";
                }

                if ($this->hasOCA()) {
                    $this->value .= " <span class='subset_is_oca'>*OCA*</span>";
                    $this->raw_value .= " OCA";
                }

                if ($projectDivision->name === 'TEL') {
                    $resCardSubjectInGroup = mysql_query("SELECT cs.team
                            FROM subsets su
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                su.id = {$subset->id}
                                AND ca.active = 1
                                AND LENGTH(cs.team) > 0
                            ORDER BY cs.id
                            LIMIT 1");

                    $rowCardSubjectInGroup = mysql_fetch_assoc($resCardSubjectInGroup);

                    if ($rowCardSubjectInGroup) {
                        $this->value .= "<br/>{$rowCardSubjectInGroup['team']}";
                        $this->raw_value .= "\n{$rowCardSubjectInGroup['team']}";
                    }
                }

                $this->addExtraSubsetLinks($project);
            } else {
                $this->row->manually_hidden = 1;
                $this->row->manually_hidden_by = 68;
                $this->row->save();
            }
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
            $board = $this->row->getBoard();

            if ($board) {
                $project = $board->fetchProject();
                $this->value = "Board {$board->board_num}";
                $this->raw_value = $this->value;

                $dnc_status = $board->get_dnc_status_str();
                if (!empty($dnc_status)) {
                    $this->value .= " <span class='subset_is_dnc'>{$dnc_status}</span>";
                    $this->raw_value .= " {$dnc_status}";
                }

                $resCardSubjectInGroup = mysql_query("SELECT cs.team
                            FROM subsets su
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                su.proof_by_board = 1
                                AND co.project_id = {$project->id}
                                AND cp.board = {$board->board_num}
                                AND ca.active = 1
                                AND LENGTH(cs.team) > 0
                            ORDER BY cs.id
                            LIMIT 1");

                $rowCardSubjectInGroup = mysql_fetch_assoc($resCardSubjectInGroup);

                if ($rowCardSubjectInGroup) {
                    $this->value .= "<br/>{$rowCardSubjectInGroup['team']}";
                    $this->raw_value .= "\n{$rowCardSubjectInGroup['team']}";
                }

                if ($this->doesGroupMixCardTypes()) {
                    $this->value .= "<br/>Mixed Card Types";
                    $this->raw_value .= "\nMixed Card Types";
                }

                $resCheckHasActiveCard = mysql_query("SELECT
                                COUNT(distinct cards.id) AS num_cards,
                                COUNT(distinct CASE WHEN cards.active THEN cards.id END) AS num_active_cards
                              FROM cards
                              INNER JOIN subsets ON subsets.id = cards.subset_id
                              INNER JOIN components ON subsets.component_id = components.id
                              INNER JOIN projects ON components.project_id = projects.id
                              INNER JOIN card_panels ON card_panels.card_id = cards.id
                              WHERE
                                 projects.id={$project->id}
                                 AND card_panels.board={$board->board_num}
                              GROUP BY projects.id");

                if (mysql_num_rows($resCheckHasActiveCard) === 0) {
                    $this->value .= "<br/><b class='red-caps-header'>ALL CARDS UNASSIGNED FROM BOARD</b>";
                    $this->raw_value .= "\nALL CARDS UNASSIGNED FROM BOARD";
                } else {
                    $rowCheckHasActiveCard = mysql_fetch_assoc($resCheckHasActiveCard);

                    if ($rowCheckHasActiveCard && !$rowCheckHasActiveCard['num_active_cards']) {
                        $this->value .= "<br/><b class='red-caps-header'>NO ACTIVE CARDS ON BOARD</b>";
                        $this->raw_value .= "\nNO ACTIVE CARDS ON BOARD";
                    }
                }

                $this->addExtraBoardLinks();
            } else {
                $this->row->manually_hidden = 1;
                $this->row->manually_hidden_by = 68;
                $this->row->save();
            }
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Imposition) {
            $this->value = $this->row->imposition_name;
            if ($this->row->imposition_id) {
                $resImpo = mysql_query("SELECT name FROM imposition WHERE id={$this->row->imposition_id}");
                if ($rowImpo = mysql_fetch_assoc($resImpo)) {
                    $this->value .= " (Linked: {$rowImpo['name']})";
                }
            }
            $this->raw_value = $this->value;
        }
    }

    protected function addExtraBoardLinks()
    {
        $this->value .= "<div>";
        $this->value .= "<img class='tds-icon-subset-list' onclick='showSubsetListPopup({$this->row->project_id}, {$this->row->board})' width='18' height='16' src='../images/icons/sub-list.png' />";
        $this->raw_value .= "Subset List";

        if ($this->hasPartialProof()) {
            $this->value .= "<a class='tds-icon-partial-proof' target='_blank' href='../JobJackets/partialProofInfo.php?projectId={$this->row->project_id}&board={$this->row->board}'><img width='18' height='16' src='../images/work.png' /></a>";
            $this->raw_value .= "Partial Proof";
        }

        $this->value .= "</div><div class='clearfix'></div>";
    }

    protected function addExtraSubsetLinks($project)
    {
        $subset = $this->get_subset();
        $listLinks = array();

        if ($subset) {
            if ($subset->proof_by_board) {
                $listLinks[] = array(
                    'value' => "<img class='tds-icon-subset-list' onclick='showBoardListPopup({$this->row->subset_id})' width='18' height='16' src='../images/icons/sub-list.png' />",
                    'raw_value' => "Board List",
                );
            }

            if ($project && $project->team_mode) {
                $listLinks[] = array(
                    'value' => "<img class='tds-icon-subset-list' onclick='showTeamListPopup({$this->row->subset_id})' width='18' height='16' src='../images/icons/sub-list.png' />",
                    'raw_value' => "Team List",
                );
            }
        }

        if (count($listLinks)) {
            $this->value .= "<div>";

            foreach ($listLinks as $listLink) {
                $this->value .= $listLink['value'];
                $this->raw_value .= $listLink['raw_value'];
            }

            $this->value .= "</div><div class='clearfix'></div>";
        }
    }

    protected function hasOCA()
    {
        $jobJackets = $this->getJobJackets();

        foreach ($jobJackets as $jobJacket) {
            if ($jobJacket && $jobJacket->is_oca) {
                return true;
            }
        }

        return false;
    }

    protected function hasPartialProof()
    {
        $jobJackets = $this->getJobJackets();

        foreach ($jobJackets as $jobJacket) {
            if ($jobJacket && $jobJacket->hasPartialProofs()) {
                return true;
            }
        }

        return false;
    }
}

class system_component extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset
            || $this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
            $subsets = array();

            if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
                $subsets[] = $this->get_subset();
            } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
                if ($board = $this->row->getBoard()) {
                    $subsets = $board->fetchSubsets();
                }
            }

            if (count($subsets)) {
                $componentNames = array();

                foreach ($subsets as $subset) {
                    $component = $subset->getComponent(true);

                    if ($component && !in_array($component->name, $componentNames, true)) {
                        $componentNames[] = $component->name;
                    }
                }

                $this->value = implode(' | ', $componentNames);
                $this->raw_value = $this->value;
            }
        }
    }
}

class system_get_project_row extends ToppsDailyScheduleCellPartSystemClasses
{
    public static $fetched_projects = array();

    public function init()
    {
        if (!isset(self::$fetched_projects[$this->row->project_id])) {
            $res = mysql_query("SELECT code, 
                                                production_coordinator, 
                                                associate_project_manager, 
                                                subject_list_editor,
                                                mastered_by
                                FROM projects
                                WHERE id = {$this->row->project_id}");

            $row = mysql_fetch_assoc($res);

            self::$fetched_projects[$this->row->project_id] = $row;
        }
    }
}

class system_project_code extends system_get_project_row
{
    public function init()
    {
        parent::init();
        $this->raw_value = parent::$fetched_projects[$this->row->project_id]['code'];
        $this->value = "<b>{$this->raw_value}</b>";
    }
}

class system_project_manager_names extends system_get_project_row
{
    /**
     * @var Users|null
     */
    public static $usersClass;

    public function init()
    {
        parent::init();

        if (!self::$usersClass) {
            self::$usersClass = new Users();
        }

        $this->value = '';
        $this->raw_value = '';
        $names = array();

        if ($prodCoordUN = $this->get_user_display_name(parent::$fetched_projects[$this->row->project_id]['production_coordinator'])) {
            $names['RC'] = $prodCoordUN;
        }

        if ($slEditorUN = $this->get_user_display_name(parent::$fetched_projects[$this->row->project_id]['subject_list_editor'])) {
            $names['SL'] = $slEditorUN;
        }

        if ($masteredUN = $this->get_user_display_name(parent::$fetched_projects[$this->row->project_id]['mastered_by'])) {
            $names['MB'] = $masteredUN;
        }

        foreach ($names as $title => $username) {
            $this->value .= "<b>{$title}</b> {$username}<br/>";
            $this->raw_value .= "{$title} {$username}\n";
        }
    }

    public function get_user_display_name($user_id)
    {
        $nm = null;

        if ($user_id && $user = self::$usersClass->fetchById($user_id, true)) {
            $nm = $user->username;
        }

        return $nm;
    }
}

class system_description extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
    }
}

class system_number_of_cards extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            $row = $this->get_subset_status();
            if ($row && intval($row['dash_total_cards']) > 0) {
                $this->value = $row['dash_hi_low_topps_card_id'] . "<br/>" . $row['dash_total_cards'];
                $this->raw_value = $row['dash_hi_low_topps_card_id'] . ' ' . $row['dash_total_cards'];
            }
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
            if ($board = $this->row->getBoard()) {
                if ($board_status = $board->getBoardStatus()) {
                    if (intval($board_status['dash_total_cards']) > 0) {
                        $this->value = $board_status['dash_hi_low_topps_card_id'] . "<br/>" . $board_status['dash_total_cards'];
                        $this->raw_value = $board_status['dash_hi_low_topps_card_id'] . ' ' . $board_status['dash_total_cards'];
                    }
                }
            }
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Imposition) {
            // TODO: not sure if we will need this. they assign impositions by hand before the impo is entered in CF
            // do they manually enter # cards as a note?
        }
    }
}

class system_date_due extends system_pace_info
{
    protected $side = 'F';

    public function init()
    {
        parent::init();
        $this->setVDSDateForPart($this->getJobJacket($this->side));
    }

    /**
     * @param JobJacket|null $jobJacket
     * @return void
     */
    private function setVDSDateForPart($jobJacket)
    {
        if ($jobJacket && $jobJacket->proof_due) {
            $vdsTime = strtotime($jobJacket->proof_due);

            if ($vdsTime) {
                $this->value = date('m/d/y', $vdsTime);
                $this->raw_value = $this->value;
                $this->row->save();
            }
        }
    }
}

class system_date_due_back extends system_date_due
{
    protected $side = 'B';
}

class system_date_entered_front extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
    }
}

class system_date_entered_back extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
    }
}

class system_schedule_column extends ToppsDailyScheduleCellPartSystemClasses
{
    public $schedule_dates_result;


    public function init()
    {
        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Imposition) {
            return;
        }

        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
            $this->schedule_dates_result = ScheduleAPI::get_schedule_dates_subset(
                $this->row->board, false, true, "m/d/Y", $this->row->project_id, "m.sequence_no ASC"
            );
        } else {
            $this->schedule_dates_result = ScheduleAPI::get_schedule_dates_subset(
                $this->row->subset_id, false, true, "m/d/Y", null, "m.sequence_no ASC"
            );
        }

        if (!$this->schedule_dates_result
            || !isset($this->schedule_dates_result['dates'])
            || !count($this->schedule_dates_result['dates'])) {
            $this->schedule_dates_result = null;
            $this->value = '';
            $this->raw_value = '';
        }
    }
}

class system_schedule_side extends system_schedule_column
{
    protected $side_long;
    protected $side_short;

    public static function someRejectedInSubset($subset, $sideShort)
    {
        $panels = $subset->getPanels();

        foreach ($panels as $subset_panel) {
            if (self::someRejectedInGroup('subset', $subset->id, $subset_panel->panel_code, $sideShort)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param ProjectBoard $projectBoard
     * @param string $sideShort
     * @return bool
     */
    public static function someRejectedInBoard($projectBoard, $sideShort)
    {
        foreach ($projectBoard->getPanelCodes() as $panelCode) {
            if (self::someRejectedInGroup('board', $projectBoard->board_num, $panelCode, $sideShort, $projectBoard->project_id)) {
                return true;
            }
        }

        return false;
    }

    public static function someRejectedInGroup($groupType, $groupIdent, $panelCode, $side, $projectId = null)
    {
        $numRej = self::numRejectedInGroup($groupType, $groupIdent, $panelCode, $side, $projectId);
        if ($numRej > 0) {
            return true;
        }
        return false;
    }

    public static function numRejectedInGroup($groupType, $groupIdent, $panelCode, $side, $projectId = null)
    {
        $card_panels_sides = CardPanelSide::get_all_card_panel_sides_group($groupType, $groupIdent, $panelCode, $side,
            $projectId, true, true, true);

        $num_rej = 0;

        foreach ($card_panels_sides as $cps) {
            if ($cps->status === 'R') {
                $num_rej++;
            }
        }
        return $num_rej;
    }

    public static function parseStatisticsForGroup($groupType, $groupIdent, $panelCode, $side, $projectId = null)
    {
        $stats = array(
            'proof_statuses' => array(),
            'board_proof_statuses' => array(),
            'total_cps' => 0,
        );

        $card_panels_sides = CardPanelSide::get_all_card_panel_sides_group($groupType, $groupIdent, $panelCode, $side,
            $projectId, true, true, true);

        foreach ($card_panels_sides as $cps) {
            $stats['total_cps'] += 1;

            if (!array_key_exists($cps->status, $stats['proof_statuses'])) {
                $stats['proof_statuses'][$cps->status] = 0;
            }

            $stats['proof_statuses'][$cps->status] += 1;

            if ($cps->proof_by_board && $cps->board) {
                if (!array_key_exists($cps->board, $stats['board_proof_statuses'])) {
                    $stats['board_proof_statuses'][$cps->board] = array();
                }

                if (!array_key_exists($cps->status, $stats['board_proof_statuses'][$cps->board])) {
                    $stats['board_proof_statuses'][$cps->board][$cps->status] = 0;
                }

                $stats['board_proof_statuses'][$cps->board][$cps->status] += 1;
            }
        }

        ksort($stats['proof_statuses']);
        ksort($stats['board_proof_statuses']);

        return $stats;
    }

    public static function allApprovedInSubset($subset, $sideShort, $panelSpecific = null)
    {
        $panels = $subset->getPanels();
        $all_cps_approved = true;
        $cps_examined = false;
        foreach ($panels as $subset_panel) {
            $panelCode = $subset_panel->panel_code;
            if ($panelSpecific && $panelSpecific != $panelCode) continue;

            $card_panels_sides = CardPanelSide::get_all_card_panel_sides_group('subset', $subset->id,
                $panelCode, $sideShort, null, true, true, true);

            foreach ($card_panels_sides as $cps) {
                $cps_examined = true;
                if ($cps->status !== 'A') {
                    $all_cps_approved = false;
                    break(2);
                }
            }
        }

        if ($all_cps_approved === true && $cps_examined === true) {
            return true;
        }

        return false;
    }

    /**
     * @param ProjectBoard $projectBoard
     * @param string $sideShort
     * @param null|string $panelSpecific
     * @return bool
     */
    public static function allApprovedInBoard($projectBoard, $sideShort, $panelSpecific = null)
    {
        $all_cps_approved = true;
        $cps_examined = false;

        foreach ($projectBoard->getPanelCodes() as $panelCode) {
            if ($panelSpecific && $panelSpecific != $panelCode) continue;

            $card_panels_sides = CardPanelSide::get_all_card_panel_sides_group('board', $projectBoard->board_num,
                $panelCode, $sideShort, $projectBoard->project_id, true, true, true);

            foreach ($card_panels_sides as $cps) {
                $cps_examined = true;
                if ($cps->status !== 'A') {
                    $all_cps_approved = false;
                    break(2);
                }
            }
        }

        if ($all_cps_approved === true && $cps_examined === true) {
            return true;
        }

        return false;
    }

    public function check_has_queued_annotations_add_to_val()
    {
        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            $res = mysql_query("SELECT
                                anq.id
                            FROM annotation_queue anq
                            INNER JOIN projects pr ON anq.project_code = pr.code
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id AND su.id = {$this->row->subset_id}
                            INNER JOIN cards ca ON su.id = ca.subset_id
                                                AND ca.topps_card_id = anq.topps_card_id
                                                AND ca.active = 1
                            WHERE
                                anq.has_flowed = 0
                                AND anq.is_stetted = 0
                                AND anq.card_panel_side = '{$this->side_short}'");

            $annosInQueue = mysql_num_rows($res);

            if ($annosInQueue > 0) {
                $this->value .= "<br/><span style='color: #ff0000;'>{$annosInQueue} Annos In Queue</span>";
                $this->raw_value .= "\n{$annosInQueue} Annos In Queue";
            }
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
            $res = mysql_query("SELECT
                                anq.id
                            FROM annotation_queue anq
                            INNER JOIN projects pr ON anq.project_code = pr.code AND pr.id = {$this->row->project_id}
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                                                AND ca.topps_card_id = anq.topps_card_id
                                                AND ca.active = 1
                            INNER JOIN card_panels cap ON ca.id = cap.card_id AND cap.board = {$this->row->board}
                            WHERE
                                anq.has_flowed = 0
                                AND anq.is_stetted = 0
                                AND anq.card_panel_side = '{$this->side_short}'");

            $annosInQueue = mysql_num_rows($res);

            if ($annosInQueue > 0) {
                $this->value .= "<br/><span style='color: #ff0000;'>{$annosInQueue} Annos In Queue</span>";
                $this->raw_value .= "\n{$annosInQueue} Annos In Queue";
            }
        }
    }

    public function check_if_group_side_approved_add_to_val()
    {
        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            $group = $this->get_subset();
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
            $group = $this->row->getBoard();
        } else {
            return;
        }

        $side_long_low = strtolower($this->side_long);

        if ($group) {
            if ($side_long_low === 'back'
                && !$this->row->override_card_type_no_back
                && !$group->hasSide($side_long_low, true)) {
                $this->value = '<span class="override_card_type_no_back_has_back" title="Override">Card Type BK Not Req</span>';
                $this->raw_value = 'Card Type BK Not Req';

                $this->row["{$side_long_low}_approved"] = 1;
                $this->row["{$side_long_low}_ready_for_composition"] = 0;
                $this->row["{$side_long_low}_out_for_proof"] = 0;
                $this->row->save();
            } else if ($side_long_low === 'front'
                && !$group->hasSide($side_long_low, true)) {
                $this->value = 'Card Type FR Not Req';
                $this->raw_value = 'Card Type FR Not Req';

                $this->row["{$side_long_low}_approved"] = 1;
                $this->row["{$side_long_low}_ready_for_composition"] = 0;
                $this->row["{$side_long_low}_out_for_proof"] = 0;
                $this->row->save();
            } else {
                if (!self::$tdsCellsClass) self::$tdsCellsClass = new ToppsDailyScheduleCells();

                if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
                    $allApproved = self::allApprovedInSubset($group, $this->side_short);
                } else {
                    $allApproved = self::allApprovedInBoard($group, $this->side_short);
                }

                if ($allApproved) {
                    $before_approval_val = $this->row["{$side_long_low}_approved"];

                    $this->row["{$side_long_low}_approved"] = 1;
                    $this->row["{$side_long_low}_ready_for_composition"] = 0;
                    $this->row->save();

                    if (!self::$tdsColumnsClass) self::$tdsColumnsClass = new ToppsDailyScheduleColumns();
                    $column = self::$tdsColumnsClass->fetchByName($side_long_low);
                    if ($column) {
                        $tdsCell = self::$tdsCellsClass->fetchByRowIdAndColumnId($this->row->id, $column->id);
                        if ($tdsCell && $before_approval_val == 0) {
                            $tdsCell->hideAllUserNotes();
                        }
                    }
                } else {
                    if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
                        $schedule = ScheduleAPI::get_schedule_dates_subset($group->id, false, true);
                    } else {
                        $schedule = ScheduleAPI::get_schedule_dates_subset($group->board_num, false, true, "m/d/y", $group->project_id);
                    }

                    if (((isset($schedule['dates']['R1 Returned']) && $schedule['dates']['R1 Returned']['satisfied']) ||
                            ((isset($schedule['dates']['Design Master Upload']) && $schedule['dates']['Design Master Upload']['satisfied']) &&
                                (isset($schedule['dates']['Images Supplied']) && $schedule['dates']['Images Supplied']['satisfied']) &&
                                (isset($schedule['dates']['Text Content Supplied']) && $schedule['dates']['Text Content Supplied']['satisfied'])))
                        || (($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset && self::someRejectedInSubset($group, $this->side_short)) ||
                            ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board && self::someRejectedInBoard($group, $this->side_short)))) {
                        $rdyForComp = 1;
                    } else {
                        $rdyForComp = 0;
                    }

                    $this->row["{$side_long_low}_approved"] = 0;
                    $this->row["{$side_long_low}_ready_for_composition"] = $rdyForComp;
                    $this->row->save();
                }

                if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
                    $isOutForProof = (Proof::is_subset_out_for_proof($group->id, $this->side_short) ||
                        Proof::is_imposed_for_subset_out_for_proof($group->id, $this->side_short) ||
                        Proof::is_subset_out_for_proof($group->id, $this->side_short, true)) ? true : false;
                } else {
                    $isOutForProof = $group->isOutForProof($this->side_short);
                }

                if ($isOutForProof) {
                    $this->row["{$side_long_low}_out_for_proof"] = 1;
                    $this->row->save();

                    $cell = self::$tdsCellsClass->fetchByRowIdAndColumnId($this->row->id, $this->column->id);
                    if (!empty($cell->background_color_user_assigned)) {
                        $cell->setBackgroundColorUserAssigned('', true);
                    }
                } else {
                    $this->row["{$side_long_low}_out_for_proof"] = 0;
                    $this->row->save();
                }
            }
        }
    }

    public function check_if_impo_side_approved_add_to_val()
    {
        $side_long_low = strtolower($this->side_long);

        if (!self::$tdsCellsClass) self::$tdsCellsClass = new ToppsDailyScheduleCells();

        $proofs = Proof::get_proofs_by_impo($this->row->imposition_id, $this->side_short);

        $hasRejected = false;
        $isOutForProof = false;

        $requestsTable = new ProofSetAdditionalRequests();
        $requests = $requestsTable->fetchByImpositionIdAndSide($this->row->imposition_id, $this->side_short, 0);

        if ($requests && count($requests)) {
            $hasRejected = true;
        }

        if (count($proofs) > 0) {
            $latestProof = array_shift($proofs);
            $latestProof->get_pages();

            if (count($latestProof->pages) > 0) {
                foreach ($latestProof->pages as $page) {
                    if ($page['card_panel_id']) {
                        $cps = CardPanelSide::get_card_panel_side($page['card_panel_id'], $page['card_panel_side'], true, true);
                        if ($cps->status === 'R') {
                            $hasRejected = true;
                            break;
                        }
                    } else {
                        if ($page['status'] === 'R') {
                            $hasRejected = true;
                            break;
                        }
                    }
                }

                if (!$latestProof->is_returned) {
                    $isOutForProof = true;
                }
            }
        }

        if ($isOutForProof) {
            $this->row["{$side_long_low}_out_for_proof"] = 1;
            $this->row["{$side_long_low}_ready_for_composition"] = 0;
            $this->row->save();

            $cell = self::$tdsCellsClass->fetchByRowIdAndColumnId($this->row->id, $this->column->id);
            if (!empty($cell->background_color_user_assigned)) {
                $cell->setBackgroundColorUserAssigned('', true);
            }
        } else {
            if ($hasRejected) {
                $rdyForComp = 1;

                $cell = self::$tdsCellsClass->fetchByRowIdAndColumnId($this->row->id, $this->column->id);
                if (!empty($cell->background_color_user_assigned)) {
                    $cell->setBackgroundColorUserAssigned('', true);
                }
            } else {
                $rdyForComp = 0;
            }

            $this->row["{$side_long_low}_out_for_proof"] = 0;
            $this->row["{$side_long_low}_ready_for_composition"] = $rdyForComp;
            $this->row->save();
        }
    }

    public static function getHighestVersion($proofsForSub)
    {
        $highest = 0;
        foreach ($proofsForSub as $proofForSub) {
            if ($proofForSub->version > $highest) {
                $highest = $proofForSub->version;
            }
        }
        return $highest;
    }

    public static function proofSetPageStatusToDisplay($status)
    {
        $display = $status;

        if ($status === 'R') {
            $display = 'Rej';
        } else if ($status === 'A') {
            $display = 'App';
        } else if ($status === 'P') {
            $display = 'Pen';
        } else if ($status === 'NP') {
            $display = 'Nev';
        }

        return $display;
    }

    public function get_subset_side_status($side_long)
    {
        $this->side_long = $side_long;
        $this->side_short = strtoupper($this->side_long[0]);
        $sideLongLow = strtolower($side_long);
        $panelCodesToNotShowNeverProofed = array();

        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            $group = $this->get_subset();
            $cardType = $group->getCardType();
            $panelCodes = array();

            foreach ($group->getPanels() as $subsetPanel) {
                $panelCodes[] = $subsetPanel['panel_code'];

                if ($subsetPanel["composition_not_required_{$sideLongLow}"]
                    || ($cardType && !$cardType["{$sideLongLow}_required"])) {
                    $panelCodesToNotShowNeverProofed[] = $subsetPanel['panel_code'];
                }
            }
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
            $group = $this->row->getBoard();
            $panelCodes = $group->getPanelCodes();
            $panelCodesToNotShowNeverProofed = $group->getPanelCodesAllNoRequired($sideLongLow);
        } else {
            return;
        }

        $values = array();
        $rawValues = array();
        $groupRejectedBoardNumbers = array();

        foreach ($panelCodes as $panelCode) {
            $lastRound = 0;
            $lastRoundType = 'Published';
            $lastRoundDateDisp = '';
            $extra = '';
            $fromCommon = false;

            if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
                $proofsForSub = Proof::get_proofs_by_subset($this->row->subset_id, $this->side_short, false, false, $panelCode);
            } else {
                $proofsForSub = Proof::get_proofs_by_board($this->row->project_id, $this->row->board, $this->side_short, false, false, $panelCode);
            }

            $highestVersionSub = self::getHighestVersion($proofsForSub);
            $num_rejected_in_group = null;

            if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
                $proofsForSubCommon = MiscProof::get_common_proof_sets($group->id, $this->side_short, $panelCode);

                foreach ($proofsForSubCommon as $pfscmi => $proofForSubCm) {
                    $proofsForSubCommon[$pfscmi] = json_decode(json_encode($proofForSubCm), false);
                }

                $highestVersionSubCommon = self::getHighestVersion($proofsForSubCommon);

                if ($highestVersionSubCommon > $highestVersionSub && count($proofsForSubCommon) > 0) {
                    $fromCommon = true;
                    $proofsForSub = $proofsForSubCommon;
                }

                $all_approved = self::allApprovedInSubset($group, $this->side_short, $panelCode);

                if (!$all_approved) {
                    $num_rejected_in_group = self::numRejectedInGroup('subset', $group->id, $panelCode, $this->side_short);
                }

                if ($group->proof_by_board) {
                    $groupStats = self::parseStatisticsForGroup(
                        'subset',
                        $group->id,
                        $panelCode,
                        $this->side_short
                    );

                    if (count($groupStats['proof_statuses'])) {
                        $groupStatusesVals = array();

                        foreach ($groupStats['proof_statuses'] as $groupStatK => $groupStatV) {
                            $groupStatusesVals[] = $groupStatV . self::proofSetPageStatusToDisplay($groupStatK);
                        }

                        $groupStatPanelStr = "{$panelCode}: " . implode(" ", $groupStatusesVals);
                        $values[] = $groupStatPanelStr;
                        $rawValues[] = $groupStatPanelStr;

                        if (array_key_exists('total_cps', $groupStats)
                            && $groupStats['total_cps'] > 0
                            && array_key_exists('A', $groupStats['proof_statuses'])
                            && $groupStats['total_cps'] === $groupStats['proof_statuses']['A']) {
                            $values[] = " <span class='system_schedule_side_approved_status'>Approved</span>";
                            $rawValues[] = " Approved";
                        }

                        if (count($groupStats['board_proof_statuses'])) {
                            foreach ($groupStats['board_proof_statuses'] as $boardNumProofStatus => $boardNumberProofStatuses) {
                                if (isset($boardNumberProofStatuses['R'])
                                    && $boardNumberProofStatuses['R'] > 0
                                    && !isset($groupRejectedBoardNumbers[$boardNumProofStatus])) {
                                    $groupRejectedBoardNumbers[$boardNumProofStatus] = true;
                                }
                            }
                        }
                    }
                }
            } else {
                $all_approved = self::allApprovedInBoard($group, $this->side_short, $panelCode);

                if (!$all_approved) {
                    $num_rejected_in_group = self::numRejectedInGroup('board', $group->board_num, $panelCode, $this->side_short, $group->project_id);
                }
            }

            foreach ($proofsForSub as $proofForSub) {
                if ($proofForSub->version >= $lastRound) {
                    if (!$proofForSub->is_returned && $proofForSub->version != $lastRound) {
                        $lastRoundType = 'Published';
                        $lastRoundDateDisp = ' ' . date('m/d', strtotime($proofForSub->date_published));
                        $extra = '';
                        $lastRound = $proofForSub->version;
                        break;
                    } else if ($proofForSub->is_returned) {
                        $lastRoundType = 'Returned';
                        $lastRoundDateDisp = ' ' . date('m/d', strtotime($proofForSub->date_checked_in));
                        if ($proofForSub->num_cps > 0) {
                            if ($proofForSub->num_rejected > 0 && !$all_approved) {
                                $num_rej_to_show = $proofForSub->num_rejected;

                                if ($num_rejected_in_group !== null) {
                                    $num_rej_to_show = $num_rejected_in_group;
                                }

                                $extra = " - {$num_rej_to_show} REJ";
                            } else {
                                $extra = '';
                            }
                        } else {
                            $extra = '';
                        }
                    }

                    $lastRound = $proofForSub->version;
                }
            }

            if ($fromCommon === true) {
                $extra .= ' COMMON';
            }

            if ($lastRound !== 0) {
                $val = 'R' . $lastRound . ' ' . $lastRoundType . $lastRoundDateDisp . $extra;

                if ($panelCode !== 'A' || $this->doesGroupMixCardTypes()) {
                    $val = $panelCode . ': ' . $val;
                }

                $rawVal = $val;

                if ($all_approved) {
                    $val .= " <span class='system_schedule_side_approved_status'>Approved</span>";
                    $rawVal .= " Approved";
                }

                $values[] = $val;
                $rawValues[] = $rawVal;
            } else {
                if ($this->side_short !== 'B' || !in_array($panelCode, $panelCodesToNotShowNeverProofed, true) || $this->row->override_card_type_no_back) {
                    if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset && $group->proof_by_board) {

                    } else {
                        $val = "{$panelCode}: Panel never proofed";
                        $rawVal = $val;

                        $values[] = $val;
                        $rawValues[] = $rawVal;
                    }
                }
            }
        }

        if (count($groupRejectedBoardNumbers)) {
            ksort($groupRejectedBoardNumbers);
            $rejectedBoardsStr = "Rej Brd: " . implode(", ", array_keys($groupRejectedBoardNumbers));
            $values[] = $rejectedBoardsStr;
            $rawValues[] = $rejectedBoardsStr;
        }

        $this->value = implode("<br/>", $values);
        $this->raw_value = implode("\n", $rawValues);
        $this->check_has_queued_annotations_add_to_val();
        $this->check_if_group_side_approved_add_to_val();
    }

    public
    function get_imposition_side_status_proof_round(&$rawValues, &$values)
    {
        $lastRound = 0;
        $lastRoundType = 'Published';
        $lastRoundDateDisp = '';
        $proofsForSub = Proof::get_proofs_by_impo($this->row->imposition_id, $this->side_short);
        $extra = '';
        $extraRich = '';
        $requestsTable = new ProofSetAdditionalRequests();

        foreach ($proofsForSub as $proofForSub) {
            if ($proofForSub->version >= $lastRound) {
                if ($proofForSub->is_returned) {
                    $lastRoundType = 'Returned';
                    $lastRoundDateDisp = ' ' . $proofForSub->get_date_prop_display('date_checked_in');
                    if ($proofForSub->num_cps > 0) {
                        $requests = $requestsTable->fetchByImpositionIdAndSide($proofForSub->imposition_id, $this->side_short, 0);

                        if ($requests && count($requests)) {
                            $extra = " - " . count($requests) . " Impo Annos";
                            $extraRich = $extra;
                        } else if ($proofForSub->num_cps === $proofForSub->num_approved) {
                            $extra = ' - Approved';
                            $extraRich = ' - <span style="color: green;">Approved</span>';
                        } else if ($proofForSub->num_rejected > 0) {
                            $extra = " - {$proofForSub->num_rejected} REJ";
                            $extraRich = $extra;
                        } else {
                            $extra = '';
                            $extraRich = '';
                        }
                    } else {
                        $extra = '';
                        $extraRich = '';
                    }
                } else if ($proofForSub->version != $lastRound) {
                    $lastRoundType = 'Published';
                    $lastRoundDateDisp = ' ' . $proofForSub->get_date_prop_display('date_published');
                    $extra = '';
                    $extraRich = '';
                }
                $lastRound = $proofForSub->version;
            }
        }

        if ($lastRound === 0) {

        } else {
            $rawValues[] = 'R' . $lastRound . ' Imposition ' . $lastRoundType . $lastRoundDateDisp . $extra;
            $values[] = 'R' . $lastRound . ' Imposition ' . $lastRoundType . $lastRoundDateDisp . $extraRich;
        }
    }

    public
    function get_imposition_side_status($side_long)
    {
        $this->side_long = $side_long;
        $this->side_short = strtoupper($this->side_long[0]);
        $side_long_low = strtolower($this->side_long);
        $previouslyApproved = false;
        $rawValues = array();
        $values = array();

        if ($this->row["{$side_long_low}_approved"]) {
            $previouslyApproved = true;
        }

        $impoShippedData = Proof::getImpositionShippedData($this->row->imposition_id, $this->side_short);

        if ($impoShippedData && $impoShippedData['imposition_shipped_date']) {
            $impShippedVal = "FILES SHIPPED TO PRINT VENDOR R{$impoShippedData['version']}{$impoShippedData['robot_round_letter']} " . date('m/d/y', strtotime($impoShippedData['imposition_shipped_date']));
            $rawValues[] = $impShippedVal;
            $values[] = $impShippedVal;
        }

        $impoShippedDataLastOnly = Proof::getImpositionShippedDataLastOnly($this->row->imposition_id, $this->side_short);

        if ($impoShippedDataLastOnly && $impoShippedDataLastOnly['imposition_shipped_date']) {
            $this->row["{$side_long_low}_approved"] = 1;
            $this->row->save();

            if (!$previouslyApproved) {
                $cell = $this->row->get_cell_by_column($this->column);

                if ($cell) {
                    $cell->setBackgroundColorUserAssigned('', true);
                }
            }
        } else {
            $this->get_imposition_side_status_proof_round($rawValues, $values);
            $this->row["{$side_long_low}_approved"] = 0;
            $this->row->save();
        }

        $this->check_if_impo_side_approved_add_to_val();
        $this->raw_value = implode("\n", $rawValues);
        $this->value = implode("<br/>", $values);
    }
}

class system_front extends system_schedule_side
{
    public function init()
    {
        parent::init();
        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset && $this->row->subset_id) {
            $this->get_subset_side_status('Front');
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Imposition && $this->row->imposition_id) {
            $this->get_imposition_side_status('Front');
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board && $this->row->board) {
            $this->get_subset_side_status('Front');
        }
    }
}

class system_back extends system_schedule_side
{
    public function init()
    {
        parent::init();
        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset && $this->row->subset_id) {
            $this->get_subset_side_status('Back');
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Imposition && $this->row->imposition_id) {
            $this->get_imposition_side_status('Back');
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board && $this->row->board) {
            $this->get_subset_side_status('Back');
        }
    }
}

class system_due_at_printer extends system_schedule_column
{
    public function init()
    {
        parent::init();

        if ($this->schedule_dates_result && isset($this->schedule_dates_result['dates']['Files to Printer'])) {
            if ($this->schedule_dates_result['dates']['Files to Printer']['satisfied']) {
                $this->value = $this->schedule_dates_result['dates']['Files to Printer']['actual_date_disp'];
                $this->raw_value = $this->schedule_dates_result['dates']['Files to Printer']['actual_date_raw'];
            } else {
                $this->value = $this->schedule_dates_result['dates']['Files to Printer']['estimated_date_disp'];
                $this->raw_value = $this->schedule_dates_result['dates']['Files to Printer']['estimated_date_raw'];
            }

            $this->row->save();
        }
    }
}

class system_last_updated extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
        $res = mysql_query("
            SELECT cp.dt_insert
            FROM
                topps_daily_schedule_cells ce
                INNER JOIN topps_daily_schedule_cell_parts cp ON ce.id = cp.cell_id
            WHERE
                ce.row_id = {$this->row->id}
                AND ce.column_id != {$this->column->id}
            ORDER BY cp.dt_insert DESC
            LIMIT 1
        ");
        $row = mysql_fetch_assoc($res);
        if ($row) {
            $this->value = date("m/d/y", strtotime($row['dt_insert']));
            $this->raw_value = $this->value;
        }
    }
}

class system_notes extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
        $this->value = '';
        $this->raw_value = '';

        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            $date = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('prepro_meet', $this->row->subset_id, ScheduleQuickDateFuncs::DATE_TYPE_ACTUAL, false);

            if ($date) {
                $time = strtotime($date);

                if ($time) {
                    $preproNote = date("n/j", $time) . " Pre'pro'd";
                    $this->raw_value .= $preproNote;
                    $this->value .= "<span class='notes-divider'>{$preproNote}</span>";
                }
            }

            $resDMUpApproved = mysql_query("SELECT design_master_approved_uploaded_satisfied_at FROM subsets WHERE id = {$this->row->subset_id}");
            $rowDMUpApproved = mysql_fetch_assoc($resDMUpApproved);

            if ($rowDMUpApproved
                && $rowDMUpApproved['design_master_approved_uploaded_satisfied_at']
                && $rowDMUpApproved['design_master_approved_uploaded_satisfied_at'] !== '0000-00-00 00:00:00') {
                $time = strtotime($rowDMUpApproved['design_master_approved_uploaded_satisfied_at']);

                if ($time) {
                    $dmNote = date("n/j", $time) . " Master Approved";
                    $this->raw_value .= $dmNote;
                    $this->value .= "<span class='notes-divider'>{$dmNote}</span>";
                }
            }
        }
    }
}

class system_image_retoucher extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Imposition) {
            return;
        }

        $subsetIds = array();

        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
            if ($board = $this->row->getBoard()) {
                foreach ($board->fetchSubsets() as $subset) {
                    $subsetIds[] = $subset->id;
                }
            }
        } else {
            $subsetIds[] = $this->row->subset_id;
        }

        if (!count($subsetIds)) {
            return;
        }

        $companies = array();

        foreach ($subsetIds as $subsetId) {
            $q = "
                SELECT v.company
                FROM subsets su
                INNER JOIN vendors v ON su.retouch_vendor = v.id
                WHERE su.id = {$subsetId}
            ";

            $res = mysql_query($q);
            $row = mysql_fetch_assoc($res);

            if (!$row) {
                // check the project if the subset doesn't have a retouch vendor attached
                $q = "
                    SELECT v.company
                    FROM subsets su
                    INNER JOIN components co ON su.component_id = co.id
                    INNER JOIN projects pr ON co.project_id = pr.id
                    INNER JOIN vendors v ON pr.retouch_vendor = v.id
                    WHERE su.id = {$subsetId}
                ";

                $res = mysql_query($q);
                $row = mysql_fetch_assoc($res);
            }

            if ($row && !in_array($row['company'], $companies, true)) {
                $companies[] = $row['company'];
            }
        }

        if (count($companies)) {
            $this->value = implode(' | ', $companies);
            $this->raw_value = $this->value;
        }
    }
}

class system_printer extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
    }
}

class system_prepress_r1_due extends ToppsDailyScheduleCellPartSystemClasses
{
    public function init()
    {
        if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Board) {
            $r1DueDate = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('r1_proofs', $this->row->project_id, $this->row->board, null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, false);
        } else if ($this->row->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            $r1DueDate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('r1_proofs', $this->row->subset_id, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, false);
        } else {
            $r1DueDate = null;
        }

        if ($r1DueDate) {
            $time = strtotime($r1DueDate);

            if ($time) {
                $this->raw_value = date("m/d/y", $time);

                if ($time < strtotime('now')) {
                    $this->value = "<span style='color: #ff0000;'>{$this->raw_value}</span>";
                } else {
                    $this->value = $this->raw_value;
                }
            }
        }
    }
}
