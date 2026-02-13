<?php
	
require_once('../login/loginChecker.php');
require_once('../includes/class.ImageBillingOptionsProject.php');

$projects_r = mysql_query("SELECT pr.*, ibop.*
                            FROM projects pr
                            LEFT JOIN image_billing_options_project ibop ON pr.id = ibop.project_id
                            WHERE pr.active=1
                            ORDER BY pr.code");

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Main Image View</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <style type="text/css">
            table thead tr th { font-weight: 900; font-size: 10px; line-height: 15px; }
            #retouch_billing_summary a { color: #666; text-decoration: none; border-bottom: 1px dotted #666;  }
            #retouch_billing_summary a:hover { border-bottom: 1px solid #666; }
            .cropster_ready:hover { cursor: pointer; }
            #retouch_billing_summary_length, #retouch_billing_summary_info, #retouch_billing_summary_paginate { display: none; }
            .sorting { background: none }
            #retouch_billing_summary_filter { margin-bottom: 10px; display: inline; }
            h5 { text-transform: none; margin: 0px; padding: 0px; display: inline; position: absolute; }
            input { width: 50px; }
            #retouch_billing_summary { width: 500px; clear: both; }
            #retouch_billing_summary_filter { float: left; padding-left: 0px; margin-left: 0px; display: block; width: 100px; clear: both; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="retouch_billing_div">
                <h4>Edit Project Billing Options</h4>
                <table cellpadding="0" cellspacing="0" id="retouch_billing_summary">
                    <thead>
                        <tr>
                            <th width="50">Project</th>
                            <th width="60">Designs</th>
                            <th width="60">Templates (Rex Design)</th>
                            <th width="60">Templates (non-Rex Design)</th>
                            <th width="60">Miscs</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                        while($project = mysql_fetch_assoc($projects_r)) {

                            $imbo = new ImageBillingOptionsProject($project);
                            $imbo->project_id = $project['id'];

                            echo "<tr id='project_{$imbo->project_id}'>
                                    <td>{$project['code']}</td>
                                    <td><input type='text' class='designs' value='{$imbo->designs}'/></td>
                                    <td><input type='text' class='templates' value='{$imbo->templates}'/></td>
                                    <td><input type='text' class='templatesnonrex' value='{$imbo->templatesnonrex}'/></td>
                                    <td><input type='text' class='miscs' value='{$imbo->miscs}'/></td>
                                  </tr>";
                        }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
</div>
<script type="text/javascript">

    $(document).ready(function() {
        $('#retouch_billing_summary').dataTable({
            "aaSorting": [],
            "iDisplayLength": 9999,
            "aoColumns": [
			    null,
				null,
                null,
                null,
                null
            ],
            "bAutoWidth": false
        });
    });

    $('input:text').change(function() {
        var project_id = $(this).parent().parent().attr('id').split('_').pop();

        var opt = {
            'project_id': project_id,
            'designs': $('#project_'+project_id+' .designs').val(),
            'templates': $('#project_'+project_id+' .templates').val(),
            'templatesnonrex': $('#project_'+project_id+' .templatesnonrex').val(),
            'miscs': $('#project_'+project_id+' .miscs').val()
        }

        var opts = JSON.stringify(opt);
        
        $.ajax({
            type: "POST",
            url: "../includes/class.ImageBillingOptionsProject.php",
            data: 'ibo_p='+opts,
            dataType: 'text',
            success: function (data) {
                console.log(data);
            }
        });

    });
</script>
<?php include('../includes/footer.php'); ?>