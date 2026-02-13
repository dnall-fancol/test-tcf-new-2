<?php
require_once('../Dashboard/helper.SLDownload.php');
require_once('../Dashboard/class.DesignerViewRow.php');

class DesignerMainViewRow extends DesignerViewRow {
    /**
     * @var Project
     */
    protected $project = null;

    /**
     * @var User
     */
    protected $artDirector = null;

    public function __construct($project) {
        parent::__construct();
        $this->project = $project;
        $this->artDirector = $this->project->getArtDirector();
    }

    public function addNote($requestUser, $note) {
        self::$designerViewNotesClass->insert(array(
            'project_id' => $this->project->id,
            'user_id' => $requestUser->id,
            'note' => trim($note)
        ));
        $this->notes = null;
        $this->getNotes();
    }

    public function getNotes() {
        if($this->notes !== null) return $this->notes;
        $this->notes = self::$designerViewNotesClass->fetchByProjectId($this->project->id);
        return $this->notes;
    }

    protected function getNotesColumn() {
        $td = '<td class="col_notes">';
        $td .= "<a href='#' class='add_note_project add_note'><img src='../images/light-blue-plus.png'/></a>";
        foreach($this->getNotes() as $note) $td .= $note->getDisplay();
        $td .= '</td>';
        return $td;
    }

    /**
     * @param int $round
     * @return DesignerViewRound
     */
    public function getRound($round) {
        if(isset($this->latestRounds[$round])) return $this->latestRounds[$round];
        $this->latestRounds[$round] = self::$designerViewRoundsClass->fetchLatestByProjectIdRound(
            $this->project->id, $round);
        return $this->latestRounds[$round];
    }

    protected function getContentDocumentColumn() {
        //$contentDocs = $this->project->getAllContentDocuments();
        $td = '<td class="col_content_documents">';
        /*$td .= "<a target='_blank' href='../ObjectManagementTools/projectContentDocuments.php?projectId={$this->project->id}'>";
        if($contentDocs && count($contentDocs) > 0) {
            $td .= "<img title='Content received' class='led' src='../ProofReviewCenter/img/greenCircle.png'/>";
        } else {
            $td .= "<img title='Content not received' class='led' src='../ProofReviewCenter/img/redCircle.png'/>";
        }
        $td .= '</a>';*/
        $td .= '</td>';
        return $td;
    }

    protected function getFramesColumn() {
        $td = '<td class="col_frames">';
        $frameStatus = $this->project->getFrameStatus();
        switch($frameStatus) {
            case 'none_required':
                $td .= "<img title='None required' class='led' src='../ProofReviewCenter/img/whiteCircle.png'/>";
                break;
            case 'none_present':
                $td .= "<img title='None present' class='led' src='../ProofReviewCenter/img/redCircle.png'/>";
                break;
            case 'all_present':
                $td .= "<img title='All present' class='led' src='../ProofReviewCenter/img/greenCircle.png'/>";
                break;
            case 'some_present':
                $td .= "<img title='Some present' class='led' src='../ProofReviewCenter/img/yellowCircle.png'/>";
                break;
            default:
                $td .= '';
        }
        $td .= '</td>';
        return $td;
    }

    protected function getSubjectListColumn() {
        $td = '<td class="col_ss_sl">';
        $slStatus = SLDownload::display_sl_download_link($this->project->id);
        if(empty($slStatus)) $slStatus = "<img class='led' src='../ProofReviewCenter/img/redCircle.png'/>";
        $td .= $slStatus;
        $td .= '</td>';
        return $td;
    }

    protected function getArtDirectorColumn() {
        $td = '<td class="col_art_director">';
        $messageLink = '../Messaging/message_send.php?projectId='.$this->project->id;
        $messageLink .= '&force_to_message_type_name=Design Inquiry';
        if($this->artDirector) {
            $messageLink .= '&force_assign_to_user='.$this->artDirector->id;
        }
        $td .= "<a href='{$messageLink}' target='_blank'><img src='../images/envelope-white-black.png'/></a>";
        $td .= $this->artDirector->getFirstInitialLastName();
        $td .= '</td>';
        return $td;
    }

    /**
     * @param Project[] $projects
     * @return DesignerMainViewRow[]
     */
    public static function getRowsFromProjects($projects) {
        $rows = array();
        foreach($projects as $project) {
            $rows[] = new DesignerMainViewRow($project);
        }
        return $rows;
    }

    protected function getDesignMasterColumn() {
        $td = '<td class="col_dm">';
        $dmStatus = $this->project->getDesignMasterStatus();
        switch($dmStatus) {
            case 'not_routing':
                $td .= "<img title='Not routing' class='led' src='../ProofReviewCenter/img/whiteCircle.png'/>";
                break;
            case 'rejected':
                $td .= "<img title='All rejected' class='led' src='../ProofReviewCenter/img/redCircle.png'/>";
                break;
            case 'approved':
                $td .= "<img title='All approved' class='led' src='../ProofReviewCenter/img/greenCircle.png'/>";
                break;
            case 'out_for_proof':
                $td .= "<img title='All out for proof' class='led' src='../ProofReviewCenter/img/greyCircle.png'/>";
                break;
            case 'mixed':
                $td .= "<img title='Mixed status' class='led' src='../ProofReviewCenter/img/yellowCircle.png'/>";
                break;
            default:
                $td .= '';
        }
        $td .= '</td>';
        return $td;
    }

    public function displayRow() {
        $row = "<tr id='project_row_{$this->project->id}'>";
        $row .= "<td><a href='DesignerProjectDetailsView.php?projectId={$this->project->id}'>{$this->project->code}</a></td>";
        $row .= "<td>{$this->project->getNameShort()}</td>";
        $row .= $this->getRDColumn(1);
        $row .= $this->getRDColumn(2);
        $row .= $this->getRDColumn(3);
        $row .= $this->getRDColumn(4);
        $row .= $this->getArtDirectorColumn();
        $row .= $this->getSubjectListColumn();
        $row .= $this->getContentDocumentColumn();
        $row .= $this->getFramesColumn();
        $row .= $this->getDesignMasterColumn();
        $row .= $this->getNotesColumn();
        $row .= '</tr>';
        return $row;
    }
}
