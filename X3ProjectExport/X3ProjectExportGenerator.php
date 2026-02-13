<?php

require_once('../includes/class.X3ProjectExportFiles.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.SubsetImages.php');
require_once('../includes/class.SubsetVariables.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.CardVariables.php');
require_once('../includes/CumulusCIPFuncs.php');
require_once('../includes/class.Teams.php');
require_once('../includes/class.SubsetImagePlates.php');
require_once('../includes/class.ImagePlates.php');
require_once('../includes/class.CardPanelOptions.php');
require_once('../includes/class.SubsetPanelOptions.php');
require_once('../includes/class.SubsetPanelOptionsLists.php');
require_once('../includes/class.ImagePlates.php');
require_once('../includes/downloadComposedSideHelpers.php');
require_once('../Dashboard/class.CardImagesNoZ.php');
require_once('../ProofReviewCenter/class.DesignMaster.php');
require_once('../ProofReviewCenter/class.Proof.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');

class X3ProjectExportGenerator
{
    protected $exportFile;
    protected $saveFileName;
    protected $project;
    protected $category;
    protected $xml;

    protected static $pathFolder = 'RequestReports\misc-files\X3ProjectExports\\';
    private static $cardImagesT;
    private static $teamsT;

    public function __construct(X3ProjectExportFile $exportFile)
    {
        $this->exportFile = $exportFile;
        $this->project = $this->exportFile->project();
        $this->category = $this->project->getProjectCategory();
    }

    public function getSaveFileName()
    {
        return $this->saveFileName;
    }

    protected function generateSaveFileName()
    {
        $this->saveFileName = $this->project->code .
            '_X3Export_' .
            date('Y-m-d_H_i_s') .
            '_' .
            $this->exportFile->id .
            '.xml';
    }

    protected function saveFile()
    {
        $this->generateSaveFileName();
        $saveFileLocation = PATH_APPLICATION_BASE . self::$pathFolder . $this->saveFileName;
        file_put_contents($saveFileLocation, $this->xml->asXML());
    }

    protected function urlAppBase()
    {
        $base = URL_APPLICATION_BASE;

        if (stripos($base, 'https://') === false) {
            if (stripos($base, 'http://') === false) {
                $base = "https://" . $base;
            } else {
                $base = str_replace("http://", "https://", $base);
            }
        }

        return $base;
    }

    protected function addMembers(SimpleXMLElement $projectNode, Users $usersT)
    {
        if (!$this->exportFile->includeModule('members')) return;

        $memberTeamsNode = $projectNode->addChild('MemberTeams');
        $memberTeamNode = $memberTeamsNode->addChild('MemberTeam');
        $membersNode = $memberTeamNode->addChild('members');
        $projMemMap = Projects::$userRoleProjectPropMap;
        $projMemMap['associate_project_manager'] = 'Associate Project Manager';

        foreach ($projMemMap as $projectProp => $roleName) {
            if ($this->project->{$projectProp}) {
                $memberUser = $usersT->fetchById($this->project->{$projectProp}, true);

                if ($memberUser) {
                    $memberNode = $membersNode->addChild('member');
                    $memberNode->addChild('user', $memberUser->email);
                    $memberNode->addChild('role', $roleName);
                }
            }
        }
    }

    protected function projectLevelPrepressSchedule(SimpleXMLElement $projectXML)
    {
        if (!$this->exportFile->includeModule('project prepress schedule')) return;

        $scheduleXML = $projectXML->addChild('Schedule');
        $scheduleXML->addChild('name', "{$this->project->code} schedule");
        $scheduleXML->addChild('description', "");
        $projectMT = new ProjectMilestones();
        $projectMilestones = $projectMT->fetchByProjectId($this->project->id);
        $rolesT = new Roles();
        $milestoneTypesT = new MilestoneTypes();

        foreach ($projectMilestones as $projectMilestone) {
            $milestone = $projectMilestone->getMilestone();
            $role = $rolesT->fetchById($milestone->role_id);
            $type = $milestoneTypesT->fetchById($milestone->milestone_type_id);
            $projectMXML = $scheduleXML->addChild('Milestone');
            $projectMXML->addChild('name', $milestone->name);
            $projectMXML->addChild('milestoneType', $type->name);
            $projectMXML->addChild('weekDays', $projectMilestone->num_days_estimated);
            $projectMXML->addChild('threshold', $milestone->threshold);
            $projectMXML->addChild('role', $role->role_name);
        }
    }

    protected function subsetLevelPrepressSchedule(SimpleXMLElement $subsetXML, Subset $subset, Users $usersT)
    {
        if (!$this->exportFile->includeModule('design prepress schedule')) return;

        $milestoneValXML = $subsetXML->addChild('MilestoneValidations');
        $projectMT = new ProjectMilestones();
        $PGMT = new Proofgroupmilestones();
        $projectMilestones = $projectMT->fetchByProjectId($this->project->id);
        $subsetBoardNumbers = $subset->getBoardNumbers();

        foreach ($projectMilestones as $projectMilestone) {
            $proofGroupMilestone = $PGMT->fetchByMilestoneAndSubset($projectMilestone->id, $subset->id);

            if ($proofGroupMilestone
                && $proofGroupMilestone->applicable
                && ($proofGroupMilestone->estimated_date || $proofGroupMilestone->actual_date)) {
                $MDXML = $milestoneValXML->addChild('MilestoneValidation');
                $this->addProofgroupMilestone($MDXML, $projectMilestone, $proofGroupMilestone, $usersT);
            }

            if (count($subsetBoardNumbers)) {
                foreach ($subsetBoardNumbers as $subsetBoardNumber) {
                    $proofGroupMilestone = $PGMT->fetchByMilestoneAndBoard($projectMilestone->id, $subsetBoardNumber);

                    if ($proofGroupMilestone
                        && $proofGroupMilestone->applicable
                        && ($proofGroupMilestone->estimated_date || $proofGroupMilestone->actual_date)) {
                        $MDXML = $milestoneValXML->addChild('MilestoneValidation');
                        $this->addProofgroupMilestone($MDXML, $projectMilestone, $proofGroupMilestone, $usersT);
                    } else {
                        $proofGroupMilestone = $PGMT->fetchByMilestoneSubsetAndBoard($projectMilestone->id, $subset->id, $subsetBoardNumber);

                        if ($proofGroupMilestone
                            && $proofGroupMilestone->applicable
                            && ($proofGroupMilestone->estimated_date || $proofGroupMilestone->actual_date)) {
                            $MDXML = $milestoneValXML->addChild('MilestoneValidation');
                            $this->addProofgroupMilestone($MDXML, $projectMilestone, $proofGroupMilestone, $usersT);
                        }
                    }
                }
            }
        }
    }

    protected function globalAnnotations($proofSetId, SimpleXMLElement $XML, $addCdata)
    {
        $proofSetsQ = "SELECT   gl.id,
                                gl.proof_set_id,
                                (SELECT in_u.username FROM users in_u WHERE in_u.id = gl.user_id) AS user,
                                gl.dt_added,
                                gl.annotation,
                                gl.is_stetted,
                                gl.is_verified
                        FROM proof_set_global_annotation_instance gl
                        WHERE
                            gl.proof_set_id = {$proofSetId}";

        $proofSetsRes = mysql_query($proofSetsQ);
        $XMLProofSets = $XML->addChild('globalAnnotations');

        while ($proofSetsRow = mysql_fetch_assoc($proofSetsRes)) {
            $proofSetRowId = $proofSetsRow['id'];
            unset($proofSetsRow['id']);
            $XMLProofSet = $XMLProofSets->addChild('globalAnnotation');
            $XMLProofSet->addAttribute('cardFactoryId', $proofSetRowId);

            $addCdata('annotation', $proofSetsRow['annotation'], $XMLProofSets);
            unset($proofSetsRow['annotation']);

            foreach ($proofSetsRow as $psrI => $psrD) {
                $XMLProofSet->addChild($psrI, $psrD);
            }
        }
    }

    private $_subsetsInDMs = array();

    /**
     * @param DesignMaster[] $designMasters
     */
    protected function getSubsetsInDesignMasters($designMasters)
    {
        foreach ($designMasters as $designMaster) {
            $this->_subsetsInDMs[$designMaster->id] = array();

            foreach ($designMaster->pages as $dmPage) {
                foreach ($dmPage->categories as $dmPageCat) {
                    if (!array_key_exists($dmPageCat->subset['id'], $this->_subsetsInDMs[$designMaster->id])) {
                        $this->_subsetsInDMs[$designMaster->id][$dmPageCat->subset['id']] = $dmPageCat->subset['name'];
                    }
                }
            }
        }
    }

    protected function designMasters(SimpleXMLElement $xml, Users $usersT)
    {
        if (!$this->exportFile->includeModule('design masters')
            && !$this->exportFile->includeModule('design masters dupe')) {
            return;
        }

        $XMLDMs = $xml->addChild('designMasters');
        $designMasters = DesignMaster::get_documents_for_project($this->project->id);

        if ($this->exportFile->includeModule('design masters dupe)')) {
            $this->getSubsetsInDesignMasters($designMasters);

            foreach ($designMasters as $designMaster) {
                if (isset($this->_subsetsInDMs[$designMaster->id])
                    && count($this->_subsetsInDMs[$designMaster->id])) {
                    foreach ($this->_subsetsInDMs[$designMaster->id] as $subsetsInDMId => $subsetsInDMName) {
                        $this->renderDesignMaster($designMaster, $XMLDMs, $usersT, $subsetsInDMId);
                    }
                } else {
                    $this->renderDesignMaster($designMaster, $XMLDMs, $usersT);
                }
            }
        } else {
            foreach ($designMasters as $designMaster) {
                $this->renderDesignMaster($designMaster, $XMLDMs, $usersT);
            }
        }
    }

    protected function renderDesignMaster(DesignMaster $designMaster, SimpleXMLElement $XMLDMs, Users $usersT, $forSubsetId = null)
    {
        $XMLDM = $XMLDMs->addChild('designMaster');
        $XMLDM->addAttribute('cardFactoryId', $designMaster->id);
        $XMLDM->addChild("name", $designMaster->name);

        if ($this->exportFile->includeModule('design masters dupe')) {
            $compName = '';
            $compId = '';
            $subName = '';
            $subId = '';

            if ($forSubsetId) {
                $compNRes = mysql_query("SELECT co.name, co.id FROM components co INNER JOIN subsets su ON co.id = su.component_id WHERE su.id = {$forSubsetId}");
                $compNRow = mysql_fetch_assoc($compNRes);

                if ($compNRow) {
                    $compName = $compNRow['name'];
                    $compId = $compNRow['id'];
                }

                $subId = $forSubsetId;

                if (isset($this->_subsetsInDMs[$designMaster->id][$forSubsetId])) {
                    $subName = $this->_subsetsInDMs[$designMaster->id][$forSubsetId];
                }
            }

            $XMLDMPComp = $XMLDM->addChild('designGroup', $compName);
            $XMLDMPComp->addAttribute('cardFactoryId', $compId);
            $XMLDMPSub = $XMLDM->addChild('design', $subName);
            $XMLDMPSub->addAttribute('cardFactoryId', $subId);
        }

        $XMLDM->addChild("download_file", $this->urlAppBase() . "ProofReviewCenter/_download_document.php?document_id={$designMaster->id}");
        $XMLDM->addChild("version", $designMaster->version);
        $XMLDM->addChild("uploaded_name", $designMaster->uploaded_name);
        $XMLDM->addChild("returned_name", $designMaster->returned_name);
        $XMLDM->addChild("dt_added", $designMaster->dt_added);
        $XMLDM->addChild("dt_downloaded", $designMaster->dt_downloaded);
        $XMLDM->addChild("dt_returned", $designMaster->dt_returned);
        $XMLDM->addChild("dt_published", $designMaster->dt_published);

        $returnedByUsername = null;
        if ($designMaster->returned_by && $returnedByU = $usersT->fetchById($designMaster->returned_by)) {
            $returnedByUsername = $returnedByU->username;
        }
        $XMLDM->addChild("returned_by", $returnedByUsername);

        $assignedToUsername = null;
        if ($designMaster->assigned_to && $assignedToU = $usersT->fetchById($designMaster->assigned_to)) {
            $assignedToUsername = $assignedToU->username;
        }
        $XMLDM->addChild("assigned_to", $assignedToUsername);

        $downloadedByUsername = null;
        if ($designMaster->downloaded_by && $downloadedByU = $usersT->fetchById($designMaster->downloaded_by)) {
            $downloadedByUsername = $downloadedByU->username;
        }
        $XMLDM->addChild("downloaded_by", $downloadedByUsername);

        $uploadedByUsername = null;
        if ($designMaster->uploaded_by && $uploadedByU = $usersT->fetchById($designMaster->uploaded_by)) {
            $uploadedByUsername = $uploadedByU->username;
        }
        $XMLDM->addChild("uploaded_by", $uploadedByUsername);

        $this->designMasterPages($XMLDM, $designMaster, $usersT);
    }

    protected function designMasterPages(SimpleXMLElement $XMLDM, DesignMaster $designMaster, Users $usersT)
    {
        $XMLPages = $XMLDM->addChild('designMasterPages');

        foreach ($designMaster->pages as $dmPage) {
            $XMLPage = $XMLPages->addChild('designMasterPage');
            $XMLPage->addAttribute('cardFactoryId', $dmPage->id);
            $XMLPage->addChild("page_number", $dmPage->page_number);
            $XMLPage->addChild("status", $dmPage->status);
            //$XMLPage->addChild("image", $dmPage->image);

            $XMLPageAnnotations = $XMLPage->addChild('designMasterPageAnnotations');

            foreach ($dmPage->annotations as $dmPageAnno) {
                $XMLAnno = $XMLPageAnnotations->addChild('designMasterPageAnnotation');
                $XMLAnno->addAttribute('cardFactoryId', $dmPageAnno->id);

                $usernameAdded = null;
                if ($dmPageAnno->user_id && $userAdded = $usersT->fetchById($dmPageAnno->user_id)) {
                    $usernameAdded = $userAdded->username;
                }
                $XMLAnno->addChild("user", $usernameAdded);

                $XMLAnno->addChild("star", $dmPageAnno->star);
                $XMLAnno->addChild("dt_created", $dmPageAnno->dt_created);
                $XMLAnno->addChild("annotation", $dmPageAnno->annotation);
                $XMLAnno->addChild("addressed", $dmPageAnno->addressed);
            }

            $XMLPageDesigns = $XMLPage->addChild('designMasterPageDesigns');

            foreach ($dmPage->categories as $dmPageCat) {
                $XMLPageDesign = $XMLPageDesigns->addChild('designMasterPageDesign');
                $XMLDMPSub = $XMLPageDesign->addChild('design', $dmPageCat->subset['name']);
                $XMLDMPSub->addAttribute('cardFactoryId', $dmPageCat->subset['id']);

                $compNRes = mysql_query("SELECT co.name, co.id FROM components co INNER JOIN subsets su ON co.id = su.component_id WHERE su.id = {$dmPageCat->subset['id']}");
                $compNRow = mysql_fetch_assoc($compNRes);
                $compName = '';
                $compId = '';

                if ($compNRow) {
                    $compName = $compNRow['name'];
                    $compId = $compNRow['id'];
                }

                $XMLDMPComp = $XMLPageDesign->addChild('designGroup', $compName);
                $XMLDMPComp->addAttribute('cardFactoryId', $compId);
            }
        }
    }

    protected function proofSets(SimpleXMLElement $xml, $addCdata)
    {
        if (!$this->exportFile->includeModule('proof sets')) return;

        $proofSetsQ = "SELECT   ps.id,
                                ps.file_name,
                                ps.file_path,
                                (SELECT in_u.username FROM users in_u WHERE in_u.id = ps.assigned_to) AS assigned_to,
                                ps.date_published,
                                ps.date_checked_out,
                                ps.date_checked_in,
                                (SELECT in_u.username FROM users in_u WHERE in_u.id = ps.created_by) AS created_by,
                                (SELECT in_u.username FROM users in_u WHERE in_u.id = ps.checked_out_by) AS checked_out_by,
                                (SELECT in_u.username FROM users in_u WHERE in_u.id = ps.checked_in_by) AS checked_in_by,
                                ps.version,
                                (SELECT in_pst.name FROM proof_set_types in_pst WHERE in_pst.id = ps.proof_set_type) AS proof_set_type,
                                ps.robot_round_letter,
                                ps.imposition_id,
                                ps.imposition_revision,
                                ps.approved_with_corrections,
                                ps.imposition_shipped,
                                ps.imposition_shipped_date,
                                (SELECT in_u.username FROM users in_u WHERE in_u.id = ps.imposition_shipped_by) AS imposition_shipped_by
                        FROM proof_sets ps
                        INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id 
                        WHERE
                            psp.project_code = '{$this->project->code}'
                            AND psp.is_blank = 0
                        GROUP BY ps.id";

        $proofSetsRes = mysql_query($proofSetsQ);
        $XMLProofSets = $xml->addChild('proofSets');

        while ($proofSetsRow = mysql_fetch_assoc($proofSetsRes)) {
            $proofSetRowId = $proofSetsRow['id'];
            unset($proofSetsRow['id']);
            unset($proofSetsRow['file_path']);
            $XMLProofSet = $XMLProofSets->addChild('proofSet');
            $XMLProofSet->addAttribute('cardFactoryId', $proofSetRowId);

            $this->globalAnnotations($proofSetRowId, $XMLProofSet, $addCdata);

            foreach ($proofSetsRow as $psrI => $psrD) {
                $XMLProofSet->addChild($psrI, $psrD);
            }

            //$XMLProofSet->addChild("download_file", $psDownloadUrl);

            $this->addProofSetPages($proofSetRowId, $XMLProofSet, $addCdata);
        }
    }

    protected function addProofSetPages($proofSetId, SimpleXMLElement $XML, $addCdata)
    {
        $XMLProofSetPages = $XML->addChild('proofSetPages');

        $pagesQ = "SELECT       psp.id,   
                                    psp.page_number,
                                    psp.project_code,
                                    psp.topps_card_id,
                                    psp.card_panel_id,
                                    psp.card_panel_code,
                                    psp.alternate,
                                    psp.common,
                                    psp.card_panel_side,
                                    psp.status,
                                    (SELECT in_u.username FROM users in_u WHERE in_u.id = psp.status_updated_by) AS status_updated_by,
                                    psp.version
                            FROM proof_set_pages psp
                            WHERE 
                                psp.proof_set_id = {$proofSetId}
                                AND psp.is_blank = 0";

        $pagesRes = mysql_query($pagesQ);

        while ($pagesRow = mysql_fetch_assoc($pagesRes)) {
            $proofSetPageRowId = $pagesRow['id'];
            unset($pagesRow['id']);
            $XMLProofSetPage = $XMLProofSetPages->addChild('proofSetPage');
            $XMLProofSetPage->addAttribute('cardFactoryId', $proofSetPageRowId);

            foreach ($pagesRow as $pagesRowI => $pagesRowD) {
                $XMLProofSetPage->addChild($pagesRowI, $pagesRowD);
            }

            $this->addAnnotations($proofSetPageRowId, $XMLProofSetPage, $addCdata);
        }
    }

    protected function addAnnotations($proofSetPageId, SimpleXMLElement $XML, $addCdata)
    {
        $XMLPSPAnnotations = $XML->addChild('proofSetPageAnnotations');

        $annosQ = "SELECT   pspa.id,   
                            pspa.card_subject_id,
                            pspa.category_id,
                            pspa.template_id,
                            pspa.annotation,
                            pspa.is_addressed,
                            pspa.addressed_date,
                            pspa.is_starred,
                            (SELECT in_u.username FROM users in_u WHERE in_u.id = pspa.starred_to) AS starred_to,
                            pspa.starred_resolved,
                            pspa.dt_added,
                            pspa.is_stetted,
                            pspa.is_verified,
                            (SELECT in_u.username FROM users in_u WHERE in_u.id = pspa.verified_by) AS verified_by,
                            pspa.verified_note_text,
                            pspa.is_ok_with_corx,
                            (SELECT in_u.username FROM users in_u WHERE in_u.id = pspa.ok_with_corx_by) AS ok_with_corx_by,
                            pspa.is_corrected,
                            pspa.global_annotation_id,
                            pspa.is_system,
                            (SELECT in_u.company FROM vendors in_u WHERE in_u.id = pspa.retouch_vendor) AS retouch_vendor,
                            pspa.data_repository_id,
                            pspa.card_variable_id,
                            pspa.do_not_print
                            FROM proof_set_page_annotations pspa
                            WHERE 
                                pspa.proof_set_page_id = {$proofSetPageId}";

        $annosRes = mysql_query($annosQ);

        while ($annosRow = mysql_fetch_assoc($annosRes)) {
            $pspAnnoRowId = $annosRow['id'];
            unset($annosRow['id']);
            $XMLAnnotation = $XMLPSPAnnotations->addChild('proofSetPageAnnotation');
            $XMLAnnotation->addAttribute('cardFactoryId', $pspAnnoRowId);

            $addCdata('annotation', $annosRow['annotation'], $XMLAnnotation);
            unset($annosRow['annotation']);

            foreach ($annosRow as $annosRowI => $annosRowD) {
                $XMLAnnotation->addChild($annosRowI, $annosRowD);
            }

            $this->addAnnotationComments($pspAnnoRowId, $XMLAnnotation, $addCdata);
            $this->addAnnotationNotes($pspAnnoRowId, $XMLAnnotation, $addCdata);
        }
    }

    protected function addAnnotationComments($annotationId, SimpleXMLElement $XML, $addCdata)
    {
        $XMLComments = $XML->addChild('proofSetPageAnnotationComments');

        $annosQ = "SELECT   comm.id, 
                            (SELECT in_u.username FROM users in_u WHERE in_u.id = comm.user_id) AS user,
                            comm.is_system,
                            comm.date_added,
                            comm.comment
                            FROM proof_set_page_annotation_comments comm
                            WHERE 
                                comm.annotation_id = {$annotationId}";

        $annosRes = mysql_query($annosQ);

        while ($annosRow = mysql_fetch_assoc($annosRes)) {
            $commentId = $annosRow['id'];
            unset($annosRow['id']);
            $XMLAnnotation = $XMLComments->addChild('proofSetPageAnnotationComment');
            $XMLAnnotation->addAttribute('cardFactoryId', $commentId);

            $addCdata('comment', $annosRow['comment'], $XMLAnnotation);
            unset($annosRow['comment']);

            foreach ($annosRow as $annosRowI => $annosRowD) {
                $XMLAnnotation->addChild($annosRowI, $annosRowD);
            }
        }
    }

    protected function addAnnotationNotes($annotationId, SimpleXMLElement $XML, $addCdata)
    {
        $XMLComments = $XML->addChild('proofSetPageAnnotationNotes');

        $annosQ = "SELECT   comm.id, 
                            (SELECT in_u.username FROM users in_u WHERE in_u.id = comm.updated_by) AS user,  
                            comm.dt_updated,
                            comm.note
                            FROM proof_set_page_annotation_notes comm
                            WHERE 
                                comm.annotation_id = {$annotationId}";

        $annosRes = mysql_query($annosQ);

        while ($annosRow = mysql_fetch_assoc($annosRes)) {
            $commentId = $annosRow['id'];
            unset($annosRow['id']);
            $XMLAnnotation = $XMLComments->addChild('proofSetPageAnnotationNote');
            $XMLAnnotation->addAttribute('cardFactoryId', $commentId);

            $addCdata('note', $annosRow['note'], $XMLAnnotation);
            unset($annosRow['note']);

            foreach ($annosRow as $annosRowI => $annosRowD) {
                $XMLAnnotation->addChild($annosRowI, $annosRowD);
            }
        }
    }

    protected function addProofgroupMilestone(SimpleXMLElement    $MDXML,
                                              ProjectMilestone    $projectMilestone,
                                              Proofgroupmilestone $proofGroupMilestone,
                                              Users               $usersT)
    {
        $milestone = $projectMilestone->getMilestone();
        $MDXML->addChild('milestone', $milestone->name);

        if ($proofGroupMilestone->estimated_date_override_dt) {
            $MDXML->addChild('customDate', $proofGroupMilestone->estimated_date);
            $MDXML->addChild('customDateAddedAt', $proofGroupMilestone->estimated_date_override_dt);

            $customSetBy = null;

            if ($proofGroupMilestone->estimated_date_override_user_id) {
                $customSetBy = $usersT->fetchById($proofGroupMilestone->estimated_date_override_user_id, true);
            }

            $MDXML->addChild('customDateAddedBy', ($customSetBy) ? $customSetBy->username : null);
            $MDXML->addChild('customDateAddedByEmail', ($customSetBy) ? $customSetBy->email : null);
            $MDXML->addChild('calculatedDate');
        } else {
            $MDXML->addChild('customDate');
            $MDXML->addChild('customDateAddedAt');
            $MDXML->addChild('customDateAddedBy');
            $MDXML->addChild('calculatedDate', $proofGroupMilestone->estimated_date);
        }

        $MDXML->addChild('validatedAt', $proofGroupMilestone->actual_date);

        $manuallySetBy = null;

        if ($proofGroupMilestone->manual_set && $proofGroupMilestone->manual_set_by) {
            $manuallySetBy = $usersT->fetchById($proofGroupMilestone->manual_set_by, true);
        }

        $MDXML->addChild('validatedBy', ($manuallySetBy) ? $manuallySetBy->username : null);
        $MDXML->addChild('validatedByEmail', ($manuallySetBy) ? $manuallySetBy->email : null);

        $boardNum = null;

        if ($proofGroupMilestone->board_number) {
            $boardNum = $proofGroupMilestone->board_number;
        }

        $MDXML->addChild('board', $boardNum);
    }

    protected function buildCDataFu()
    {
        return function ($name, $value, &$parent) {
            $child = $parent->addChild($name);

            if ($child !== null
                && $value !== null
                && $value !== '') {
                $child_node = dom_import_simplexml($child);
                $child_owner = $child_node->ownerDocument;
                $child_node->appendChild($child_owner->createCDATASection($value));
            }

            return $child;
        };
    }

    public function generate()
    {
        $addCdata = $this->buildCDataFu();
        $cardsT = new Cards();
        $usersT = new Users();
        $subsetImagesT = new SubsetImages();
        $subsetVariablesT = new SubsetVariables();
        $cardVariablesT = new CardVariables();
        $subsetPanelOptionsT = new SubsetPanelOptions();
        $subsetImagePlatesT = new SubsetImagePlates();
        $cardPanelOptionsT = new CardPanelOptions();
        $subsetPanelsOptionsListsT = new SubsetPanelOptionsLists();
        $imagePlatesT = new ImagePlates();

        $this->xml = new SimpleXMLElement('<xml version="1.0" encoding="utf-8"/>');
        $root = $this->xml->addChild('root');

        if ($this->exportFile->includesOnlyProjectLevelModules()) {
            $project = $root->addChild('Project');
        } else {
            $properties = $root->addChild('Properties');
            $property = $properties->addChild('Property');
            $property->addAttribute('cardFactoryId', $this->category->id);
            $property->addChild('name', $this->category->name);

            $catNameSplit = explode(" ", $this->category->name);
            if (count($catNameSplit) > 1) {
                $catCode = $catNameSplit[0][0] . $catNameSplit[1][0];
            } else {
                $catCode = $this->category->name[0];
            }

            $property->addChild('code', $catCode);
            $products = $property->addChild('Products');
            $productDescription = $products->addChild('ProductDescription');
            $addCdata('name', $this->project->name, $productDescription);
            $wave = $productDescription->addChild('Wave');
            $wave->addChild('name', 'Wave 1');
            $project = $wave->addChild('Project');
        }

        $project->addAttribute('cardFactoryId', $this->project->id);
        $project->addChild('code', $this->project->code);

        if ($this->exportFile->includeModule('basic project')) {
            $addCdata('name', $this->project->name, $project);
            $project->addChild('active', ($this->project->active) ? 'true' : 'false');
            $project->addChild('shippedProduct', ($this->project->shipped_product) ? 'true' : 'false');
            $project->addChild('streetDate', ($this->project->street_date && $this->project->street_date !== '0000-00-00') ? $this->project->street_date : '');
            $project->addChild('hasEffect', $this->project->getEffectsDisplayStr());
            $project->addChild('numRexVars', $this->project->num_rex_vars);
            $project->addChild('numQuantityParallels', $this->project->num_quantity_parallels);
            $project->addChild('coaCode', $this->project->coa_code);
            $project->addChild('offlineComposition');

            $projectDivision = $this->project->getProjectDivision();

            if ($projectDivision) {
                $project->addChild('division', $projectDivision->name);
            } else {
                $project->addChild('division', null);
            }

            $retouchVendor = $this->project->get_retouch_vendor();

            if ($retouchVendor) {
                $project->addChild('retouchVendor', $retouchVendor->company);
            } else {
                $project->addChild('retouchVendor', null);
            }

            $latestSLUpload = $this->project->fetchLastSubjectListUpload(0);

            if ($latestSLUpload) {
                $subjectListLink = $this->urlAppBase() . "Excel_V2/excel-files/{$latestSLUpload->file_name}";
                $project->addChild('latestSubjectList', $subjectListLink);
            } else {
                $project->addChild('latestSubjectList', null);
            }
        }

        $this->addMembers($project, $usersT);
        $this->projectLevelPrepressSchedule($project);
        $this->proofSets($project, $addCdata);
        $this->designMasters($project, $usersT);

        if ($this->exportFile->includeModule('design groups')) {
            $designGroups = $project->addChild('DesignGroups');

            foreach ($this->project->getComponents('name') as $component) {
                $designGroup = $designGroups->addChild('DesignGroup');
                $designGroup->addAttribute('cardFactoryId', $component->id);
                $addCdata('name', $component->name, $designGroup);
                $designGroup->addChild('proofByBoard', ($component->default_proof_by_board) ? 'true' : 'false');

                foreach ($component->getSubsets('name') as $subset) {
                    $design = $designGroup->addChild('Design');
                    $design->addAttribute('cardFactoryId', $subset->id);
                    $addCdata('name', $subset->name, $design);

                    if ($this->exportFile->includeModule('basic design')) {
                        $design->addChild('numberOfExpectedCards', $subset->num_cards_expected);
                        $firstCardInSubset = $this->getFirstCardInSub($cardsT, $subset);
                        $numSubjectsOnFirstCard = 0;
                        $designSubsPrecalculated = array();

                        if ($firstCardInSubset) {
                            foreach ($firstCardInSubset->getCardPanels() as $cardPanelForFirstCard) {
                                foreach ($cardPanelForFirstCard->getSubjects() as $cardSubjectForFirstCard) {
                                    $designSubsPrecalculated[] = array(
                                        'cardFactoryId' => "{$this->project->id}_{$subset->id}_{$cardPanelForFirstCard->getSubsetPanel()->panel_code}_{$cardSubjectForFirstCard->subject_number}",
                                        'subjectNumber' => $cardSubjectForFirstCard->subject_number,
                                    );

                                    $numSubjectsOnFirstCard++;
                                }
                            }
                        }

                        $design->addChild('numberOfExpectedSubjects', $numSubjectsOnFirstCard); // total number of subjects per card
                        $design->addChild('designType', $subset->getCardTypeName());
                        //$design->addChild('compositionMethod', $subset->getCompositionMethodName());
                        $design->addChild('printMethod', $subset->getPrintMethodName());
                        $design->addChild('code', $subset->code);
                        $design->addChild('proofByBoard', ($subset->proof_by_board) ? 'true' : 'false');
                        $design->addChild('ignoreDuplicateCardNumVerification', ($subset->ignore_card_number_verification) ? 'true' : 'false');
                        $design->addChild('ignoreRequiredCardNumVerification', ($subset->ignore_required_card_number_verification) ? 'true' : 'false');
                        $design->addChild('printingPlateStickersRequired', ($subset->printing_plate_stickers_required) ? 'true' : 'false');

                        $retouchVendor = $subset->get_retouch_vendor();

                        if ($retouchVendor) {
                            $design->addChild('retouchVendor', $retouchVendor->company);
                        } else {
                            $design->addChild('retouchVendor', null);
                        }

                        $relSubType = $subset->getATORELSubsetType();
                        $relSubAutoType = $subset->getATORELSubsetAutoType();

                        if ($relSubType) {
                            $design->addChild('subsetType', $relSubType->name);
                        } else {
                            $design->addChild('subsetType', null);
                        }

                        if ($relSubAutoType) {
                            $design->addChild('subsetAutoType', $relSubAutoType->name);
                        } else {
                            $design->addChild('subsetAutoType', null);
                        }

                        $design->addChild('relicsPerSubject', $subset->relics_per_subject);
                    }

                    $this->subsetLevelPrepressSchedule($design, $subset, $usersT);

                    if ($this->exportFile->includeModule('design subjects')) {
                        $designSubjects = $design->addChild('DesignSubjects');

                        foreach ($designSubsPrecalculated as $designSubPrecalculated) {
                            $desSub = $designSubjects->addChild('DesignSubject');
                            $desSub->addAttribute('cardFactoryId', $designSubPrecalculated['cardFactoryId']);
                            $desSub->addChild('subjectNumber', $designSubPrecalculated['subjectNumber']);
                        }
                    }

                    if ($this->exportFile->includeModule('design panels')) {
                        $designPanels = $design->addChild('DesignPanels');

                        foreach ($subset->getPanels() as $subsetPanel) {
                            $designPanel = $designPanels->addChild('DesignPanel');
                            $designPanel->addAttribute('cardFactoryId', $subsetPanel->id);
                            $designPanel->addChild('code', $subsetPanel->panel_code);
                            $designPanel->addChild('imageFront', $subsetPanel->num_images_front);
                            $designPanel->addChild('imageBack', $subsetPanel->num_images_back);
                            $addCdata('defaultFrameFront', $this->frameUrl($subsetPanel, 'default_frame_front_vertical', $this->project->code), $designPanel);
                            $addCdata('defaultFrameBack', $this->frameUrl($subsetPanel, 'default_frame_back_vertical', $this->project->code), $designPanel);
                            $addCdata('altFrameFront', $this->frameUrl($subsetPanel, 'default_frame_front_horizontal', $this->project->code), $designPanel);
                            $addCdata('altFrameBack', $this->frameUrl($subsetPanel, 'default_frame_back_horizontal', $this->project->code), $designPanel);
                            $designPanel->addChild('variablesNotRequiredFront', ($subsetPanel->variables_not_required_front) ? 'true' : 'false');
                            $designPanel->addChild('variablesNotRequiredBack', ($subsetPanel->variables_not_required_back) ? 'true' : 'false');
                            $designPanel->addChild('compositionNotRequiredFront', ($subsetPanel->composition_not_required_front) ? 'true' : 'false');
                            $designPanel->addChild('compositionNotRequiredBack', ($subsetPanel->composition_not_required_back) ? 'true' : 'false');

                            $subsetPanelOptionsNode = $designPanel->addChild('DesignPanelOptions');
                            $subsetImagePlatesNode = $designPanel->addChild('DesignImagePlates');

                            foreach ($subsetPanelOptionsT->fetchBySubsetPanelId($subsetPanel->id) as $subsetPanelOption) {
                                $designPanelOptionNode = $subsetPanelOptionsNode->addChild('DesignPanelOption');
                                $designPanelOptionNode->addChild('cardPanelSide', $subsetPanelOption->card_panel_side);
                                $cardPanelOption = $cardPanelOptionsT->fetchById($subsetPanelOption->card_panel_option_id);
                                $designPanelOptionNode->addChild('cardPanelOption', ($cardPanelOption) ? $cardPanelOption->label : null);

                                $designPanelOptionsListNode = $designPanelOptionNode->addChild('DesignPanelOptionsList');

                                foreach ($subsetPanelsOptionsListsT->fetchAllBysubsetPanelOptionsId($subsetPanelOption->id) as $subsetPanelsOptionsList) {
                                    $designPanelOptionsListItemNode = $designPanelOptionsListNode->addChild('DesignPanelOptionsListItem');
                                    $designPanelOptionsListItemNode->addChild('label', $subsetPanelsOptionsList->label);
                                    $designPanelOptionsListItemNode->addChild('value', $subsetPanelsOptionsList->value);
                                    $designPanelOptionsListItemNode->addChild('default_selected', $subsetPanelsOptionsList->default_selected);
                                }
                            }

                            foreach ($subsetImagePlatesT->fetchBySubsetPanelId($subsetPanel->id) as $subsetImagePlate) {
                                $designImagePlateNode = $subsetImagePlatesNode->addChild('DesignImagePlate');
                                $designImagePlateNode->addChild('subsetPanelSide', $subsetImagePlate->subset_panel_side);
                                $imagePlate = $imagePlatesT->fetchById($subsetImagePlate->image_plate_id);
                                $designImagePlateNode->addChild('imagePlateActionName', ($imagePlate) ? $imagePlate->action_name : null);
                            }

                            if ($this->exportFile->includeModule('design images')) {
                                $desPanDesignImages = $designPanel->addChild('DesignImages');
                                $subsetImages = $subsetImagesT->fetchBySubsetPanelId($subsetPanel->id);

                                foreach ($subsetImages as $subsetImage) {
                                    $desPanDesignImage = $desPanDesignImages->addChild('DesignImage');
                                    $desPanDesignImage->addAttribute('cardFactoryId', $subsetImage->id);

                                    $imgSide = ($subsetImage->panel_side === 'F') ? 'FRONT' : 'BACK';
                                    $desPanDesignImage->addChild('panelSide', $imgSide);
                                    $desPanDesignImage->addChild('imagePosition', $subsetImage->image_position);
                                    $desPanDesignImage->addChild('designSubject', "{$this->project->id}_{$subset->id}_{$subsetPanel->panel_code}_{$subsetImage->subject_number}");
                                }
                            }

                            if ($this->exportFile->includeModule('design variables')) {
                                $desPanDesignVariables = $designPanel->addChild('DesignVariables');
                                $subsetVariables = $subsetVariablesT->fetchBySubsetPanelId($subsetPanel->id);

                                foreach ($subsetVariables as $subsetVariable) {
                                    $desPanDesignVariable = $desPanDesignVariables->addChild('DesignVariable');
                                    $desPanDesignVariable->addAttribute('cardFactoryId', $subsetVariable->id);
                                    $addCdata('name', $subsetVariable->name, $desPanDesignVariable);
                                    $desPanDesignVariable->addChild('sourceTable', $subsetVariable->source_table);
                                    $desPanDesignVariable->addChild('sourceField', $subsetVariable->source_field);
                                    $desPanDesignVariable->addChild('sourcePosition', $subsetVariable->source_position);
                                    $desPanDesignVariable->addChild('plateNumber', $subsetVariable->plate_number);
                                    $desPanDesignVariable->addChild('compositionDataTargetField', $subsetVariable->composition_data_target_field);
                                    $desPanDesignVariable->addChild('isCsv', $subsetVariable->is_csv);
                                    $desPanDesignVariable->addChild('dataParserMethod', $subsetVariable->data_parser_method);

                                    $varType = $subsetVariable->getVariableType();
                                    $varTypeName = '';

                                    if ($varType) {
                                        $varTypeName = $varType->name;
                                    }

                                    $desPanDesignVariable->addChild('variableType', $varTypeName);

                                    $varFormat = ($subsetVariable->is_csv) ? 'CSV' : 'Plain';
                                    $desPanDesignVariable->addChild('format', $varFormat);

                                    $varPos = '';

                                    if ($subsetVariable->on_front && $subsetVariable->on_back) {
                                        $varPos = 'Both';
                                    } else if ($subsetVariable->on_back) {
                                        $varPos = 'Back';
                                    } else if ($subsetVariable->on_front) {
                                        $varPos = 'Both';
                                    }

                                    $desPanDesignVariable->addChild('position', $varPos);
                                }
                            }
                        }
                    }

                    if ($this->exportFile->includeModule('basic design')) {
                        $subsetRelicsNode = $design->addChild('DesignRelics');

                        foreach ($subset->getSubsetRelics(null) as $subsetRelic) {
                            $subsetRelicNode = $subsetRelicsNode->addChild('DesignRelic');
                            $subsetRelicNode->addChild('active', ($subsetRelic->active) ? 'true' : 'false');
                            $subsetRelicNode->addChild('relic_width', $subsetRelic->relic_width);
                            $subsetRelicNode->addChild('relic_height', $subsetRelic->relic_height);

                            $relicType = $subsetRelic->getRelicType();
                            $relicAltTypeName = $subsetRelic->getAltRelicType();

                            $subsetRelicNode->addChild('type', ($relicType) ? $relicType->name : null);
                            $subsetRelicNode->addChild('alternateType', ($relicAltTypeName) ? $relicAltTypeName->name : null);
                        }
                    }

                    if ($this->exportFile->includeModule('cards')) {
                        $cards = $design->addChild('Cards');

                        foreach ($subset->getCards(false) as $subCard) {
                            $card = $cards->addChild('Card');
                            $card->addAttribute('cardFactoryId', $subCard->id);
                            $card->addChild('toppsCardId', $subCard->topps_card_id);
                            $addCdata('active', $subCard->active, $card);
                            $addCdata('do_not_compose', $subCard->do_not_compose, $card);
                            $cardPanels = $card->addChild('CardPanels');

                            foreach ($subCard->getCardPanels() as $subCardPanel) {
                                $cardPanel = $cardPanels->addChild('CardPanel');
                                $cardPanel->addAttribute('cardFactoryId', $subCardPanel->id);
                                $subsetPanelForCAP = $subCardPanel->getSubsetPanel();
                                $cardPanel->addChild('designPanel', $subsetPanelForCAP->id);
                                $addCdata('frontPdf', $this->licensorUrl($subCardPanel, 'F', $subsetPanelForCAP, $subset, $subCard), $cardPanel);
                                $addCdata('backPdf', $this->licensorUrl($subCardPanel, 'B', $subsetPanelForCAP, $subset, $subCard), $cardPanel);
                                $addCdata('orientation', $subCardPanel->orientation, $cardPanel);

                                $board = null;

                                if ($subCardPanel->board) {
                                    $board = $subCardPanel->board;
                                }

                                $addCdata('board', $board, $cardPanel);

                                if ($this->exportFile->includeModule('card images')) {
                                    if (!self::$cardImagesT) {
                                        self::$cardImagesT = new CardImages();
                                    }

                                    $cardImages = $cardPanel->addChild('CardImages');

                                    foreach (self::$cardImagesT->fetchByPanelId($subCardPanel->id) as $subCardImage) {
                                        $this->addCardImage($cardImages, $subCardImage, $addCdata, $usersT);
                                    }
                                }

                                if ($this->exportFile->includeModule('card variables')) {
                                    $cardVariables = $cardPanel->addChild('CardVariables');

                                    foreach ($cardVariablesT->fetchByCardPanelId($subCardPanel->id) as $subCardVariable) {
                                        $cardVariable = $cardVariables->addChild('CardVariable');
                                        $cardVariable->addAttribute('cardFactoryId', $subCardVariable->id);
                                        $subVar = $subCardVariable->getSubsetVariable();
                                        $cardVariable->addChild('designVariable', $subVar->id);
                                        $varVal = $subCardVariable->variable_value;

                                        if ($varVal === null || $varVal === '') {
                                            if ($subVar->source_table === 'card_subjects') {
                                                foreach ($subCardPanel->getSubjects() as $caPanSubject) {
                                                    if ((int)$caPanSubject->subject_number === (int)$subVar->source_position
                                                        && isset($caPanSubject[$subVar->source_field])) {
                                                        $varVal = $caPanSubject[$subVar->source_field];
                                                        break;
                                                    }
                                                }
                                            }
                                        }

                                        $addCdata('variableValue', $varVal, $cardVariable);
                                    }
                                }

                                if ($this->exportFile->includeModule('card subjects')) {
                                    $this->addCardSubjects($cardPanel, $subCardPanel, $subset, $addCdata);
                                }
                            }
                        }
                    }
                }
            }
        }

        $this->saveFile();
    }

    private function addCardSubjects(SimpleXMLElement $element, CardPanel $subCardPanel, Subset $subset, $addCdata)
    {
        $cardSubjects = $element->addChild('CardSubjects');

        foreach ($subCardPanel->getSubjects() as $caPanSubject) {
            $cardSubject = $cardSubjects->addChild('CardSubject');
            $cardSubject->addAttribute('cardFactoryId', $caPanSubject->id);
            $cardSubject->addChild('designSubject', "{$this->project->id}_{$subset->id}_{$subCardPanel->getSubsetPanel()->panel_code}_{$caPanSubject->subject_number}");
            $this->addSubjectToCardSubject($cardSubject, $caPanSubject, $addCdata);
            $subjectInfosNode = $cardSubject->addChild('subjectInfos');
            $addCdata('cardNumber', $caPanSubject->card_number, $subjectInfosNode);
            $addCdata('position', $caPanSubject->position, $subjectInfosNode);
            $addCdata('cardTitle', $caPanSubject->card_title, $subjectInfosNode);
            $addCdata('plateNumber', $caPanSubject->plate_number, $subjectInfosNode); // todo: what about how plate number affects the design subject id? Should plate-number be a unique value?
            $addCdata('form', $caPanSubject->form, $subjectInfosNode);
            $addCdata('alternate', $caPanSubject->alternate, $subjectInfosNode);
            $addCdata('exclude_from_checklist', $caPanSubject->exclude_from_checklist, $subjectInfosNode);
            $addCdata('pickup_variable_front', $caPanSubject->pickup_variable_front, $subjectInfosNode);
            $addCdata('pickup_variable_back', $caPanSubject->pickup_variable_back, $subjectInfosNode);
            $addCdata('pickup_card_front', $caPanSubject->pickup_card_front, $subjectInfosNode);
            $addCdata('pickup_card_back', $caPanSubject->pickup_card_back, $subjectInfosNode);
            $addCdata('total_card_quantity', $caPanSubject->total_card_quantity, $subjectInfosNode);
            $addCdata('sell_sheet_image', $caPanSubject->sell_sheet_image, $subjectInfosNode);
            $addCdata('inscription', $caPanSubject->inscription, $subjectInfosNode);
            $addCdata('box_image', $caPanSubject->box_image, $subjectInfosNode);
            $addCdata('topps_subject_id', $caPanSubject->topps_subject_id, $subjectInfosNode);
            $addCdata('auto_total', $caPanSubject->auto_total, $subjectInfosNode);
            $addCdata('quantity_base', $caPanSubject->quantity_base, $subjectInfosNode);
            $addCdata('auto_type_id', $caPanSubject->auto_type_id, $subjectInfosNode);

            for ($RVi = 1; $RVi <= 25; $RVi++) {
                $RVProp = "rex_var_{$RVi}";
                $addCdata($RVProp, $caPanSubject->{$RVProp}, $subjectInfosNode);
            }

            for ($QTi = 1; $QTi <= 20; $QTi++) {
                $QTProp = "quantity_{$QTi}";
                $addCdata($QTProp, $caPanSubject->{$QTProp}, $subjectInfosNode);
            }

            for ($QTi = 1; $QTi <= 10; $QTi++) {
                $QTProp = "alternate_quantity_{$QTi}";
                $addCdata($QTProp, $caPanSubject->{$QTProp}, $subjectInfosNode);
            }

            for ($QTi = 1; $QTi <= $this->project->num_quantity_parallels; $QTi++) {
                $QTProp = "quantity_parallel_{$QTi}";
                $addCdata($QTProp, $caPanSubject->{$QTProp}, $subjectInfosNode);
            }

            if (substr($this->project->code, 2, 2) === 'SW' || $this->project->get_category_name() === 'Star Wars') {
                $this->addSubjectInfosToCardSubjectStarWars($subjectInfosNode, $caPanSubject, $addCdata);
            } else {
                $this->addSubjectInfosToCardSubjectMLB($subjectInfosNode, $caPanSubject, $addCdata);
            }
        }
    }

    private function addSubjectToCardSubject(SimpleXMLElement $node, CardSubject $cardSubject, $addCdata)
    {
        $subjectNode = $node->addChild('subject');

        if ($cardSubject->first_name !== '' || $cardSubject->last_name !== '') {
            $addCdata('subjectName', $cardSubject->first_name, $subjectNode);
            $addCdata('surname', $cardSubject->last_name, $subjectNode);
        }
    }

    private function addSubjectInfosToCardSubjectMLB(SimpleXMLElement $subjectInfosNode, CardSubject $cardSubject, $addCdata)
    {
        if (!self::$teamsT) {
            self::$teamsT = new Teams();
        }

        $subjectInfosNode->addChild('subjectGroupType', 'team');
        $addCdata('subjectGroup', $cardSubject->team, $subjectInfosNode);
        $addCdata('subjectAssignment', $cardSubject->position, $subjectInfosNode);
        $addCdata('legal', $cardSubject->legal, $subjectInfosNode);
        $addCdata('subjectNamePlaceHolder', trim($cardSubject->first_name . ' ' . $cardSubject->last_name), $subjectInfosNode);

        $team = self::$teamsT->fetchById($cardSubject->team, true);

        if ($team) {
            $teamNode = $subjectInfosNode->addChild('team');
            $addCdata('teamCity', $team->city, $teamNode);
            $addCdata('teamClub', $team->name, $teamNode);
        }
    }

    private function addSubjectInfosToCardSubjectStarWars(SimpleXMLElement $subjectInfosNode, CardSubject $cardSubject, $addCdata)
    {
        $movieName = '';
        $movieRole = '';
        $searchSubjectMovieRole = $this->movieOrRoleForStarWarsSubject($cardSubject->id);

        if ($searchSubjectMovieRole) {
            if ($searchSubjectMovieRole['movie']) {
                $movieName = $searchSubjectMovieRole['movie'];
            }

            if ($searchSubjectMovieRole['role']) {
                $movieRole = $searchSubjectMovieRole['role'];
            }
        }

        $subjectInfosNode->addChild('subjectGroupType', 'movie');
        $addCdata('subjectGroup', $movieName, $subjectInfosNode);
        $addCdata('subjectAssignment', $movieRole, $subjectInfosNode);
        $addCdata('legal', $cardSubject->legal, $subjectInfosNode);
        $addCdata('subjectNamePlaceHolder', trim($cardSubject->first_name . ' ' . $cardSubject->last_name), $subjectInfosNode);
    }

    private function movieOrRoleForStarWarsSubject($cardSubjectId)
    {
        $q = "SELECT 
                CASE
                    WHEN card_subjects.card_title IN ('Solo: A Star Wars Story', 'Han Solo: A Star Wars Story', 'Solo')
                        THEN 'Solo: A Star Wars Story'
                    WHEN card_subjects.card_title IN ('Rogue One: A Star Wars Story', 'Rogue One')
                        THEN 'Rogue One: A Star Wars Story'
                    WHEN card_subjects.card_title IN
                         ('Star Wars Battlefron II', 'Star Wars Battlefront II', 'Battlefront II', 'Star Wars: Battlefront II')
                        THEN 'Star Wars Battlefront II'
                    WHEN card_subjects.card_title IN ('Jedi Fallen Order') THEN 'Jedi Fallen Order'
                    WHEN card_subjects.card_title IN ('Star Wars Resistance', 'Resistance') THEN 'Star Wars Resistance'
                    WHEN card_subjects.card_title IN ('Star Wars: A New Hope', 'A New Hope')
                        THEN 'Star Wars: A New Hope'
                    WHEN card_subjects.card_title IN ('Star Wars: Attack of the Clones', 'Attack of the Clones')
                        THEN 'Star Wars: Attack of the Clones'
                    WHEN card_subjects.card_title IN ('Star Wars: Rebels', 'Rebels', 'Star Wars Rebels')
                        THEN 'Star Wars: Rebels'
                    WHEN card_subjects.card_title IN ('Star Wars: Return of the Jedi', 'Return of the Jedi')
                        THEN 'Star Wars: Return of the Jedi'
                    WHEN card_subjects.card_title IN ('Star Wars: Revenge of the Sith', 'Revenge of the Sith')
                        THEN 'Star Wars: Revenge of the Sith'
                    WHEN card_subjects.card_title IN ('Star Wars: The Bad Batch', 'The Bad Batch')
                        THEN 'Star Wars: The Bad Batch'
                    WHEN card_subjects.card_title IN ('Star Wars: The Clone Wars', 'The Clone Wars', 'Clone Wars')
                        THEN 'Star Wars: The Clone Wars'
                    WHEN card_subjects.card_title IN
                         ('Star Wars: The Empire Strikes Back', 'The Empire Strikes Back', 'Empire Strikes Back')
                        THEN 'Star Wars: The Empire Strikes Back'
                    WHEN card_subjects.card_title IN
                         ('Star Wars: The Force Awakens', 'The Force Awakens', 'Force Awakens')
                        THEN 'Star Wars: The Force Awakens'
                    WHEN card_subjects.card_title IN ('Star Wars: The Last Jedi', 'The Last Jedi')
                        THEN 'Star Wars: The Last Jedi'
                    WHEN card_subjects.card_title IN ('Star Wars: The Phantom Menace', 'The Phantom Menace')
                        THEN 'Star Wars: The Phantom Menace'
                    WHEN card_subjects.card_title IN
                         ('Star Wars: The Rise of Skywalker', 'The Rise of Skywalker', 'Star Wars: Rise of Skywalker')
                        THEN 'Star Wars: The Rise of Skywalker'
                    WHEN card_subjects.card_title IN
                         ('The Mandalorian', '\"The Mandalorian, Season 1\"', '\"The Mandalorian, Season 2\"',
                          'The Mandalorian Season 2', 'The Mandalorian Season 1', 'The Mandalorian, Season 1',
                          'The Mandalorian, Season 2') THEN 'The Mandalorian'
                    WHEN card_subjects.card_title IN ('Forces of Destiny') THEN 'Forces of Destiny'
                    WHEN card_subjects.card_title IN ('Star Wars: Droids', 'Driods') THEN 'Star Wars: Droids'
                    WHEN card_subjects.card_title IN ('The Book of Boba Fett', 'Star Wars: The Book of Boba Fett') THEN 'Star Wars: The Book of Boba Fett'
                    WHEN card_subjects.card_title IN ('Obi-Wan Kenobi') THEN 'Obi-Wan Kenobi'
                    WHEN card_subjects.card_title IN ('Andor', 'Star Wars: Andor') THEN 'Star Wars: Andor'
                    WHEN card_subjects.card_title IN ('Star Wars: Ewoks', 'Ewoks') THEN 'Star Wars: Ewoks'
                    WHEN card_subjects.team IN ('Solo: A Star Wars Story', 'Han Solo: A Star Wars Story', 'Solo')
                        THEN 'Solo: A Star Wars Story'
                    WHEN card_subjects.team IN ('Rogue One: A Star Wars Story', 'Rogue One')
                        THEN 'Rogue One: A Star Wars Story'
                    WHEN card_subjects.team IN
                         ('Star Wars Battlefron II', 'Star Wars Battlefront II', 'Battlefront II', 'Star Wars: Battlefront II')
                        THEN 'Star Wars Battlefront II'
                    WHEN card_subjects.team IN ('Jedi Fallen Order') THEN 'Jedi Fallen Order'
                    WHEN card_subjects.team IN ('Star Wars Resistance', 'Resistance') THEN 'Star Wars Resistance'
                    WHEN card_subjects.team IN ('Star Wars: A New Hope', 'A New Hope')
                        THEN 'Star Wars: A New Hope'
                    WHEN card_subjects.team IN ('Star Wars: Attack of the Clones', 'Attack of the Clones')
                        THEN 'Star Wars: Attack of the Clones'
                    WHEN card_subjects.team IN ('Star Wars: Rebels', 'Rebels', 'Star Wars Rebels')
                        THEN 'Star Wars: Rebels'
                    WHEN card_subjects.team IN ('Star Wars: Return of the Jedi', 'Return of the Jedi')
                        THEN 'Star Wars: Return of the Jedi'
                    WHEN card_subjects.team IN ('Star Wars: Revenge of the Sith', 'Revenge of the Sith')
                        THEN 'Star Wars: Revenge of the Sith'
                    WHEN card_subjects.team IN ('Star Wars: The Bad Batch', 'The Bad Batch')
                        THEN 'Star Wars: The Bad Batch'
                    WHEN card_subjects.team IN ('Star Wars: The Clone Wars', 'The Clone Wars', 'Clone Wars')
                        THEN 'Star Wars: The Clone Wars'
                    WHEN card_subjects.team IN
                         ('Star Wars: The Empire Strikes Back', 'The Empire Strikes Back', 'Empire Strikes Back')
                        THEN 'Star Wars: The Empire Strikes Back'
                    WHEN card_subjects.team IN
                         ('Star Wars: The Force Awakens', 'The Force Awakens', 'Force Awakens')
                        THEN 'Star Wars: The Force Awakens'
                    WHEN card_subjects.team IN ('Star Wars: The Last Jedi', 'The Last Jedi')
                        THEN 'Star Wars: The Last Jedi'
                    WHEN card_subjects.team IN ('Star Wars: The Phantom Menace', 'The Phantom Menace')
                        THEN 'Star Wars: The Phantom Menace'
                    WHEN card_subjects.team IN
                         ('Star Wars: The Rise of Skywalker', 'The Rise of Skywalker', 'Star Wars: Rise of Skywalker')
                        THEN 'Star Wars: The Rise of Skywalker'
                    WHEN card_subjects.team IN
                         ('The Mandalorian', '\"The Mandalorian, Season 1\"', '\"The Mandalorian, Season 2\"',
                          'The Mandalorian Season 2', 'The Mandalorian Season 1', 'The Mandalorian, Season 1',
                          'The Mandalorian, Season 2') THEN 'The Mandalorian'
                    WHEN card_subjects.team IN ('Forces of Destiny') THEN 'Forces of Destiny'
                    WHEN card_subjects.team IN ('Star Wars: Droids', 'Driods') THEN 'Star Wars: Droids'
                    WHEN card_subjects.team IN ('The Book of Boba Fett', 'Star Wars: The Book of Boba Fett') THEN 'Star Wars: The Book of Boba Fett'
                    WHEN card_subjects.team IN ('Obi-Wan Kenobi') THEN 'Obi-Wan Kenobi'
                    WHEN card_subjects.team IN ('Andor', 'Star Wars: Andor') THEN 'Star Wars: Andor'
                    WHEN card_subjects.team IN ('Star Wars: Ewoks', 'Ewoks') THEN 'Star Wars: Ewoks'
                    WHEN card_subjects.position IN ('Solo: A Star Wars Story', 'Han Solo: A Star Wars Story', 'Solo')
                        THEN 'Solo: A Star Wars Story'
                    WHEN card_subjects.position IN ('Rogue One: A Star Wars Story', 'Rogue One')
                        THEN 'Rogue One: A Star Wars Story'
                    WHEN card_subjects.position IN
                         ('Star Wars Battlefron II', 'Star Wars Battlefront II', 'Battlefront II', 'Star Wars: Battlefront II')
                        THEN 'Star Wars Battlefront II'
                    WHEN card_subjects.position IN ('Jedi Fallen Order') THEN 'Jedi Fallen Order'
                    WHEN card_subjects.position IN ('Star Wars Resistance', 'Resistance') THEN 'Star Wars Resistance'
                    WHEN card_subjects.position IN ('Star Wars: A New Hope', 'A New Hope')
                        THEN 'Star Wars: A New Hope'
                    WHEN card_subjects.position IN ('Star Wars: Attack of the Clones', 'Attack of the Clones')
                        THEN 'Star Wars: Attack of the Clones'
                    WHEN card_subjects.position IN ('Star Wars: Rebels', 'Rebels', 'Star Wars Rebels')
                        THEN 'Star Wars: Rebels'
                    WHEN card_subjects.position IN ('Star Wars: Return of the Jedi', 'Return of the Jedi')
                        THEN 'Star Wars: Return of the Jedi'
                    WHEN card_subjects.position IN ('Star Wars: Revenge of the Sith', 'Revenge of the Sith')
                        THEN 'Star Wars: Revenge of the Sith'
                    WHEN card_subjects.position IN ('Star Wars: The Bad Batch', 'The Bad Batch')
                        THEN 'Star Wars: The Bad Batch'
                    WHEN card_subjects.position IN ('Star Wars: The Clone Wars', 'The Clone Wars', 'Clone Wars')
                        THEN 'Star Wars: The Clone Wars'
                    WHEN card_subjects.position IN
                         ('Star Wars: The Empire Strikes Back', 'The Empire Strikes Back', 'Empire Strikes Back')
                        THEN 'Star Wars: The Empire Strikes Back'
                    WHEN card_subjects.position IN
                         ('Star Wars: The Force Awakens', 'The Force Awakens', 'Force Awakens')
                        THEN 'Star Wars: The Force Awakens'
                    WHEN card_subjects.position IN ('Star Wars: The Last Jedi', 'The Last Jedi')
                        THEN 'Star Wars: The Last Jedi'
                    WHEN card_subjects.position IN ('Star Wars: The Phantom Menace', 'The Phantom Menace')
                        THEN 'Star Wars: The Phantom Menace'
                    WHEN card_subjects.position IN
                         ('Star Wars: The Rise of Skywalker', 'The Rise of Skywalker', 'Star Wars: Rise of Skywalker')
                        THEN 'Star Wars: The Rise of Skywalker'
                    WHEN card_subjects.position IN
                         ('The Mandalorian', '\"The Mandalorian, Season 1\"', '\"The Mandalorian, Season 2\"',
                          'The Mandalorian Season 2', 'The Mandalorian Season 1', 'The Mandalorian, Season 1',
                          'The Mandalorian, Season 2') THEN 'The Mandalorian'
                    WHEN card_subjects.position IN ('Forces of Destiny') THEN 'Forces of Destiny'
                    WHEN card_subjects.position IN ('Star Wars: Droids', 'Driods') THEN 'Star Wars: Droids'
                    WHEN card_subjects.position IN ('The Book of Boba Fett', 'Star Wars: The Book of Boba Fett') THEN 'Star Wars: The Book of Boba Fett'
                    WHEN card_subjects.position IN ('Obi-Wan Kenobi') THEN 'Obi-Wan Kenobi'
                    WHEN card_subjects.position IN ('Andor', 'Star Wars: Andor') THEN 'Star Wars: Andor'
                    WHEN card_subjects.position IN ('Star Wars: Ewoks', 'Ewoks') THEN 'Star Wars: Ewoks'
                    END                                         AS movie_tv_game_name,
                CASE
                    WHEN subset_variables.source_field IS NOT NULL
                        THEN TRIM(card_subjects.card_title) END AS character_name
            FROM card_subjects
                     INNER JOIN card_panels
                                ON card_panels.id = card_subjects.card_panel_id
                     INNER JOIN cards ON cards.id = card_panels.card_id
                     INNER JOIN subsets ON subsets.id = cards.subset_id
                     INNER JOIN components ON components.id = subsets.component_id
                     INNER JOIN projects ON projects.id = components.project_id
                     INNER JOIN project_categories ON projects.project_category_id = project_categories.id
                     INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
                     LEFT JOIN subset_variables
                               ON subset_variables.subset_panel_id = subset_panels.id
                                   AND subset_variables.source_table = 'card_subjects'
                                   AND subset_variables.source_field = 'card_title'
                                   AND (subset_variables.name LIKE '%name%' OR subset_variables.name LIKE '%character%' OR
                                        subset_variables.name LIKE '%as%')
            WHERE card_subjects.id = {$cardSubjectId} AND cards.active
              AND projects.active
              AND card_subjects.alternate = ''
              AND (project_categories.name = 'Star Wars'
                OR SUBSTRING(projects.code
                       , 3
                       , 2) = 'SW')
              AND projects.is_test_project = 0
              AND (TRIM(card_subjects.first_name) <> ''
                OR TRIM(card_subjects.last_name) <> '')";

        $res = mysql_query($q);
        $row = mysql_fetch_assoc($res);

        if ($row) {
            return array('movie' => $row['movie_tv_game_name'], 'role' => $row['character_name']);
        }

        return null;
    }

    /**
     * @param CardImage $cardImage
     * @return CardImageVersion[]|null
     */
    private function getVersionsForCardImage(CardImage $cardImage)
    {
        $versions = null;
        $assetInfo = CumulusCIPFuncs::searchInfoFromName($cardImage->image_name);

        if ($assetInfo) {
            $versions = CumulusCIPFuncs::searchVersions($assetInfo);
        }

        return $versions;
    }

    /**
     * @param CardImageVersion[] $versions
     * @return string|null
     */
    private function getVersion1DownloadUrl($versions)
    {
        if (count($versions)) {
            return $versions[0]->getDownloadUrl();
        }

        return null;
    }

    /**
     * @param SimpleXMLElement $XMLNode
     * @param CardImage $cardImage
     * @param CardImagesNoZ $ciZ
     * @param CardImageVersion[] $versions
     * @return void
     */
    private function addImagePickupData(SimpleXMLElement $XMLNode,
                                        CardImage        $cardImage,
                                        CardImagesNoZ    $ciZ,
                                                         $versions,
                                                         &$addCdata)
    {
        $toppsImageNode = $XMLNode->addChild('toppsImage', $this->getVersion1DownloadUrl($versions));
        $addedPU = false;

        if ($ciZ->getIsTPIA() && $ciZ->getTPIA()->getIsPickup()) {
            $tpiaPickupName = $ciZ->getTPIA()->getSourceName();
            $puCardImage = self::$cardImagesT->fetchByImageName($tpiaPickupName);

            if ($puCardImage) {
                $this->addPickupImageSource($XMLNode, $toppsImageNode, $versions, $puCardImage, $addCdata);
                $addedPU = true;
            }
        }

        if (!$addedPU && $cardImage->pickup_image) {
            $puCardImage = self::$cardImagesT->fetchByImageName($cardImage->pickup_image);

            if ($puCardImage) {
                $this->addPickupImageSource($XMLNode, $toppsImageNode, $versions, $puCardImage, $addCdata);
                $addedPU = true;
            }
        }

        if (!$addedPU) {
            $XMLNode->addChild('pickupSource');
            $XMLNode->addChild('pickupVersion');
        }
    }

    private $checkedRootImageNames;

    private function addPickupImageSource(SimpleXMLElement $originalXMLNode,
                                          SimpleXMLElement $toppsImageNode,
                                                           $originalVersions,
                                          CardImage        $puCardImage,
                                                           &$addCdata)
    {
        $originalXMLNode->addChild('pickupSource', $puCardImage->image_name);
        $foundVersion = $this->findPickupVersionType($originalVersions);

        if ($foundVersion) {
            $originalXMLNode->addChild('pickupVersion', $foundVersion);
        } else {
            $originalXMLNode->addChild('pickupVersion');
        }

        $this->checkedRootImageNames = array();
        $rootPickup = $this->findRootPickup($puCardImage);
        $rootPUVersions = $this->getVersionsForCardImage($rootPickup);

        if ($rootPUVersions) {
            $rootPUV1DL = $this->getVersion1DownloadUrl($rootPUVersions);

            if ($rootPUV1DL) {
                $toppsImageNode[0] = $rootPUV1DL;

                if (!$originalVersions
                    || !is_array($originalVersions)
                    || !count($originalVersions)) {
                    $versionsNode = $originalXMLNode->addChild('productionImageVersions');
                    $versionNode = $addCdata('version', $rootPUV1DL, $versionsNode);
                    $versionNode->addAttribute('number', 0);
                    $versionNode->addAttribute('date', "");
                    $versionNode->addAttribute('user', "");
                    $versionNode->addAttribute('userEmail', "");
                    $versionNode->addAttribute('versionType', "");
                    $versionNode->addAttribute('comment', "");
                    $versionNode->addChild('operations');
                }
            }
        }
    }

    /**
     * @param CardImage $cardImage
     * @return CardImage
     */
    private function findRootPickup(CardImage $cardImage)
    {
        if (in_array($cardImage->image_name, $this->checkedRootImageNames, true)) {
            // this avoids any circular references that cause OOM errors
            return $cardImage;
        }

        $this->checkedRootImageNames[] = $cardImage->image_name;
        $ciZRes = CardImagesNoZ::fetchById($cardImage->id);
        $ciZ = new CardImagesNoZ(mysql_fetch_assoc($ciZRes));

        if ($ciZ->getIsTPIA() && $ciZ->getTPIA()->getIsPickup()) {
            $tpiaPickupName = $ciZ->getTPIA()->getSourceName();
            $puCardImage = self::$cardImagesT->fetchByImageName($tpiaPickupName);

            if ($puCardImage) {
                return $this->findRootPickup($puCardImage);
            }
        }

        if ($cardImage->pickup_image) {
            $puCardImage = self::$cardImagesT->fetchByImageName($cardImage->pickup_image);

            if ($puCardImage) {
                return $this->findRootPickup($puCardImage);
            }
        }

        return $cardImage;
    }

    private function addCardImage(SimpleXMLElement $cardImagesNode, CardImage $cardImage, &$addCdata, $usersT)
    {
        $XMLNode = $cardImagesNode->addChild('CardImage');
        $subsetImage = $cardImage->getSubsetImage();
        $XMLNode->addAttribute('cardFactoryId', $cardImage->image_name);
        $XMLNode->addChild('designImage', $subsetImage->id);

        $ciZRes = CardImagesNoZ::fetchById($cardImage->id);
        $ciZ = new CardImagesNoZ(mysql_fetch_assoc($ciZRes));
        //$ciZ->build_dependent($this->project->code);
        //$ciZ->get_cropster_status(false);
        //$ciZ->check_if_staged();
        //$ciZ->setupReceivedStatusAndDate();
        $versions = $this->getVersionsForCardImage($cardImage);

        /*if (count($versions)) {
            $addCdata('fileName', $versions[0]->getCumulusCIPSearchInfo()->getSearchedName(), $XMLNode);
        }*/

        $this->addImagePickupData($XMLNode, $cardImage, $ciZ, $versions, $addCdata);

        if ($versions) {
            $this->addImageVersions($XMLNode, $versions, $addCdata, $usersT);
        }

        if ($cardImage->cropster_data) {
            $addCdata('cropsterxml', $cardImage->cropster_data, $XMLNode);
        } else {
            $XMLNode->addChild('cropsterxml');
        }
    }

    /**
     * @param SimpleXMLElement $XMLNode
     * @param CardImageVersion[] $versions
     * @param $addCdata
     * @return void
     */
    private function addImageVersions(SimpleXMLElement $XMLNode, $versions, $addCdata, Users $usersT)
    {
        $versionsNode = $XMLNode->addChild('productionImageVersions');

        foreach ($versions as $version) {
            $versionNode = $addCdata('version', $version->getDownloadUrl(), $versionsNode);
            $versionNode->addAttribute('number', $version->getVersionNumber());
            $versionNode->addAttribute('date', $version->getDate());
            $versionUser = $version->getUser();
            $versionNode->addAttribute('user', $versionUser);
            $user = null;

            if ($versionUser) {
                $user = $usersT->fetchByUserName($versionUser, true);
            }

            $versionNode->addAttribute('userEmail', ($user) ? $user->email : null);
            $versionNode->addAttribute('versionType', $version->getType());
            $versionNode->addAttribute('comment', $version->getComment());
            $operationsNode = $versionNode->addChild('operations');

            foreach ($version->operations() as $operation) {
                $operationNode = $operationsNode->addChild('operation');
                $operationNode->addAttribute('name', $operation->name);
                $operationNode->addAttribute('level', $operation->level);
            }
        }
    }

    /**
     * @param CardImageVersion[] $versions
     * @return string|null
     */
    private function findPickupVersionType($versions)
    {
        $pickupVT = null;

        if ($versions) {
            foreach ($versions as $version) {
                if ($version->getIsPickupType()) {
                    $pickupVT = $version->getType();
                }
            }
        }

        return $pickupVT;
    }

    private function licensorUrl(CardPanel   $cardPanel,
                                             $side,
                                 SubsetPanel $subsetPanel,
                                 Subset      $subset,
                                 Card        $card)
    {
        if ($side !== '' && strtoupper($side[0]) === 'B') {
            $side = 'BK';
        } else {
            $side = 'FR';
        }

        $url = null;

        $checkProofedQ = "SELECT psp.id
            FROM proof_set_pages psp
            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
            WHERE 
              psp.card_panel_id = {$cardPanel->id} 
              AND psp.card_panel_side = '{$side[0]}'
              AND psp.is_blank = 0
              AND (pst.name='subset' OR pst.name='board')
              AND ps.date_published != '0000-00-00 00:00:00'
            LIMIT 1";

        $checkProofedRes = mysql_query($checkProofedQ);
        $checkProofedRow = mysql_fetch_assoc($checkProofedRes);

        if ($checkProofedRow) {
            $fileLoc = getLicensorPDFPath($subsetPanel, $subset, $card, $this->project, $side, false);

            if ($fileLoc) {
                $url = $this->urlAppBase() . "api/downloadComposedSide.php?cardPanelId={$cardPanel->id}&side={$side}";
            }
        }

        return $url;
    }

    private function frameUrl(SubsetPanel $subsetPanel, $prop, $projectCode)
    {
        $fileName = $subsetPanel[$prop];
        $url = '';

        if ($fileName) {
            $url = $this->urlAppBase() . "CropsterFrames/{$projectCode}/{$fileName}";
        }

        return $url;
    }

    /**
     * @param Cards $cardsT
     * @param Subset $subset
     * @return Card|null
     */
    private function getFirstCardInSub(Cards $cardsT, Subset $subset)
    {
        $select = $cardsT->select()
            ->where('subset_id = ?', $subset->id)
            ->order(array(
                'cards.topps_card_id ASC',
                'cards.active ASC',
                'cards.do_not_compose ASC',
            ))
            ->limit(1);

        return $cardsT->fetchRow($select);
    }
}
