<?php
require_once('../login/loginChecker.php');
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Schedule Coordination Platform</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

        <link rel="stylesheet"
              href="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_styles_ag-grid.css"/>

        <link rel="stylesheet"
              href="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_styles_ag-theme-alpine.css"/>

        <link rel="stylesheet" href="assets/page.css?v=4">
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="top-row">
                <h5>Schedule Coordination Platform</h5>
            </div>

            <div class="clearfix"></div>

            <div id="SCPGrid" class="ag-theme-alpine"></div>
        </div>
    </div>
    <script src="../script/jquery-2.0.3.min.js" type="text/javascript"></script>
    <script src="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_dist_ag-grid-enterprise.noStyle.js"
            type="text/javascript"></script>
    <script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>
    <script type="text/javascript" src="assets/index.js?v=11"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            initPage(
                'Schedule Coordination Platform',
                '_fetch.php',
                <?php echo $User->id; ?>,
            )
        })
    </script>
<?php include('../includes/footer.php'); ?>