<?php

require_once('../includes/class.ProjectMilestones.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.DesignTask.php');

require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class WeeklyTDSReport
{
    protected $startDate;
    protected $endDate;
    protected $startDisplay;
    protected $endDisplay;
    protected $generatedDisplay;
    protected $subjectListEditUserName;
    protected $subjectListEditor;
    protected $messageDescriptionBuilder = '';
    protected $recipients;

    public function __construct($startDate, $endDate, $startDisplay, $endDisplay,
                                $generatedDisplay, $recipients,
                                $subjectListEditUserName = null)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->startDisplay = $startDisplay;
        $this->endDisplay = $endDisplay;
        $this->generatedDisplay = $generatedDisplay;
        $this->subjectListEditUserName = $subjectListEditUserName;
        $this->recipients = $recipients;

        if ($this->subjectListEditUserName) {
            $usersT = new Users();
            $this->subjectListEditor = $usersT->fetchByUserName($this->subjectListEditUserName);

            if (!$this->subjectListEditor) {
                throw new Exception('Unable to find user: ' . $this->subjectListEditUserName);
            }
        }
    }

    /**
     * @param Milestone[] $includeMilestones
     * @param Milestone[] $excludeMilestones
     * @return array
     */
    protected function getDataForMilestones($includeMilestones, $excludeMilestones)
    {
        $pgmT = new ProofGroupMilestones();
        $includeIds = array_map(function ($inc) {
            return $inc->id;
        }, $includeMilestones);

        $excludeIds = array_map(function ($inc) {
            return $inc->id;
        }, $excludeMilestones);

        $overallEstimatedDates = $pgmT->fetchColDateBetween('estimated_date', $this->startDate, $this->endDate, $includeIds, $excludeIds, $this->subjectListEditor);
        $overallActualDates = $pgmT->fetchColDateBetween('actual_date', $this->startDate, $this->endDate, $includeIds, $excludeIds, $this->subjectListEditor);
        $overallAllPastDue = $pgmT->fetchPastDue($includeIds, $excludeIds, $this->subjectListEditor);

        $overallEstimatedLastWeek = array();
        $overallnumOnTimeForWeek = 0;

        foreach ($overallEstimatedDates as $overallEstimatedDate) {
            $overallEstimatedLastWeek[] = $overallEstimatedDate->id;

            if ($overallEstimatedDate->actual_date && $overallEstimatedDate->getVariance() <= 0) {
                $overallnumOnTimeForWeek++;
            }
        }

        $overallEstimatedForWeek = count($overallEstimatedDates);

        $overallCompletedLastWeekNotIncluded = 0;

        foreach ($overallActualDates as $overallActualDate) {
            if ((!in_array($overallActualDate->id, $overallEstimatedLastWeek)) || ($overallActualDate->getVariance() > 0)) {
                $overallCompletedLastWeekNotIncluded++;
            }
        }

        $overallPercentCompletedFromEstimated = ($overallEstimatedForWeek) ? ($overallnumOnTimeForWeek / $overallEstimatedForWeek) * 100 : 100;
        $overallPercentCompletedFromEstimated = round($overallPercentCompletedFromEstimated);

        return array(
            'overallEstimatedForWeek' => $overallEstimatedForWeek,
            'overallnumOnTimeForWeek' => $overallnumOnTimeForWeek,
            'overallPercentCompletedFromEstimated' => $overallPercentCompletedFromEstimated,
            'overallCompletedLastWeekNotIncluded' => $overallCompletedLastWeekNotIncluded,
            'overallAllPastDue' => $overallAllPastDue
        );
    }

    protected function getSingleMilestoneDescription($milestoneSystemName)
    {
        $milestonesT = new Milestones();

        $exclude = array();
        $include = array(
            $milestonesT->fetchBySystemName($milestoneSystemName)
        );

        $data = $this->getDataForMilestones($include, $exclude);

        $milestoneNames = array();
        foreach ($include as $milestoneO) {
            $milestoneNames[] = $milestoneO->name;
        }

        $desc = $this->milestoneResultsToText($milestoneNames, $data);

        return "<br/><br/><b>{$include[0]->name}</b><br/>" . $desc;
    }

    protected function getCombinedMilestonesDescription($includeMilestones, $excludeMilestones)
    {
        $milestoneNames = array();

        if (count($includeMilestones)) {
            foreach ($includeMilestones as $milestoneO) {
                $milestoneNames[] = $milestoneO->name;
            }
        } else if (count($excludeMilestones)) {
            $milestonesT = new Milestones();
            $allMilestones = $milestonesT->fetchAllMilestones();
            $excludeMilestoneIds = array();

            foreach ($excludeMilestones as $excludeMilestone) {
                $excludeMilestoneIds[] = $excludeMilestone->id;
            }

            foreach ($allMilestones as $allMilestone) {
                if (!in_array($allMilestone->id, $excludeMilestoneIds)) {
                    $milestoneNames[] = $allMilestone->name;
                }
            }
        }

        $data = $this->getDataForMilestones($includeMilestones, $excludeMilestones);
        $desc = $this->milestoneResultsToText($milestoneNames, $data);

        $scheduleLabel = 'Overall Schedule';

        if ($this->subjectListEditor) {
            $includedMilestoneNames = array_map(function ($milestone) {
                return $milestone->name;
            }, $includeMilestones);

            $scheduleLabel = implode(" / ", $includedMilestoneNames);
        }

        return "<br/><br/><b>{$scheduleLabel}</b><br/>" . $desc;
    }

    /**
     * @param array $milestoneNames
     * @param array $data
     * @param boolean $includePastDueLink
     * @return string
     */
    protected function milestoneResultsToText($milestoneNames, $data, $includePastDueLink = true)
    {
        $milestoneNames = array_unique($milestoneNames);
        $milestoneNamesStr = implode(", ", $milestoneNames);

        $desc = "There were {$data['overallEstimatedForWeek']} {$milestoneNamesStr} milestones estimated to complete last week.";
        $desc .= "<br/>{$data['overallnumOnTimeForWeek']} were completed on time ({$data['overallPercentCompletedFromEstimated']}%).";
        $desc .= "<br/>An additional {$data['overallCompletedLastWeekNotIncluded']} past-due {$milestoneNamesStr} milestones were satisfied.";

        if ($includePastDueLink) {
            $link = URL_APPLICATION_BASE . 'Scheduling/listAllPastDueMilestones.php';
            $desc .= "<br/><a href='{$link}' target='_blank'>" . count($data['overallAllPastDue']) . '</a> milestones remain past due.';
        } else {
            $desc .= "<br/>" . count($data['overallAllPastDue']) . ' milestones remain past due.';
        }

        return $desc;
    }

    protected function getCPSDescription($side = null, $projectAssignments = null)
    {
        $psT = new ProofSets();
        $projectsT = new Projects();
        $overallCPSProofed = 0;
        $overallCPSRejected = 0;

        foreach ($psT->fetchReturnDateBetween($this->startDate, $this->endDate) as $proofSetReturned) {
            if ($this->subjectListEditor) {
                $psProjectCode = substr($proofSetReturned->file_name, 0, 6);
                $psProject = $projectsT->fetchByCode($psProjectCode);

                if (!$psProject) {
                    continue;
                }

                if ($projectAssignments && is_array($projectAssignments) && count($projectAssignments)) {
                    $userMatches = false;

                    foreach ($projectAssignments as $projectAssignmentName) {
                        if (intval($psProject[$projectAssignmentName]) === intval($this->subjectListEditor->id)) {
                            $userMatches = true;
                            break;
                        }
                    }

                    if (!$userMatches) {
                        continue;
                    }
                }
            }

            if (!in_array($proofSetReturned->getProofSetType(false)->name, array('subset', 'board', 'imposed'))) {
                continue;
            }

            foreach ($proofSetReturned->getPages(false) as $psPage) {
                if (!$psPage->is_blank && ($side === null || $psPage->card_panel_side === $side)) {
                    if ($cardPanel = $psPage->getCardPanel()) {
                        $card = $cardPanel->getCard();
                        if ($card && $card->active) {
                            $overallCPSProofed++;

                            if ($psPage->status === 'R') {
                                $overallCPSRejected++;
                            }
                        }
                    } else if (!$psPage->card_panel_id && $psPage->common) {
                        $overallCPSProofed++;

                        if ($psPage->status === 'R') {
                            $overallCPSRejected++;
                        }
                    }
                }
            }
        }

        $overallCPSCorrectionRate = ($overallCPSProofed) ? ($overallCPSRejected / $overallCPSProofed) * 100 : 100;
        $overallCPSCorrectionRate = round($overallCPSCorrectionRate);

        $cpsDescription = "There were {$overallCPSProofed} CPS returned last week.";
        $cpsDescription .= "<br/>Of those returned, {$overallCPSRejected} were rejected with a correction rate of {$overallCPSCorrectionRate}%.";

        $title = 'CPS Proofs';

        if ($side) {
            $title .= " - Side {$side}";
        }

        return "<br/><br/><b>{$title}</b><br/>" . $cpsDescription;
    }

    protected function getDataForDesignMilestone($includeMilestone)
    {
        if (!isset(DesignTask::$design_milestones[$includeMilestone])) {
            throw new Exception($includeMilestone . ' not found in task list.');
        }

        $designTaskInfo = DesignTask::$design_milestones[$includeMilestone];

        $overallEstimatedDates = DesignTask::fetchColDateBetween($designTaskInfo, 'estimated_date', $this->startDate, $this->endDate, $this->subjectListEditor);
        $overallActualDates = DesignTask::fetchColDateBetween($designTaskInfo, 'actual_date', $this->startDate, $this->endDate, $this->subjectListEditor);
        $overallAllPastDue = DesignTask::fetchPastDue($designTaskInfo, $this->subjectListEditor);

        $overallEstimatedLastWeek = array();
        $overallnumOnTimeForWeek = 0;

        foreach ($overallEstimatedDates as $overallEstimatedDate) {
            $overallEstimatedLastWeek[] = $overallEstimatedDate->id;

            if ($overallEstimatedDate->is_satisfied() && $overallEstimatedDate->getVariance() <= 0) {
                $overallnumOnTimeForWeek++;
            }
        }

        $overallEstimatedForWeek = count($overallEstimatedDates);

        $overallCompletedLastWeekNotIncluded = 0;

        foreach ($overallActualDates as $overallActualDate) {
            if ((!in_array($overallActualDate->id, $overallEstimatedLastWeek)) || ($overallActualDate->getVariance() > 0)) {
                $overallCompletedLastWeekNotIncluded++;
            }
        }

        $overallPercentCompletedFromEstimated = ($overallEstimatedForWeek) ? ($overallnumOnTimeForWeek / $overallEstimatedForWeek) * 100 : 100;
        $overallPercentCompletedFromEstimated = round($overallPercentCompletedFromEstimated);

        return array(
            'overallEstimatedForWeek' => $overallEstimatedForWeek,
            'overallnumOnTimeForWeek' => $overallnumOnTimeForWeek,
            'overallPercentCompletedFromEstimated' => $overallPercentCompletedFromEstimated,
            'overallCompletedLastWeekNotIncluded' => $overallCompletedLastWeekNotIncluded,
            'overallAllPastDue' => $overallAllPastDue
        );
    }

    protected function getSingleDesignMilestoneDescription($milestoneSystemName)
    {
        $milestoneName = DesignTask::$design_milestones[$milestoneSystemName]['name'];

        $include = array(
            $milestoneName
        );

        $data = $this->getDataForDesignMilestone($milestoneSystemName);
        $desc = $this->milestoneResultsToText($include, $data, false);

        return "<br/><br/><b>{$milestoneName}</b><br/>" . $desc;
    }

    public function addSingleDesignMilestoneEntry($milestoneSystemName)
    {
        $this->messageDescriptionBuilder .= $this->getSingleDesignMilestoneDescription($milestoneSystemName);
    }

    public function addSingleMilestoneEntry($milestoneSystemName)
    {
        $this->messageDescriptionBuilder .= $this->getSingleMilestoneDescription($milestoneSystemName);
    }

    public function addMultipleMilestoneEntry($includeSystemNames, $excludeSystemNames)
    {
        $milestonesT = new Milestones();
        $excludeMilestones = array();
        $includeMilestones = array();

        foreach ($includeSystemNames as $includeSystemName) {
            $includeMilestones[] = $milestonesT->fetchBySystemName($includeSystemName);
        }

        foreach ($excludeSystemNames as $excludeSystemName) {
            $excludeMilestones[] = $milestonesT->fetchBySystemName($excludeSystemName);
        }

        $this->messageDescriptionBuilder .= $this->getCombinedMilestonesDescription($includeMilestones, $excludeMilestones);
    }

    public function addCPSStatusEntry($side = null, $projectAssignments = null)
    {
        $this->messageDescriptionBuilder .= $this->getCPSDescription($side, $projectAssignments);
    }

    public function handle($emailSubjectPrefix)
    {
        $subjectTitle = "{$emailSubjectPrefix} Schedule Weekly Report {$this->startDisplay} to {$this->endDisplay}.";

        if ($this->subjectListEditor) {
            $subjectTitle .= ' (' . $this->subjectListEditor->getFullName() . ')';
        }

        $completedDescription = "<b>{$subjectTitle}</b>";
        $completedDescription .= "<br/><i>Generated at {$this->generatedDisplay}</i>";
        $completedDescription .= $this->messageDescriptionBuilder;

        if ($this->subjectListEditor) {
            $completedDescription .= "<br/></br><br/></br><b>This email was generated for</b> " . $this->subjectListEditor->getFullName();
        }

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();

        $message = "<html><head></head><body>{$completedDescription}</body></html>";

        if (TCF_APP_ENV === 'PROD') {
            foreach ($this->recipients as $recipient) {
                $mail->addTo($recipient['email'], $recipient['name']);
            }
        } else {
            $mail->addTo('krio@collectfanatics.com', 'Kevin Rio');
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject($subjectTitle);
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
