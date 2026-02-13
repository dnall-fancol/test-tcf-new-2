<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

$pcrRequestsT = new PCRRequests();
$projectsT = new Projects();
$changeTypesT = new PCRChangeTypes();
$addSubsetsT = new PCRAdditionalSubsets();
$prioritiesT = new PCRPriorities();
$projectDivisionsT = new ProjectDivisions();

$allProjects = $pcrRequestsT->fetchProjectsForLists();
$allChangeTypes = $changeTypesT->fetchAll();
$allAdditionalSubsets = $addSubsetsT->fetchAll();
$allPriorities = $prioritiesT->fetchAll();
$allProjectDivisions = $projectDivisionsT->fetchAllForList();
$useDivisionProjectSelectFilter = true;

$defaultPriority = $prioritiesT->getDefaultPriority();

$request = $pcrRequestsT->createRow();
$request->priority_id = $defaultPriority->id;
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>PCR: New</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="../css/product_change_request.css?v=6"/>
        <link rel="stylesheet" href="../script/chosen/chosen.css"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content">
            <div>
                <h5>New Product Change Request</h5>
            </div>
            <div>
                <?php include('_form.php'); ?>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/chosen/chosen.jquery.min.js"></script>
    <script type="text/javascript" src="../script/moment2.min.js"></script>
    <script type="text/javascript" src="form.js?v3=3"></script>
    <script type="text/javascript" src="division_project_select_filter.js"></script>
<?php include('../includes/footer.php'); ?>