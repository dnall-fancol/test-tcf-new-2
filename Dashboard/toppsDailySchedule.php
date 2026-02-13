<?php

require_once('../login/loginChecker.php');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Topps Daily Schedule</title>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <style type="text/css">
        #page_title, #page_extra_title_bar_container { display: inline; }
    </style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5 id='page_title'>Topps Daily Schedule</h5>
            <div id='page_extra_title_bar_container'>

            </div>
            <table id="main_daily_schedule_table>
                <thead>
                <th>Card</th>
                <th>Subset</th>
                </thead>
                <tbody id="main_daily_schedule_table_tbody"></tbody>
            </table>
        </div>
    </div>
    <script type="text/javascript">
        $(document).ready(function() {

        });
    </script>
<?php include('../includes/footer.php'); ?>