<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
$projectsTable = new Projects();
$projects = $projectsTable->fetchActive('code');
$projs = array();
foreach($projects as $project) {
    $projs[$project['id']] = array('id'=>$project['id'], 'name'=>$project['name'], 'code'=>$project['code']);
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title>TCF :: Enter Budget</title>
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
	</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">

        <div id="project_info">
            <b>Project</b>
            <select id="project_select"></select>
            <span id="project_name"></span>
            <span id="existing_billings">Existing for project</span>
            <select id="billings_for_project"></select>
        </div>

        <table id="inputs">
            <tbody>
                <tr>
                    <td>Subject Planning</td>
                    <td><select id="subject_planning_select"></select></td>
                </tr>
                <tr>
                    <td>Designs</td>
                    <td><input class="two_dig" type="text" id="design_input"/></td>
                </tr>
                <tr>
                    <td>Compositions</td>
                    <td><input class="four_dig" type="text" id="composition_input"/></td>
                </tr>
                <tr>
                    <td>Templates (Rex Design)</td>
                    <td><input class="two_dig" type="text" id="template_input"/></td>
                </tr>
                <tr>
                    <td>Templates (non-Rex)</td>
                    <td><input class="two_dig" type="text" id="templatenonrex_input"/></td>
                </tr>
                <tr>
                    <td>CT Simple</td>
                    <td><input class="two_dig" type="text" id="ct_simple_input"/></td>
                </tr>
                <tr>
                    <td>CT Complex</td>
                    <td><input class="two_dig" type="text" id="ct_complex_input"/></td>
                </tr>
                <tr>
                    <td>CT Variations</td>
                    <td><input class="two_dig" type="text" id="ct_variations_input"/></td>
                </tr>
                <tr>
                    <td>CT Manual</td>
                    <td><input class="two_dig" type="text" id="ct_manual_input"/></td>
                </tr>
                <tr>
                    <td>Level 4 Retouching</td>
                    <td><input class="two_dig" type="text" id="level_4_retouching_input"/></td>
                </tr>
                <tr>
                    <td>Level 3 Retouching</td>
                    <td><input class="two_dig" type="text" id="level_3_retouching_input"/></td>
                </tr>
                <tr>
                    <td>Level 2 Retouching</td>
                    <td><input class="two_dig" type="text" id="level_2_retouching_input"/></td>
                </tr>
                <tr>
                    <td>Level 1 Retouching</td>
                    <td><input class="two_dig" type="text" id="level_1_retouching_input"/></td>
                </tr>
                <tr>
                    <td>Forms</td>
                    <td><input class="two_dig" type="text" id="forms_input"/></td>
                </tr>
                <tr>
                    <td>Pickups</td>
                    <td><input class="two_dig" type="text" id="pickups_input"/></td>
                </tr>
                <tr>
                    <td>Imposed Proofs</td>
                    <td><input class="two_dig" type="text" id="imposed_proofs_input"/></td>
                </tr>
                <tr>
                    <td>Misc Number</td>
                    <td><input class="two_dig" type="text" id="miscs_input"/></td>
                </tr>
                <tr>
                    <td>Misc Price</td>
                    <td><input class="two_dig" type="text" id="miscs_price_input"/></td>
                </tr>
            </tbody>
        </table>

        <div id="budget_results_holder">

            <input class="button2 new_button" id="calculate" value="Calculate">

            <table id="budget_results">
                <tbody>
                    <tr>
                        <td>Subject Planning</td>
                        <td id="selected_subject_planning"></td>
                        <td id="results_subject_planning"></td>
                    </tr>
                    <tr>
                        <td>Designs</td>
                        <td id="selected_designs"></td>
                        <td id="results_designs"></td>
                    </tr>
                    <tr>
                        <td>Composition Instances</td>
                        <td id="selected_compositions"></td>
                        <td id="results_compositions"></td>
                    </tr>
                    <tr>
                        <td>Templates (Rex Design)</td>
                        <td id="selected_templates"></td>
                        <td id="results_templates"></td>
                    </tr>
                    <tr>
                        <td>Templates (non-Rex Design)</td>
                        <td id="selected_templatesnonrex"></td>
                        <td id="results_templatesnonrex"></td>
                    </tr>
                    <tr>
                        <td>CT Simple</td>
                        <td id="selected_ct_simple"></td>
                        <td id="results_ct_simple"></td>
                    </tr>
                    <tr>
                        <td>CT Complex</td>
                        <td id="selected_ct_complex"></td>
                        <td id="results_ct_complex"></td>
                    </tr>
                    <tr>
                        <td>CT Variations</td>
                        <td id="selected_ct_variations"></td>
                        <td id="results_ct_variations"></td>
                    </tr>
                    <tr>
                        <td>CT Manual</td>
                        <td id="selected_ct_manual"></td>
                        <td id="results_ct_manual"></td>
                    </tr>
                    <tr>
                        <td>Retouched Images L4</td>
                        <td id="selected_level4"></td>
                        <td id="results_level4"></td>
                    </tr>
                    <tr>
                        <td>Retouched Images High Complexity</td>
                        <td id="selected_level3"></td>
                        <td id="results_level3"></td>
                    </tr>
                    <tr>
                        <td>Retouched Images Medium Complexity</td>
                        <td id="selected_level2"></td>
                        <td id="results_level2"></td>
                    </tr>
                    <tr>
                        <td>Retouched Images Standard Complexity</td>
                        <td id="selected_level1"></td>
                        <td id="results_level1"></td>
                    </tr>
                    <tr>
                        <td>Forms</td>
                        <td id="selected_forms"></td>
                        <td id="results_forms"></td>
                    </tr>
                    <tr>
                        <td>Pickups</td>
                        <td id="selected_pickups"></td>
                        <td id="results_pickups"></td>
                    </tr>
                    <tr>
                        <td>Imposed Proofs</td>
                        <td id="selected_imposed"></td>
                        <td id="results_imposed"></td>
                    </tr>
                    <tr>
                        <td>Misc</td>
                        <td id="selected_miscs"></td>
                        <td id="results_miscs"></td>
                    </tr>
                    <tr id="total_cost_row">
                        <td>Total Cost</td>
                        <td></td>
                        <td id="results_total_cost"></td>
                    </tr>
                </tbody>
            </table>

            <span class="label">Budget Name</span> <br/> <input id="billing_name" type="text"/>
            <br/> <br/> <span class="label">Note</span> <br/> <textarea id="billing_note"></textarea>
            <div id="force_create_new_wrap">
                Create new budget entry? <input type="checkbox" id="force_create_new"/>
            </div>
            <br/>
            <input class="button2 new_button" id="save" value="Save">
            <span id="save_budget_result"></span>
            <input class="button2 new_button" id="send_budget_to_hbs" value="Email Budget to HBS">
        </div>
    </div>
</div>
<script type="text/javascript" src="../script/class.Budget.js"></script>
<script type="text/javascript">
    var projects = <?php echo json_encode($projs); ?>;
    var current_budget, selected_project_id;
    $(document).ready(function() {

        $('#project_select').append('<option value="0">Project</option>');
        <?php
            foreach($projects as $project) {
                echo "$('#project_select').append('<option value=\"{$project['id']}\">{$project['code']}</option>'); \n";
            }
        ?>

        function setup_for_new() {

            current_budget = new budget();
            current_budget.project_id = selected_project_id;
            current_budget.project_code = projects[current_budget.project_id]['code'];
            current_budget.set_default_name_box();
            current_budget.get_current_prices();
            current_budget.set_subject_planning_level_box();
        }

        function setup_for_existing(budget_id__) {
            current_budget = new budget();
            current_budget.get_current_prices();
            current_budget.set_subject_planning_level_box();
            current_budget.load_budget(budget_id__);
        }

        $('#calculate').click(function() {
            current_budget.display_totals();
        });

        $('#subject_planning_select').change(function() {
            current_budget.subject_planning_level = $(this).val();
            current_budget.subject_planning_price = current_budget.subject_planning_levels_arr[current_budget.subject_planning_level];
        });

        $('#design_input').change(function() {
            current_budget.designs = $(this).val();
        });

        $('#composition_input').change(function() {
            current_budget.compositions = $(this).val();
        });

        $('#template_input').change(function() {
            current_budget.templates = $(this).val();
        });

        $('#templatenonrex_input').change(function() {
            current_budget.templatesnonrex = $(this).val();
        });

        $('#ct_simple_input').change(function() {
            current_budget.ct_simple = $(this).val();
        });

        $('#ct_complex_input').change(function() {
            current_budget.ct_complex = $(this).val();
        });

        $('#ct_variations_input').change(function() {
            current_budget.ct_variations = $(this).val();
        });

        $('#ct_manual_input').change(function() {
            current_budget.ct_manual = $(this).val();
        });

        $('#level_4_retouching_input').change(function() {
            current_budget.level_4_retouching = $(this).val();
        });

        $('#level_3_retouching_input').change(function() {
            current_budget.level_3_retouching = $(this).val();
        });

        $('#level_2_retouching_input').change(function() {
            current_budget.level_2_retouching = $(this).val();
        });

        $('#level_1_retouching_input').change(function() {
            current_budget.level_1_retouching = $(this).val();
        });

        $('#forms_input').change(function() {
            current_budget.forms = $(this).val();
        });

        $('#pickups_input').change(function() {
            current_budget.pickups = $(this).val();
        });

        $('#miscs_input').change(function() {
            current_budget.miscs = $(this).val();
        });

        $('#miscs_price_input').change(function() {
            current_budget.misc_price = $(this).val();
        });

        $('#imposed_proofs_input').change(function() {
            current_budget.imposed_proofs = $(this).val();
        });

        $('#billing_name').change(function() {
            current_budget.name = $(this).val();
        });

        $('#billing_note').change(function() {
            current_budget.note = $(this).val();
        });

        $('#project_select').change(function() {
            selected_project_id = $(this).val();
            var proj_name = '';
            $.each(projects, function() {
                 if(this.id == selected_project_id) {
                     proj_name = this.name;
                     return false;
                 }
            });
            $('#project_name').html(proj_name);
            $('#inputs').fadeIn();
            $('#budget_results_holder').fadeIn();
            setup_for_new();
            get_billings_for_project();
            current_budget.set_inputs();
            current_budget.display_totals();
        });

        $('#billings_for_project').change(function() {
            setup_for_existing($(this).val());
        });

        $('#save').click(function() {
            current_budget.save_budget();
        });

        function get_billings_for_project() {
            $.ajax({
                type: "POST",
                url: "../includes/class.Billing.php",
                data: "get_billings_for_project="+selected_project_id+"&order_billings_by=name",
                dataType: "json",
                success: function(data) {
                    $('#billings_for_project').empty();
                    if(data.length > 0) {
                        $('#billings_for_project').show();
                        $('#existing_billings').show();
                        $('#billings_for_project').append('<option value="0">Billings</option>');
                        $.each(data, function() {
                            $('#billings_for_project').append('<option value="'+this.id+'">'+this.name+'</option>');
                        });
                    } else {
                        $('#existing_billings').hide();
                        $('#billings_for_project').hide();
                    }
                }
            });
        }

        $('#send_budget_to_hbs').click(function() {
            $.ajax({
                type: "POST",
                url: "../includes/class.Billing.php",
                data: "send_budget_to_hbs="+current_budget.budget_id,
                dataType: "text",
                success: function(data) {
                    $('#send_budget_to_hbs').replaceWith('<span>Email sent</span>');
                }
            });
        });
    });
</script>
<?php include('../includes/footer.php'); ?>