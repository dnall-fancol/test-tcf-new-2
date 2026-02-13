<?php

require_once('../login/loginChecker.php');

if(!$User->is_rex_user() || !$User->has_perm('Rex Coordinating')) {
    die('Invalid user permissions for page');
    exit();
}

$table_json = $_REQUEST['table_json'];

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Image Billing View Printable</title>
        <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <style type="text/css">
            html, body { background: white none; table-layout: auto; }
            table thead tr th { font-size: 10px; padding-top: 4px; padding-bottom: 4px; }
            h2 { font-size: 12px; margin-top: 5px; margin-bottom: 5px; }
            td { padding: 1px 5px; }
            #maximize_project { display: none; }
            h4 { text-decoration: none; border: none; display: none; }
            td { padding: 4px 7px !important; }

            table { page-break-inside:auto }
            tr    { page-break-inside:avoid; page-break-after:auto }
            thead { display:table-header-group }
            tfoot { display:table-footer-group }
        </style>
	</head>
<body>
    <?php echo $table_json; ?>
</body>
<script type="text/javascript">
    $(document).ready(function() {
        var rows = $('#retouch_billing_project tbody').find('tr');
        if(rows.length == 0) $('#retouch_billing_project').hide();

        var rows = $('#retouch_billing_subset tbody').find('tr');
        if(rows.length == 0) $('#retouch_billing_subset').hide();

        var rows = $('#image_detail tbody').find('tr');
        if(rows.length == 0) $('#image_detail').hide();

        var rows = $('#annotations tbody').find('tr');
        if(rows.length == 0) $('#annotations').hide();
    });
</script>
</html>