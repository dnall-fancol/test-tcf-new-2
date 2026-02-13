<?php

require_once('class.JobJackets.php');

class EventProofPublishedAfterJJMove extends EventProofPublished
{
    /**
     * @return JobJacket|null
     */
    protected function getJobJacket()
    {
        $jobJacket = null;
        $this->proofReviewProof->get_proofed_by();

        if ($this->proofReviewProof->proof_by_ident) {
            $jobJacketsT = new JobJackets();
            $paceJobT = new PaceJobs();
            $paceJobPartT = new PaceJobParts();
            $paceJob = $paceJobT->fetchByProjectId($this->proofReviewProof->project_id);
            $paceJobPart = null;

            if ($this->proofReviewProof->proof_set_type_name === 'subset') {
                $paceJobPart = $paceJobPartT->fetchByPaceJobAndSubsetID($paceJob->id, $this->proofReviewProof->proof_by_ident);
            } else if ($this->proofReviewProof->proof_set_type_name === 'board') {
                $paceJobPart = $paceJobPartT->fetchByPaceJobAndBoardNo($paceJob->id, $this->proofReviewProof->proof_by_ident);
            } else if ($this->proofReviewProof->proof_set_type_name === 'imposed' && $this->proofReviewProof->imposition_id) {
                $paceJobPart = $paceJobPartT->fetchByPaceJobAndImpositionId($paceJob->id, $this->proofReviewProof->imposition_id);
            }

            if ($paceJobPart) {
                $jobJacket = $jobJacketsT->fetchByPaceJobIdAndCardPanelSide($paceJobPart->id, $this->proofReviewProof->card_panel_side);
            }
        }

        return $jobJacket;
    }

    /**
     * @return JobJacketActivity[]
     */
    protected function getActivities(JobJacket $jobJacket)
    {
        $activitiesT = new JobJacketActivities();
        $proofPublishedDt = date('Y-m-d H:i:s', strtotime($this->proofReviewProof->date_published));

        return $activitiesT->fetchAll(
            $activitiesT->select()
                ->where('job_jacket_id = ?', $jobJacket->id)
                ->where("operation = 'move'")
                ->where("created_at between DATE_SUB('{$proofPublishedDt}', INTERVAL 15 MINUTE) and '{$proofPublishedDt}'")
                ->where("highest_proof_set_page_version < ?", $this->proofReviewProof->version)
        );
    }

    protected function start()
    {
        $jobJacket = $this->getJobJacket();

        if (!$jobJacket) {
            self::log("Job jacket not found");
            return;
        }

        self::log("Job jacket found {$jobJacket->id} {$jobJacket->name_description}");

        $highestVersion = $jobJacket->getHighestVersionProofPage();

        self::log("highestVersion: {$highestVersion}");
        self::log("proofReviewProof->version: {$this->proofReviewProof->version}");

        if ((int)$highestVersion === (int)$this->proofReviewProof->version) {
            $activities = $this->getActivities($jobJacket);
            self::log("Num activities found: " . count($activities));

            foreach ($activities as $activity) {
                $activity->highest_proof_set_page_version = $highestVersion;
                $activity->save();
                self::log("Activity updated: {$activity->id} - {$highestVersion}");
            }
        }
    }

    protected static function log($msg)
    {
        if (TCF_APP_ENV === 'DEV') {
            echo $msg . "\n <br/>";
        }
    }
}