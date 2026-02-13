<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
$projectsTable = new Projects();

if(!isset($_GET['project_code']) || empty($_GET['project_code']))
    die('No project code given');

$project_code = mysql_real_escape_string($_GET['project_code']);
$project = $projectsTable->fetchByCode($project_code);

$res_pr_b = mysql_query("SELECT pr.code, pr.name
                         FROM projects pr
                         INNER JOIN billings bi ON pr.id = bi.project_id
                         GROUP BY pr.id");

$projects_with_budgets = array();
while($prb = mysql_fetch_assoc($res_pr_b)) {
    $projects_with_budgets[] = $prb;
}

if(!$project)
    die('Project does not exist');

if($project['active'] == 0)
    $active_warning = "This project is inactive. Current numbers may not be present.";
else
    $active_warning = "";

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title>TCF :: Budget Status</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <script type="text/javascript" src="../script/jquery.formatCurrency-1.4.0.min.js"></script>
        <script type="text/javascript" src="../script/json2.js"></script>
        <script type="text/javascript" src="../script/months.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" type="text/css" media="all" href="../css/budget.css"/>
        <style type="text/css">
            #billings_for_project { display: inline; margin-left: 30px; }
            #project_name { margin-left: 0px; font-weight: 900; }
            #active_warning { color: red; }
        </style>
	</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">

        <div id="project_info">
            <select id="project_select"></select>
            <span id="project_name"><?php echo $project['name']; ?></span>
            <span id="existing_billings">Existing for project</span>
            <select id="billings_for_project"></select>
            <span id='active_warning'><?php echo $active_warning; ?></span>
        </div>

        <table id="budget_results">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Budgeted Number</th>
                    <th>Budgeted Cost</th>
                    <th>Current Number</th>
                    <th>Current Cost</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Subject Planning</td>
                    <td id="selected_subject_planning"></td>
                    <td id="results_subject_planning"></td>
                    <td id="current_subject_planning"></td>
                    <td id="current_results_subject_planning"></td>
                </tr>
                <tr>
                    <td>Designs</td>
                    <td id="selected_designs"></td>
                    <td id="results_designs"></td>
                    <td id="current_designs"></td>
                    <td id="current_results_designs"></td>

                </tr>
                <tr>
                    <td>Composition Instances</td>
                    <td id="selected_compositions"></td>
                    <td id="results_compositions"></td>
                    <td id="current_compositions"></td>
                    <td id="current_results_compositions"></td>
                </tr>
                <tr>
                    <td>Templates (Rex Design)</td>
                    <td id="selected_templates"></td>
                    <td id="results_templates"></td>
                    <td id="current_templates"></td>
                    <td id="current_results_templates"></td>
                </tr>
                <tr>
                    <td>Templates (non-Rex Design)</td>
                    <td id="selected_templatesnonrex"></td>
                    <td id="results_templatesnonrex"></td>
                    <td id="current_templatesnonrex"></td>
                    <td id="current_results_templatesnonrex"></td>
                </tr>
                <tr>
                    <td>Retouched Images High Complexity</td>
                    <td id="selected_level3"></td>
                    <td id="results_level3"></td>
                    <td id="current_level3"></td>
                    <td id="current_results_level3"></td>
                </tr>
                <tr>
                    <td>Retouched Images Medium Complexity</td>
                    <td id="selected_level2"></td>
                    <td id="results_level2"></td>
                    <td id="current_level2"></td>
                    <td id="current_results_level2"></td>
                </tr>
                <tr>
                    <td>Retouched Images Standard Complexity</td>
                    <td id="selected_level1"></td>
                    <td id="results_level1"></td>
                    <td id="current_level1"></td>
                    <td id="current_results_level1"></td>
                </tr>
                <tr>
                    <td>Forms</td>
                    <td id="selected_forms"></td>
                    <td id="results_forms"></td>
                    <td id="current_forms"></td>
                    <td id="current_results_forms"></td>
                </tr>
                <tr>
                    <td>Pickups</td>
                    <td id="selected_pickups"></td>
                    <td id="results_pickups"></td>
                    <td id="current_pickups"></td>
                    <td id="current_results_pickups"></td>
                </tr>
                <tr>
                    <td>Imposed Proofs</td>
                    <td id="selected_imposed"></td>
                    <td id="results_imposed"></td>
                    <td id="current_imposed"></td>
                    <td id="current_results_imposed"></td>
                </tr>
                <tr>
                    <td>Effects</td>
                    <td id="selected_effects"></td>
                    <td id="results_effects"></td>
                    <td id="current_effects"></td>
                    <td id="current_results_effects"></td>
                </tr>
                <tr>
                    <td>Misc</td>
                    <td id="selected_miscs"></td>
                    <td id="results_miscs"></td>
                    <td id="current_miscs"></td>
                    <td id="current_results_miscs"></td>
                </tr>
                <tr id="total_cost_row">
                    <td>Cost Totals</td>
                    <td></td>
                    <td id="results_total_cost"></td>
                    <td></td>
                    <td id="current_results_total_cost"></td>
                </tr>
            </tbody>
        </table>
        <div id="billing_note"></div>
    </div>
</div>
<script type="text/javascript" src="../script/class.Budget.js"></script>
<script type="text/javascript">
    var current_budget, selected_project_id = <?php echo $project['id'] ; ?>;
    var projects = $.parseJSON('<?php echo json_encode(array($project['id'] => $project)); ?>');
    var projects_with_budgets = $.parseJSON('<?php echo json_encode($projects_with_budgets); ?>');
    var current_numbers;
    $(document).ready(function() {

        get_current_numbers();

        $('#project_select').append('<option value="0">Project</option>');
        $.each(projects_with_budgets, function() {
            if(this.code == '<?php echo $project['code']; ?>')
                $('#project_select').append('<option selected="selected" value="'+this.code+'">'+this.code+'</option>');
            else
                $('#project_select').append('<option value="'+this.code+'">'+this.code+'</option>');
        });

        $('#project_select').change(function() {
            window.location = "budgetStatus.php?project_code="+$(this).val();
        });

        function setup_for_existing(budget_id__) {
            current_budget = new budget();
            current_budget.load_budget(budget_id__);
            current_budget.display_totals();
        }

        $('#billings_for_project').change(function() {
            setup_for_existing($(this).val());
            get_current_costs();
        });

        get_billings_for_project();

        function get_billings_for_project() {
            $.ajax({
                type: "POST",
                url: "../includes/class.Billing.php",
                data: "get_billings_for_project="+selected_project_id,
                dataType: "json",
                async: false,
                success: function(data) {
                    $('#billings_for_project').append('<option value="0">Billings</option>');
                    $.each(data, function() {
                        $('#billings_for_project').append('<option value="'+this.id+'">'+this.name+'</option>');
                    });

                    $('#billings_for_project option:eq(1)').attr('selected', 'selected');
                    $('#billings_for_project').trigger('change');
                }
            });
        }

        function get_current_numbers() {
            $.ajax({
                type: "POST",
                url: "class.CurrentBudgetNumbers.php",
                data: "get_current_budget_numbers="+selected_project_id,
                dataType: "json",
                async: false,
                success: function(data) {
                    //console.log(data); return;
                    $.each(data.numbers, function(k,v) {
                        $('#'+k).html(v);
                    });

                    current_numbers = data.numbers;
                }
            });
        }

        function get_current_costs() {
            var current_total_cost = 0;

            current_total_cost += current_budget.subject_planning_price;
            $('#current_subject_planning').html(current_budget.subject_planning_level);
            $('#current_results_subject_planning').html(current_budget.subject_planning_price).formatCurrency({ roundToDecimalPlace:0 });

            var current_imposed = current_numbers['current_imposed'] * current_budget['imposed_price'];
            current_total_cost += current_imposed;
            $('#current_results_imposed').html(current_imposed).formatCurrency({ roundToDecimalPlace:0 });

            var current_compositions = current_numbers['current_compositions'] * current_budget['composition_price'];
            current_total_cost += current_compositions;
            $('#current_results_compositions').html(current_compositions).formatCurrency({ roundToDecimalPlace:0 });

            var current_l3 = current_numbers['current_level3'] * current_budget['level_3_price'];
            current_total_cost += current_l3;
            $('#current_results_level3').html(current_l3).formatCurrency({ roundToDecimalPlace:0 });

            var current_l2 = current_numbers['current_level2'] * current_budget['level_2_price'];
            current_total_cost += current_l2;
            $('#current_results_level2').html(current_l2).formatCurrency({ roundToDecimalPlace:0 });

            var current_l1 = current_numbers['current_level1'] * current_budget['level_1_price'];
            current_total_cost += current_l1;
            $('#current_results_level1').html(current_l1).formatCurrency({ roundToDecimalPlace:0 });

            var current_form = current_numbers['current_forms'] * current_budget['form_price'];
            current_total_cost += current_form;
            $('#current_results_forms').html(current_form).formatCurrency({ roundToDecimalPlace:0 });

            var current_pickup = current_numbers['current_pickups'] * current_budget['pickup_price'];
            current_total_cost += current_pickup;
            $('#current_results_pickups').html(current_pickup).formatCurrency({ roundToDecimalPlace:0 });

            var current_design = current_numbers['current_designs'] * current_budget['design_price'];
            current_total_cost += current_design;
            $('#current_results_designs').html(current_design).formatCurrency({ roundToDecimalPlace:0 });

            var current_template = current_numbers['current_templates'] * current_budget['template_price'];
            current_total_cost += current_template;
            $('#current_results_templates').html(current_template).formatCurrency({ roundToDecimalPlace:0 });

            var current_templatenonrex = current_numbers['current_templatesnonrex'] * current_budget['templatenonrex_price'];
            current_total_cost += current_templatenonrex;
            $('#current_results_templatesnonrex').html(current_templatenonrex).formatCurrency({ roundToDecimalPlace:0 });

            var current_misc = current_numbers['current_miscs'] * current_budget['misc_price'];
            current_total_cost += current_misc;
            $('#current_results_miscs').html(current_misc).formatCurrency({ roundToDecimalPlace:0 });

            current_total_cost += current_numbers['current_effects_cost'];
            $('#current_results_effects').html(current_numbers['current_effects_cost']).formatCurrency({ roundToDecimalPlace:0 });

            $('#current_results_total_cost').html(current_total_cost).formatCurrency({ roundToDecimalPlace:0 });
            $('#billing_note').html('<b>Operator Note:</b> '+current_budget['note']);
        }
    });
</script>
<?php include('../includes/footer.php'); ?>