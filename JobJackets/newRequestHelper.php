<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');
require_once('../includes/class.ProjectBoards.php');

if (isset($_GET['fetchProofgroups'])) {
    $projectsT = new Projects();
    $usersT = new Users();
    $departmentsT = new Departments();
    $paceJobPartsT = new PaceJobParts();
    $projectId = intval($_GET['fetchProofgroups']);
    $project = $projectsT->fetchById($projectId);

    if (!$project) {
        throw new Exception("Project not found {$projectId}.");
    }

    $defaultDepartment = $departmentsT->fetchByName('Production');

    if (!$defaultDepartment) {
        throw new Exception("Default production department not found.");
    }

    $paceJob = $project->getPaceJob();
    $jobNumber = null;
    $assignee = null;

    if ($paceJob) {
        $jobNumber = $paceJob->job_number;
    }

    if ($project->production_coordinator) {
        $assigneeUser = $usersT->fetchById($project->production_coordinator);

        if ($assigneeUser) {
            $assignee = array(
                'id' => $assigneeUser->id,
                'name' => $assigneeUser->getFirstInitialLastName(),
            );
        }
    }

    $subs = $project->getSubsets('name');
    $boardNums = $project->getBoardNumbers();
    $impos = Imposition::get_by_project($project->id);

    $impositions = array();
    foreach ($impos as $impo) {
        $jobPartInfo = null;

        if ($paceJob) {
            $paceJobPart = $paceJobPartsT->fetchByPaceJobAndImpositionId($paceJob->id, $impo->imposition_id);

            if ($paceJobPart) {
                $jobPartInfo = array(
                    'pace_job_part_id' => $paceJobPart->id,
                    'job_part' => $paceJobPart->job_part,
                );
            }
        }

        $impositions[] = array(
            'id' => $impo->imposition_id,
            'name' => $impo->name,
            'job_part_info' => $jobPartInfo,
        );
    }

    $boardNumbers = array();
    foreach ($boardNums as $boardNum) {
        $jobPartInfo = null;

        if ($paceJob) {
            $paceJobPart = $paceJobPartsT->fetchByPaceJobAndBoardNo($paceJob->id, $boardNum);

            if ($paceJobPart) {
                $jobPartInfo = array(
                    'pace_job_part_id' => $paceJobPart->id,
                    'job_part' => $paceJobPart->job_part,
                );
            }
        }

        $boardNumbers[] = array(
            'id' => $boardNum,
            'name' => "Board: {$boardNum}",
            'job_part_info' => $jobPartInfo
        );
    }

    $subsets = array();
    foreach ($subs as $sub) {
        $jobPartInfo = null;

        if ($paceJob) {
            $paceJobPart = $paceJobPartsT->fetchByPaceJobAndSubsetID($paceJob->id, $sub->id);

            if ($paceJobPart) {
                $jobPartInfo = array(
                    'pace_job_part_id' => $paceJobPart->id,
                    'job_part' => $paceJobPart->job_part,
                );
            }
        }

        $subsets[] = array(
            'id' => $sub->id,
            'name' => $sub->name,
            'job_part_info' => $jobPartInfo,
        );
    }

    header('Content-Type: application/json');

    echo json_encode(array(
        'defaultDepartment' => array('id' => $defaultDepartment->id, 'name' => $defaultDepartment->name),
        'defaultAssignee' => $assignee,
        'jobNumber' => $jobNumber,
        'proofgroups' => array(
            'subsets' => $subsets,
            'boards' => $boardNumbers,
            'impositions' => $impositions,
        )
    ));

    exit();
} else if (!empty($_POST['submit'])) {
    $usersT = new Users();
    $projectsT = new Projects();
    $jobJacketsT = new JobJackets();
    $jobJacketTypesT = new JobJacketTypes();
    $jobJacketActivitiesT = new JobJacketActivities();
    $paceJobsT = new PaceJobs();
    $subsetsT = new Subsets();
    $paceJobPartsT = new PaceJobParts();
    $departmentsT = new Departments();
    $paceJob = null;
    $paceJobPart = null;
    $newIds = array();

    $adapter = $jobJacketsT->getAdapter();
    $adapter->beginTransaction();

    try {
        $defaultDepartment = $departmentsT->fetchByName('Production');

        if (!$defaultDepartment) {
            throw new Exception("Default production department not found.");
        }

        $jobJacketType = $jobJacketTypesT->fetchById((int)$_POST['jobJacketTypeId']);

        if (!$jobJacketType) {
            throw new Exception("Job jacket type not found.");
        }

        $note = trim($_POST['note']);
        if (strlen($note) === '') {
            $note = new Zend_Db_Expr('NULL');
        }

        $noteVdsQc = trim($_POST['note_vds_qc']);
        if (strlen($noteVdsQc) === '') {
            $noteVdsQc = new Zend_Db_Expr('NULL');
        }

        $projectId = (int)$_POST['projectId'];
        $proofgroupId = (int)$_POST['proofgroup'];
        $assignedUserId = null;
        $project = null;
        $formJobNumber = trim($_POST['jobNumber']);
        $formJobPart = trim($_POST['jobPart']);
        $cardPanelSide = trim($_POST['cardPanelSide']);
        $nameDescription = '';

        if (!$proofgroupId) {
            throw new Exception("No proof group found in request.");
        }

        if ($projectId) {
            $project = $projectsT->fetchById($projectId);
        }

        if (!$project) {
            throw new Exception("No project found.");
        }

        $isSpinedBookCard = false;

        if ($jobJacketType->name === 'Subset') {
            $subset = $subsetsT->fetchById($proofgroupId);

            if ($subset) {
                $isSpinedBookCard = $subset->isCardTypeSpined();
                $nameDescription = $subset->name;
            } else {
                throw new Exception("Error loading subset.");
            }
        }

        if ($jobJacketType->name === 'Board') {
            $projectBoardsT = new ProjectBoards();
            $projectBoard = $projectBoardsT->fetchByProjectIdAndBoard($project->id, $proofgroupId, true);
            $isSpinedBookCard = $projectBoard->isCardTypeSpined();
            $nameDescription = $proofgroupId;
        }

        if ($jobJacketType->name === 'Imposition') {
            $resImpo = mysql_query("SELECT name FROM imposition WHERE id={$proofgroupId}");

            if ($rowImpo = mysql_fetch_assoc($resImpo)) {
                $nameDescription = $rowImpo['name'];
            }
        }

        if ($isSpinedBookCard) {
            if ($cardPanelSide === 'B') {
                throw new Exception("No Backs required for this card type.");
            }

            $cardPanelSide = 'F';
        }

        if ($project) {
            $assignedUserId = $project->production_coordinator;

            $paceJob = $paceJobsT->fetchByProjectId($project->id);

            if ($paceJob) {
                if ($paceJob->job_number !== $formJobNumber) {
                    throw new Exception("Pace job exists for project and does not match provided form job number.");
                }
            } else {
                if (!empty($formJobNumber)) {
                    $jobNumberInUse = $paceJobsT->fetchByJobNumber($formJobNumber);

                    if (count($jobNumberInUse)) {
                        throw new Exception("Form job number is already in use by another project.");
                    } else {
                        $newPaceJobId = $paceJobsT->insert(array(
                            'project_id' => $project->id,
                            'job_number' => $formJobNumber,
                        ));

                        $paceJob = $paceJobsT->fetchById($newPaceJobId);
                    }
                }
            }
        }

        if ($paceJob) {
            $paceJobPart = $paceJobPartsT->fetchByPaceJobAndJobPart($paceJob->id, $formJobPart);

            if ($paceJobPart) {
                if ($paceJobPart->subset_id) {
                    if ($paceJobPart->subset_id != $proofgroupId || $jobJacketType->name !== 'Subset') {
                        throw new Exception("Existing form job part does not match selected subset.");
                    }
                } else if ($paceJobPart->board_number) {
                    if ($paceJobPart->board_number != $proofgroupId || $jobJacketType->name !== 'Board') {
                        throw new Exception("Existing form job part does not match selected board.");
                    }
                } else if ($paceJobPart->imposition_id) {
                    if ($paceJobPart->imposition_id != $proofgroupId || $jobJacketType->name !== 'Imposition') {
                        throw new Exception("Existing form job part does not match selected imposition.");
                    }
                }
            } else {
                $newPaceJobPartData = array(
                    'pace_job_id' => $paceJob->id,
                    'job_part' => $formJobPart,
                );

                if ($jobJacketType->name === 'Subset') {
                    $newPaceJobPartData['subset_id'] = $proofgroupId;
                } else if ($jobJacketType->name === 'Board') {
                    $newPaceJobPartData['board_number'] = $proofgroupId;
                } else if ($jobJacketType->name === 'Imposition') {
                    $newPaceJobPartData['imposition_id'] = $proofgroupId;
                }

                $newPaceJobPartId = $paceJobPartsT->insert($newPaceJobPartData);

                $paceJobPart = $paceJobPartsT->fetchById($newPaceJobPartId);
            }
        }

        if (empty($formJobNumber)) {
            throw new Exception("Job number provided on form is empty.");
        }

        if (!$project) {
            throw new Exception("Selected project not found.");
        }

        if (!$paceJob) {
            throw new Exception("Pace job not found.");
        }

        if (!$paceJobPart) {
            throw new Exception("Pace job part not found.");
        }

        if (!$assignedUserId) {
            throw new Exception("CSR not found for project.");
        }

        $toCreate = array(
            array(
                'department_id' => $defaultDepartment->id,
                'job_jacket_type_id' => $jobJacketType->id,
                'assigned_user_id' => $assignedUserId,
                'card_panel_side' => $cardPanelSide,
                'pace_job_id' => $paceJob->id,
                'pace_job_part_id' => $paceJobPart->id,
                'note' => $note,
                'note_vds_qc' => $noteVdsQc,
                'name_description' => $nameDescription,
            )
        );

        if ($cardPanelSide === 'both') {
            $toCreate[0]['card_panel_side'] = 'F';

            $duplicate = $toCreate[0];
            $duplicate['card_panel_side'] = 'B';
            $toCreate[] = $duplicate;
        }

        foreach ($toCreate as $jjDataToCreate) {
            $checkExisting = $jobJacketsT->fetchByPaceJobIdAndCardPanelSide($jjDataToCreate['pace_job_part_id'], $jjDataToCreate['card_panel_side']);

            if ($checkExisting) {
                throw new Exception("A job jacket already exists for {$paceJob->job_number}-{$paceJobPart->job_part}-{$jjDataToCreate['card_panel_side']}.");
            }

            $newJacketId = $jobJacketsT->insert($jjDataToCreate);

            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $newJacketId,
                'department_id' => $jjDataToCreate['department_id'],
                'assigned_user_id' => $jjDataToCreate['assigned_user_id'],
                'note' => $jjDataToCreate['note'],
                'note_vds_qc' => $jjDataToCreate['note_vds_qc'],
                'operation' => 'create',
            ));

            $newIds[] = $newJacketId;

            $newJobJacket = $jobJacketsT->fetchById($newJacketId);
            $newJobJacket->createJobJacketLocTDSNote($User);
        }

        $adapter->commit();
    } catch (Exception $e) {
        $adapter->rollback();

        error_log($e);

        echo json_encode(array(
            'errors' => array($e->getMessage()),
            'project_id' => null,
        ));

        exit();
    }

    if (count($newIds)) {
        echo json_encode(array(
            'project_id' => $project->id,
            'job_part_description' => $paceJobPart->job_part,
        ));
    } else {
        echo json_encode(array(
            'errors' => array("There was a problem saving the job jacket. Please contact dev."),
            'project_id' => null,
        ));
    }

    exit();
}
