<?php

require_once(PATH_APPLICATION_BASE . 'includes/class.PaceJobs.php');

class JobJacketCreator
{
    protected $userId;
    protected $subsetIds = array();
    protected $boards = array();
    protected static $projectsT;

    public function __construct($userId)
    {
        $this->userId = $userId;

        if (!self::$projectsT) {
            self::$projectsT = new Projects();
        }
    }

    public function queueSubset($projectId, $subsetId)
    {
        $projectId = (int)$projectId;
        $subsetId = (int)$subsetId;

        if ($projectId && $subsetId) {
            $this->subsetIds[$projectId][$subsetId] = $subsetId;
        }
    }

    public function queueBoard($projectId, $boardNumber)
    {
        $projectId = (int)$projectId;
        $boardNumber = (int)$boardNumber;

        if ($projectId && $boardNumber) {
            $this->boards[$projectId][$boardNumber] = $boardNumber;
        }
    }

    public function createJackets()
    {
        foreach ($this->boards as $projectId => $boardNumbers) {
            $project = self::$projectsT->fetchById($projectId, true);

            foreach ($boardNumbers as $boardNumber) {
                self::create(
                    $project,
                    $this->userId,
                    null,
                    $boardNumber,
                    null
                );
            }
        }

        foreach ($this->subsetIds as $projectId => $subsetIds) {
            $project = self::$projectsT->fetchById($projectId, true);

            foreach ($subsetIds as $subsetId) {
                self::create(
                    $project,
                    $this->userId,
                    $subsetId,
                    null,
                    null
                );
            }
        }
    }

    public static function create(Project $project, $userId, $subsetId, $boardNumber, $impositionId)
    {
        $triggerRefresh = false;
        $paceJobsClass = new PaceJobs();
        $paceJobPartsClass = new PaceJobParts();
        $jobJacketsClass = new JobJackets();
        $jobJacketTypesClass = new JobJacketTypes();
        $departmentsClass = new Departments();
        $jobJacketActivitiesClass = new JobJacketActivities();
        $defaultDepartmentsClass = $departmentsClass->fetchByName('Production');
        $jacketAssignedUserId = new Zend_Db_Expr('NULL');
        $nameDescription = '';

        $newPaceJob = $paceJobsClass->fetchByProjectId($project->id);

        if (!$newPaceJob) {
            $newJobNumber = "xt" . rand(1, 9999);

            $newPaceJobId = $paceJobsClass->insert(array(
                'updated_by' => $userId,
                'project_id' => $project->id,
                'job_number' => $newJobNumber,
            ));

            $newPaceJob = $paceJobsClass->fetchById($newPaceJobId);
            $newPaceJob->job_number = "x{$newPaceJob->id}";
            $newPaceJob->save();
            $triggerRefresh = true;
        }

        if ($project->production_coordinator) {
            $jacketAssignedUserId = $project->production_coordinator;
        }

        $createType = 'both';

        if ($boardNumber) {
            $newPaceJobPart = $paceJobPartsClass->fetchByPaceJobAndBoardNo($newPaceJob->id, $boardNumber);

            if (!$newPaceJobPart) {
                $newPartNumber = self::getNextUpPartNumberSystem($newPaceJob);

                $newPaceJobPartId = $paceJobPartsClass->insert(array(
                    'updated_by' => $userId,
                    'pace_job_id' => $newPaceJob->id,
                    'board_number' => $boardNumber,
                    'job_part' => $newPartNumber,
                ));

                $newPaceJobPart = $paceJobPartsClass->fetchById($newPaceJobPartId);
                $triggerRefresh = true;
            }

            $boardJobJacketType = $jobJacketTypesClass->fetchByName('Board');
            $jacketTypeId = $boardJobJacketType->id;
            $projectBoardsT = new ProjectBoards();

            $projectBoard = $projectBoardsT->fetchByProjectIdAndBoard(
                $project->id,
                $boardNumber,
                true
            );

            if ($projectBoard->isCardTypeSpined()) {
                $createType = 'F';
            }

            $nameDescription = "{$boardNumber}";
        } else if ($subsetId) {
            $newPaceJobPart = $paceJobPartsClass->fetchByPaceJobAndSubsetID($newPaceJob->id, $subsetId);

            if (!$newPaceJobPart) {
                $newPartNumber = self::getNextUpPartNumberSystem($newPaceJob);

                $newPaceJobPartId = $paceJobPartsClass->insert(array(
                    'updated_by' => $userId,
                    'pace_job_id' => $newPaceJob->id,
                    'subset_id' => $subsetId,
                    'job_part' => $newPartNumber,
                ));

                $newPaceJobPart = $paceJobPartsClass->fetchById($newPaceJobPartId);
                $triggerRefresh = true;
            }

            $subsetsClass = new Subsets();
            $subsetJobJacketType = $jobJacketTypesClass->fetchByName('Subset');
            $jacketTypeId = $subsetJobJacketType->id;
            $jjSubset = $subsetsClass->fetchById($subsetId);

            if (in_array($jjSubset->name, array('SELL SHEET', 'PACKAGING'), true)) {
                return;
            }

            if ($jjSubset->proof_by_board) {
                return;
            }

            if ($jjSubset->isCardTypeSpined()) {
                $createType = 'F';
            }

            $nameDescription = $jjSubset->name;
        } else if ($impositionId) {
            $newPaceJobPart = $paceJobPartsClass->fetchByPaceJobAndImpositionId($newPaceJob->id, $impositionId);

            if (!$newPaceJobPart) {
                $newPartNumber = self::getNextUpPartNumberSystem($newPaceJob);

                $newPaceJobPartId = $paceJobPartsClass->insert(array(
                    'updated_by' => $userId,
                    'pace_job_id' => $newPaceJob->id,
                    'imposition_id' => $impositionId,
                    'job_part' => $newPartNumber,
                ));

                $newPaceJobPart = $paceJobPartsClass->fetchById($newPaceJobPartId);
                $triggerRefresh = true;
            }

            $impositionJobJacketType = $jobJacketTypesClass->fetchByName('Imposition');
            $jacketTypeId = $impositionJobJacketType->id;
            $resImpoName = mysql_query("select name from imposition where id = {$impositionId}");
            $rowImpoName = mysql_fetch_assoc($resImpoName);

            if ($rowImpoName) {
                $nameDescription = $rowImpoName['name'];
            }
        } else {
            return;
        }

        $jjFExists = $jobJacketsClass->fetchByPaceJobIdAndCardPanelSide($newPaceJobPart->id, 'F');

        if (!$jjFExists) {
            $newJobJacketInfo = array(
                'department_id' => $defaultDepartmentsClass->id,
                'assigned_user_id' => $jacketAssignedUserId,
                'pace_job_id' => $newPaceJob->id,
                'pace_job_part_id' => $newPaceJobPart->id,
                'job_jacket_type_id' => $jacketTypeId,
                'card_panel_side' => 'F',
                'name_description' => $nameDescription,
            );

            $newJJFrontId = $jobJacketsClass->insert($newJobJacketInfo);

            $jacketActivityInfo = array(
                'job_jacket_id' => $newJJFrontId,
                'department_id' => $defaultDepartmentsClass->id,
                'assigned_user_id' => $jacketAssignedUserId,
                'operation' => 'create',
            );

            $jobJacketActivitiesClass->insert($jacketActivityInfo);
            $triggerRefresh = true;
        }

        if ($createType === 'both') {
            $jjBExists = $jobJacketsClass->fetchByPaceJobIdAndCardPanelSide($newPaceJobPart->id, 'B');

            if (!$jjBExists) {
                $newJobJacketInfo = array(
                    'department_id' => $defaultDepartmentsClass->id,
                    'assigned_user_id' => $jacketAssignedUserId,
                    'pace_job_id' => $newPaceJob->id,
                    'pace_job_part_id' => $newPaceJobPart->id,
                    'job_jacket_type_id' => $jacketTypeId,
                    'card_panel_side' => 'B',
                    'name_description' => $nameDescription,
                );

                $newJJBackId = $jobJacketsClass->insert($newJobJacketInfo);

                $jacketActivityInfo = array(
                    'job_jacket_id' => $newJJBackId,
                    'department_id' => $defaultDepartmentsClass->id,
                    'assigned_user_id' => $jacketAssignedUserId,
                    'operation' => 'create',
                );

                $jobJacketActivitiesClass->insert($jacketActivityInfo);
                $triggerRefresh = true;
            }
        }

        if ($triggerRefresh) {
            if ($newPaceJobPart->board_number) {
                DashCronAPI::create_refresh_queue_entry_by_board($project->id, $newPaceJobPart->board_number, 191, false);
            } else if ($newPaceJobPart->subset_id) {
                DashCronAPI::create_refresh_queue_entry_by_subset($newPaceJobPart->subset_id, false, 190, false, false);
            } else if ($newPaceJobPart->imposition_id) {
                DashCronAPI::create_refresh_queue_entry_by_project($project->id, 192, false);
            }
        }
    }

    public static function getNextUpPartNumberSystem(PaceJob $paceJob)
    {
        $res = mysql_query("select job_part from pace_job_parts where pace_job_id = {$paceJob->id} and job_part like 'x%' order by job_part desc");
        $usedNumbers = array();
        $next = 1;
        
        while ($row = mysql_fetch_assoc($res)) {
            if (preg_match('/^x\d+$/', $row['job_part'])) {
                $usedNumbers[] = (int)str_replace('x', '', $row['job_part']);
            }
        }

        if (count($usedNumbers)) {
            sort($usedNumbers);
            $usedNumbers = array_reverse($usedNumbers);
            $next = $usedNumbers[0] + 1;
        }
        
        return "x{$next}";
    }
}
