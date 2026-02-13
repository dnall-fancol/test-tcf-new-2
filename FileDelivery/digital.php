<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$projectsT = new Projects();

$projectsSel = $projectsT->select()->setIntegrityCheck(false)
        ->from(array('pr' => 'projects'), array('code' => 'pr.code'))
        ->join(array('comp' => 'components'), 'pr.id = comp.project_id', array())
        ->join(array('sub' => 'subsets'), 'comp.id = sub.component_id', array())
        ->join(array('ca' => 'cards'), 'sub.id = ca.subset_id', array())
        ->where("pr.composition_system = 'CLOUDFLOW_CLOUD'")
        ->where("ca.active")
        ->group(array('pr.id'))
        ->order(array('pr.code'));

$projectOptions = $projectsT->fetchAll($projectsSel);

$resPendingRequests = mysql_query("SELECT external_requests.created_at, 
            external_requests.created_by, 
            external_requests.status, 
            external_requests.module_key
    FROM external_requests 
    WHERE 
        external_requests.created_at >= DATE_SUB(NOW(), INTERVAL 2 DAY) 
        AND external_requests.processor_request = 'CloudHybridApprovedCPSDeliveryDL'
    ORDER BY external_requests.created_at DESC");

?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>File delivery</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

        <style type="text/css">
            #content {
                width: 97%;
                padding-right: 35px !important;
            }
        </style>
    </head>
<body class="pcr_index">
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div style="margin-bottom: 10px;">
                <h5 style="display: inline;">Add To Approved Digital File Delivery Queue</h5>
            </div>
            <div>
                <div class="filters">
                    <form action="_digitalNewProcessor.php" method="post">
                        <div>
                            <select id="project" name="project">
                                <option value="">Select Project</option>
                                <?php foreach ($projectOptions as $projectOption) { ?>
                                    <option value="<?php echo $projectOption->code; ?>"><?php echo $projectOption->code; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div style="margin-top: 25px;">
                            <input type="submit" value="Add to Queue" id="addToQueue"/>
                        </div>
                    </form>
                </div>
            </div>
            <div style="margin-top: 40px;">
                <h3>Recent Requests</h3>
                <table style="width: auto;">
                    <thead>
                    <tr>
                        <th>Project</th>
                        <th>At</th>
                        <th>By</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php while ($rowPendingRequest = mysql_fetch_assoc($resPendingRequests)) { ?>
                        <?php
                        $reqProjectCode = $rowPendingRequest['module_key'];
                        $mkSplit = explode('_', $reqProjectCode);

                        if (count($mkSplit) === 2) {
                            $reqProjectCode = $mkSplit[1];
                        }
                        /*$reqDownload = '';

                        $reqDec = json_decode($rowPendingRequest['data_request'], true);

                        if ($reqDec) {
                            $reqProjectCode = $reqDec['project_code'];

                            if ($rowPendingRequest['status'] === 'complete') {
                                $resData = json_decode($rowPendingRequest['data_response'], true);

                                if ($resData && is_array($resData)) {
                                    if (!empty($resData['zip_path'])) {
                                        $reqDownload = '<a href="digitalDownload.php?erqId=' . $rowPendingRequest['id'] . '" target="_blank">Download</a>';
                                    }
                                }
                            }
                        }*/
                        ?>
                        <tr>
                            <td><?php echo $reqProjectCode; ?></td>
                            <td><?php echo $rowPendingRequest['created_at']; ?></td>
                            <td><?php echo $rowPendingRequest['created_by']; ?></td>
                            <td><?php echo $rowPendingRequest['status']; ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>
<?php include('../includes/footer.php'); ?>