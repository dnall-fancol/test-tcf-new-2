<?php

require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

require_once('class.ToppsDailyScheduleRows.php');
require_once(PATH_APPLICATION_BASE.'ScheduledTasks\\ERQEventHelpers\\ERQFourAllJobJacketDate.php');

/**
 * Class JobJacket
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property int $department_id
 * @property int $location_id
 * @property int $assigned_user_id
 * @property int $pace_job_id
 * @property int $pace_job_part_id
 * @property int $job_jacket_type_id
 * @property string $card_panel_side
 * @property string $note
 * @property string $note_vds_qc
 * @property int $is_archived
 * @property int $is_on_hold
 * @property int $hold_added_at
 * @property int $is_rush
 * @property int $is_oca
 * @property string $rt_due
 * @property string $proof_due
 * @property string $image_librarian_due
 * @property string $data_due
 * @property string $vds_due
 * @property string $name_description
 * @property string $secondary_description
 * @property int $is_internal_hold
 * @property string $internal_hold_at
 * @property int $internal_hold_user_id
 * @property string $internal_hold_reason
 * @property string $secondary_department
 * @property int $proof_status
 * @property int|null $highest_proof_set_page_version
 * @property int|null $correction_quantity
 * @property string $custom_hold_reason
 * @property int $annotation_category_count
 */
class JobJacket extends Zend_Db_Table_Row_Abstract
{
    protected static $departmentsT = null;
    protected static $locationsT = null;

    public static $defaultNumPods = 6;

    /**
     * @return Department
     */
    public function department($useCache = false)
    {
        if (!self::$departmentsT) {
            self::$departmentsT = new Departments();
        }

        return self::$departmentsT->fetchById($this->department_id, $useCache);
    }

    /**
     * @return Location
     */
    public function location($useCache = false)
    {
        if (!$this->location_id) {
            return null;
        }

        if (!self::$locationsT) {
            self::$locationsT = new Locations();
        }

        return self::$locationsT->fetchById($this->location_id, $useCache);
    }

    public function locationName($useCache = false)
    {
        $name = '';
        $location = $this->location($useCache);

        if ($location) {
            $name = $location->name;
        }

        return $name;
    }

    /**
     * @return JobJacketActivity[]
     */
    public function jobJacketActivities()
    {
        $activitiesT = new JobJacketActivities();
        return $activitiesT->fetchAllByJobJacketId($this->id);
    }

    public function assignee()
    {
        $assignee = null;

        if ($this->assigned_user_id) {
            $usersT = new Users();
            $assignee = $usersT->fetchById($this->assigned_user_id, true);
        }

        return $assignee;
    }

    public function jobJacketType()
    {
        $jjtT = new JobJacketTypes();
        return $jjtT->fetchById($this->job_jacket_type_id);
    }

    public function paceJob()
    {
        $pjT = new PaceJobs();
        return $pjT->fetchById($this->pace_job_id);
    }

    /**
     * @return PaceJobPart
     */
    public function paceJobPart()
    {
        $pjpT = new PaceJobParts();
        return $pjpT->fetchById($this->pace_job_part_id);
    }

    public function getJobJacketTypeName()
    {
        $type = $this->jobJacketType();

        return $type->name;
    }

    public function createDashboardRefreshQueueEntry()
    {
        $paceJob = $this->paceJob();
        $paceJobPart = $this->paceJobPart();

        if ($paceJobPart->subset_id) {
            DashCronAPI::create_refresh_queue_entry_by_subset($paceJobPart->subset_id, false, 188, false, false);
        } else if ($paceJob->project_id && $paceJobPart->imposition_id) {
            DashCronAPI::create_refresh_queue_entry_by_project($paceJob->project_id, 0, false);
        } else if ($paceJob->project_id && $paceJobPart->board_number) {
            DashCronAPI::create_refresh_queue_entry_by_board($paceJob->project_id, $paceJobPart->board_number, 187, false);
        }
    }

    /**
     * @return ToppsDailyScheduleRow|null
     */
    public function getTDSRow()
    {
        $paceJob = $this->paceJob();
        $row = null;

        if ($paceJob) {
            $paceJobPart = $this->paceJobPart();

            if ($paceJobPart) {
                $tdsRowsT = new ToppsDailyScheduleRows();

                if ($paceJobPart->subset_id) {
                    $row = $tdsRowsT->fetchByGroup(null, $paceJobPart->subset_id);
                } else if ($paceJob->project_id && $paceJobPart->imposition_id) {
                    $row = $tdsRowsT->fetchByGroup($paceJob->project_id, null, $paceJobPart->imposition_id);
                } else if ($paceJob->project_id && $paceJobPart->board_number) {
                    $row = $tdsRowsT->fetchByGroup($paceJob->project_id, null, null, null, $paceJobPart->board_number);
                }
            }
        }

        return $row;
    }

    public function createJobJacketHoldTDSNote(User $userAction)
    {
        $noteTDS = 'JACKET ON HOLD';
        $noteTDSIdent = array($noteTDS);
        $tdsRow = $this->getTDSRow();

        if (!$tdsRow) {
            $this->createDashboardRefreshQueueEntry();
            return;
        }

        $tdsColumnsT = new ToppsDailyScheduleColumns();
        $columnName = ($this->card_panel_side === 'F') ? 'front' : 'back';

        if ($tdsColumn = $tdsColumnsT->fetchByName($columnName, true)) {
            if ($tdsCell = $tdsRow->getCellByColumn($tdsColumn)) {
                if (!$this->is_on_hold) {
                    $tdsCell->hideUserNotesMatchesPos($noteTDSIdent);
                } else {
                    $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();
                    $typeNames = $this->getHoldReasonTypeNames();

                    if ($this->hold_added_at) {
                        $holdAddedAtTime = strtotime($this->hold_added_at);

                        if ($holdAddedAtTime) {
                            $holdDtFormatted = date('n/j/y', $holdAddedAtTime);
                            $noteTDS .= " {$holdDtFormatted}";
                        }
                    }

                    if (count($typeNames)) {
                        $noteTDS .= ": " . implode(", ", $typeNames);
                    }

                    $tdsCellPartsUserClass->insertNoteFor(
                        $tdsRow,
                        $columnName,
                        $userAction->id,
                        $noteTDS,
                        'f33',
                        $noteTDSIdent,
                        true,
                        1
                    );
                }
            }
        }
    }

    public function createJobJacketLocTDSNote(User $userAction)
    {
        $noteTDSIdent = array('Cur.Loc.:', 'Department:');
        $department = $this->department(true);
        $locationName = $this->locationName(true);
        $depName = ($department) ? $department->name : 'N/A';
        $noteTDS = trim('Cur.Loc.: ' . $depName . " {$locationName}");
        $tdsRow = $this->getTDSRow();

        if (!$tdsRow) {
            $this->createDashboardRefreshQueueEntry();
            return;
        }

        $tdsColumnsT = new ToppsDailyScheduleColumns();
        $columnName = ($this->card_panel_side === 'F') ? 'front' : 'back';

        if ($tdsColumn = $tdsColumnsT->fetchByName($columnName, true)) {
            if ($tdsCell = $tdsRow->getCellByColumn($tdsColumn)) {
                $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();

                if (!$this->assigned_user_id) {
                    $appendAssignmentStatus = 'U';
                } else {
                    $isRush = (int)$this->is_rush;

                    if ($isRush !== JobJacketRushEnum::Normal) {
                        $appendAssignmentStatus = JobJacketRushEnum::description($isRush);
                    } else {
                        $appendAssignmentStatus = 'A';
                    }
                }

                $noteTDS .= " ({$appendAssignmentStatus})";

                $tdsCellPartsUserClass->insertNoteFor(
                    $tdsRow,
                    $tdsColumn,
                    $userAction->id,
                    $noteTDS,
                    '0000EE',
                    $noteTDSIdent,
                    true,
                    1
                );
            }
        }
    }

    public function annotationCenterUrl()
    {
        $paceJob = $this->paceJob();
        $paceJobPart = $this->paceJobPart();
        $link = "";

        if ($paceJobPart->subset_id) {
            $subsetsT = new Subsets();
            $subset = $subsetsT->fetchById($paceJobPart->subset_id);

            if ($subset) {
                $link = "../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$paceJob->project_id}" .
                    "&component_id={$subset->component_id}" .
                    "&group_type=subset&group_type_unique={$paceJobPart->subset_id}&panel_side={$this->card_panel_side}";
                $link = $link . "&jj={$this->id}"; //DEV
            }
        } else if ($paceJob->project_id && $paceJobPart->imposition_id) {
            $link = "../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$paceJob->project_id}" .
                "&display_by=imposition&imposition_id={$paceJobPart->imposition_id}&panel_side={$this->card_panel_side}";
            $link = $link . "&jj={$this->id}"; //DEV
        } else if ($paceJob->project_id && $paceJobPart->board_number) {
            $componentId = null;

            $resComponentId = mysql_query("SELECT
                                co.id AS component_id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            WHERE
                                pr.id = {$paceJob->project_id}
                                AND cp.board = {$paceJobPart->board_number}
                                AND ca.active = 1
                            LIMIT 1");

            $rowComponentId = mysql_fetch_assoc($resComponentId);

            if ($rowComponentId) {
                $componentId = $rowComponentId['component_id'];
            }

            if ($componentId) {
                $link = "../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$paceJob->project_id}" .
                    "&component_id={$componentId}" .
                    "&group_type=board&group_type_unique={$paceJobPart->board_number}&panel_side={$this->card_panel_side}";
                $link = $link . "&jj={$this->id}"; //DEV
            }
        }

        return $link;
    }

    protected $_highestVersionProofPage = null;

    public function getHighestVersionProofPage()
    {
        if ($this->_highestVersionProofPage !== null) {
            return $this->_highestVersionProofPage;
        }

        $paceJob = $this->paceJob();
        $paceJobPart = $this->paceJobPart();
        $res = null;
        $this->_highestVersionProofPage = 0;

        if ($paceJobPart->subset_id) {
            $res = mysql_query("SELECT ps.version
                                FROM subsets su
                                INNER JOIN cards ca ON su.id = ca.subset_id
                                INNER JOIN card_panels cap ON ca.id = cap.card_id
                                INNER JOIN proof_set_pages psp ON cap.id = psp.card_panel_id
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id AND pst.name = 'subset'
                                WHERE
                                    su.id = {$paceJobPart->subset_id}
                                    AND ps.date_published != '0000-00-00 00:00:00'
                                    AND psp.card_panel_side = '{$this->card_panel_side}'
                                    AND psp.is_blank = 0
                                ORDER BY ps.version DESC
                                LIMIT 1");
        } else if ($paceJob->project_id && $paceJobPart->imposition_id) {
            $res = mysql_query("SELECT ps.version
                                FROM proof_sets ps
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id AND pst.name = 'imposed'
                                INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                                WHERE
                                    ps.imposition_id = {$paceJobPart->imposition_id}
                                    AND ps.date_published != '0000-00-00 00:00:00'
                                    AND psp.card_panel_side = '{$this->card_panel_side}'
                                    AND psp.is_blank = 0
                                ORDER BY ps.version DESC
                                LIMIT 1");
        } else if ($paceJob->project_id && $paceJobPart->board_number) {
            $res = mysql_query("SELECT ps.version
                                FROM projects pr 
                                INNER JOIN components co ON pr.id = co.project_id
                                INNER JOIN subsets su ON co.id = su.component_id
                                INNER JOIN cards ca ON su.id = ca.subset_id
                                INNER JOIN card_panels cap ON ca.id = cap.card_id
                                INNER JOIN proof_set_pages psp ON cap.id = psp.card_panel_id
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id AND pst.name = 'board'
                                WHERE
                                    pr.id = {$paceJob->project_id}
                                    AND cap.board = {$paceJobPart->board_number}
                                    AND ps.date_published != '0000-00-00 00:00:00'
                                    AND psp.card_panel_side = '{$this->card_panel_side}'
                                    AND psp.is_blank = 0
                                ORDER BY ps.version DESC
                                LIMIT 1");
        }

        if ($res !== null) {
            $row = mysql_fetch_assoc($res);
            $this->_highestVersionProofPage = ($row) ? (int)$row['version'] : 0;
        }

        return $this->_highestVersionProofPage;
    }

    public function getCardImages()
    {
        $paceJob = $this->paceJob();
        $paceJobPart = $this->paceJobPart();
        $res = null;
        $cardImages = array();

        if ($paceJobPart->subset_id) {
            $res = mysql_query("SELECT ci.image_name
                                FROM cards ca
                                INNER JOIN card_panels cap ON ca.id = cap.card_id
                                INNER JOIN card_images ci ON cap.id = ci.card_panel_id
                                WHERE
                                    ca.subset_id = {$paceJobPart->subset_id}
                                    AND ci.card_panel_side = '{$this->card_panel_side}'
                                ");
        } else if ($paceJob->project_id && $paceJobPart->imposition_id) {
            $res = mysql_query("SELECT ci.image_name
                                FROM imposition i
                                INNER JOIN imposlots ims ON i.id = ims.imposition_id
                                INNER JOIN card_panels cap ON ims.card_panel_id = cap.id
                                INNER JOIN card_images ci ON cap.id = ci.card_panel_id
                                WHERE
                                    i.id = {$paceJobPart->imposition_id}
                                    AND ci.card_panel_side = '{$this->card_panel_side}'
                                ");
        } else if ($paceJob->project_id && $paceJobPart->board_number) {
            $res = mysql_query("SELECT ci.image_name
                                FROM projects pr
                                INNER JOIN components co ON pr.id = co.project_id
                                INNER JOIN subsets su ON co.id = su.component_id
                                INNER JOIN cards ca ON su.id = ca.subset_id
                                INNER JOIN card_panels cap ON ca.id = cap.card_id
                                INNER JOIN card_images ci ON cap.id = ci.card_panel_id
                                WHERE
                                    pr.id = {$paceJob->project_id}
                                    AND cap.board = {$paceJobPart->board_number}
                                    AND ci.card_panel_side = '{$this->card_panel_side}'
                                ");
        }

        if ($res !== null) {
            while ($row = mysql_fetch_assoc($res)) {
                $cardImages[] = $row;
            }
        }

        return $cardImages;
    }

    public function archive($createdBy)
    {
        $this->is_archived = 1;
        $this->save();

        $jobJacketActivitiesT = new JobJacketActivities();

        $jobJacketActivitiesT->insert(array(
            'created_by' => ($createdBy) ? $createdBy : new Zend_Db_Expr('NULL'),
            'job_jacket_id' => $this->id,
            'department_id' => $this->department_id,
            'assigned_user_id' => ($this->assigned_user_id) ? $this->assigned_user_id : new Zend_Db_Expr('NULL'),
            'correction_quantity' => ($this->correction_quantity) ? $this->correction_quantity : new Zend_Db_Expr('NULL'),
            'note' => ($this->note) ? $this->note : new Zend_Db_Expr('NULL'),
            'operation' => 'archive',
        ));
    }

    public static function allowedToUpdateJJInlineDates(User $User)
    {
        if ($User->hasRole('Rex Coordinator')
            || $User->hasRole('Prepress Supervisor')
            || $User->username === 'cgonzalez'
            || $User->username === 'dgolan'
            || $User->username === 'cchatman'
            || $User->username === 'meggleston'
            || $User->username === 'rteachout') {
            return true;
        }

        return false;
    }

    public static function allowedToChangeLocation(User $User)
    {
        if ($User->hasRole('Rex Coordinator')
            || $User->username === 'fcisneros'
            || $User->username === 'cgonzalez'
            || $User->username === 'dgolan'
            || $User->username === 'cchatman'
            || $User->username === 'meggleston'
            || $User->username === 'jbell'
            || $User->username === 'fharami') {
            return true;
        }

        return false;
    }

    public function getHoldReasons()
    {
        $reasonsT = new JobJacketHoldReasons();
        return $reasonsT->fetchByJobJacketId($this->id);
    }

    public function deleteHoldReasons()
    {
        foreach ($this->getHoldReasons() as $reason) {
            $reason->delete();
        }
    }

    public function getHoldReasonTypes()
    {
        $reasons = $this->getHoldReasons();
        $holdTypeIds = array();

        foreach ($reasons as $reason) {
            $holdTypeIds[] = $reason->job_jacket_hold_type_id;
        }

        $holdTypeIds = array_unique($holdTypeIds);
        $holdTypes = array();

        if (count($holdTypeIds)) {
            $holdTypesT = new JobJacketHoldTypes();
            $holdTypes = $holdTypesT->fetchAllByIds($holdTypeIds);
        }

        return $holdTypes;
    }

    public function getHoldReasonTypeNames()
    {
        $reasonTypeNames = array();

        foreach ($this->getHoldReasonTypes() as $reasonType) {
            $reasonTypeNames[] = $reasonType->name;
        }

        if ($this->custom_hold_reason) {
            $reasonTypeNames[] = $this->custom_hold_reason;
        }

        return $reasonTypeNames;
    }

    public function getHoldReasonTypeIds()
    {
        $reasonTypeIds = array();

        foreach ($this->getHoldReasonTypes() as $reasonType) {
            $reasonTypeIds[] = $reasonType->id;
        }

        return $reasonTypeIds;
    }

    public function hasHoldReasonTypeAssigned($holdReasonTypeId)
    {
        $has = false;

        if ($this->is_on_hold) {
            $reasonTypeIds = $this->getHoldReasonTypeIds();
            $has = in_array($holdReasonTypeId, $reasonTypeIds);
        }

        return $has;
    }

    public static function holdAtFormat()
    {
        return "n/j/Y g:i A";
    }

    public function quickOutputJobJacketHoldInfo()
    {
        if ($this->is_on_hold) {
            echo 'Yes';

            if ($this->hold_added_at) {
                echo ' ' . date('m/d/Y g:i A', strtotime($this->hold_added_at));
            }

            echo "<br/>";
            $holdReasonTypeNames = $this->getHoldReasonTypeNames();

            if (count($holdReasonTypeNames)) {
                echo '<span class="hold-reason-types-wrap">';

                foreach ($holdReasonTypeNames as $reasonTypeName) {
                    $reasonTypeName = nl2br($reasonTypeName);
                    echo "<span class='hold-reason-type-entry'>{$reasonTypeName}</span><br/>";
                }

                echo '</span>';
            }
        } else {
            echo 'No';
        }
    }

    public function addHoldTypes($holdTypesToAdd, User $User, $updateTDSNoteImmediately = true)
    {
        $this->deleteHoldReasons();

        if ($this->is_on_hold) {
            if (count($holdTypesToAdd)) {
                $jjHoldReasonsT = new JobJacketHoldReasons();

                foreach ($holdTypesToAdd as $holdTypeToAdd) {
                    $jjHoldReasonsT->insert(array(
                        'job_jacket_id' => $this->id,
                        'job_jacket_hold_type_id' => $holdTypeToAdd->id,
                        'created_at' => date('Y-m-d H:i:s'),
                        'created_by_user_id' => $User->id,
                    ));
                }
            }
        }

        if ($updateTDSNoteImmediately) {
            $this->createJobJacketHoldTDSNote($User);
        }
    }

    public function hasPartialProofs()
    {
        return count($this->getPartialProofSubsetIds()) > 0;
    }

    public function getPartialProofSubsetIds()
    {
        $partialProofSubsetsStr = trim($this->partial_proof_subsets);
        $ids = array();

        if (!empty($partialProofSubsetsStr)) {
            $partialProofSubsetsArr = explode(',', $partialProofSubsetsStr);

            foreach ($partialProofSubsetsArr as $partialProofSubsetEntry) {
                $partialProofSubsetEntry = (int)trim($partialProofSubsetEntry);

                if ($partialProofSubsetEntry > 0) {
                    $ids[] = $partialProofSubsetEntry;
                }
            }
        }

        return $ids;
    }

    public function sendHoldEmail(User $userSettingHold)
    {
        $project = $this->paceJob()->project();

        if (!$project) {
            return;
        }

        $pcUser = $project->get_coordinator();

        if (!$pcUser) {
            return;
        }

        $jjTitle = "{$project->code} {$this->name_description} {$this->card_panel_side}";
        $message = "<html><head></head><body>";
        $message .= "<div><h3><a href='" . URL_APPLICATION_BASE . "JobJackets/show.php?id={$this->id}'>View JJ: {$jjTitle}</a></h3><br/>";
        $message .= "<b>Hold Reasons</b><br/>";

        foreach ($this->getHoldReasonTypeNames() as $reasonName) {
            $message .= "{$reasonName}<br/>";
        }

        $message .= "<br/><b>Hold By</b> {$userSettingHold->getFullName()}<br/>";
        $message .= "<br/><b>Note</b><br/>{$this->note}<br/>";
        $message .= "<br/><b>Note VDS/QC</b><br/>{$this->note_vds_qc}<br/>";
        $message .= "</div>";
        $message .= "</body></html>";

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();

        if (TCF_APP_ENV === 'PROD') {
            $mail->addTo($pcUser->email, $pcUser->getFullName());
        } else {
            $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("JJ On Hold {$jjTitle}");

        $mail->setBodyHtml($message);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public function sendProofDueChangedEmail(User $userSetting, $oldDate)
    {
        $onlyNotifyIfUserSettingIs = array(
            'fcisneros',
            'cgonzalez',
            'dgolan',
            'fharami',
            'cchatman',
        );

        if (!in_array($userSetting->username, $onlyNotifyIfUserSettingIs, true)) {
            return;
        }

        $project = $this->paceJob()->project();

        if (!$project) {
            return;
        }

        $pcUser = $project->get_coordinator();

        if (!$pcUser) {
            return;
        }

        $jjTitle = "{$project->code} {$this->name_description} {$this->card_panel_side}";
        $message = "<html><head></head><body>";
        $message .= "<div><h3><a href='" . URL_APPLICATION_BASE . "JobJackets/show.php?id={$this->id}'>View JJ: {$jjTitle}</a></h3><br/>";

        $message .= "<br/><b>Old Proof Due:</b> {$oldDate}<br/>";
        $message .= "<br/><b>New Proof Due:</b> {$this->proof_due}<br/>";
        $message .= "</div>";
        $message .= "</body></html>";

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();

        if (TCF_APP_ENV === 'PROD') {
            $mail->addTo($pcUser->email, $pcUser->getFullName());
        } else {
            $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("JJ Proof Due Change {$jjTitle}");

        $mail->setBodyHtml($message);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }
}

final class JobJacketProofStatusEnum
{
    const DefaultUndefined = 0;
    const NeverProofed = 1;
    const OutForProof = 2;
    const Rejected = 3;
    const Approved = 4;

    private function __construct()
    {

    }
}

final class JobJacketRushEnum
{
    const Deprioritized = -1;
    const Normal = 0;
    const RexRushL3 = 1;
    const RexRushL2 = 2;
    const RexRushL1 = 3;
    const RexRushL1Critical = 6;
    const ToppsRushL2 = 4;
    const ToppsRushL1 = 5;

    private function __construct()
    {
    }

    public static function statusInfo($enumKeysOnly, $isRush = null, $isToppsStatus = null)
    {
        $info = array(
            JobJacketRushEnum::Deprioritized => array('long' => 'Deprioritized', 'abbr' => 'Dep', 'is_rush' => false, 'is_topps_status' => false, 'is_rex_status' => true,),
            JobJacketRushEnum::Normal => array('long' => 'Normal', 'abbr' => '', 'is_rush' => false, 'is_topps_status' => false, 'is_rex_status' => false,),
            JobJacketRushEnum::RexRushL3 => array('long' => 'L3 Rush', 'abbr' => 'L3', 'is_rush' => true, 'is_topps_status' => false, 'is_rex_status' => true,),
            JobJacketRushEnum::RexRushL2 => array('long' => 'L2 Super Rush', 'abbr' => 'L2', 'is_rush' => true, 'is_topps_status' => false, 'is_rex_status' => true,),
            JobJacketRushEnum::RexRushL1Critical => array('long' => 'L1 Critical', 'abbr' => 'L1', 'is_rush' => true, 'is_topps_status' => false, 'is_rex_status' => true,),
            JobJacketRushEnum::RexRushL1 => array('long' => 'L1 Emergency Rush', 'abbr' => 'L1E', 'is_rush' => true, 'is_topps_status' => false, 'is_rex_status' => true,),
            JobJacketRushEnum::ToppsRushL2 => array('long' => 'L2 Topps High', 'abbr' => 'TL2', 'is_rush' => true, 'is_topps_status' => true, 'is_rex_status' => false,),
            JobJacketRushEnum::ToppsRushL1 => array('long' => 'L1 Topps Critical', 'abbr' => 'TL1', 'is_rush' => true, 'is_topps_status' => true, 'is_rex_status' => false,),
        );

        foreach ($info as $key => $row) {
            $removeRow = false;

            if ($isRush !== null && $row['is_rush'] !== $isRush) {
                $removeRow = true;
            }

            if ($isToppsStatus !== null && $row['is_topps_status'] !== $isToppsStatus) {
                $removeRow = true;
            }

            if ($removeRow === true) {
                unset($info[$key]);
            }
        }

        if ($enumKeysOnly === true) {
            return array_keys($info);
        } else {
            return $info;
        }
    }

    public static function description($level, $len = 'abbr')
    {
        $level = (int)$level;
        $len = strtolower(trim($len));
        if ($len === 'short') $len = 'abbr';
        $acceptableLengths = array('long', 'abbr');
        if (!in_array($len, $acceptableLengths, true)) $len = 'abbr';
        $descriptions = self::statusInfo(false);
        return (isset($descriptions[$level])) ? $descriptions[$level][$len] : $descriptions[JobJacketRushEnum::Normal][$len];
    }

    public static function shouldFlagRush($level)
    {
        return in_array((int)$level, self::statusInfo(true, true), true);
    }

    public static function shouldFlagDeprioritized($level)
    {
        return ((int)$level === JobJacketRushEnum::Deprioritized);
    }

    public static function isValidStatus($level)
    {
        return in_array($level, self::statusInfo(true), true);
    }

    public static function isValidStatusTopps($level)
    {
        return in_array($level, self::statusInfo(true, null, true), true);
    }

    public static function canEditRush(User $user)
    {
        $username = strtolower($user->username);
        $username = strtolower($username);
        $canEdit = isUserInAssignmentChoicesKey($username, 'CSR');

        if (!$canEdit) {
            $canEdit = $user->hasRole('Prepress Supervisor');

            if (!$canEdit) {
                $extraUsers = array(
                    'krio',
                    'cgonzalez',
                    'dgolan',
                    'vdrogalis',
                );

                $canEdit = in_array($username, $extraUsers, true);
            }
        }

        return $canEdit;
    }
}
