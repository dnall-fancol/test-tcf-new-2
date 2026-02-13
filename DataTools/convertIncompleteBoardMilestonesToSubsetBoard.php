<?php
exit();
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ProjectBoards.php');
require_once('../includes/class.DashCronAPI.php');
require_once('../includes/class.Milestones.php');
require_once('../includes/class.ProjectMilestones.php');
require_once('../includes/class.ProofgroupMilestones.php');
require_once('../includes/class.DashCronAPI.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$projectsT = new Projects();

$projectsRes = $projectsT->fetchActiveWithSchedule();
/*$projectsRes = mysql_query("SELECT pr.*
                            FROM projects pr
                            WHERE
                                pr.code = '23BUBB'");*/

$pbT = new ProjectBoards();
$projMT = new ProjectMilestones();
$proofGMT = new Proofgroupmilestones();
$subsetsT = new Subsets();
$proofGMT->getAdapter()->beginTransaction();

$doUpdate = true;

try {
    $deletedFile = fopen("../RequestReports/misc-files/convert-board-milestones-" . date('Y-m-d_H-i-s') . ".csv", "w");

    while ($projectRow = mysql_fetch_assoc($projectsRes)) {
        $projectMilestones = $projMT->fetchByProjectId($projectRow['id']);

        if (!count($projectMilestones)) {
            continue;
        }

        $scheduledBoardNumbers = array();

        foreach ($projectMilestones as $projectMilestone) {
            $boardProofgroupMilestones = $proofGMT->fetchAll(
                $proofGMT->select()
                    ->where('project_milestone_id = ?', $projectMilestone->id)
                    ->where("board_number IS NOT NULL")
                    ->where("subset_id IS NULL")
            );

            foreach ($boardProofgroupMilestones as $boardProofgroupMilestone) {
                if (!in_array($boardProofgroupMilestone->board_number, $scheduledBoardNumbers, true)) {
                    $scheduledBoardNumbers[] = $boardProofgroupMilestone->board_number;
                }
            }
        }

        /**
         * @var Subset[] $subsetsThatRequireUpdates
         */
        $subsetsThatRequireUpdates = array();

        foreach ($scheduledBoardNumbers as $scheduledBoardNumber) {
            $subsetsInBoard = $subsetsT->fetchAll($subsetsT->select()
                ->setIntegrityCheck(false)
                ->from(array('pr' => 'projects'), array())
                ->join(array('co' => 'components'), 'pr.id = co.project_id', array())
                ->join(array('su' => 'subsets'), 'co.id = su.component_id')
                ->join(array('ca' => 'cards'), 'su.id = ca.subset_id', array())
                ->join(array('cp' => 'card_panels'), 'ca.id = cp.card_id', array())
                ->where('pr.id = ?', $projectRow['id'])
                ->where('cp.board = ?', $scheduledBoardNumber)
                ->where('ca.active = 1')
                ->group('su.id'));

            foreach ($subsetsInBoard as $subset) {
                $subsetsThatRequireUpdates[$subset->id] = $subset;
            }
        }

        foreach ($subsetsThatRequireUpdates as $subsetToUpdate) {
            $boardNumbersInSubset = $subsetToUpdate->getBoardNumbers();

            foreach ($projectMilestones as $projectMilestone) {
                $subsetPgm = $proofGMT->fetchRow(
                    $proofGMT->select()
                        ->where('project_milestone_id = ?', $projectMilestone->id)
                        ->where("subset_id = ?", $subsetToUpdate->id)
                        ->where("board_number IS NULL")
                );

                $earliestBoardPGM = null;

                if (count($boardNumbersInSubset)) {
                    $earliestBoardPGM = $proofGMT->fetchRow(
                        $proofGMT->select()
                            ->where('project_milestone_id = ?', $projectMilestone->id)
                            ->where("board_number IN (?)", $boardNumbersInSubset)
                            ->where("subset_id IS NULL")
                            ->where('estimated_date IS NOT NULL')
                            ->order('estimated_date')
                    );
                }

                if ($subsetPgm) {
                    if ($earliestBoardPGM) {
                        $subsetPgm->estimated_date = $earliestBoardPGM->estimated_date;

                        if ($doUpdate) {
                            DashCronAPI::create_refresh_queue_entry_by_subset($subsetToUpdate->id, false, 1, false, false);
                            $subsetPgm->save();
                        } else {
                            $milestone = $projectMilestone->getMilestone();
                            echo "Updating PGM {$milestone->name} {$projectRow['code']} {$subsetToUpdate->name} {$subsetPgm->estimated_date} <br/>";
                        }
                    }
                } else {
                    $insertData = array(
                        'project_milestone_id' => $projectMilestone->id,
                        'subset_id' => $subsetToUpdate->id,
                        'estimated_date' => ($earliestBoardPGM) ? $earliestBoardPGM->estimated_date : new Zend_Db_Expr('NULL'),
                    );

                    if ($doUpdate) {
                        DashCronAPI::create_refresh_queue_entry_by_subset($subsetToUpdate->id, false, 1, false, false);
                        $proofGMT->insert($insertData);
                    } else {
                        $milestone = $projectMilestone->getMilestone();
                        echo "Creating PGM {$milestone->name} {$projectRow['code']} {$subsetToUpdate->name} <br/>";
                    }
                }
            }
        }

        foreach ($projectMilestones as $projectMilestone) {
            $boardProofgroupMilestones = $proofGMT->fetchAll(
                $proofGMT->select()
                    ->where('project_milestone_id = ?', $projectMilestone->id)
                    ->where("board_number IS NOT NULL")
                    ->where("subset_id IS NULL")
            );

            foreach ($boardProofgroupMilestones as $boardProofgroupMilestone) {
                fputcsv($deletedFile, $boardProofgroupMilestone->toArray());

                if ($doUpdate) {
                    DashCronAPI::create_refresh_queue_entry_by_board($projectRow['id'], $boardProofgroupMilestone->board_number, 1, false);
                    $boardProofgroupMilestone->delete();
                } else {
                    $milestone = $projectMilestone->getMilestone();
                    echo "Deleting PGM {$milestone->name} {$projectRow['code']} Board {$boardProofgroupMilestone->board_number} <br/>";
                }
            }
        }
    }

    fclose($deletedFile);
    $proofGMT->getAdapter()->commit();
} catch (Exception $e) {
    $proofGMT->getAdapter()->rollback();
    echo $e->getMessage();
    echo $e->getTraceAsString();
}
