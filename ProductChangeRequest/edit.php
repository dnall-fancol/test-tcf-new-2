<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

$pcrRequestsT = new PCRRequests();
$projectsT = new Projects();
$changeTypesT = new PCRChangeTypes();
$addSubsetsT = new PCRAdditionalSubsets();
$prioritiesT = new PCRPriorities();

$allProjects = $pcrRequestsT->fetchProjectsForLists();
$allChangeTypes = $changeTypesT->fetchAll();
$allAdditionalSubsets = $addSubsetsT->fetchAll();
$allPriorities = $prioritiesT->fetchAll();

if (isset($_GET['id']) && $id = intval($_GET['id'])) {
    $request = $pcrRequestsT->fetchById($id);
    if (!$request) {
        die('There was an error locating this PCR.');
    }
} else {
    die('There was an error formatting this PCR request.');
}

$overrideApprovedStatus = false;

if (isset($_GET['overrideApprovedStatus'])) {
    $overrideApprovedStatus = (bool)$_GET['overrideApprovedStatus'];
}

if (($request->status()->name === 'Approved' && !$overrideApprovedStatus) || $request->status()->name === 'Completed') {
    header("Location: show.php?id=" . $request->id);
    exit();
}
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>PCR: Edit</title>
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
                <h5>Product Change Request</h5>
            </div>
            <div>
                <?php include('_form.php'); ?>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/chosen/chosen.jquery.min.js"></script>
    <script type="text/javascript" src="../script/moment2.min.js"></script>
    <script type="text/javascript">
        var subset_ids = <?php echo json_encode($request->subset_ids()); ?>;
    </script>
    <script type="text/javascript" src="form.js?v=2"></script>
<?php include('../includes/footer.php'); ?>