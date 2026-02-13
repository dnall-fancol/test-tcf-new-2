<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');

if(isset($_REQUEST['from']) && isset($_REQUEST['to'])) {
    $from = date("Y-m-d", strtotime($_REQUEST['from']));
    $to = date("Y-m-d", strtotime($_REQUEST['to']));

    $between = "'{$from}' AND '{$to}'";
} else {
    $between = "DATE_SUB(NOW(), INTERVAL 3 MONTH) AND NOW()";
}

$res_forms_marked_shipped = mysql_query("SELECT
                                              ps.*
                                          FROM proof_sets ps
                                          WHERE
                                              ps.imposition_id<>0
                                              AND ps.date_published!='0000-00-00 00:00:00'
                                              AND ps.robot_round_letter=''
                                              AND ps.imposition_shipped_date BETWEEN {$between}");

$res_forms_published = mysql_query("SELECT
                                          ps.*
                                      FROM proof_sets ps
                                      WHERE
                                          ps.imposition_id<>0
                                          AND ps.date_published!='0000-00-00 00:00:00'
                                          AND ps.robot_round_letter=''
                                          AND ps.date_published BETWEEN {$between}");

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Form Info</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            h5 { margin-top: 0px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Imposition Information Last Three Months</h5>

        <b>Imposition Proofs Published</b>: <?php echo mysql_num_rows($res_forms_published); ?> <br/>
        <b>Imposition Proofs Marked Shipped</b>: <?php echo mysql_num_rows($res_forms_marked_shipped); ?> <br/>
        
        <div style="position: absolute; bottom: 10px;">
            <b>Note</b>: Multiple shipments of same form are not calculated.
        </div>
    </div>
</div>
<?php include('../includes/footer.php'); ?>