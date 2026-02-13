<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ImageBillingOptions.php');

$res_pr_b = mysql_query("SELECT pr.code, pr.name, pr.id FROM projects pr WHERE pr.active=1 ORDER BY pr.code");
$projects = array();
while($prb = mysql_fetch_assoc($res_pr_b)) {
    $projects[] = $prb;
}

if(isset($_REQUEST['project_id'])) {
    $project_id = mysql_real_escape_string($_REQUEST['project_id']);
    $subsets_r = mysql_query("SELECT su.*, ibo.*
                        FROM projects pr
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id
                        LEFT JOIN image_billing_options ibo ON su.id = ibo.subset_id
                        WHERE
                            pr.id={$project_id}");
} else {
    $project_id = null;
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title>TCF :: Image Billing Options</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
            table th { font-weight: 300 !important; font-size: 10px !important; }
			h5 {
				font-size: 11px;
				margin-bottom: 0px;
				padding-bottom: 0px;
			}
            a {
                text-decoration: none;
                color: #067EBD;
            }
            a:hover {
                text-decoration: underline
            }
            h4 {
                margin-bottom: 5px !important;
                display: block;
            }
            #project_select {
                position: absolute;
                top: 20px;
                right: 50px;
            }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="retouch_billing_div">
                <h4>Edit Subset Image Billing Options</h4>
                <select id="project_select"></select>
                <?php if($project_id) { ?>
                    <table cellpadding="0" cellspacing="0" id="retouch_billing_summary">
                        <thead>
                        <tr>
                            <th>Subset Name</th>
                            <th>Count All Pickups</th>
                            <th>Count Each Effect</th>
                            <th>Count Each Retouch &amp; Correction</th>
                            <th>Effect Price</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        while($subset = mysql_fetch_assoc($subsets_r)) {
                            $imbo = new ImageBillingOptions($subset);
                            $imbo->subset_id = $subset['id'];

                            echo "<tr id='subset_{$imbo->subset_id}'>
                                    <td>{$subset['name']}</td>
                                    <td class='pickup_rollup_disable'>".$imbo->get_checkbox($imbo->pickup_rollup_disable)."</td>
                                    <td class='count_each_effect'>".$imbo->get_checkbox($imbo->count_each_effect)."</td>
                                    <td class='count_each_retouch_correction'>".$imbo->get_checkbox($imbo->count_each_retouch_correction)."</td>
                                    <td class='effect_price'><input type='text' value='{$imbo->effect_price}' /></td>
                                  </tr>";
                        }
                        ?>
                        </tbody>
                    </table>
                <?php } ?>
            </div>
        </div>
</div>
<script type="text/javascript">
    var projects = <?php echo json_encode($projects); ?>;

    $('#project_select').change(function() {
        window.location = "imageBillingOptions.php?project_id="+$(this).val();
    });

    $(document).ready(function() {
        $('#project_select').append('<option value="0">Project</option>');
        $.each(projects, function() {
            if(this.id == '<?php echo $project_id; ?>')
                $('#project_select').append('<option selected="selected" value="'+this.id+'">'+this.code+'</option>');
            else
                $('#project_select').append('<option value="'+this.id+'">'+this.code+'</option>');
        });
    });

    <?php if($project_id) { ?>
    $('.pickup_rollup_disable input:checkbox').change(function() {
        update_options(this);
    });

    $('.count_each_effect input:checkbox').change(function() {
        update_options(this);
    });

    $('.count_each_retouch_correction input:checkbox').change(function() {
        update_options(this);
    });

    $('.effect_price input:text').change(function() {
        update_options(this);
    });

    function update_options(that) {
        var subset_id = $(that).parent().parent().attr('id').split('_').pop();

        var pickup_rollup_disable = 0;
        if($('#subset_'+subset_id+' .pickup_rollup_disable').find('input:checkbox').is(':checked')) {
            pickup_rollup_disable = 1;
        }

        var count_each_effect = 0;
        if($('#subset_'+subset_id+' .count_each_effect').find('input:checkbox').is(':checked')) {
            count_each_effect = 1;
        }

        var count_each_retouch_correction = 0;
        if($('#subset_'+subset_id+' .count_each_retouch_correction').find('input:checkbox').is(':checked')) {
            count_each_retouch_correction = 1;
        }

        var opt = {
            'subset_id': subset_id,
            'pickup_rollup_disable': pickup_rollup_disable,
            'count_each_effect': count_each_effect,
            'count_each_retouch_correction': count_each_retouch_correction,
            'effect_price': $('#subset_'+subset_id+' .effect_price').find('input:text').val()
        }

        var opts = JSON.stringify(opt);

        $.ajax({
            type: "POST",
            url: "../includes/class.ImageBillingOptions.php",
            data: 'ibo='+opts,
            dataType: 'text',
            success: function (data) {
                console.log(data);
            }
        });
    }
    <?php } ?>
</script>
<?php include('../includes/footer.php'); ?>