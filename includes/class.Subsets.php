<?php
require_once('class.Cards.php');
require_once('class.Subset.php');
require_once('class.SubsetPanels.php');
require_once('class.SubsetImages.php');
require_once('class.SubsetVariables.php');
require_once('class.SubsetImagePlates.php');
require_once('class.Components.php');
require_once('class.CardPanels.php');
require_once('class.MilestoneResolutionFunctions.php');
require_once('class.LicensorSchedule.php');

if (defined('CLI') && CLI)
    require_once(PATH_APPLICATION_BASE . 'ProofReviewCenter\\class.CardPanelSide.php');
else
    require_once('../ProofReviewCenter/class.CardPanelSide.php');

class Subsets extends TableBaseAbstract //HistoryTableAbstract
{
    protected $_name = 'subsets';
    protected $_rowClass = 'Subset';
    protected $_historyTable = '_his_subsets';
    protected $_historyKey = 'subset_id';

    public static $subset_by_name_and_component_id_cache = array();

    public function createNewSubset($data_array)
    {
        $subset_id = $this->insert($data_array);
        return $subset_id;
    }

    private static $_fetchByIdCache = array();

    /**
     * @param int $id
     * @return Subset
     */
    public function fetchById($id, $useCache = false)
    {
        if ($useCache && array_key_exists($id, self::$_fetchByIdCache)) {
            return self::$_fetchByIdCache[$id];
        }

        $row = $this->fetchRow($this->select()->where('id = ?', $id));

        if ($useCache) {
            self::$_fetchByIdCache[$id] = $row;
        }

        return $row;
    }

    public function fetchActive()
    {
        return mysql_query("SELECT
								subsets.id,
								subsets.name
							FROM
								projects
							INNER JOIN
								components ON projects.id = components.project_id
							INNER JOIN
								subsets ON components.id = subsets.component_id
							WHERE
								projects.active=1");
    }

    public function fetchByNameAndComponent($name, $componentId, $use_cache = false)
    {
        $unq_str = "{$name}_{$componentId}";

        if ($use_cache && array_key_exists($unq_str, self::$subset_by_name_and_component_id_cache)) {
            return self::$subset_by_name_and_component_id_cache[$unq_str];
        }

        $row = $this->fetchRow($this->select()->where('name = ?', $name)
            ->where('component_id = ?', $componentId));

        if ($use_cache)
            self::$subset_by_name_and_component_id_cache[$unq_str] = $row;

        return $row;
    }

    /**
     * @param string $name
     * @param int $projectId
     * @return Subset|null
     */
    public function fetchByNameAndProject($name, $projectId)
    {
        return $this->fetchRow(
            $this->select()
                ->setIntegrityCheck(false)
                ->from(array('su' => 'subsets'))
                ->join(array('co' => 'components'), 'su.component_id = co.id', array())
                ->where('su.name = ?', $name)
                ->where('co.project_id = ?', $projectId)
        );
    }

    public function fetchAllDesignSubsetsForComponent($component)
    {
        $component_id = (is_scalar($component)) ? $component : $component->id;
        return $this->fetchAll($this->select()
            ->where('component_id = ?', $component_id)
            ->where('master_subset_id IS NOT NULL'));
    }

    public function fetchDesignsByMulti($multi)
    {
        $subset_id = (is_scalar($multi)) ? $multi : $multi->id;
        return $this->fetchAll($this->select()
            ->where('master_subset_id = ?', $subset_id));
    }

    public function fetchForParallelsOutline($project_id)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('su' => 'subsets'))
            ->join(array('co' => 'components'), 'su.component_id = co.id', array())
            ->join(array('pr' => 'projects'), 'co.project_id = pr.id', array())
            ->joinLeft(array('pars' => 'parallel_subsets'), 'pars.subset_id = su.id',
                array('num_par_subs' => 'SUM(pars.priority)'))
            ->where('pr.id = ?', $project_id)
            ->group('su.id')
            ->order(array('num_par_subs DESC', 'su.name ASC'));
        return $this->fetchAll($sel);
    }

    /**
     * @param Component|int $component
     * @param null|string|array $orderBy
     * @return Subset[]
     * @throws Exception
     */
    public function fetchByComponent($component, $orderBy = null, $ignoreZZZ = false)
    {
        $componentId = null;

        if ($component instanceof Component) {
            $componentId = $component->id;
        } else if (is_scalar($component)) {
            $componentId = $component;
        } else {
            throw new Exception("{$component} must be Component object or Component ID");
        }

        $sel = $this->select()
            ->where('subsets.component_id = ?', $componentId);

        if ($ignoreZZZ) {
            $sel->where("subsets.name not like 'zzz%'");
        }

        if ($orderBy) {
            $sel->order($orderBy);
        }

        return $this->fetchAll($sel);
    }

    public function fetchByProject($projectId, $orderBy = null, $joinComponents = null,
                                   $hide_designs = false, $hide_multis = false)
    {
        $components = new Components();
        $componentIds = array();

        foreach ($components->fetchByProject($projectId) as $component) {
            $componentIds[] = (string)$component->id;
        }

        if (!count($componentIds)) {
            return array();
        }

        if ($orderBy == null)
            $orderBy = '';

        if ($joinComponents != null) {
            $componentIdsring = '';
            $i = 1;
            $count = count($componentIds);

            foreach ($componentIds as $comp) {
                $componentIdsring .= "'{$comp}'";

                if ($i != $count)
                    $componentIdsring .= ", ";

                $i++;
            }

            if ($hide_designs) $where_design = ' AND subsets.master_subset_id IS NULL';
            else $where_design = '';

            if ($hide_multis) $where_multi = ' AND subsets.is_master_multi=0';
            else $where_multi = '';

            $subsets = mysql_query("SELECT
                                        subsets.code,
                                        subsets.id,
                                        subsets.name,
                                        components.name AS component_name
                                    FROM subsets
                                    LEFT JOIN components ON subsets.component_id = components.id
                                    WHERE
                                        components.id IN ($componentIdsring)
                                        {$where_design}
                                        {$where_multi}
                                    ORDER BY components.name, subsets.name");

            //echo mysql_num_rows($subsets);
            return $subsets;
        } else {
            $sel = $this->select();
            $sel->where('component_id IN (?)', $componentIds);

            if ($hide_designs)
                $sel->where('master_subset_id IS NULL');

            if ($hide_multis)
                $sel->where('is_master_multi = 0');

            $sel->order($orderBy);
            return $this->fetchAll($sel);
        }
    }

    public function fetchByProjectInPCR($projectId)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pcr_r' => 'pcr_requests'), array())
            ->join(array('pcr_su' => 'pcr_subsets'), 'pcr_r.id = pcr_su.request_id', array())
            ->join(array('su' => 'subsets'), 'pcr_su.subset_id = su.id')
            ->where('pcr_r.project_id = ?', $projectId)
            ->group('su.id')
            ->order(array('pcr_su.name'));

        return $this->fetchAll($sel);
    }

    public function fetchByProjectCodeAndToppsCardId($projectCode, $toppsCardId)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pr' => 'projects'), array())
            ->join(array('co' => 'components'), 'pr.id = co.project_id', array())
            ->join(array('su' => 'subsets'), 'co.id = su.component_id')
            ->join(array('ca' => 'cards'), 'su.id = ca.subset_id', array())
            ->where('pr.code = ?', $projectCode)
            ->where('ca.topps_card_id = ?', $toppsCardId)
            ->order(array('ca.active DESC'))
            ->limit(1);
        return $this->fetchRow($sel);
    }

    private static $fetchByProjectIdAndToppsCardIdMemoryCache = array();

    public function fetchByProjectIdAndToppsCardId($projectId, $toppsCardId, $useMemoryCache = false)
    {
        $cacheKey = "{$projectId}_{$toppsCardId}";

        if ($useMemoryCache && array_key_exists($cacheKey, self::$fetchByProjectIdAndToppsCardIdMemoryCache)) {
            return self::$fetchByProjectIdAndToppsCardIdMemoryCache[$cacheKey];
        }

        $sel = $this->select('su.*')->setIntegrityCheck(false)
            ->from(array('pr' => 'projects'), array())
            ->join(array('co' => 'components'), 'pr.id = co.project_id', array())
            ->join(array('su' => 'subsets'), 'co.id = su.component_id')
            ->join(array('ca' => 'cards'), 'su.id = ca.subset_id', array())
            ->where('pr.id = ?', $projectId)
            ->where('ca.topps_card_id = ?', $toppsCardId);

        $row = $this->fetchRow($sel);

        if ($useMemoryCache) {
            self::$fetchByProjectIdAndToppsCardIdMemoryCache[$cacheKey] = $row;
        }

        return $row;
    }

    /**
     * @param int $projectId
     * @param int $boardNum
     * @return Subset
     */
    public function fetchByBoard($projectId, $boardNum)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pr' => 'projects'), array())
            ->join(array('co' => 'components'), 'pr.id = co.project_id', array())
            ->join(array('su' => 'subsets'), 'co.id = su.component_id')
            ->join(array('ca' => 'cards'), 'su.id = ca.subset_id', array())
            ->join(array('cp' => 'card_panels'), 'ca.id = cp.card_id', array())
            ->where('pr.id = ?', $projectId)
            ->where('cp.board = ?', $boardNum)
            ->order(array('ca.active DESC'))
            ->limit(1);

        return $this->fetchRow($sel);
    }

    /**
     * @param int $projectId
     * @param int $boardNum
     * @return Subset[]
     */
    public function fetchAllByBoard($projectId, $boardNum)
    {
        $sel = $this->select()
            ->setIntegrityCheck(false)
            ->from(array('pr' => 'projects'), array())
            ->join(array('co' => 'components'), 'pr.id = co.project_id', array())
            ->join(array('su' => 'subsets'), 'co.id = su.component_id')
            ->join(array('ca' => 'cards'), 'su.id = ca.subset_id', array())
            ->join(array('cp' => 'card_panels'), 'ca.id = cp.card_id', array())
            ->where('pr.id = ?', $projectId)
            ->where('cp.board = ?', $boardNum)
            ->where('ca.active = 1')
            ->group('su.id')
            ->order(array('su.name'));

        return $this->fetchAll($sel);
    }

    public function getSubsetsWithStickers($projectId)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('co' => 'components'), array())
            ->join(array('su' => 'subsets'), 'co.id = su.component_id')
            ->where('co.project_id = ?', $projectId)
            ->where('su.printing_plate_stickers_required = 1')
            ->order(array('su.name'));

        return $this->fetchAll($sel);
    }

    /**
     * @param int $projectId
     * @return Subset[]
     */
    public function getSubsetsForProject($projectId)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('co' => 'components'), array())
            ->join(array('su' => 'subsets'), 'co.id = su.component_id')
            ->where('co.project_id = ?', $projectId)
            ->order(array('su.name'));

        return $this->fetchAll($sel);
    }

    public function fetchForProjectDetails($projectId)
    {
        return mysql_query("SELECT
                                   su.id,
                                   su.name,
                                   co.name AS component_name,
								   co.id AS component_id
                               FROM components co
							   INNER JOIN subsets su ON co.id = su.component_id
                               WHERE co.project_id={$projectId}
                               ORDER BY co.name, su.name");
    }

    public function fetchForProjectDetailsByBoard($projectId)
    {
        $subsets = mysql_query("SELECT
								   subset_status.board,
                                   subsets.id,
                                   subsets.name,
                                   components.name AS component_name
                               FROM
								   subset_status
							   INNER JOIN
                                   subsets ON subset_status.subset_id = subsets.id
                               INNER JOIN
                                   components ON subsets.component_id = components.id
							   INNER JOIN
								   projects ON projects.id = components.project_id
                               WHERE
                                   projects.id='$projectId'
                                   AND subset_status.board IS NOT NULL
                               ORDER BY
                                   components.name, subsets.name, subset_status.board");

        return $subsets;
    }

    public function checkIfSubsetNameDuplicateInProject($subsetName, $componentId)
    {
        $res_project_id = mysql_query("SELECT project_id FROM components WHERE id={$componentId}");
        $project_id_row = mysql_fetch_assoc($res_project_id);

        $res = mysql_query("SELECT subsets.id
							FROM projects
							INNER JOIN components ON projects.id = components.project_id
							INNER JOIN subsets ON components.id = subsets.component_id
							WHERE
								projects.id={$project_id_row['project_id']}
								AND TRIM(subsets.name)=TRIM('{$subsetName}')");

        if (mysql_num_rows($res) > 0) {
            return true;
        }

        return false;
    }

    public function getSubsetVariablesStatus($project_id, $subset_id, $board_no = null)
    {
        $num_supplied = 0;
        $total = 0;
        $subBoardType = 'subset';
        $subBoardId = $subset_id;

        if ($board_no !== null) {
            $subBoardType = 'subset_board';
            $subBoardId = "{$subset_id}_{$board_no}";
        }

        if (MilestoneResolutionFunctions::is_result_complete($this->getSubsetSubjectListStatus($project_id, $subset_id, $board_no))) {
            $num_required = 0;
            $subset_details = MilestoneResolutionFunctions::gSubsetById($subset_id);

            if (!MilestoneResolutionFunctions::$allVariableTypes) {
                $varTypesT = new VariableTypes();
                MilestoneResolutionFunctions::$allVariableTypes = $varTypesT->fetchAllVariableTypes();
            }

            if ($subset_details->isCoarseVariableRequirementComplete(MilestoneResolutionFunctions::$allVariableTypes)) {
                $completedRequirements = array();
                $requirements = $subset_details->getCoarseVariableRequirements();
                $requiredRequirements = array();

                foreach ($requirements as $requirement) {
                    if ($requirement->required) {
                        $requiredRequirements[] = $requirement;

                        if ($board_no !== false) {
                            if ($subset_details->variableTypeInRepoWithBoard($requirement->variable_type_id, $board_no)) {
                                $completedRequirements[] = $requirement;
                            }
                        } else {
                            if ($subset_details->variableTypeInRepo($requirement->variable_type_id)) {
                                $completedRequirements[] = $requirement;
                            }
                        }
                    }
                }

                $num_supplied = count($completedRequirements);
                $num_required = count($requiredRequirements);

                if ($num_supplied === $num_required) {
                    $total = 100;
                }
            }

            if ($total === 100) {
                $return_string = "Front - 100% | Back - 100%";
            } else {
                $return_string = "Front - 0% | Back - 0%";
            }
        } else {
            $num_required = 1;
            $return_string = "Front - 0% | Back - 0%";
        }

        MilestoneResolutionFunctions::$milestone_response_cache[$project_id][$subBoardType][$subBoardId]['calculateTextStatusMilestone'] =
            new MilestoneResponse($project_id, $subBoardId, $subBoardType,
                $num_supplied, $num_required, null, 'calculateTextStatusMilestone');

        return $return_string . ":" . $total;
    }

    public function getBoardVariablesStatus($project_id, $board_no)
    {
        $num_supplied = 0;
        $num_required = 1;
        $total = 0;
        $select = $this->getAdapter()->select()->distinct()
            ->from('subsets', array('id'))
            ->join('cards', 'subsets.id=cards.subset_id', array())
            ->join('card_panels', 'cards.id=card_panels.card_id', array())
            ->join('components', 'components.id=subsets.component_id', array())
            ->join('projects', 'projects.id=components.project_id', array())
            ->where('projects.id = ?', $project_id)
            ->where('card_panels.board = ?', $board_no);
        $subsets = $this->getAdapter()->fetchAll($select);
        $numSubs = count($subsets);
        $numSubsComplete = 0;
        if ($numSubs > 0) {
            if (MilestoneResolutionFunctions::is_result_complete($this->getBoardSubjectListStatus($project_id, $board_no))) {
                foreach ($subsets as $subset) {
                    if (MilestoneResolutionFunctions::is_result_complete($this->getSubsetSubjectListStatus($project_id, $subset['id']))) {
                        $subTextResponse = $this->getSubsetVariablesStatus($project_id, $subset['id']);
                        if (MilestoneResolutionFunctions::is_result_complete($subTextResponse)) {
                            $numSubsComplete++;
                        }
                    }
                }
            }
        } else {
            return "There are no subset(s) in this board:0";
        }

        if ($numSubs === $numSubsComplete) {
            $total = 100;
            $return_message = "Front - 100% | Back - 100%";
            $num_supplied = 1;
        } else {
            $return_message = "Front - 0% | Back - 0%";
        }

        MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['board'][$board_no]['calculateTextStatusMilestone'] =
            new MilestoneResponse($project_id, $board_no, 'board',
                $num_supplied, $num_required, null, 'calculateTextStatusMilestone');

        return $return_message . ":" . $total;
    }

    public function getSubsetProofStatus($subset_id, $r_version, $project_id = null, $method_calling = null, $board_no = null)
    {
        $r_version = (int)$r_version;
        $subBoardType = 'subset';
        $subBoardId = $subset_id;

        if ($board_no !== null) {
            $subBoardType = 'subset_board';
            $subBoardId = "{$subset_id}_{$board_no}";
        }

        if ($r_version === 2
            && isset(MilestoneResolutionFunctions::$R1_returned_all_approved_status_cache["{$subBoardType}_{$subBoardId}"])
            && MilestoneResolutionFunctions::$R1_returned_all_approved_status_cache["{$subBoardType}_{$subBoardId}"]) {
            return "Front - Front Not Required | Back - Back Not Required:100";
        }

        $front_error_flag = FALSE;
        $back_error_flag = FALSE;
        $front_status = array();
        $back_status = array();
        $front_error_message = "";
        $back_error_message = "";
        $num_supplied = 0;
        $num_required = 0;
        $cardPanelsClass = new CardPanels();
        $subset_details = MilestoneResolutionFunctions::gSubsetById($subset_id);
        $card_type_data = MilestoneResolutionFunctions::gBasicCardType($subset_details["card_type"]);
        $front_required = $card_type_data["front_required"];
        $back_required = $card_type_data["back_required"];
        $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);

        if (count($subsetPanels) > 0) {
            if ($front_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    if ($r_version === 1) {
                        $front_result = $cardPanelsClass->getCardPanelR1Status($subsetPanel->id, $board_no, 'F', $num_supplied, $num_required);
                    } else {
                        $front_result = $cardPanelsClass->getCardPanelR2Status($subBoardType, $subsetPanel->id, $board_no, 'F', $project_id, $num_supplied, $num_required, $r_version);
                    }

                    if (is_numeric($front_result)) {
                        $front_status[] = $front_result;
                    } else {
                        $front_error_flag = TRUE;
                        $front_error_message = $front_result;
                    }
                }
            }

            if ($back_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    if ($r_version === 1) {
                        $back_result = $cardPanelsClass->getCardPanelR1Status($subsetPanel->id, $board_no, 'B', $num_supplied, $num_required);
                    } else {
                        $back_result = $cardPanelsClass->getCardPanelR2Status($subBoardType, $subsetPanel->id, $board_no, 'B', $project_id, $num_supplied, $num_required, $r_version);
                    }

                    if (is_numeric($back_result)) {
                        $back_status[] = $back_result;
                    } else {
                        $back_error_flag = TRUE;
                        $back_error_message = $back_result;
                    }
                }
            }

            if ($project_id) {
                MilestoneResolutionFunctions::$milestone_response_cache[$project_id][$subBoardType][$subBoardId][$method_calling] =
                    new MilestoneResponse($project_id, $subBoardId, $subBoardType,
                        $num_supplied, $num_required, null, $method_calling);
            }

            return $this->getStatusResult($front_required, $front_error_flag, $front_error_message, $front_status,
                $back_required, $back_error_flag, $back_error_message, $back_status);
        }

        return "Error: Panels are Not Defined:0";
    }

    public function getBoardProofStatus($board_no, $r_version, $project_id, $method_calling)
    {
        $subsets_in_board = MilestoneResolutionFunctions::get_subsets_in_board($project_id, $board_no);
        $numSubsets = count($subsets_in_board);
        if ($numSubsets > 0) {
            $front_total = 0;
            $back_total = 0;
            $total_total = 0;

            foreach ($subsets_in_board as $subset_in_board) {
                $result = $this->getSubsetProofStatus($subset_in_board, $r_version, $project_id, $method_calling);
                $percents = MilestoneResolutionFunctions::parseResultStr($result);
                $front_total += $percents['front'];
                $back_total += $percents['back'];
                $total_total += $percents['total'];
            }

            $front_percent = $front_total / $numSubsets;
            $back_percent = $back_total / $numSubsets;
            $total_percent = $total_total / $numSubsets;

            MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['board'][$board_no][$method_calling] =
                new MilestoneResponse($project_id, $board_no, 'board',
                    $total_percent, 100, null, $method_calling);

            return "Front - {$front_percent}% | Back - {$back_percent}%:{$total_percent}";
        } else {
            return "Error: Subsets are Not Defined:0";
        }
    }

    public function getSubsetLicensorStatus($subset_id, $project_id = null)
    {
        if (isset(MilestoneResolutionFunctions::$R1_returned_all_approved_status_cache["subset_{$subset_id}"])
            && MilestoneResolutionFunctions::$R1_returned_all_approved_status_cache["subset_{$subset_id}"]) {
            return "Front - Front Not Required | Back - Back Not Required:100";
        }

        $return_string = "";
        $subset_details = MilestoneResolutionFunctions::gSubsetById($subset_id);
        $card_type_data = MilestoneResolutionFunctions::gBasicCardType($subset_details["card_type"]);
        $front_required = $card_type_data["front_required"];
        $back_required = $card_type_data["back_required"];
        $num_supplied = 0;
        $num_required = 0;

        if ($front_required) {
            $num_required++;
            $licensor_schedule = LicensorSchedule::find($subset_id, 'F');

            if ($licensor_schedule->status == 'A' || $licensor_schedule->status == 'AC') {
                $num_supplied++;
                $front_result = 100;
            } else $front_result = 0;

            $return_string .= "Front - " . $front_result . "%";
        } else {
            $return_string .= "Front - Front Not Required";
        }

        if ($back_required) {
            $num_required++;
            $licensor_schedule = LicensorSchedule::find($subset_id, 'B');

            if ($licensor_schedule->status == 'A' || $licensor_schedule->status == 'AC') {
                $num_supplied++;
                $back_result = 100;
            } else $back_result = 0;

            $return_string .= " | Back - " . $back_result . "%";
        } else {
            $return_string .= " | Back - Back Not Required";
        }

        $total = 0;
        if (!$front_required && !$back_required) {
            $total = 100;
        } else if (!$front_required && $back_required) {
            $total = $back_result;
        } else if ($front_required && !$back_required) {
            $total = $front_result;
        } else    //front and back both are required
        {
            $total = $total + $front_result;
            $total = $total + $back_result;
            $total = round($total / 2);
        }

        if ($project_id)
            MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['subset'][$subset_id]['calculateLicensorProofsMilestone'] =
                new MilestoneResponse($project_id, $subset_id, 'subset',
                    $num_supplied, $num_required, null, 'calculateLicensorProofsMilestone');

        return $return_string . ":" . $total;
    }

    public function getBoardReturnedStatus($project_id, $board_no, $r_version, $method_calling = null)
    {
        $front_error_flag = FALSE;
        $back_error_flag = FALSE;
        $front_status = array();
        $back_status = array();
        $front_error_message = "";
        $back_error_message = "";
        $return_string = "";
        $front_percentage = 0;
        $back_percentage = 0;
        $num_supplied = 0;
        $num_required = 0;
        $cardPanelsClass = new CardPanels();
        $subsetPanelsClass = MilestoneResolutionFunctions::gSubsetPanelsClass();
        $subsetsWithFrontrequired = array();
        $subsetsWithBackrequired = array();
        $front_required = false;
        $back_required = false;
        $front_percentage_array = array();
        $back_percentage_array = array();

        $res_subsets = mysql_query("SELECT su.id
                                  FROM projects pr
                                  INNER JOIN components co ON pr.id = co.project_id
                                  INNER JOIN subsets su ON co.id = su.component_id
                                  INNER JOIN cards ca ON su.id = ca.subset_id
                                  INNER JOIN card_panels cp ON ca.id = cp.card_id
                                  WHERE
                                      pr.id={$project_id}
                                      AND cp.board={$board_no}
                                  GROUP BY su.id");

        if (mysql_num_rows($res_subsets)) {
            while ($subset = mysql_fetch_assoc($res_subsets)) {
                $subsetDetails = MilestoneResolutionFunctions::gSubsetById($subset['id']);
                $card_type_data = MilestoneResolutionFunctions::gBasicCardType($subsetDetails["card_type"]);

                if ($card_type_data["front_required"])
                    $subsetsWithFrontrequired[] = $subsetDetails["id"];

                if ($card_type_data["back_required"])
                    $subsetsWithBackrequired[] = $subsetDetails["id"];
            }
        } else {
            return "There are no subset(s) in this board:0";
        }

        if (count($subsetsWithFrontrequired) > 0) {
            $front_required = true;
            foreach ($subsetsWithFrontrequired as $key => $subset_id) {
                $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);
                foreach ($subsetPanels as $subsetPanel) {
                    $group_card_panels = MilestoneResolutionFunctions::gGroupPanels('subset', $subset_id, $subsetPanel->panel_code, 'F');

                    if (count($group_card_panels)) {
                        $subset_panel_result = $this->iterate_cps_for_R_returned($group_card_panels, $r_version, $num_supplied, $num_required);
                    } else {
                        $subset_panel_result = "Card Panels not defined";
                    }

                    if (is_numeric($subset_panel_result)) {
                        $front_percentage_array[] = $subset_panel_result;
                    } else {
                        $front_error_flag = TRUE;
                        $front_error_message = $subset_panel_result;
                    }
                }
            }

            $num_fr_per = count($front_percentage_array);

            if (!$front_error_flag && $num_fr_per) {
                $num_sup = array_sum($front_percentage_array);
                $num_req = $num_fr_per;
                $front_percentage = round($num_sup / $num_req);
            }
        }

        if (count($subsetsWithBackrequired) > 0) {
            $back_required = true;
            foreach ($subsetsWithBackrequired as $key => $subset_id) {
                $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);
                foreach ($subsetPanels as $subsetPanel) {
                    $group_card_panels = MilestoneResolutionFunctions::gGroupPanels('subset', $subset_id, $subsetPanel->panel_code, 'B');

                    if (count($group_card_panels)) {
                        $subset_panel_result = $this->iterate_cps_for_R_returned($group_card_panels, $r_version, $num_supplied, $num_required);
                    } else {
                        $subset_panel_result = "Card Panels not defined";
                    }

                    if (is_numeric($subset_panel_result)) {
                        $back_percentage_array[] = $subset_panel_result;
                    } else {
                        $back_error_flag = TRUE;
                        $back_error_message = $subset_panel_result;
                    }
                }
            }

            $num_bk_per = count($back_percentage_array);

            if (!$back_error_flag && $num_bk_per) {
                $num_sup = array_sum($back_percentage_array);
                $num_req = $num_bk_per;
                $back_percentage = round($num_sup / $num_req);
            }
        }

        if ($method_calling)
            MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['board'][$board_no][$method_calling] =
                new MilestoneResponse($project_id, $board_no, 'board', $num_supplied, $num_required, null, $method_calling);

        return $this->get_board_results($front_required, $front_error_message, $front_error_flag, $front_status, $front_percentage,
            $back_required, $back_error_flag, $back_error_message, $back_status, $back_percentage, $return_string);
    }

    public function iterate_cps_for_R_returned($group_card_panels, $r_version = '1', &$num_supplied, &$num_required)
    {
        $total_count = 0;
        $published_count = 0;

        foreach ($group_card_panels as $cardPanelSide) {
            $total_count++;
            if ($cardPanelSide->composed) {
                $ps = $cardPanelSide->get_specific_proof_round($r_version, true);
                if (($cardPanelSide->status == 'A' || $cardPanelSide->status_on_last_returned_ps() == 'A') || ($ps && $ps->is_returned))
                    $published_count++;
            }
        }

        $num_supplied += $published_count;
        $num_required += $total_count;

        return round((100 * $published_count) / $total_count);
    }

    public function getSubsetReturnedStatus($subset_id, $r_version, $project_id = null, $method_calling = null, $board_no = null)
    {
        $front_error_flag = FALSE;
        $back_error_flag = FALSE;
        $front_status = array();
        $back_status = array();
        $front_error_message = "";
        $back_error_message = "";
        $num_supplied = 0;
        $num_required = 0;
        $cardPanelsClass = new CardPanels();
        $subset_details = MilestoneResolutionFunctions::gSubsetById($subset_id);
        $card_type_data = MilestoneResolutionFunctions::gBasicCardType($subset_details["card_type"]);
        $front_required = $card_type_data["front_required"];
        $back_required = $card_type_data["back_required"];
        $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);
        $is_all_approved_b_ = true;
        $is_all_approved_f_ = true;

        if (count($subsetPanels) > 0) {
            if ($front_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    $is_all_approved_f = false;
                    $front_result = $cardPanelsClass->getCardPanelReturnedStatus($subsetPanel->id, $board_no,
                        $is_all_approved_f, 'F', $r_version, $num_supplied, $num_required);

                    if (is_numeric($front_result)) {
                        $front_status[] = $front_result;
                    } else {
                        $front_error_flag = TRUE;
                        $front_error_message = $front_result;
                    }

                    if (!$is_all_approved_f) {
                        $is_all_approved_f_ = $is_all_approved_f;
                    }
                }
            }

            if ($back_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    $is_all_approved_b = false;
                    $back_result = $cardPanelsClass->getCardPanelReturnedStatus($subsetPanel->id, $board_no,
                        $is_all_approved_b, 'B', $r_version, $num_supplied, $num_required);

                    if (is_numeric($back_result)) {
                        $back_status[] = $back_result;
                    } else {
                        $back_error_flag = TRUE;
                        $back_error_message = $back_result;
                    }

                    if (!$is_all_approved_b) {
                        $is_all_approved_b_ = $is_all_approved_b;
                    }
                }
            }

            $subBoardType = 'subset';
            $subBoardId = $subset_id;

            if ($board_no) {
                $subBoardType = 'subset_board';
                $subBoardId = "{$subset_id}_{$board_no}";
            }

            if ($is_all_approved_f_ && $is_all_approved_b_) {
                MilestoneResolutionFunctions::$R1_returned_all_approved_status_cache["{$subBoardType}_{$subBoardId}"] = true;
            }

            if ($project_id) {
                MilestoneResolutionFunctions::$milestone_response_cache[$project_id][$subBoardType][$subBoardId][$method_calling] =
                    new MilestoneResponse($project_id, $subBoardId, $subBoardType, $num_supplied, $num_required, null, $method_calling);
            }

            return $this->getStatusResult($front_required, $front_error_flag, $front_error_message, $front_status,
                $back_required, $back_error_flag, $back_error_message, $back_status);
        }

        return "Error: Panels are Not Defined:0";
    }

    public function getStatusResult($front_required, $front_error_flag, $front_error_message, $front_status,
                                    $back_required, $back_error_flag, $back_error_message, $back_status)
    {

        $return_string = '';

        if ($front_required) {
            if ($front_error_flag) {
                $return_string .= "Front - " . $front_error_message;
            } else {
                $front_percentage = round(array_sum($front_status) / count($front_status));
                $return_string .= "Front - " . $front_percentage . "%";
            }
        } else {
            $return_string .= "Front - Front Not Required";
        }

        if ($back_required) {
            if ($back_error_flag) {
                $return_string .= " | Back - " . $back_error_message;
            } else {
                $back_percentage = round(array_sum($back_status) / count($back_status));
                $return_string .= " | Back - " . $back_percentage . "%";
            }
        } else {
            $return_string .= " | Back - Back Not Required";
        }

        $total = 0;
        if (!$front_required && !$back_required) {
            $total = 100;
        } else if (!$front_required && $back_required) {
            if (!$back_error_flag)
                $total = $back_percentage;
        } else if ($front_required && !$back_required) {
            if (!$front_error_flag)
                $total = $front_percentage;
        } else {
            if (!$front_error_flag)
                $total = $total + $front_percentage;

            if (!$back_error_flag)
                $total = $total + $back_percentage;

            $total = round($total / 2);
        }

        return $return_string . ":" . $total;
    }

    public function getBoardR1ImposedStatus($board_no, $project_id, $round = 1)
    {
        $subsets_in_board = MilestoneResolutionFunctions::get_subsets_in_board($project_id, $board_no);
        $numSubsets = count($subsets_in_board);
        if ($numSubsets > 0) {
            $front_total = 0;
            $back_total = 0;
            $total_total = 0;

            foreach ($subsets_in_board as $subset_in_board) {
                $result = $this->getSubsetR1ImposedStatus($subset_in_board, $project_id, $round);
                $percents = MilestoneResolutionFunctions::parseResultStr($result);
                $front_total += $percents['front'];
                $back_total += $percents['back'];
                $total_total += $percents['total'];
            }

            $front_percent = $front_total / $numSubsets;
            $back_percent = $back_total / $numSubsets;
            $total_percent = $total_total / $numSubsets;

            MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['board'][$board_no]['calculateImposedProofPostedMilestone'] =
                new MilestoneResponse($project_id, $board_no, 'board',
                    $total_percent, 100, null, 'calculateImposedProofPostedMilestone');

            return "Front - {$front_percent}% | Back - {$back_percent}%:{$total_percent}";
        }

        return "Error: Subsets are Not Defined:0";
    }

    public function getSubsetR1ImposedStatus($subset_id, $project_id = null, $round = 1, $board_no = null)
    {
        $front_error_flag = FALSE;
        $back_error_flag = FALSE;
        $front_status = array();
        $back_status = array();
        $front_error_message = "";
        $back_error_message = "";
        $num_supplied = 0;
        $num_required = 0;
        $cardPanelsClass = new CardPanels();
        $subset_details = MilestoneResolutionFunctions::gSubsetById($subset_id);
        $card_type_data = MilestoneResolutionFunctions::gBasicCardType($subset_details["card_type"]);
        $front_required = $card_type_data["front_required"];
        $back_required = $card_type_data["back_required"];
        $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);

        if (count($subsetPanels) > 0) {
            if ($front_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    $front_result = $cardPanelsClass->getCardPanelR1ImposedPublishedStatus($subsetPanel->id, $board_no, 'F',
                        $num_supplied, $num_required, $round);
                    if (is_numeric($front_result)) {
                        $front_status[] = $front_result;
                    } else {
                        $front_error_flag = TRUE;
                        $front_error_message = $front_result;
                    }
                }
            }

            if ($back_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    $back_result = $cardPanelsClass->getCardPanelR1ImposedPublishedStatus($subsetPanel->id, $board_no, 'B',
                        $num_supplied, $num_required, $round);
                    if (is_numeric($back_result)) {
                        $back_status[] = $back_result;
                    } else {
                        $back_error_flag = TRUE;
                        $back_error_message = $back_result;
                    }
                }
            }

            if ($project_id) {
                $subBoardKey = 'subset';
                $subBoardVal = $subset_id;

                if ($board_no) {
                    $subBoardKey = 'subset_board';
                    $subBoardVal = "{$subset_id}_{$board_no}";
                }

                MilestoneResolutionFunctions::$milestone_response_cache[$project_id][$subBoardKey][$subBoardVal]['calculateImposedProofPostedMilestone'] =
                    new MilestoneResponse($project_id, $subset_id, $subBoardKey, $num_supplied, $num_required, null, 'calculateImposedProofPostedMilestone');
            }

            return $this->getStatusResult($front_required, $front_error_flag, $front_error_message, $front_status,
                $back_required, $back_error_flag, $back_error_message, $back_status);
        }

        return "Error: Panels are Not Defined:0";
    }

    public function getSubsetImposedReturnedStatus($subset_id, $project_id = null, $round = 1)
    {
        $front_error_flag = FALSE;
        $back_error_flag = FALSE;
        $front_status = array();
        $back_status = array();
        $front_error_message = "";
        $back_error_message = "";
        $num_supplied = 0;
        $num_required = 0;
        $cardPanelsClass = new CardPanels();
        $subset_details = MilestoneResolutionFunctions::gSubsetById($subset_id);
        $card_type_data = MilestoneResolutionFunctions::gBasicCardType($subset_details["card_type"]);
        $front_required = $card_type_data["front_required"];
        $back_required = $card_type_data["back_required"];
        $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);

        if (count($subsetPanels) > 0) {
            if ($front_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    $front_result = $cardPanelsClass->getCardPanelImposedReturnedStatus($subsetPanel->id, NULL, 'F',
                        $num_supplied, $num_required, $round);
                    if (is_numeric($front_result)) {
                        $front_status[] = $front_result;
                    } else {
                        $front_error_flag = TRUE;
                        $front_error_message = $front_result;
                    }
                }
            }
            if ($back_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    $back_result = $cardPanelsClass->getCardPanelImposedReturnedStatus($subsetPanel->id, NULL, 'B',
                        $num_supplied, $num_required, $round);
                    if (is_numeric($back_result)) {
                        $back_status[] = $back_result;
                    } else {
                        $back_error_flag = TRUE;
                        $back_error_message = $back_result;
                    }
                }
            }

            return $this->getStatusResult($front_required, $front_error_flag, $front_error_message, $front_status,
                $back_required, $back_error_flag, $back_error_message, $back_status);
        }

        return "Error: Panels are Not Defined:0";
    }

    public function getSubsetFilesToPrinter($subset_id, $project_id = null, $board_no = null)
    {
        $front_error_flag = FALSE;
        $back_error_flag = FALSE;
        $front_status = array();
        $back_status = array();
        $front_error_message = "";
        $back_error_message = "";
        $return_string = "";
        $front_percentage = 0;
        $back_percentage = 0;
        $num_supplied = 0;
        $num_required = 0;
        $subset_details = MilestoneResolutionFunctions::gSubsetById($subset_id);
        $card_type_data = MilestoneResolutionFunctions::gBasicCardType($subset_details["card_type"]);
        $front_required = $card_type_data["front_required"];
        $back_required = $card_type_data["back_required"];
        $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);

        $subBoardType = 'subset';
        $subBoardId = $subset_id;

        if ($board_no !== null) {
            $subBoardType = 'subset_board';
            $subBoardId = "{$subset_id}_{$board_no}";
        }

        if (count($subsetPanels) > 0) {
            if ($front_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    $group_card_panels = MilestoneResolutionFunctions::gGroupPanels($subBoardType, $subBoardId, $subsetPanel->panel_code, 'F');
                    $group_count = count($group_card_panels);

                    if ($group_count) {
                        $subset_panel_result = $this->iterate_cps_for_files_to_printer($group_card_panels, $num_supplied, $num_required);
                    } else {
                        $subset_panel_result = "Card Panels not defined";
                    }

                    if (is_numeric($subset_panel_result)) {
                        $front_status[] = $subset_panel_result;
                    } else {
                        $front_error_flag = true;
                        $front_error_message = $subset_panel_result;
                    }
                }
            }

            if ($back_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    $group_card_panels = MilestoneResolutionFunctions::gGroupPanels($subBoardType, $subBoardId, $subsetPanel->panel_code, 'B');
                    $group_count = count($group_card_panels);

                    if ($group_count) {
                        $subset_panel_result = $this->iterate_cps_for_files_to_printer($group_card_panels, $num_supplied, $num_required);
                    } else {
                        $subset_panel_result = "Card Panels not defined";
                    }

                    if (is_numeric($subset_panel_result)) {
                        $back_status[] = $subset_panel_result;
                    } else {
                        $back_error_flag = true;
                        $back_error_message = $subset_panel_result;
                    }
                }
            }

            if ($project_id) {
                MilestoneResolutionFunctions::$milestone_response_cache[$project_id][$subBoardType][$subBoardId]['calculateFilesToPrinterMilestone'] =
                    new MilestoneResponse($project_id, $subBoardId, $subBoardType,
                        $num_supplied, $num_required, null, 'calculateFilesToPrinterMilestone');
            }

            return $this->get_board_results($front_required, $front_error_message, $front_error_flag, $front_status, $front_percentage,
                $back_required, $back_error_flag, $back_error_message, $back_status, $back_percentage, $return_string);
        }

        return "Error: Panels are Not Defined:0";
    }

    public static function parseImagesSent($front_images_required, $back_images_required, $front_percentage, $back_percentage)
    {
        $total = 0;
        $return_string = '';

        if ($front_images_required && $back_images_required) {
            $total = round(($front_percentage + $back_percentage) / 2);
            $return_string .= "Front - " . round($front_percentage) . "% | Back - " . round($back_percentage) . "%:" . $total;
        } else if ($front_images_required && !$back_images_required) {
            $total = $front_percentage;
            $return_string .= "Front - " . round($front_percentage) . "% | Back - Images Not Required:" . round($total);
        } else if (!$front_images_required && $back_images_required) {
            $total = $back_percentage;
            $return_string .= "Front - Images Not Required | Back - " . round($back_percentage) . "%:" . round($total);
        } else {
            $return_string .= "Front - No Images Expected | Back - No Images Expected:100";
        }

        return $return_string;
    }

    public static function imagesSentBoard($project_id, $board)
    {
        $front_percentage = 0;
        $back_percentage = 0;
        $front_images_required = FALSE;
        $back_images_required = FALSE;
        $num_supplied = 0;
        $num_required = 0;

        $ss = MilestoneResolutionFunctions::gDashboardBoardStatus($project_id, $board);
        $subsetsT = MilestoneResolutionFunctions::gSubsetsClass();
        $slMilestoneComplete = MilestoneResolutionFunctions::is_result_complete($subsetsT->getBoardSubjectListStatus($project_id, $board));
        $numExpected = 0;
        $subsets = array();

        foreach (MilestoneResolutionFunctions::get_subsets_in_board($project_id, $board) as $subsetId) {
            $subset = MilestoneResolutionFunctions::gSubsetById($subsetId);
            $numExpected += $subset->getNumExpected();
            $subsets[] = $subset;
        }

        if ($slMilestoneComplete && $numExpected && $ss && $ss['dash_total_cards'] && $ss['dash_total_cards'] >= $numExpected) {
            $canCheckImages = true;
        } else {
            $canCheckImages = false;
        }

        $differenceMissingFront = 0;
        $differenceMissingBack = 0;

        if ($ss && $ss['dash_total_cards'] > 0 && $canCheckImages) {
            if (!$slMilestoneComplete) {
                $origExpectedFront = $ss['front_images_expected'];
                $origExpectedBack = $ss['back_images_expected'];
                $ss['front_images_expected'] = 0;
                $ss['back_images_expected'] = 0;
                foreach ($subsets as $subset) {
                    $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset['id']);
                    foreach ($subsetPanels as $subsetPanel) {
                        $ss['front_images_expected'] += $subset->getNumExpected() * $subsetPanel['num_images_front'];
                        $ss['back_images_expected'] += $subset->getNumExpected() * $subsetPanel['num_images_back'];
                    }
                }
                if ($origExpectedFront < $ss['front_images_expected']) {
                    $differenceMissingFront = $ss['front_images_expected'] - $origExpectedFront;
                }

                if ($origExpectedBack < $ss['back_images_expected']) {
                    $differenceMissingBack = $ss['back_images_expected'] - $origExpectedBack;
                }
            }

            if ($ss['front_images_expected'] > 0) {
                $front_images_required = TRUE;
                if ($differenceMissingFront) $ss['front_images_missing'] += $differenceMissingFront;
                $front_percentage = 100 - ((100 * $ss['front_images_missing']) / $ss['front_images_expected']);

                $num_required = $ss['front_images_expected'];
                $num_supplied = $ss['front_images_expected'] - $ss['front_images_missing'];
            }

            if ($ss['back_images_expected'] > 0) {
                $back_images_required = TRUE;
                if ($differenceMissingBack) $ss['back_images_missing'] += $differenceMissingBack;
                $back_percentage = 100 - ((100 * $ss['back_images_missing']) / $ss['back_images_expected']);

                $num_required += $ss['back_images_expected'];
                $num_supplied += $ss['back_images_expected'] - $ss['back_images_missing'];
            }
        } else {
            $front_images_required = TRUE;
            $front_percentage = 0;

            $back_images_required = TRUE;
            $back_percentage = 0;

            $num_supplied = 0;
            if ($numExpected) $num_required = $numExpected;
            else $num_required = 1;
        }

        MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['board'][$board]['calculateImageSentMilestone'] =
            new MilestoneResponse($project_id, $board, 'board', $num_supplied, $num_required, null, 'calculateImageSentMilestone');

        return self::parseImagesSent($front_images_required, $back_images_required, $front_percentage, $back_percentage);
    }

    public static function imagesSentSubset($project_id, $subset_id, $board_no = null)
    {
        $subBoardType = 'subset';
        $subBoardId = $subset_id;

        if ($board_no !== null) {
            $subBoardType = 'subset_board';
            $subBoardId = "{$subset_id}_{$board_no}";
        }

        $front_percentage = 0;
        $back_percentage = 0;
        $front_images_required = false;
        $back_images_required = false;
        $num_supplied = 0;
        $num_required = 0;
        $ss = MilestoneResolutionFunctions::gDashboardSubsetStatus($subset_id);
        $subsetsT = MilestoneResolutionFunctions::gSubsetsClass();
        $subset = MilestoneResolutionFunctions::gSubsetById($subset_id);

        $slMilestoneComplete = MilestoneResolutionFunctions::is_result_complete(
            $subsetsT->getSubsetSubjectListStatus($project_id, $subset_id, $board_no)
        );

        if ($slMilestoneComplete
            && $ss
            && $ss['dash_total_cards']
            && $subset->getNumExpected()
            && $ss['dash_total_cards'] >= $subset->getNumExpected()) {
            $canCheckImages = true;
        } else {
            $canCheckImages = false;
        }

        $differenceMissingFront = 0;
        $differenceMissingBack = 0;

        if ($ss && $ss['dash_total_cards'] > 0 && $canCheckImages) {
            if (!$slMilestoneComplete) {
                $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);
                $front_images_expected = 0;
                $back_images_expected = 0;

                foreach ($subsetPanels as $subsetPanel) {
                    $front_images_expected += $subset->getNumExpected() * $subsetPanel['num_images_front'];
                    $back_images_expected += $subset->getNumExpected() * $subsetPanel['num_images_back'];
                }

                if ($ss['front_images_expected'] < $front_images_expected) {
                    $differenceMissingFront = $front_images_expected - $ss['front_images_expected'];
                }

                if ($ss['back_images_expected'] < $back_images_expected) {
                    $differenceMissingBack = $back_images_expected - $ss['back_images_expected'];
                }
            } else {
                $front_images_expected = $ss['front_images_expected'];
                $back_images_expected = $ss['back_images_expected'];
            }

            if ($ss['dash_pickups_expected'] > 0 && $ss['dash_pickups_expected'] == $ss['dash_total_images']) {
                // if all the images in the subset are pickups we want to use the rex view instead of the topps view
                $front_images_missing = $front_images_expected - $ss['new_images_front'] - $ss['dash_project_pickup_sources_received_front'];
                $back_images_missing = $back_images_expected - $ss['new_images_back'] - $ss['dash_project_pickup_sources_received_back'];

                if ($front_images_missing < 0) $front_images_missing = 0;
                if ($back_images_missing < 0) $back_images_missing = 0;
            } else {
                $front_images_missing = $ss['front_images_missing'];
                $back_images_missing = $ss['back_images_missing'];
            }

            if ($differenceMissingFront) $front_images_missing += $differenceMissingFront;
            if ($differenceMissingBack) $back_images_missing += $differenceMissingBack;

            if ($front_images_expected > 0) {
                if (!$slMilestoneComplete && !$front_images_missing) {
                    $front_images_missing++;
                }

                $front_images_required = TRUE;
                $front_percentage = 100 - ((100 * $front_images_missing) / $front_images_expected);
                $num_required = $front_images_expected;
                $num_supplied = $front_images_expected - $front_images_missing;
            }

            if ($back_images_expected > 0) {
                if (!$slMilestoneComplete && !$back_images_missing) {
                    $back_images_missing++;
                }

                $back_images_required = TRUE;
                $back_percentage = 100 - ((100 * $back_images_missing) / $back_images_expected);
                $num_required += $back_images_expected;
                $num_supplied += $back_images_expected - $back_images_missing;
            }

            if (!$slMilestoneComplete && $num_supplied && $num_supplied == $num_required) {
                $num_supplied--;
            }
        } else {
            $front_images_required = TRUE;
            $back_images_required = TRUE;

            if ($subset->getNumExpected()) {
                $num_required = $subset->getNumExpected();
            } else {
                $num_required = 1;
            }
        }

        MilestoneResolutionFunctions::$milestone_response_cache[$project_id][$subBoardType][$subBoardId]['calculateImageSentMilestone'] =
            new MilestoneResponse($project_id, $subBoardId, $subBoardType, $num_supplied, $num_required, null, 'calculateImageSentMilestone');

        return self::parseImagesSent($front_images_required, $back_images_required, $front_percentage, $back_percentage);
    }

    public function getBoardFilesToPrinter($project_id, $board_no)
    {
        $front_error_flag = FALSE;
        $back_error_flag = FALSE;
        $front_status = array();
        $back_status = array();
        $front_error_message = "";
        $back_error_message = "";
        $return_string = "";
        $front_percentage = 0;
        $back_percentage = 0;
        $num_supplied = 0;
        $num_required = 0;
        $cardPanelsClass = new CardPanels();
        $subsetPanelsClass = MilestoneResolutionFunctions::gSubsetPanelsClass();
        $subsetsWithFrontrequired = array();
        $subsetsWithBackrequired = array();
        $front_required = false;
        $back_required = false;
        $front_percentage_array = array();
        $back_percentage_array = array();

        $res_subsets = mysql_query("SELECT su.id
                                  FROM projects pr
                                  INNER JOIN components co ON pr.id = co.project_id
                                  INNER JOIN subsets su ON co.id = su.component_id
                                  INNER JOIN cards ca ON su.id = ca.subset_id
                                  INNER JOIN card_panels cp ON ca.id = cp.card_id
                                  WHERE
                                      pr.id={$project_id}
                                      AND cp.board={$board_no}
                                  GROUP BY su.id");

        if (mysql_num_rows($res_subsets)) {
            while ($subset = mysql_fetch_assoc($res_subsets)) {
                $subsetDetails = MilestoneResolutionFunctions::gSubsetById($subset['id']);
                $card_type_data = MilestoneResolutionFunctions::gBasicCardType($subsetDetails["card_type"]);

                if ($card_type_data["front_required"])
                    $subsetsWithFrontrequired[] = $subsetDetails["id"];

                if ($card_type_data["back_required"])
                    $subsetsWithBackrequired[] = $subsetDetails["id"];
            }
        } else {
            return "There are no subset(s) in this board:0";
        }

        if (count($subsetsWithFrontrequired) > 0) {
            $front_required = true;
            foreach ($subsetsWithFrontrequired as $key => $subset_id) {
                $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);
                foreach ($subsetPanels as $subsetPanel) {
                    $group_card_panels = MilestoneResolutionFunctions::gGroupPanels('subset', $subset_id, $subsetPanel->panel_code, 'F');

                    if (count($group_card_panels)) {
                        $subset_panel_result = $this->iterate_cps_for_files_to_printer($group_card_panels, $num_supplied, $num_required);
                    } else {
                        $subset_panel_result = "Card Panels not defined";
                    }

                    if (is_numeric($subset_panel_result)) {
                        $front_percentage_array[] = $subset_panel_result;
                    } else {
                        $front_error_flag = TRUE;
                        $front_error_message = $subset_panel_result;
                    }
                }
            }

            $num_fr_per = count($front_percentage_array);

            if (!$front_error_flag && $num_fr_per) {
                $num_sup = array_sum($front_percentage_array);
                $num_req = $num_fr_per;
                $front_percentage = round($num_sup / $num_req);
            }
        }

        if (count($subsetsWithBackrequired) > 0) {
            $back_required = true;
            foreach ($subsetsWithBackrequired as $key => $subset_id) {
                $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);
                foreach ($subsetPanels as $subsetPanel) {
                    $group_card_panels = MilestoneResolutionFunctions::gGroupPanels('subset', $subset_id, $subsetPanel->panel_code, 'B');

                    if (count($group_card_panels)) {
                        $subset_panel_result = $this->iterate_cps_for_files_to_printer($group_card_panels, $num_supplied, $num_required);
                    } else {
                        $subset_panel_result = "Card Panels not defined";
                    }

                    if (is_numeric($subset_panel_result)) {
                        $back_percentage_array[] = $subset_panel_result;
                    } else {
                        $back_error_flag = TRUE;
                        $back_error_message = $subset_panel_result;
                    }
                }
            }

            $num_bk_per = count($back_percentage_array);

            if (!$back_error_flag && $num_bk_per) {
                $num_sup = array_sum($back_percentage_array);
                $num_req = $num_bk_per;
                $back_percentage = round($num_sup / $num_req);
            }
        }

        MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['board'][$board_no]['calculateFilesToPrinterMilestone'] =
            new MilestoneResponse($project_id, $board_no, 'board',
                $num_supplied, $num_required, null, 'calculateFilesToPrinterMilestone');

        return $this->get_board_results($front_required, $front_error_message, $front_error_flag, $front_status, $front_percentage,
            $back_required, $back_error_flag, $back_error_message, $back_status, $back_percentage, $return_string);
    }

    public function getSubsetBoardFilesToPrinter($project_id, $subset_id, $board_number)
    {
        $front_error_flag = FALSE;
        $back_error_flag = FALSE;
        $front_status = array();
        $back_status = array();
        $front_error_message = "";
        $back_error_message = "";
        $return_string = "";
        $front_percentage = 0;
        $back_percentage = 0;
        $num_supplied = 0;
        $num_required = 0;
        $subset_details = MilestoneResolutionFunctions::gSubsetById($subset_id);
        $card_type_data = MilestoneResolutionFunctions::gBasicCardType($subset_details["card_type"]);
        $front_required = $card_type_data["front_required"];
        $back_required = $card_type_data["back_required"];
        $subsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($subset_id);
        $subsetBoardConcatId = "{$subset_id}_{$board_number}";

        if (count($subsetPanels) > 0) {
            if ($front_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    $group_card_panels = MilestoneResolutionFunctions::gGroupPanels('subset_board', $subsetBoardConcatId, $subsetPanel->panel_code, 'F');
                    $group_count = count($group_card_panels);

                    if ($group_count) {
                        $subset_panel_result = $this->iterate_cps_for_files_to_printer($group_card_panels, $num_supplied, $num_required);
                    } else {
                        $subset_panel_result = "Card Panels not defined";
                    }

                    if (is_numeric($subset_panel_result)) {
                        $front_status[] = $subset_panel_result;
                    } else {
                        $front_error_flag = true;
                        $front_error_message = $subset_panel_result;
                    }
                }
            }

            if ($back_required) {
                foreach ($subsetPanels as $subsetPanel) {
                    $group_card_panels = MilestoneResolutionFunctions::gGroupPanels('subset_board', $subsetBoardConcatId, $subsetPanel->panel_code, 'B');
                    $group_count = count($group_card_panels);

                    if ($group_count) {
                        $subset_panel_result = $this->iterate_cps_for_files_to_printer($group_card_panels, $num_supplied, $num_required);
                    } else {
                        $subset_panel_result = "Card Panels not defined";
                    }

                    if (is_numeric($subset_panel_result)) {
                        $back_status[] = $subset_panel_result;
                    } else {
                        $back_error_flag = true;
                        $back_error_message = $subset_panel_result;
                    }
                }
            }

            if ($project_id) {
                MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['subset_board'][$subsetBoardConcatId]['calculateFilesToPrinterMilestone'] =
                    new MilestoneResponse($project_id, $subsetBoardConcatId, 'subset_board',
                        $num_supplied, $num_required, null, 'calculateFilesToPrinterMilestone');
            }

            return $this->get_board_results($front_required, $front_error_message, $front_error_flag, $front_status, $front_percentage,
                $back_required, $back_error_flag, $back_error_message, $back_status, $back_percentage, $return_string);
        }

        return "Error: Panels are Not Defined:0";
    }

    public function iterate_cps_for_files_to_printer($group_card_panels, &$num_supplied, &$num_required)
    {
        $total_count = 0;
        $published_count = 0;

        foreach ($group_card_panels as $cardPanelSide) {
            $total_count++;

            if ($cardPanelSide->composed && $cardPanelSide->status === 'A') {
                $cardPanelSide->get_all_cps_proof_pages_and_sets();
                $impo_shown = $cardPanelSide->shown_on_imposition();

                if ($impo_shown) {
                    $published_count++;
                }
            }
        }

        $num_supplied += $published_count;
        $num_required += $total_count;

        return round((100 * $published_count) / $total_count);
    }

    public function get_board_results($front_required, $front_error_message, $front_error_flag, $front_status, $front_percentage,
                                      $back_required, $back_error_flag, $back_error_message, $back_status, $back_percentage, &$return_string)
    {

        $front_status_count = count($front_status);
        $back_status_count = count($back_status);

        if ($front_required) {
            if ($front_error_flag) {
                $return_string .= "Front - " . $front_error_message;
            } else if ($front_status_count == 0 && !$front_percentage) {
                $return_string .= "Front - Error calculating panels";
                $front_error_flag = true;
                $front_error_message = 'Error calculating panels';
            } else {
                if (!$front_percentage)
                    $front_percentage = round(array_sum($front_status) / $front_status_count);

                $return_string .= "Front - " . $front_percentage . "%";
            }
        } else {
            $return_string .= "Front - Front Not Required";
        }

        if ($back_required) {
            if ($back_error_flag) {
                $return_string .= " | Back - " . $back_error_message;
            } else if ($back_status_count == 0 && !$back_percentage) {
                $return_string .= " | Back - Error calculating panels";
                $back_error_flag = true;
                $back_error_message = 'Error calculating panels';
            } else {
                if (!$back_percentage)
                    $back_percentage = round(array_sum($back_status) / $back_status_count);

                $return_string .= " | Back - " . $back_percentage . "%";
            }
        } else {
            $return_string .= " | Back - Back Not Required";
        }

        $total = 0;
        if (!$front_required && !$back_required) {
            $total = 100;
        } else if (!$front_required && $back_required) {
            if (!$back_error_flag) {
                $total = $back_percentage;
            }
        } else if ($front_required && !$back_required) {
            if (!$front_error_flag) {
                $total = $front_percentage;
            }
        } else    //front and back both are required
        {
            if (!$front_error_flag) {
                $total = $total + $front_percentage;
            }
            if (!$back_error_flag) {
                $total = $total + $back_percentage;
            }
            $total = round($total / 2);
        }

        $return_string = $return_string . ":" . $total;
        return $return_string;
    }

    public function deleteSubset($vals = array())
    {
        $project_id = $vals["project"];
        $exploded_value = explode("-", $vals["component"]);
        $component_id = $exploded_value[0];
        $subset_id = $exploded_value[1];
        $userID = $vals["userID"];
        $messsage = "";
        $cardsClass = new Cards();
        $subsetPanelsClass = new SubsetPanels();
        $subsetVariablesClass = new SubsetVariables();
        $subsetImagePlatesClass = new SubsetImagePlates();
        $cards = $cardsClass->fetchBySubset($subset_id, TRUE, TRUE);
        if (count($cards) == 0) {
            $allCards = $cardsClass->fetchDeactivatedCardsBySubest($subset_id);
            if (count($allCards) == 0) {
                $subsetPanels = $subsetPanelsClass->fetchPanelsBySubsetId($subset_id, NULL);
                if (count($subsetPanels) > 0) {
                    foreach ($subsetPanels as $subsetPanel) {
                        $subsetImagePlates = $subsetImagePlatesClass->fetchBySubsetPanelId($subsetPanel->id);
                        if (count($subsetImagePlates) > 0) {
                            foreach ($subsetImagePlates as $subsetImagePlate) {
                                $subsetImagePlatesClass->deleteSubsetImagePlate($subsetImagePlate->id);
                            }
                        }
                        $subsetVariables = $subsetVariablesClass->fetchBySubsetPanelId($subsetPanel->id);
                        if (count($subsetVariables) > 0) {
                            foreach ($subsetVariables as $subsetVariable) {
                                $subsetVariablesClass->deleteSubsetVariable($subsetVariable->id);
                            }
                        }
                        $subsetPanelsClass->deleteSubsetPanel($subsetPanel->id);
                    }
                }
                $this->delete($this->getAdapter()->quoteInto(" id = ? ", $subset_id));
                return "<br><br><center><font color=\"#FF0000\"><big><strong>The subset has been deleted successfully</strong></big></font></center>";
            } else {
                echo "<br><br><center><font color=\"#FF0000\"><big><strong>There are no active cards in this subset, but there are inactive cards, hence it can not be deleted</strong></big></font></center>";
            }
        } else {
            return "<br><br><center><font color=\"#FF0000\"><big><strong>There are active cards in this subset, hence it can not be deleted</strong></big></font></center>";
        }
    }

    protected static $getSubsetSubjectListStatus_cache = array();

    public function getSubsetSubjectListStatus($project_id, $subset_id, $board_no = null)
    {
        $subBoardType = 'subset';
        $subBoardId = $subset_id;

        if ($board_no !== null) {
            $subBoardType = 'subset_board';
            $subBoardId = "{$subset_id}_{$board_no}";
        }

        if (isset(self::$getSubsetSubjectListStatus_cache[$subBoardId])) {
            return self::$getSubsetSubjectListStatus_cache[$subBoardId];
        }

        $num_required = MilestoneResolutionFunctions::gSubsetById($subset_id)->getNumExpected();

        if ($num_required) {
            $res = mysql_query("SELECT ca.id
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                ca.subset_id={$subset_id}
                                AND ((
                                    (cs.first_name !='' OR cs.last_name != '')
                                    AND cs.first_name != 'TBD'
                                    AND cs.last_name != 'TBD'
                                ) OR (
                                    cs.card_title!=''
                                ))
                            GROUP BY ca.id");

            $num_supplied = mysql_num_rows($res);

            if ($num_supplied > $num_required) {
                $num_supplied = $num_required;
            }

            if ($subBoardType === 'subset_board') {
                $resBoardCheck = mysql_query("SELECT ca.id
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                ca.subset_id={$subset_id}
                                AND cp.board = {$board_no}
                                AND ((
                                    (cs.first_name !='' OR cs.last_name != '')
                                    AND cs.first_name != 'TBD'
                                    AND cs.last_name != 'TBD'
                                ) OR (
                                    cs.card_title!=''
                                ))
                            GROUP BY ca.id");

                $num_supplied_board = mysql_num_rows($resBoardCheck);

                if (!$num_supplied_board) {
                    $num_supplied = 0;
                }
            }

            $percent = round(($num_supplied / $num_required) * 100);
            $result = "Front - " . $percent . "% | Back - " . $percent . "%:" . $percent;
        } else {
            $num_supplied = 0;
            $num_required = 1;
            $result = "Front - Num Expected Not Set | Back - Num Expected Not Set:0";
        }

        MilestoneResolutionFunctions::$milestone_response_cache[$project_id][$subBoardType][$subBoardId]['calculateSubjectListMilestone'] =
            new MilestoneResponse($project_id, $subBoardId, $subBoardType, $num_supplied, $num_required, null, 'calculateSubjectListMilestone');

        self::$getSubsetSubjectListStatus_cache[$subBoardId] = $result;
        return self::$getSubsetSubjectListStatus_cache[$subBoardId];
    }

    protected static $getBoardSubjectListStatus_cache = array();

    public function getBoardSubjectListStatus($project_id, $board_no)
    {
        $unqStr = $project_id . '_' . $board_no;
        if (isset(self::$getBoardSubjectListStatus_cache[$unqStr])) return self::$getBoardSubjectListStatus_cache[$unqStr];
        $subsetsInBoard = MilestoneResolutionFunctions::get_subsets_in_board($project_id, $board_no);
        $num_required = 0;
        foreach ($subsetsInBoard as $subsetId) {
            $subset = MilestoneResolutionFunctions::gSubsetById($subsetId);
            $num_required += $subset->getNumExpected();
        }
        if ($num_required) {
            $res = mysql_query("SELECT ca.id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                pr.id={$project_id}
                                AND cp.board={$board_no}
                                AND ((
                                    (cs.first_name !='' OR cs.last_name != '')
                                    AND cs.first_name != 'TBD'
                                    AND cs.last_name != 'TBD'
                                ) OR (
                                    cs.card_title!=''
                                ))
                            GROUP BY ca.id");

            $num_supplied = mysql_num_rows($res);
            if ($num_supplied > $num_required) $num_supplied = $num_required;
            $percent = round(($num_supplied / $num_required) * 100);
            $result = "Front - " . $percent . "% | Back - " . $percent . "%:" . $percent;
        } else {
            $num_supplied = 0;
            $num_required = 1;
            $result = "Front - Num Expected Not Set | Back - Num Expected Not Set:0";
        }

        MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['board'][$board_no]['calculateSubjectListMilestone'] =
            new MilestoneResponse($project_id, $board_no, 'board', $num_supplied, $num_required, null, 'calculateSubjectListMilestone');

        self::$getBoardSubjectListStatus_cache[$unqStr] = $result;
        return self::$getBoardSubjectListStatus_cache[$unqStr];
    }

    public function replicateSubset($old_subset_id, $new_subset_name, $userID, $project_id, $component_id)
    {
        $subsetPanelClass = new SubsetPanels();
        $subsetVariablesClass = new SubsetVariables();
        $subsetImagePlatesClass = new SubsetImagePlates();
        $subsetImagesClass = new SubsetImages();
        $new_subset_id = 0;
        $is_name_exists = $this->checkIfSubsetNameDuplicateInProject($new_subset_name, $component_id);
        if ($is_name_exists) {
            return "The subset with the same name exists in this project, please choose a unique name";
        }
        $dbCardFactory = Zend_Registry::get('dbCardFactory');
        $dbCardFactory->beginTransaction();
        try {
            $data_array = array(
                "component_id" => $component_id,
                "name" => $new_subset_name,
                "updated_by" => $userID
            );
            $new_subset_id = $this->createNewSubset($data_array);
            //echo "A new subset has been created";
            if ($new_subset_id) {
                $oldSubsetPanels = $subsetPanelClass->fetchPanelsBySubsetId($old_subset_id, NULL);
                foreach ($oldSubsetPanels as $oldSubsetPanel) {
                    unset($data_array);
                    $data_array = array(
                        "subset_id" => $new_subset_id,
                        "panel_code" => $oldSubsetPanel->panel_code,
                        "panel_name" => $oldSubsetPanel->panel_name,
                        "num_images_front" => $oldSubsetPanel->num_images_front,
                        "num_images_back" => $oldSubsetPanel->num_images_back,
                        "default_frame_front_vertical" => $oldSubsetPanel->default_frame_front_vertical,
                        "default_frame_front_horizontal" => $oldSubsetPanel->default_frame_front_horizontal,
                        "default_frame_back_vertical" => $oldSubsetPanel->default_frame_back_vertical,
                        "default_frame_back_horizontal" => $oldSubsetPanel->default_frame_back_horizontal,
                        "default_card_image_hide_from_cropster" => $oldSubsetPanel->default_card_image_hide_from_cropster,
                        "updated_by" => $userID,
                        "dimension1" => $oldSubsetPanel->dimension1,
                        "dimension2" => $oldSubsetPanel->dimension2,
                        "dimension3" => $oldSubsetPanel->dimension3,
                        "dimension4" => $oldSubsetPanel->dimension4
                    );
                    $new_subset_panel_id = $subsetPanelClass->insert($data_array);
                    if ($new_subset_panel_id) {
                        $oldSubsetVariables = $subsetVariablesClass->fetchBySubsetPanelId($oldSubsetPanel->id);
                        foreach ($oldSubsetVariables as $oldSubsetVariable) {
                            unset($data_array);
                            $data_array = array(
                                "subset_panel_id" => $new_subset_panel_id,
                                "name" => $oldSubsetVariable->name,
                                "variable_type" => $oldSubsetVariable->variable_type,
                                "source_table" => $oldSubsetVariable->source_table,
                                "source_field" => $oldSubsetVariable->source_field,
                                "source_position" => $oldSubsetVariable->source_position,
                                "plate_number" => $oldSubsetVariable->plate_number,
                                "composition_data_target_field" => $oldSubsetVariable->composition_data_target_field,
                                "is_csv" => $oldSubsetVariable->is_csv,
                                "data_parser_method" => $oldSubsetVariable->data_parser_method,
                                "on_front" => $oldSubsetVariable->on_front,
                                "on_back" => $oldSubsetVariable->on_back,
                                "updated_by" => $userID
                            );
                            $new_subset_variable_id = $subsetVariablesClass->insert($data_array);
                            if ($new_subset_variable_id) {

                            } else {
                                $dbCardFactory->rollback();
                                return "Error occurred while replicating subset variable ID " . $oldSubsetVariable->id . "";
                            }
                        }
                        $oldSubsetImagePlates = $subsetImagePlatesClass->fetchBySubsetPanelId($oldSubsetPanel->id);
                        foreach ($oldSubsetImagePlates as $oldSubsetImagePlate) {
                            unset($data_array);
                            $data_array = array(
                                "subset_panel_id" => $new_subset_panel_id,
                                "image_plate_id" => $oldSubsetImagePlate->image_plate_id,
                                "updated_by" => $userID,
                                "subset_panel_side" => $oldSubsetImagePlate->subset_panel_side
                            );
                            $new_subset_image_plate_id = $subsetImagePlatesClass->insert($data_array);
                            if ($new_subset_image_plate_id) {

                            } else {
                                $dbCardFactory->rollback();
                                return "Error occurred while replicating subset image plate ID " . $oldSubsetImagePlate->id . "";
                            }
                        }
                        $oldSubsetImages = $subsetImagesClass->fetchBySubsetPanelId($oldSubsetPanel->id);
                        foreach ($oldSubsetImages as $oldSubsetImage) {
                            unset($data_array);
                            $data_array = array(
                                "subset_panel_id" => $new_subset_panel_id,
                                "panel_side" => $oldSubsetImage->panel_side,
                                "image_position" => $oldSubsetImage->image_position,
                                "subject_number" => $oldSubsetImage->subject_number,
                                "updated_by" => $userID
                            );
                            $new_subset_image_id = $subsetImagesClass->insert($data_array);
                            if ($new_subset_image_id) {

                            } else {
                                $dbCardFactory->rollback();
                                return "Error occurred while replicating subset image ID " . $oldSubsetImage->id . "";

                            }
                        }
                    } else {
                        $dbCardFactory->rollback();
                        return "Error occurred while replicating subset panel ID " . $oldSubsetPanel->id . "";
                    }
                }
            } else {
                $dbCardFactory->rollback();
                return "Error occurred while creating new subset. Please try again";
            }
            $dbCardFactory->commit();
            return $new_subset_id;
        } catch (Exception $e) {
            $dbCardFactory->rollback();
            throw $e;
        }
    }
	
	 // DEV
    public function getByCardName($image)
    {
      
        return $this->fetchRow(
            $this->select()
                ->setIntegrityCheck(false)
                ->from(array('su' => 'subsets'))
                ->join(array('ca' => 'cards'), 'su.id = ca.subset_id', array())
                ->join(array('cp' => 'card_panels'), 'ca.id = cp.card_id', array())
                ->join(array('ci' => 'card_images'), 'ci.card_panel_id = cp.id', array())
                ->where("ci.image_name LIKE '{$image}%'")
        );

    }

}
