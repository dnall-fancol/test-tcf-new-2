<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectMilestones.php');

$milestonesT = new Milestones();
$pgmT = new Proofgroupmilestones();

$excludeMilestones = array(
    $milestonesT->fetchBySystemName('prepro_meet')->id,
    $milestonesT->fetchBySystemName('lic_proofs')->id
);

$overallAllPastDue = $pgmT->fetchPastDue(array(), $excludeMilestones);
?>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"  />
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <title>All Past Due Milestones</title>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php');?>
    <div id="content">
        <div>
            <table style="width: auto;">
                <thead>
                <tr>
                    <th>Project</th>
                    <th>Group</th>
                    <th>Milestone</th>
                    <th>Estimate</th>
                </tr>
                </thead>
                <tbody>
                <?php
                foreach($overallAllPastDue as $pgm) {
                    echo "<tr>";
                    $pm = $pgm->getProjectMilestone();
                    $project = $pm->getProject();
                    $milestone = $pm->getMilestone();

                    echo "<td>{$project->code}</td>";
                    echo "<td>{$pgm->getName()}</td>";
                    echo "<td>{$milestone->name}</td>";
                    echo "<td>{$pgm->estimated_date}</td>";
                    echo "</tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include('../includes/footer.php'); ?>
</body>
</html>