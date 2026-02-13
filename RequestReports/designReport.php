<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ProjectMilestones.php');
require_once('../dashboard/class.IndividualSubset.php');
require_once('../dashboard/class.DashboardMain.php');

$projectsT = new Projects();
$projectsFromList = $projectsT->fetchActiveAndNotShipped('code');

if(!empty($_GET['projectCode'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=designReport.csv');
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");

    $output = fopen('php://output', 'w');

    fputcsv($output, array(
        'project',
        'subsets',
        'card fronts',
        'master uploads',
        'dnc subsets',
        'dnc card fronts',
        'earliest master due date',
        'latest master due date',
        'card front proofsets posted',
        'pickup images fr',
        'pickup images bk',
        'pickup cards fr',
        'pickup cards bk',
        'frames fr',
        'frames bk'
    ));

    $projectsToInclude = array();
    $milestonesT = new Milestones();
    $proofGroupMilestonesT = new Proofgroupmilestones();

    if($_GET['projectCode'] != 'All') {
        $projectsToInclude[] = $projectsT->fetchByCode($_GET['projectCode']);
    } else {
        $projectsToInclude = $projectsFromList;
    }

    foreach($projectsToInclude as $project) {
        $numSubsets = $project->getNumSubsets();
        $numCardFronts = $project->getNumCardPanelSidesFront();
        $numMasterUploads = $project->getNumDesignMasterUploads();
        $numDNCSubsets = $project->getNumDNCSubsets();
        $numDNCCardFronts = $project->getNumDNCCardFronts();
        $earliestMasterDueDate = '';
        $latestMasterDueDate = '';
        $numCardFrontProofsetsPosted = 0;
        $numPickupImagesFR = 0;
        $numPickupImagesBK = 0;
        $numPickupCardsFR = 0;
        $numPickupCardsBK = 0;
        $framesFront = 0;
        $framesBack = 0;

        $masterDueMilestone = $milestonesT->fetchBySystemName('dm_up');

        $mastersDueSel = $proofGroupMilestonesT->select()->setIntegrityCheck(false)
            ->from(array('pm' => 'project_milestones'), array())
            ->join(array('pgm' => 'proofgroup_milestones'), 'pm.id = pgm.project_milestone_id')
            ->where("pm.project_id = ?", $project->id)
            ->where('pm.milestone_id = ?', $masterDueMilestone->id);

        $mastersDue = $proofGroupMilestonesT->fetchAll($mastersDueSel);

        foreach($mastersDue as $masterDue) {
            if($masterDue->estimated_date) {
                $est = strtotime($masterDue->estimated_date);

                if($earliestMasterDueDate == '' || $earliestMasterDueDate > $est) {
                    $earliestMasterDueDate = $est;
                }

                if($latestMasterDueDate == '' || $latestMasterDueDate < $est) {
                    $latestMasterDueDate = $est;
                }
            }
        }

        if(!empty($earliestMasterDueDate)) {
            $earliestMasterDueDate = date('m/d/Y', $earliestMasterDueDate);
        }

        if(!empty($latestMasterDueDate)) {
            $latestMasterDueDate = date('m/d/Y', $latestMasterDueDate);
        }

        $resProofs = mysql_query("SELECT COUNT(*) num
                        FROM proof_sets ps
                        INNER JOIN proof_set_pages psp ON psp.proof_set_id = ps.id
                        WHERE
                            psp.project_code='{$project->code}'
                            AND ps.date_published!='0000-00-00 00:00:00'
                            AND ps.licensor_num=0
                            AND psp.card_panel_side='F'
                            AND psp.is_blank=0
                        GROUP BY ps.id");

        while($row = mysql_fetch_assoc($resProofs)) {
            $numCardFrontProofsetsPosted = $row['num'];
            break;
        }

        $subsetsRes = DashboardMain::getSubsetsData($project->id);

        while($subsetRow = mysql_fetch_assoc($subsetsRes))
        {
            $subset_cache = new IndividualSubset($subsetRow['id']);
            $frameInfo = $subset_cache->get_frame_details();

            $numPickupCardsFR += $subset_cache->subsetInfoArr['pickupCardsF'];
            $numPickupCardsBK += $subset_cache->subsetInfoArr['pickupCardsB'];
            $numPickupImagesFR += $subset_cache->subsetInfoArr['front_pickups'];
            $numPickupImagesBK += $subset_cache->subsetInfoArr['back_pickups'];
            $framesFront += $frameInfo['stats']['total_frames_front'];
            $framesBack += $frameInfo['stats']['total_frames_back'];
        }

        fputcsv($output, array(
            $project->code,
            $numSubsets,
            $numCardFronts,
            $numMasterUploads,
            $numDNCSubsets,
            $numDNCCardFronts,
            $earliestMasterDueDate,
            $latestMasterDueDate,
            $numCardFrontProofsetsPosted,
            $numPickupImagesFR,
            $numPickupImagesBK,
            $numPickupCardsFR,
            $numPickupCardsBK,
            $framesFront,
            $framesBack
        ));
    }

    fclose($output);

    exit();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>

        <style type="text/css">
            table tbody td { padding: 2px 5px; }
            table thead tr th { padding: 4px; }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <form method="get" action="">
            <select name="projectCode">
                <option value="All">All</option>
                <?php foreach($projectsFromList as $projectFromList) { ?>
                    <option value="<?php echo $projectFromList->code; ?>"><?php echo $projectFromList->code; ?></option>
                <?php } ?>
            </select>

            <input type="submit" value="Submit"/>
        </form>
    </div>
</div>
<?php include('../includes/footer.php'); ?>