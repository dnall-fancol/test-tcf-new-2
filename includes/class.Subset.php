<?php

require_once('class.SubsetVariables.php');
require_once('class.Cards.php');
require_once('class.Vendors.php');
require_once('class.SubsetPanels.php');
require_once('class.LicensorSchedule.php');
require_once('class.CompositionMethods.php');
require_once('class.SubsetPlateStickerNotifications.php');
require_once('class.SubsetPlateStickerAttachments.php');
require_once('class.SubsetCoarseVariableRequirements.php');
require_once('class.VariableTypes.php');
require_once('class.SubsetTypes.php');
require_once('class.SubsetAutoTypes.php');
require_once('class.SubsetRelics.php');
require_once('class.DesignTask.php');
require_once('class.Users.php');
require_once('class.Forms.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');

/**
 * Class Subset
 * @property int $id
 */
class Subset extends Zend_Db_Table_Row_Abstract
{
    public $is_all_dnc = null;
    public $design_parent = null;
    public $design_name = null;
    public $subset_panels = null;

    protected $_isReadyForStickerProduction = null;
    protected $_lastStickerRequest = null;
    protected $_lastStickerRequestFromImpo = null;
    protected $_coarseVariableRequirements = null;

    protected static $subsetCoarseVariableRequirementsClass = null;

    public function getNumExpected()
    {
        return $this->num_cards_expected;
    }

    /**
     * @return SubsetCoarseVariableRequirement[]
     */
    public function getCoarseVariableRequirements()
    {
        if (!$this->_coarseVariableRequirements) {
            if (!self::$subsetCoarseVariableRequirementsClass)
                self::$subsetCoarseVariableRequirementsClass = new SubsetCoarseVariableRequirements();

            $this->_coarseVariableRequirements = self::$subsetCoarseVariableRequirementsClass->fetchAllBySubsetId($this->id);
        }
        return $this->_coarseVariableRequirements;
    }

    /**
     * @param VariableType[] $variableTypes
     * @return bool
     */
    public function isCoarseVariableRequirementComplete($variableTypes)
    {
        $variableTypesFound = array();

        foreach ($variableTypes as $variableType) {
            foreach ($this->getCoarseVariableRequirements() as $requirement) {
                if ($requirement->variable_type_id == $variableType->id) {
                    $variableTypesFound[] = $variableType;
                    break;
                }
            }
        }

        if (count($variableTypesFound) === count($variableTypes)) {
            return true;
        }

        return false;
    }

    private $_subsetType = null;

    public function getATORELSubsetType($useCache = false)
    {
        if ($this->_subsetType === null && $this->subset_type_id) {
            $subsetTypesT = new SubsetTypes();
            $this->_subsetType = $subsetTypesT->fetchById($this->subset_type_id, $useCache);
        }

        return $this->_subsetType;
    }

    private $_subsetAutoType = null;

    public function getATORELSubsetAutoType()
    {
        if ($this->_subsetAutoType === null && $this->subset_auto_type_id) {
            $subsetAutoTypesT = new SubsetAutoTypes();
            $this->_subsetAutoType = $subsetAutoTypesT->fetchById($this->subset_auto_type_id);
        }

        return $this->_subsetAutoType;
    }

    public function getSubsetRelics($active = 1)
    {
        $subsetRelicsT = new SubsetRelics();
        return $subsetRelicsT->fetchBySubsetId($this->id, $active);
    }

    public function setSubsetRelicActiveStatuses()
    {
        $relicsToHaveActive = $this->relics_per_subject;
        $relicNum = 1;

        foreach ($this->getSubsetRelics(null) as $subsetRelic) {
            if ($relicNum > $relicsToHaveActive) {
                $subsetRelic->active = 0;
            } else {
                $subsetRelic->active = 1;
            }
            $subsetRelic->save();
            $relicNum++;
        }
    }

    /**
     * @param int $variableTypeId
     * @return bool
     */
    public function variableTypeInRepo($variableTypeId)
    {
        $res = mysql_query("SELECT repo.id
                        FROM data_repository repo
                        INNER JOIN projects pr ON repo.project_id = pr.id
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id
                        INNER JOIN cards ca ON su.id = ca.subset_id AND repo.topps_card_id = ca.topps_card_id
                        WHERE
                            ca.active = 1
                            AND su.id = {$this->id}
                            AND repo.variable_type_id = {$variableTypeId}");

        if (mysql_num_rows($res) > 0) {
            return true;
        }

        return false;
    }

    /**
     * @param int $variableTypeId
     * @return bool
     */
    public function variableTypeInRepoWithBoard($variableTypeId, $boardNumber)
    {
        $res = mysql_query("SELECT repo.id
                        FROM data_repository repo
                        INNER JOIN projects pr ON repo.project_id = pr.id
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id
                        INNER JOIN cards ca ON su.id = ca.subset_id AND repo.topps_card_id = ca.topps_card_id
                        INNER JOIN card_panels cap ON cap.card_id = ca.id
                        WHERE
                            ca.active = 1
                            AND su.id = {$this->id}
                            AND repo.variable_type_id = {$variableTypeId}
                            AND cap.board = {$boardNumber}");

        if (mysql_num_rows($res) > 0) {
            return true;
        }

        return false;
    }

    public function getDesignSolicitDisplay()
    {
        if ($this->design_solicit) {
            return 'Y';
        }
        return 'N';
    }

    public function getDesignR1DueAtDisplay()
    {
        return DesignTask::formatDesignDateDisplay($this->design_R1_due_at);
    }

    public function getDesignLicensorDueAtDisplay()
    {
        return DesignTask::formatDesignDateDisplay($this->design_licensor_due_at);
    }

    public function getDesignDroppedForMasteringDueAtDisplay()
    {
        return DesignTask::formatDesignDateDisplay($this->design_dropped_for_mastering_due_at);
    }

    public function getDesignDroppedForEngineeringDueAtDisplay()
    {
        return DesignTask::formatDesignDateDisplay($this->design_dropped_for_eng_due_at);
    }

    public function getEngineeringMeetingDueAtDisplay()
    {
        return DesignTask::formatDesignDateDisplay($this->engineering_meeting_due_at);
    }

    /*public function getDesignR2DueAtDisplay()
    {
        return DesignTask::formatDesignDateDisplay($this->design_R2_due_at);
    }*/

    public function getDesignFinalApprovalDueAtDisplay()
    {
        return DesignTask::formatDesignDateDisplay($this->design_final_approval_due_at);
    }

    public function getMasterDueDateDisplay($format = 'n/j/y')
    {
        if ($estimate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('dm_up', $this->id, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED)) {
            return DesignTask::formatDesignDateDisplay($estimate, $format);
        }

        return '';
    }

    public function getMasterDueDate()
    {
        if (($estimate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('dm_up', $this->id, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED))
            && DesignTask::date_is_set($estimate)) {
            return $estimate;
        }

        return '';
    }

    public function getMasterActualDate($format = 'Y-m-d H:i:s')
    {
        $res = mysql_query("SELECT d.*
                            FROM documents d
                            INNER JOIN document_types dt ON d.document_type_id = dt.id
                            INNER JOIN document_pages dp ON d.id = dp.document_id
                            INNER JOIN document_page_categories dpc ON dp.id = dpc.document_page_id
                            WHERE
                                dpc.category_id={$this->id}
                                AND d.published
                                AND dt.name='Design Master'
                            GROUP BY d.id
                            ORDER BY d.id ASC
                            LIMIT 1");

        if (mysql_num_rows($res) > 0 && $row = mysql_fetch_assoc($res)) {
            return date($format, strtotime($row['dt_added']));
        }

        return '';
    }

    public function hasDesignMilestoneSet()
    {
        if (($estimate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('dm_up', $this->id, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED))
            && DesignTask::date_is_set($estimate)) {
            return true;
        }

        return false;
    }

    /**
     * @param string $taskId
     * @return null|User
     */
    public function getDesignMilestoneSetByUser($taskId)
    {
        if (isset(DesignTask::$design_milestones[$taskId])) {
            $col = $taskId . '_by';
            $val = $this->{$col};
            if ($val) {
                $usersT = new Users();
                $user = $usersT->fetchById($val);

                if ($user) {
                    return $user;
                }
            }
        }

        return null;
    }

    public $licensor_schedules = array(
        'front' => null,
        'back' => null,
        'front_history' => array(),
        'back_history' => array()
    );

    public function getVariables()
    {
        $subsetVariables = new SubsetVariables();

        return $subsetVariables->fetchBySubset($this->id);
    }

    /**
     * @param bool $excludeInactive
     * @param bool $exlcudeDoNotCompose
     * @return Card[]
     */
    public function getCards($excludeInactive = false, $exlcudeDoNotCompose = false)
    {
        $cards = new Cards();
        return $cards->fetchBySubset($this->id, $excludeInactive, $exlcudeDoNotCompose);
    }

    private $_component = null;

    /**
     * @return Component
     */
    public function getComponent($useCache = false)
    {
        if ($this->_component === null) {
            $components = new Components();
            $this->_component = $components->fetchById($this->component_id, $useCache);
        }
        return $this->_component;
    }

    private $_assigned;

    /**
     * @return array[]
     */
    public function get_assigned_subset_panel_designers()
    {
        if ($this->_assigned === null) {
            $usersT = new Users();
            $this->_assigned = array();
            $defaultDesignerIds = array();
            $isPackagingSubset = (strtolower($this->name) === 'packaging');
            // packaging subsets have no default designer role
            $defaultDesignerRoles = ($isPackagingSubset) ? array() : array('lead_designer', 'designer');

            $res_sp = mysql_query("SELECT pr.lead_designer, pr.art_director, pr.designer, sp.panel_code, spd.role_designer
            FROM subset_panels sp
            INNER JOIN subsets su ON sp.subset_id = su.id
            INNER JOIN components co ON su.component_id = co.id
            INNER JOIN projects pr ON co.project_id = pr.id
            LEFT JOIN subset_panel_designers spd ON sp.id = spd.subset_panel_id
            WHERE
                su.id = {$this->id}");

            while ($row = mysql_fetch_assoc($res_sp)) {
                if (!isset($this->_assigned[$row['panel_code']])) {
                    $this->_assigned[$row['panel_code']] = array();
                }

                if (!empty($row['role_designer']) && $user = $usersT->fetchById($row['role_designer'], true)) {
                    $this->_assigned[$row['panel_code']][] = $user;
                }

                if (count($defaultDesignerRoles)) {
                    foreach ($defaultDesignerRoles as $defaultDesignerRole) {
                        if (!empty($row[$defaultDesignerRole])) {
                            if (!isset($defaultDesignerIds[$row['panel_code']])) {
                                $defaultDesignerIds[$row['panel_code']] = array();
                            }

                            $defaultDesignerIds[$row['panel_code']][] = $row[$defaultDesignerRole];
                        }
                    }
                }
            }

            foreach ($this->_assigned as $panel_code => $users) {
                if (array_key_exists($panel_code, $defaultDesignerIds)
                    && count($defaultDesignerIds[$panel_code])
                    && !count($users)) {
                    foreach ($defaultDesignerIds[$panel_code] as $desId) {
                        if ($des = $usersT->fetchById($desId, true)) {
                            $this->_assigned[$panel_code][] = $des;
                        }
                    }
                }
            }
        }

        return $this->_assigned;
    }

    private $_assigned_flat;

    public function get_assigned_subset_panel_designers_flat()
    {
        if ($this->_assigned_flat === null) {
            $this->_assigned_flat = array();
            $assignedIds = array();
            foreach ($this->get_assigned_subset_panel_designers() as $users) {
                foreach ($users as $user) {
                    if (!in_array($user->id, $assignedIds)) {
                        $this->_assigned_flat[] = $user;
                        $assignedIds[] = $user->id;
                    }
                }
            }
        }
        return $this->_assigned_flat;
    }

    public function get_assigned_subset_panel_designers_panel_initials_display()
    {
        $sub_html = '';
        $userNamesToShowComplete = array('acatriz', 'acirello');

        foreach ($this->get_assigned_subset_panel_designers() as $panel_code => $assigned_users) {
            $panel_initials = array();
            foreach ($assigned_users as $assigned_user) {
                if (in_array($assigned_user->username, $userNamesToShowComplete)) {
                    $panel_initials[] = $assigned_user->username;
                } else {
                    $initials = $assigned_user->getInitials();
                    $panel_initials[] = implode('', $initials);
                }
            }
            $sub_html .= "<span class='ds-pn-w excel-export-append-new-col'><b>{$panel_code}:</b> " . implode(', ', $panel_initials) . '</span>';
        }
        return $sub_html;
    }

    public function getCardTypeName()
    {
        $res = mysql_query("SELECT name FROM card_types WHERE id = {$this->card_type}");
        $row = mysql_fetch_assoc($res);
        if ($row) {
            return $row['name'];
        } else {
            return 'Normal';
        }
    }

    public function getCardType()
    {
        $res = mysql_query("SELECT * FROM card_types WHERE id = {$this->card_type}");
        return mysql_fetch_assoc($res);
    }

    public function getPrintMethodName()
    {
        $res = mysql_query("SELECT name FROM print_methods WHERE id = {$this->print_method_id}");
        $row = mysql_fetch_assoc($res);
        $name = null;

        if ($row) {
            $name = $row['name'];
        }

        return $name;
    }

    public function hasSide($sideFull, $onlyCheckCardType)
    {
        $sideFull = strtolower($sideFull);
        $numPanels = 0;
        $numPanelsWithSide = 0;

        $ct = $this->getCardType();

        foreach ($this->getPanels() as $subsetPanel) {
            $numPanels++;

            if ($ct["{$sideFull}_required"]
                && ($onlyCheckCardType || !$subsetPanel["composition_not_required_{$sideFull}"])) {
                $numPanelsWithSide++;
            }
        }

        if ($numPanels && $numPanelsWithSide === 0) {
            return false;
        }

        return true;
    }

    public function isCardTypeSpined()
    {
        $ct = $this->getCardType();
        return !$ct['back_required'];
    }

    public function getDashboardStickerStatusDisplayHTML()
    {
        return PrintingPlateStickerStatus::getDashboardDisplayHTML($this);
    }

    public function getStickerStatus()
    {
        if (!$this->printing_plate_stickers_required) {
            return PrintingPlateStickerStatus::NotRequired;
        }

        if (!$this->isReadyForStickerProduction()) {
            return PrintingPlateStickerStatus::NotReady;
        }

        $lastNotification = $this->getLastPlateStickerNotification();

        if ($lastNotification) {
            return PrintingPlateStickerStatus::StickerShipped;
        } else {
            return PrintingPlateStickerStatus::StickerNotShipped;
        }
    }

    public static function getBoardNumbersForSubsetId($subsetId, $activeOnly = true)
    {
        $boardNumbers = array();
        $activeSql = "";

        if ($activeOnly) {
            $activeSql = " AND ca.active = 1 ";
        }

        $res = mysql_query(
            "SELECT distinct cp.board
            FROM cards ca 
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            WHERE
                ca.subset_id = {$subsetId}
                AND cp.board <> 0
                {$activeSql}
            ORDER BY cp.board");

        while ($row = mysql_fetch_assoc($res)) {
            $boardNumbers[] = $row['board'];
        }

        sort($boardNumbers, SORT_NUMERIC);
        return $boardNumbers;
    }

    protected static $getBoardNumbersCache = array();

    public function getBoardNumbers($activeOnly = true)
    {
        $activeOnlyKey = ($activeOnly) ? '1' : '0';
        $cacheKey = "{$this->id}_{$activeOnlyKey}";

        if (array_key_exists($cacheKey, self::$getBoardNumbersCache)) {
            return self::$getBoardNumbersCache[$cacheKey];
        }

        $boardNumbers = array();

        if ($this->proof_by_board) {
            $boardNumbers = self::getBoardNumbersForSubsetId($this->id, $activeOnly);
        }

        self::$getBoardNumbersCache[$cacheKey] = $boardNumbers;
        return $boardNumbers;
    }

    public function getTeams()
    {
        $teams = array();

        $res = mysql_query(
            "SELECT distinct cs.team
            FROM cards ca 
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
            WHERE
                ca.subset_id = {$this->id}
                AND ca.active = 1
                AND cs.team != ''
            ORDER BY cs.team");

        while ($row = mysql_fetch_assoc($res)) {
            if ($row['team']) {
                $teams[] = $row['team'];
            }
        }

        return $teams;
    }

    public function getLastStickerRequest()
    {
        if ($this->_lastStickerRequest !== null) return $this->_lastStickerRequest;
        $this->isReadyForStickerProduction();
        $toUse = null;
        if ($this->_lastStickerRequestFromImpo && $this->printing_plate_stickers_required_flag_set_dt) {
            $impoTime = strtotime($this->_lastStickerRequestFromImpo);
            $flagTime = strtotime($this->printing_plate_stickers_required_flag_set_dt);
            $toUse = ($impoTime > $flagTime) ? $impoTime : $flagTime;
        } else if ($this->_lastStickerRequestFromImpo) {
            $toUse = strtotime($this->_lastStickerRequestFromImpo);
        } else if ($this->printing_plate_stickers_required_flag_set_dt) {
            $toUse = strtotime($this->printing_plate_stickers_required_flag_set_dt);
        }
        if ($toUse) {
            return date('m/d/Y', $toUse);
        } else {
            return '';
        }
    }

    public function isReadyForStickerProduction()
    {
        if ($this->_isReadyForStickerProduction !== null) return $this->_isReadyForStickerProduction;
        // stickers are ready for production when there is an imposition proof for the subset that has been shipped
        $resProofs = mysql_query("
            SELECT ps.id, ps.date_published
            FROM subsets su
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN proof_set_pages psp ON cp.id = psp.card_panel_id
            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
            WHERE
                su.id = {$this->id}
                AND ca.active = 1
                AND psp.is_blank = 0
                AND ps.imposition_id <> 0
                AND ps.imposition_shipped = 1
                AND ps.robot_round_letter=''
                AND ps.date_published != '0000-00-00 00:00:00'
            ORDER BY ps.date_published DESC
            LIMIT 1
        ");
        if (mysql_num_rows($resProofs) > 0) {
            $this->_isReadyForStickerProduction = true;
            $row = mysql_fetch_assoc($resProofs);
            if ($row) {
                $this->_lastStickerRequestFromImpo = $row['date_published'];
            }
        } else {
            $this->_isReadyForStickerProduction = false;
        }
        return $this->_isReadyForStickerProduction;
    }

    public function getAllPlateStickerAttachments()
    {
        $attachmentsTable = new SubsetPlateStickerAttachments();
        $select = $attachmentsTable->select()->order('dt_created DESC');
        return $this->findDependentRowset('SubsetPlateStickerAttachments', 'Subset', $select);
    }

    public function getAllPlateStickerNotifications()
    {
        $notificationsTable = new SubsetPlateStickerNotifications();
        $select = $notificationsTable->select()->order('dt_created DESC');
        return $this->findDependentRowset('SubsetPlateStickerNotifications', 'Subset', $select);
    }

    public function getLastPlateStickerAttachment()
    {
        $attachmentsTable = new SubsetPlateStickerAttachments();
        $select = $attachmentsTable->select()->order('dt_created DESC')->limit(1);
        return $this->findDependentRowset('SubsetPlateStickerAttachments', 'Subset', $select)->current();
    }

    public function getLastPlateStickerNotification()
    {
        $notificationsTable = new SubsetPlateStickerNotifications();
        $select = $notificationsTable->select()->order('dt_created DESC')->limit(1);
        return $this->findDependentRowset('SubsetPlateStickerNotifications', 'Subset', $select)->current();
    }

    public function getDesigns()
    {
        if (!$this->isMasterMulti())
            return array();

        $subsetsClass = new Subsets();
        return $subsetsClass->fetchDesignsByMulti($this->id);
    }

    public function isMasterMulti()
    {
        return ($this->getSubsetType() == 'Master-Multi') ? true : false;
    }

    public function isMasterSingle()
    {
        return ($this->getSubsetType() == 'Master-Single') ? true : false;
    }

    public function isDesign()
    {
        return ($this->getSubsetType() == 'Design') ? true : false;
    }

    public function gName($tag_parent = false)
    {
        if ($this->isDesign())
            return $this->gDesignName($tag_parent);

        return $this->name;
    }

    public function getSubsetType()
    {
        if (!empty($this->is_master_multi))
            return 'Master-Multi';
        else if (!empty($this->master_subset_id))
            return 'Design';
        else
            return 'Master-Single';
    }

    // fetch the master multi from design
    public function gDesignParent()
    {
        $subsetsTable = new Subsets();
        $this->design_parent = $subsetsTable->fetchById($this->master_subset_id);
        return $this->design_parent;
    }

    public function gDesignName($tag_parent = false)
    {
        if ($this->design_name)
            return $this->design_name;

        if ($this->design_parent === null)
            $this->gDesignParent();

        if (!$this->design_parent)
            return $this->name;

        $parent_nm = $this->design_parent->name . ' - ';

        if ($tag_parent) {
            if ($tag_parent === true)
                $tag_parent = 'span';

            $parent_nm = "<{$tag_parent} class='design_parent_multi_nm'>{$parent_nm}</{$tag_parent}>";
        }

        $this->design_name = "{$parent_nm}{$this->name}";
        return $this->design_name;
    }

    public function get_retouch_vendor()
    {
        if (empty($this->retouch_vendor)) return null;

        $vendorsTable = new Vendors();
        return $vendorsTable->fetchById($this->retouch_vendor);
    }

    public function hasSchedule($has_estimated_date_filter = false)
    {
        if ($has_estimated_date_filter)
            $est_dt_filter = "AND estimated_date IS NOT NULL";
        else
            $est_dt_filter = "";

        $res = mysql_query("SELECT id FROM proofgroup_milestones WHERE subset_id={$this->id} {$est_dt_filter} LIMIT 1");
        return (mysql_num_rows($res) > 0);
    }

    public function getCardImages()
    {
        $cardImagesTable = new CardImages();

        return $cardImagesTable->fetchBySubset($this->id);
    }

    /**
     * @return SubsetPanel[]
     */
    public function getPanels()
    {
        if ($this->subset_panels !== null) return $this->subset_panels;
        $subsetPanelsTable = new SubsetPanels();
        $selectSubsetPanels = $subsetPanelsTable->select()->where("subset_id = ?", $this->id)->order('panel_code');
        $this->subset_panels = $subsetPanelsTable->fetchAll($selectSubsetPanels);
        return $this->subset_panels;
    }

    public function set_num_design_subsets()
    {
        $designs = $this->getDesigns();
        $this->num_design_subsets = count($designs);
        $this->save();
    }

    public function has_cards()
    {
        $res = mysql_query("SELECT id
                            FROM cards
                            WHERE
                                subset_id={$this->id}
                                AND active=1
                            LIMIT 1");

        if (mysql_num_rows($res))
            return true;
        else
            return false;
    }

    public function all_dnc()
    {
        if ($this->is_all_dnc !== null) return $this->is_all_dnc;
        $this->is_all_dnc = self::get_dnc_status($this->id);
        return $this->is_all_dnc;
    }

    public static function get_dnc_status($subset_id)
    {
        $res = mysql_query("SELECT
                                COUNT(*) AS total_cards,
                                SUM(CASE
                                    WHEN ca.do_not_compose != '' THEN 1
                                    ELSE 0
                                END) AS total_dnc
                            FROM cards ca
                            WHERE
                                ca.subset_id={$subset_id}
                                AND ca.active=1
                            GROUP BY ca.subset_id");

        $row = mysql_fetch_assoc($res);

        $is_all_dnc = null;

        if ($row['total_cards'] && $row['total_dnc']) {
            if ($row['total_cards'] == $row['total_dnc'])
                $is_all_dnc = DNCStatus::AllDNC;
            else
                $is_all_dnc = DNCStatus::SemiDNC;
        } else {
            $is_all_dnc = DNCStatus::NoDNC;
        }

        return $is_all_dnc;
    }

    public function get_dnc_status_str()
    {
        if ($this->is_all_dnc === null) {
            $this->all_dnc();
        }

        return self::get_dnc_status_string($this->is_all_dnc);
    }

    public static function get_dnc_status_string($status)
    {
        if ($status === DNCStatus::AllDNC)
            return 'DNC';
        else if ($status === DNCStatus::SemiDNC)
            return 'Semi-DNC';

        return '';
    }

    public function getPrimaryOrientation()
    {
        $res = mysql_query("
            SELECT cp.orientation
            FROM cards ca
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            WHERE
                ca.subset_id = {$this->id}
                AND ca.active = 1");
        $orientations = array();
        while ($row = mysql_fetch_assoc($res)) {
            if (isset($orientations[$row['orientation']]))
                $orientations[$row['orientation']]++;
            else
                $orientations[$row['orientation']] = 1;
        }
        if (!count($orientations)) return '';
        $tops = array_keys($orientations, max($orientations));
        return (count($tops)) ? $tops[0] : '';
    }

    public function get_composition_method($side = 'front')
    {
        $col = 'composition_method_id';

        if ($side === 'back') {
            $col = 'back_' . $col;
        }

        $compositionMethodsClass = new CompositionMethods();
        return $compositionMethodsClass->fetchById($this->{$col});
    }

    /**
     * @param int|null $returned
     * @return DesignMaster|null
     */
    public function get_latest_design_master($returned = 1)
    {
        if ($returned !== null) {
            $returned = 'AND d.returned=' . $returned;
        } else {
            $returned = '';
        }
        $res = mysql_query("SELECT d.id
                            FROM documents d
                            INNER JOIN document_types dt ON d.document_type_id = dt.id
                            INNER JOIN document_pages dp ON d.id = dp.document_id
                            INNER JOIN document_page_categories dpc ON dp.id = dpc.document_page_id
                            WHERE
                                dpc.category_id={$this->id}
                                AND d.published=1
                                AND dt.name='Design Master'
                                {$returned}
                            ORDER BY d.version DESC
                            LIMIT 1");
        $row = mysql_fetch_assoc($res);
        if ($row) {
            return DesignMaster::load($row['id']);
        } else {
            return null;
        }
    }

    public function getDesignMasterStatusLED()
    {
        if (!$this->has_design_master()) {
            return '<img class="dash-led-light" title="Design Master is not routing yet." src="../ProofReviewCenter/img/whiteCircle.png">';
        }
        $latestDM = $this->get_latest_design_master(null);
        if (!$latestDM) return '';
        if ($latestDM->is_complete()) {
            return '<img class="dash-led-light" title="Design Master is approved." src="../ProofReviewCenter/img/greenCircle.png">';
        }
        if ($latestDM->is_returned) {
            return '<img class="dash-led-light" title="Design master is rejected." src="../ProofReviewCenter/img/redCircle.png">';
        } else {
            return '<img class="dash-led-light" title="Design master is out for proof." src="../ProofReviewCenter/img/yellowCircle.png">';
        }
    }

    public function hasSubjectInfo()
    {
        $res = mysql_query("
            SELECT cs.id
            FROM subsets su
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
            WHERE
                su.id = {$this->id}
                AND ca.active = 1
                AND (TRIM(CONCAT(cs.first_name, cs.last_name)) <> '' OR TRIM(cs.card_title) <> '')");
        return (mysql_num_rows($res) > 0) ? true : false;
    }

    public function has_design_master()
    {
        $res = mysql_query("
            SELECT dpc.id
            FROM documents d
            INNER JOIN document_types dt ON d.document_type_id = dt.id
            INNER JOIN document_pages dp ON dp.document_id = d.id
            INNER JOIN document_page_categories dpc ON dpc.document_page_id = dp.id
            WHERE
                dpc.category_id={$this->id}
                AND d.published
                AND dt.name='Design Master'");

        return (mysql_num_rows($res)) ? true : false;
    }

    public function get_licensor_schedules()
    {
        $this->licensor_schedules['front'] = LicensorSchedule::find($this->id, 'F', false);
        $this->licensor_schedules['back'] = LicensorSchedule::find($this->id, 'B', false);
        $this->licensor_schedules['front_history'] = LicensorSchedule::find($this->id, 'F', true);
        $this->licensor_schedules['back_history'] = LicensorSchedule::find($this->id, 'B', true);

        return $this->licensor_schedules;
    }

    public function getTemplateBillingType($side)
    {
        $col = (strtoupper($side[0]) === 'B') ? 'template_billing_back' : 'template_billing_front';
        $templateType = intval($this->$col);

        if ($templateType === TemplateBillingType::Variation) {
            return TemplateBillingType::Variation;
        } else if ($templateType === TemplateBillingType::Simple) {
            return TemplateBillingType::Simple;
        } else if ($templateType === TemplateBillingType::Complex) {
            return TemplateBillingType::Complex;
        } else if ($templateType === TemplateBillingType::Manual) {
            return TemplateBillingType::Manual;
        }

        return TemplateBillingType::NotSet;
    }

    public function setTemplateBillingType($side, $type, $userId = 64)
    {
        $type = intval($type);

        if (strtoupper($side[0]) === 'B') {
            $col = 'template_billing_back';
            $colUserId = 'template_billing_back_user';
        } else {
            $col = 'template_billing_front';
            $colUserId = 'template_billing_front_user';
        }

        // only update the modification user if the value is changed, since this will attempt to update each time a dataset is created
        if ($this->$col != $type) {
            $this->$colUserId = $userId;
        }

        if ($type === TemplateBillingType::Variation || $type === TemplateBillingType::Simple
            || $type === TemplateBillingType::Complex || $type === TemplateBillingType::Manual) {
            $this->$col = $type;
        } else {
            $this->$col = TemplateBillingType::NotSet;
        }
    }

    public function getTemplateBillingUser($side)
    {
        $col = (strtoupper($side[0]) === 'B') ? 'template_billing_back_user' : 'template_billing_front_user';
        $userId = $this->$col;

        if ($userId) {
            $usersT = new Users();
            return $usersT->fetchById($userId);
        } else {
            return null;
        }
    }

    public function getFormSubsets()
    {
        $formSubsetsT = new FormSubsets();
        return $formSubsetsT->fetchBySubsetId($this->id);
    }

    public function updateFormNumber()
    {
        $formNames = array();

        foreach ($this->getFormSubsets() as $formSubset) {
            $formNames[] = $formSubset->getForm()->name;
        }

        $formNames = array_unique($formNames);
        natsort($formNames);
        $formNamesImploded = trim(implode(', ', $formNames));
        $this->form_number = substr($formNamesImploded, 0, 255);
        $this->save();
    }
}

abstract class TemplateBillingType
{
    const NotSet = 0;
    const Variation = 1;
    const Simple = 2;
    const Complex = 3;
    const Manual = 9;
}

abstract class DNCStatus
{
    const NoDNC = 0;
    const AllDNC = 1;
    const SemiDNC = 2;
}

final class PrintingPlateStickerStatus
{
    const StickerShipped = 4;
    const StickerNotShipped = 3;
    const NotReady = 2;
    const NotRequired = 1;

    public static function getDashboardDisplayHTML($subset)
    {
        $status = $subset->getStickerStatus();
        $html = '<span>';
        if ($status === PrintingPlateStickerStatus::NotRequired) {
            $html .= '<img class="plate-sticker-status-led" src="../ProofReviewCenter/img/lightGreenCircle.png" title="Plate sticker not required." />';
        } else if ($status === PrintingPlateStickerStatus::NotReady) {
            $html .= '<img class="plate-sticker-status-led" src="../ProofReviewCenter/img/whiteCircle.png" title="Subset requires plate stickers, pending sticker request." />';
        } else if ($status === PrintingPlateStickerStatus::StickerNotShipped) {
            $html .= '<img class="plate-sticker-status-led" src="../ProofReviewCenter/img/redCircle.png" title="Stickers needed. Sticker request date: ' . $subset->getLastStickerRequest() . '" />';
        } else if ($status === PrintingPlateStickerStatus::StickerShipped) {
            $html .= '<img class="plate-sticker-status-led" src="../ProofReviewCenter/img/greenCircle.png" title="Sticker has been shipped." />';
        }
        $html .= '</span>';
        return $html;
    }

    private function __construct()
    {
        // enum
    }
}
