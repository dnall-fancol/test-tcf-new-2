<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$projectsT = new Projects();
$usersT = new Users();

$projects = $projectsT->fetchAll(
    $projectsT->select()
        ->where('active = 1')
        ->where('shipped_product = 0')
        ->where('is_test_project = 0')
        ->order('code')
);

$projectCodes = array();
foreach ($projects as $project) {
    $projectCodes[] = $project->code;
}

$coordinators = $usersT->getUsersByRoleName(array(
    'Rex Coordinator',
    'Topps Coordinator',
    'Editor',
    'Art Director',
    'Designer',
));
?>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" href="assets/globalList.css">
    <title>Project Schedule Global List</title>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <h3>Project Schedule Global List</h3>

        <div class="div_separator">
            <div>
                <form id="project_sel_form" action="index.php" method="get">
                    <div>
                        <label for="projects_sel">Select Projects Manually</label>

                        <select name="projects_sel" id="projects_sel">
                            <?php foreach ($projects as $project) { ?>
                                <option value="<?php echo $project->code; ?>"><?php echo $project->code; ?></option>
                            <?php } ?>
                        </select>

                        <input type="submit" value="Add Project">
                    </div>
                </form>
            </div>

            <div class="div_separator">
                <form id="coordinator_sel_form" action="index.php" method="get">
                    <div>
                        <label for="coordinator_sel">Select Projects By User</label>

                        <select name="coordinator_sel" id="coordinator_sel">
                            <?php foreach ($coordinators as $coordinator) { ?>
                                <option value="<?php echo $coordinator->id; ?>"><?php echo $coordinator->username; ?></option>
                            <?php } ?>
                        </select>

                        <input type="submit" value="Search" id="coordinator_sel_button">
                    </div>
                </form>
            </div>
        </div>

        <div id="projects_list_wrap">
            <h6>Selected Projects</h6>

            <ul id="selected_projects_list"></ul>
        </div>

        <div id="get_global_list_wrap">
            <button id="get_global_list">Get Global List</button>
        </div>
    </div>
</div>
<?php include('../includes/footer.php'); ?>
<script>
    var pC = <?php echo json_encode($projectCodes); ?>;
    var selectableProjectCodes = new Set(pC);
</script>
<script src="assets/globalList.js?v1=2"></script>
</body>
</html>