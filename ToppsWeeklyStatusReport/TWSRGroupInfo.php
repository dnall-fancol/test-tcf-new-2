<?php

require_once('../includes/class.ToppsDailyScheduleColumns.php');
require_once('../includes/class.ToppsDailyScheduleCells.php');
require_once('../includes/class.PaceJobParts.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');
require_once('TWSRSubsetInfo.php');
require_once('TWSRBoardInfo.php');

abstract class TWSRGroupInfo
{
    public $projectId;
    public $groupId;
    public $groupName;
    public $tdsRowId;
    public $r1Date = '';
    public $prePro = '';
    public $r1DateTime;
    public $r1EstimateDateTime;
    public $filesPrintDate = '';
    public $filesPrintDateTime;
    public $filesPrintEstimateDateTime;
    public $fNotes = '';
    public $bNotes = '';
    public $fEta = '';
    public $bEta = '';
    public $tdsFrontApproved;
    public $tdsBackApproved;
    public $tdsFrontOutForProof;
    public $tdsBackOutForProof;

    public $stickerType = '';

    const GROUP_TYPE_SUBSET = 'TWSRSubsetInfo';
    const GROUP_TYPE_BOARD = 'TWSRBoardInfo';

    public function __construct($projectId, $groupId, $groupName, $tdsRowId,
                                $tdsFrontApproved, $tdsBackApproved,
                                $tdsFrontOutForProof, $tdsBackOutForProof)
    {
        $this->projectId = $projectId;
        $this->groupId = $groupId;
        $this->groupName = $groupName;
        $this->tdsRowId = $tdsRowId;
        $this->tdsFrontApproved = $tdsFrontApproved;
        $this->tdsBackApproved = $tdsBackApproved;
        $this->tdsFrontOutForProof = $tdsFrontOutForProof;
        $this->tdsBackOutForProof = $tdsBackOutForProof;
    }

    public function fillNotes()
    {
        if ($this->tdsRowId) {
            $this->fNotes = $this->fetchSideNotes('front');
            $this->bNotes = $this->fetchSideNotes('back');
        }
    }

    public function fillETA()
    {
        if ($this->tdsRowId) {
            if (!$this->tdsFrontApproved && !$this->tdsFrontOutForProof) {
                $this->fEta = $this->fetchSideETA('F');
            }

            if (!$this->tdsBackApproved && !$this->tdsBackOutForProof) {
                $this->bEta = $this->fetchSideETA('B');
            }
        }
    }

    protected function fetchSideETA($jjSide)
    {
        $eta = '';
        $pjT = new PaceJobs();
        $paceJob = $pjT->fetchByProjectId($this->projectId);

        if ($paceJob) {
            $part = $this->fetchPaceJobPart($paceJob->id);

            if ($part) {
                $jjT = new JobJackets();
                $jobJacket = $jjT->fetchByPaceJobIdAndCardPanelSide($part->id, $jjSide);

                if ($jobJacket && $jobJacket->proof_due) {
                    $vdsTime = strtotime($jobJacket->proof_due);

                    if ($vdsTime) {
                        $eta = date('n/j', $vdsTime);
                    }
                }
            }
        }

        return $eta;
    }

    /**
     * @param string $tdsColumnName
     * @return string
     */
    protected function fetchSideNotes($tdsColumnName)
    {
        $notes = array();
        $colsT = new ToppsDailyScheduleColumns();
        $col = $colsT->fetchByName($tdsColumnName);

        if ($col) {
            $cellsT = new ToppsDailyScheduleCells();
            $cell = $cellsT->fetchByRowIdAndColumnId($this->tdsRowId, $col->id);

            if ($cell) {
                $parts = $cell->get_cell_parts(null, 0, null);

                foreach ($parts as $part) {
                    $partVal = trim($part->raw_value);

                    if ($partVal !== '') {
                        $notes[] = $partVal;
                    }
                }
            }
        }

        return implode("\n", $notes);
    }

    public function fillScheduleDates()
    {
        $r1Date = $this->fetchProofGroupMilestone('r1_proofs');
        $filesDate = $this->fetchProofGroupMilestone('files_print');
        $r1DateEstimate = $this->fetchProofGroupMilestoneEstimate('r1_proofs');
        $filesDateEstimate = $this->fetchProofGroupMilestoneEstimate('files_print');

        if ($r1Date) {
            $r1time = strtotime($r1Date);

            if ($r1time) {
                $this->r1DateTime = $r1time;
                $this->r1Date = date('n/j', $r1time);
            }
        }

        if ($r1DateEstimate) {
            $r1EstimateTime = strtotime($r1DateEstimate);

            if ($r1EstimateTime) {
                $this->r1EstimateDateTime = $r1EstimateTime;
            }
        }

        if ($filesDate) {
            $filesTime = strtotime($filesDate);

            if ($filesTime) {
                $this->filesPrintDateTime = $filesTime;
                $this->filesPrintDate = date('n/j', $filesTime);
            }
        }

        if ($filesDateEstimate) {
            $filesEstimateTime = strtotime($filesDateEstimate);

            if ($filesEstimateTime) {
                $this->filesPrintEstimateDateTime = $filesEstimateTime;
            }
        }
    }

    abstract protected function fetchProofGroupMilestone($milestoneSysName);

    abstract protected function fetchProofGroupMilestoneEstimate($milestoneSysName);

    abstract protected function fetchPaceJobPart($paceJobId);

    abstract protected function displayGroupName();

    abstract public function fillStickerType();

    abstract public function groupIdDisplay();
}
