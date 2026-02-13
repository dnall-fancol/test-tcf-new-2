<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
$projectsTable = new Projects();

if(isset($_GET['project_code']) && !empty($_GET['project_code']))
{
    $project_code = mysql_real_escape_string($_GET['project_code']);
    $project = $projectsTable->fetchByCode($project_code);
}
else
{
    $project = null;
    $project_code = null;
}

$res_pr_b = mysql_query("SELECT pr.code, pr.name
                         FROM projects pr
                         INNER JOIN billings bi ON pr.id = bi.project_id
                         WHERE
                             pr.active = 1
                             AND pr.shipped_product = 0
                             AND bi.data_budget_analysis = 1
                         GROUP BY pr.id");

$projects_with_budgets = array();
while($prb = mysql_fetch_assoc($res_pr_b)) {
    $projects_with_budgets[] = $prb;
}

if($project && $project['active'] == 0)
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
        .load_defaults { position: absolute; bottom: 15px; text-decoration: underline; color: #666 }
        #current_analysis { margin-bottom: 10px; }
        .image_billing_view_link { float: right; }
        .image_billing_view_link img { max-width: 20px; }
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
            <span id="project_name"><?php if($project) echo $project['name']; ?></span>
            <span id="existing_billings">Existing for project</span>
            <?php if($project) { ?><select id="billings_for_project"></select><?php } ?>
            <span id='active_warning'><?php echo $active_warning; ?></span>
            <?php
            if($project) {
                echo "
                <a class='image_billing_view_link' title='View billing view for project' href='imageBillingView.php?&project_id={$project['id']}&opened_from_popup_window=1'>
                    <img src='../images/camera3.png'/>
                </a>";
            }
            ?>
        </div>
        <?php if($project) { ?>
        <table id="budget_results">
            <thead>
            <tr>
                <th>Category</th>
                <th class="budgeted">Budgeted Number</th>
                <th class="budgeted">Budgeted Cost</th>
                <th>Current Number</th>
                <th>Current Cost</th>
            </tr>
            </thead>
            <tbody>
            <tr class="hide_if_default">
                <td>Subject Planning</td>
                <td class="budgeted" id="selected_subject_planning"></td>
                <td class="budgeted" id="results_subject_planning"></td>
                <td id="current_subject_planning"></td>
                <td id="current_results_subject_planning"></td>
            </tr>
            <tr class="hide_if_default">
                <td>Designs</td>
                <td class="budgeted" id="selected_designs"></td>
                <td class="budgeted" id="results_designs"></td>
                <td id="current_designs"></td>
                <td id="current_results_designs"></td>
            </tr>
            <tr>
                <td>Composition Instances</td>
                <td class="budgeted" id="selected_compositions"></td>
                <td class="budgeted" id="results_compositions"></td>
                <td id="current_compositions"></td>
                <td id="current_results_compositions"></td>
            </tr>
            <tr class="hide_if_default">
                <td>Templates (Rex Design)</td>
                <td class="budgeted" id="selected_templates"></td>
                <td class="budgeted" id="results_templates"></td>
                <td id="current_templates"></td>
                <td id="current_results_templates"></td>
            </tr>
            <tr class="hide_if_default">
                <td>Templates (non-Rex Design)</td>
                <td class="budgeted" id="selected_templatesnonrex"></td>
                <td class="budgeted" id="results_templatesnonrex"></td>
                <td id="current_templatesnonrex"></td>
                <td id="current_results_templatesnonrex"></td>
            </tr>
            <tr>
                <td>CT Simple</td>
                <td class="budgeted" id="selected_ct_simple"></td>
                <td class="budgeted" id="results_ct_simple"></td>
                <td id="current_ct_simple"></td>
                <td id="current_results_ct_simple"></td>
            </tr>
            <tr>
                <td>CT Complex</td>
                <td class="budgeted" id="selected_ct_complex"></td>
                <td class="budgeted" id="results_ct_complex"></td>
                <td id="current_ct_complex"></td>
                <td id="current_results_ct_complex"></td>
            </tr>
            <tr>
                <td>CT Variations</td>
                <td class="budgeted" id="selected_ct_variations"></td>
                <td class="budgeted" id="results_ct_variations"></td>
                <td id="current_ct_variations"></td>
                <td id="current_results_ct_variations"></td>
            </tr>
            <tr>
                <td>CT Manual</td>
                <td class="budgeted" id="selected_ct_manual"></td>
                <td class="budgeted" id="results_ct_manual"></td>
                <td id="current_ct_manual"></td>
                <td id="current_results_ct_manual"></td>
            </tr>
            <tr>
                <td>Retouched Images Level 4</td>
                <td class="budgeted" id="selected_level4"></td>
                <td class="budgeted" id="results_level4"></td>
                <td id="current_level4"></td>
                <td id="current_results_level4"></td>
            </tr>
            <tr>
                <td>Retouched Images High Complexity</td>
                <td class="budgeted" id="selected_level3"></td>
                <td class="budgeted" id="results_level3"></td>
                <td id="current_level3"></td>
                <td id="current_results_level3"></td>
            </tr>
            <tr>
                <td>Retouched Images Medium Complexity</td>
                <td class="budgeted" id="selected_level2"></td>
                <td class="budgeted" id="results_level2"></td>
                <td id="current_level2"></td>
                <td id="current_results_level2"></td>
            </tr>
            <tr>
                <td>Retouched Images Standard Complexity</td>
                <td class="budgeted" id="selected_level1"></td>
                <td class="budgeted" id="results_level1"></td>
                <td id="current_level1"></td>
                <td id="current_results_level1"></td>
            </tr>
            <tr>
                <td>Forms</td>
                <td class="budgeted" id="selected_forms"></td>
                <td class="budgeted" id="results_forms"></td>
                <td id="current_forms"></td>
                <td id="current_results_forms"></td>
            </tr>
            <tr>
                <td>Pickups</td>
                <td class="budgeted" id="selected_pickups"></td>
                <td class="budgeted" id="results_pickups"></td>
                <td id="current_pickups"></td>
                <td id="current_results_pickups"></td>
            </tr>
            <tr>
                <td>Imposed Proofs</td>
                <td class="budgeted" id="selected_imposed"></td>
                <td class="budgeted" id="results_imposed"></td>
                <td id="current_imposed"></td>
                <td id="current_results_imposed"></td>
            </tr>
            <tr class="hide_if_default">
                <td>Effects</td>
                <td class="budgeted" id="selected_effects"></td>
                <td class="budgeted" id="results_effects"></td>
                <td id="current_effects"></td>
                <td id="current_results_effects"></td>
            </tr>
            <tr class="hide_if_default">
                <td>Misc</td>
                <td class="budgeted" id="selected_miscs"></td>
                <td class="budgeted" id="results_miscs"></td>
                <td id="current_miscs"></td>
                <td id="current_results_miscs"></td>
            </tr>
            <tr id="total_cost_row">
                <td>Cost Totals</td>
                <td class="budgeted"></td>
                <td class="budgeted" id="results_total_cost"></td>
                <td></td>
                <td id="current_results_total_cost"></td>
            </tr>
            </tbody>
        </table>
        <div id="current_analysis"></div>
        <div id="billing_note"></div>
        <a style="display: none;" href="javascript:;" class="load_defaults">Load Defaults</a>
        <?php } ?>
    </div>
</div>
<script type="text/javascript" src="../script/class.Budget.js"></script>
<script type="text/javascript">
var current_budget,
    selected_project_id = <?php if($project) echo $project['id']; else echo 'null'; ?>,
    selected_project_code = '<?php if($project) echo $project['code']; else echo 'null'; ?>';
var projects = $.parseJSON('<?php echo json_encode(array($project['id'] => $project)); ?>');
var projects_with_budgets = $.parseJSON('<?php echo json_encode($projects_with_budgets); ?>');
var current_numbers;
var budget_page_type = 'data_budget_analysis';
$(document).ready(function() {
    $.each(projects_with_budgets, function() {
        $('#project_select').append('<option value="'+this.code+'">'+this.code+'</option>');
    });

    var my_options = $("#project_select option");

    my_options.sort(function(a,b) {
        if (a.text > b.text) return 1;
        else if (a.text < b.text) return -1;
        else return 0
    })

    $("#project_select").empty().append(my_options);
    $('#project_select').prepend('<option value="0">Project</option>');

    $('#project_select').find('option').each(function() {
        var that_opt = $(this);
        that_opt.attr('selected', false);
        if(that_opt.val() == selected_project_code) {
            that_opt.attr('selected', true);
        }
    });

    $('#project_select').change(function() {
        window.location = "budgetStatusDataBudgetAnalysis.php?project_code="+$(this).val();
    });

    <?php if($project) { ?>
    $('#billings_for_project').change(function() {
        setup_for_existing($(this).val());
        get_current_costs();
    });

    $('.load_defaults').click(load_defaults);

    get_current_numbers();
    get_billings_for_project();

    <?php } ?>
});

function check_effects_budget()
{
    if($('#current_effects').text() != 0 && $('#current_results_effects').text() == '$0')
    {
        $('#current_results_effects').html('<a target="_blank" href="imageBillingOptions.php?project_id='+selected_project_id+'">Need Effects Budget</a>');
    }
}

function check_l4_budget()
{
    if($('#current_level4').text() != 0 && $('#current_results_level4').text() == '$0')
    {
        $('#current_results_level4').text('Calculate Manually');
    }
}

var load_defaults = function()
{
    current_budget = new budget();
    current_budget.load_defaults(current_numbers, selected_project_id, selected_project_code, false);
    current_budget.set_inputs();
    current_budget.display_totals();
    //$('#send_budget_to_hbs').fadeIn();
    $('#force_create_new_wrap').show();
    current_budget.display_totals();
    get_current_costs();
    //$('.budgeted').hide(); /* Override from data budget anlysis only */
    check_effects_budget();
    check_l4_budget();
    //$('.hide_if_default').hide();
}

function setup_for_existing(budget_id__) {
    if(budget_id__ == 0)
    {
        load_defaults();
        return;
    }
    current_budget = new budget();
    current_budget.load_budget(budget_id__);
    current_budget.display_totals();
    //$('.budgeted').show(); /* Override from data budget anlysis only */
    //$('.hide_if_default').show(); /* Override from data budget anlysis only */
}

function get_billings_for_project() {
    $.ajax({
        type: "POST",
        url: "../includes/class.Billing.php",
        data: "get_billings_for_project="+selected_project_id,
        dataType: "json",
        async: false,
        success: function(data) {
            //console.log(data); return;
            //$('#billings_for_project').append('<option value="0">Default Billings</option>');/* Override from data budget anlysis only */
            $.each(data, function() {
                if(this.data_budget_analysis == 1)
                    $('#billings_for_project').append('<option value="'+this.id+'">'+this.name+'</option>');
            });

            if($('#billings_for_project option').length > 0) {
                $('#billings_for_project option:eq(1)').attr('selected', 'selected');
                $('#billings_for_project').trigger('change');
            } else {
                $('#billings_for_project').after('<a style="color: red; font-weight: 900;" href="enterBudgetDataBudgetAnalysis.php">A budget needs to be created for this project.</a>');
                //load_defaults();/* Override from data budget anlysis only */
            }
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

    var current_ct_simple = current_numbers['num_templates_simple'] * current_budget['ct_simple_price'];
    current_total_cost += current_ct_simple;
    $('#current_results_ct_simple').html(current_ct_simple).formatCurrency({ roundToDecimalPlace:0 });

    var current_ct_complex = current_numbers['num_templates_complex'] * current_budget['ct_complex_price'];
    current_total_cost += current_ct_complex;
    $('#current_results_ct_complex').html(current_ct_complex).formatCurrency({ roundToDecimalPlace:0 });

    var current_ct_variations = current_numbers['num_templates_variations'] * current_budget['ct_variations'];
    current_total_cost += current_ct_variations;
    $('#current_results_ct_variations').html(current_ct_variations).formatCurrency({ roundToDecimalPlace:0 });

    var current_ct_manual = current_numbers['num_templates_manual'] * current_budget['ct_manual'];
    current_total_cost += current_ct_manual;
    $('#current_results_ct_manual').html(current_ct_manual).formatCurrency({ roundToDecimalPlace:0 });

    var current_l4 = current_numbers['current_level4'] * current_budget['level_4_price'];
    current_total_cost += current_l4;
    $('#current_results_level4').html(current_l4).formatCurrency({ roundToDecimalPlace:0 });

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
    var analysis_str = '<b>Current Status</b>: Project is ';
    if(current_total_cost > current_budget.total_cost) {
        var percent_budget = ((current_total_cost/current_budget.total_cost)-1)*100;
        analysis_str += '<b><span style="color: red;">over</span></b> budget by <b>'+percent_budget.toFixed(2)+'%</b>';
    } else if(current_total_cost < current_budget.total_cost) {
        var percent_budget = ((current_total_cost/current_budget.total_cost)-1)*100;
        analysis_str += '<b><span style="color: #008000;">under</span></b> budget by <b>'+percent_budget.toFixed(2)+'%</b>';
    } else {
        analysis_str += '<b><span style="color: #008000;">on</span></b> budget';
    }
    <?php if($User->id == 24) { echo "analysis_str += ' Budgeted cost: '+current_budget.total_cost+' -- Current cost: '+current_total_cost;"; } ?>
    $('#current_analysis').html(analysis_str);

    $('#current_results_total_cost').html(current_total_cost).formatCurrency({ roundToDecimalPlace:0 });
    $('#billing_note').html('<b>Operator Note:</b> '+current_budget['note']);
    /*check_effects_budget();
    check_l4_budget();*/ /* Override from data budget anlysis only */
}

$('.image_billing_view_link').click(function() {
    var that_link = $(this);
    window.open(that_link.attr('href'), "Billing View", "menubar=no,location=yes,resizable=yes,scrollbars=yes,status=no,height=600,width=1100");
    return false;
});
</script>
<?php include('../includes/footer.php'); ?>