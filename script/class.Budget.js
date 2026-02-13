function budget() {
    this.budget_id = 0;
    this.name = '';
    this.note = '';
    this.project_id = 0;
    this.project_code = '';
    this.subject_planning_level = '';
    this.subject_planning_price = 0;
    this.designs = 0;
    this.design_price = 0;
    this.design_cost = 0;
    this.compositions = 0;
    this.composition_price = 0;
    this.composition_cost = 0;
    this.templates = 0;
    this.template_price = 0;
    this.template_cost = 0;
    this.templatesnonrex = 0;
    this.templatenonrex_price = 0;
    this.templatenonrex_cost = 0;

    this.ct_simple = 0;
    this.ct_simple_price = 0;
    this.ct_simple_cost = 0;

    this.ct_complex = 0;
    this.ct_complex_price = 0;
    this.ct_complex_cost = 0;

    this.ct_variations = 0;
    this.ct_variations_price = 0;
    this.ct_variations_cost = 0;

    this.ct_manual = 0;
    this.ct_manual_price = 0;
    this.ct_manual_cost = 0;

    this.level_4_retouching = 0;
    this.level_4_price = 0;
    this.level_4_cost = 0;
    this.level_3_retouching = 0;
    this.level_3_price = 0;
    this.level_3_cost = 0;
    this.level_2_retouching = 0;
    this.level_2_price = 0;
    this.level_2_cost = 0;
    this.level_1_retouching = 0;
    this.level_1_price = 0;
    this.level_1_cost = 0;

    this.forms = 0;
    this.form_price = 0;
    this.form_cost = 0;
    this.pickups = 0;
    this.pickup_price = 0;
    this.pickup_cost = 0;
    this.miscs = 0;
    this.misc_price = 0;
    this.misc_cost = 0;
    this.imposed_proofs= 0;
    this.imposed_price = 0;
    this.imposed_cost = 0;
    this.total_cost = 0;
    this.subject_planning_levels_arr = [];

    this.get_totals = function() {
        this.total_cost = 0;
        this.total_cost += this.subject_planning_price;
        this.design_cost = this.designs * this.design_price;
        this.total_cost += this.design_cost;
        this.composition_cost = this.compositions * this.composition_price;
        this.total_cost += this.composition_cost;
        this.template_cost = this.templates * this.template_price;
        this.total_cost += this.template_cost;
        this.templatenonrex_cost = this.templatesnonrex * this.templatenonrex_price;
        this.total_cost += this.templatenonrex_cost;

        this.level_4_cost = this.level_4_retouching * this.level_4_price;
        this.total_cost += this.level_4_cost;

        this.ct_simple_cost = this.ct_simple * this.ct_simple_price;
        this.total_cost += this.ct_simple_cost;

        this.ct_complex_cost = this.ct_complex * this.ct_complex_price;
        this.total_cost += this.ct_complex_cost;

        this.ct_variations_cost = this.ct_variations * this.ct_variations_price;
        this.total_cost += this.ct_variations_cost;

        this.ct_manual_cost = this.ct_manual * this.ct_manual_price;
        this.total_cost += this.ct_manual_cost;

        this.level_3_cost = this.level_3_retouching * this.level_3_price;
        this.total_cost += this.level_3_cost;
        this.level_2_cost = this.level_2_retouching * this.level_2_price;
        this.total_cost += this.level_2_cost;
        this.level_1_cost = this.level_1_retouching * this.level_1_price;
        this.total_cost += this.level_1_cost;
        this.form_cost = this.forms * this.form_price;
        this.total_cost += this.form_cost;
        this.pickup_cost = this.pickups * this.pickup_price;
        this.total_cost += this.pickup_cost;
        this.misc_cost = this.miscs * this.misc_price;
        this.total_cost += this.misc_cost;
        this.imposed_cost = this.imposed_proofs * this.imposed_price;
        this.total_cost += this.imposed_cost;
    }

    this.display_totals = function() {

        this.get_totals();
        $('#selected_subject_planning').html(this.subject_planning_level);
        $('#results_subject_planning').html(this.subject_planning_price);
        $('#selected_designs').html(this.designs);
        $('#results_designs').html(this.design_cost);
        $('#selected_compositions').html(this.compositions);
        $('#results_compositions').html(this.composition_cost);
        $('#selected_templates').html(this.templates);
        $('#results_templates').html(this.template_cost);
        $('#selected_templatesnonrex').html(this.templatesnonrex);
        $('#results_templatesnonrex').html(this.templatenonrex_cost);

        $('#selected_level4').html(this.level_4_retouching);
        $('#results_level4').html(this.level_4_cost);

        $('#selected_ct_simple').html(this.ct_simple);
        $('#results_ct_simple').html(this.ct_simple_cost);

        $('#selected_ct_complex').html(this.ct_complex);
        $('#results_ct_complex').html(this.ct_complex_cost);

        $('#selected_ct_variations').html(this.ct_variations);
        $('#results_ct_variations').html(this.ct_variations_cost);

        $('#selected_ct_manual').html(this.ct_manual);
        $('#results_ct_manual').html(this.ct_manual_cost);

        $('#selected_level3').html(this.level_3_retouching);
        $('#results_level3').html(this.level_3_cost);

        $('#selected_level2').html(this.level_2_retouching);
        $('#results_level2').html(this.level_2_cost);
        $('#selected_level1').html(this.level_1_retouching);
        $('#results_level1').html(this.level_1_cost);
        $('#selected_forms').html(this.forms);
        $('#results_forms').html(this.form_cost);
        $('#selected_pickups').html(this.pickups);
        $('#results_pickups').html(this.pickup_cost);
        $('#selected_miscs').html(this.miscs);
        $('#results_miscs').html(this.misc_cost);
        $('#selected_imposed').html(this.imposed_proofs);
        $('#results_imposed').html(this.imposed_cost);
        $('#results_total_cost').html(this.total_cost);

        this.format_to_money();
    }

    this.format_to_money = function() {
        $('#results_subject_planning').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_designs').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_compositions').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_templates').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_templatesnonrex').formatCurrency({ roundToDecimalPlace:0 });

        $('#results_level4').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_ct_simple').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_ct_complex').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_ct_variations').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_ct_manual').formatCurrency({ roundToDecimalPlace:0 });

        $('#results_level3').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_level2').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_level1').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_forms').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_pickups').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_miscs').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_imposed').formatCurrency({ roundToDecimalPlace:0 });
        $('#results_total_cost').formatCurrency({ roundToDecimalPlace:0 });
    }

    this.get_current_prices = function() {
        var dt;

        $.ajax({
            type: "POST",
            url: "../includes/class.Billing.php",
            data: "get_current_prices=1",
            dataType: "json",
            async: false,
            success: function(data) {
                dt = data;
            }
        });

        this.design_price = parseInt(dt.design_price);
        this.composition_price = parseInt(dt.composition_price);
        this.template_price = parseInt(dt.template_price);
        this.templatenonrex_price = parseInt(dt.templatenonrex_price);

        this.level_4_price = parseInt(dt.level_4_price);
        this.ct_simple_price = parseInt(dt.ct_simple_price);
        this.ct_complex_price = parseInt(dt.ct_complex_price);
        this.ct_variations_price = parseInt(dt.ct_variations_price);
        this.ct_manual_price = parseInt(dt.ct_manual_price);

        this.level_3_price = parseInt(dt.level_3_price);
        this.level_2_price = parseInt(dt.level_2_price);
        this.level_1_price = parseInt(dt.level_1_price);
        this.form_price = parseInt(dt.form_price);
        this.pickup_price = parseInt(dt.pickup_price);
        this.imposed_price = parseInt(dt.imposed_price);
        this.subject_planning_levels_arr = dt.subject_planning_levels;
    }

    this.set_subject_planning_level_box = function() {
        $('#subject_planning_select').empty();
        $('#subject_planning_select').append('<option value="0">Level</option>');
        $.each(this.subject_planning_levels_arr, function(k,v) {
             $('#subject_planning_select').append('<option value="'+k+'">'+k+'</option>');
        });
    }

    this.save_budget = function() {
        var arr = {};
        if($('#force_create_new').is(':checked')) {
            this.budget_id = 0;
        }
        arr['id'] = this.budget_id;
        arr['name'] = this.name;
        arr['note'] = this.note;
        arr['project_id'] = this.project_id;
        arr['subject_planning_level'] = this.subject_planning_level;
        arr['subject_planning_price'] = this.subject_planning_price;
        arr['designs'] = this.designs;
        arr['design_price'] = this.design_price;
        arr['compositions'] = this.compositions;
        arr['composition_price'] = this.composition_price;
        arr['templates'] = this.templates;
        arr['template_price'] = this.template_price;
        arr['templatesnonrex'] = this.templatesnonrex;
        arr['templatenonrex_price'] = this.templatenonrex_price;

        arr['ct_simple'] = this.ct_simple;
        arr['ct_complex'] = this.ct_complex;
        arr['ct_variations'] = this.ct_variations;
        arr['ct_manual'] = this.ct_manual;

        arr['ct_simple_price'] = this.ct_simple_price;
        arr['ct_complex_price'] = this.ct_complex_price;
        arr['ct_variations_price'] = this.ct_variations_price;
        arr['ct_manual_price'] = this.ct_manual_price;

        arr['level_4_retouching'] = this.level_4_retouching;
        arr['level_4_price'] = this.level_4_price;
        arr['level_3_retouching'] = this.level_3_retouching;
        arr['level_3_price'] = this.level_3_price;
        arr['level_2_retouching'] = this.level_2_retouching;
        arr['level_2_price'] = this.level_2_price;
        arr['level_1_retouching'] = this.level_1_retouching;
        arr['level_1_price'] = this.level_1_price;
        arr['forms'] = this.forms;
        arr['form_price'] = this.form_price;
        arr['pickups'] = this.pickups;
        arr['pickup_price'] = this.pickup_price;
        arr['miscs'] = this.miscs;
        arr['misc_price'] = this.misc_price;
        arr['imposed_proofs'] = this.imposed_proofs;
        arr['imposed_price'] = this.imposed_price;

        if(typeof budget_page_type !== 'undefined' && budget_page_type == 'data_budget_analysis') {
            arr['data_budget_analysis'] = 1;
        }

        var a = JSON.stringify(arr);
        var dt;

        $.ajax({
            type: "POST",
            url: "../includes/class.Billing.php",
            data: "save_budget="+a,
            dataType: "json",
            async: false,
            success: function(data) {
                //console.log(data);
                dt = data;
            }
        });

        if(!this.budget_id) {
            this.budget_id = parseInt(dt.id);
        }

        $('#existing_billings').show();
        $('#billings_for_project').show();
        if($('#billings_for_project option[value='+this.budget_id+']').length == 0)
            $('#billings_for_project').append('<option value="'+this.budget_id+'">'+this.name+'</option>');

        $('#send_budget_to_hbs').fadeIn();

        if(typeof budget_page_type !== 'undefined' && budget_page_type == 'data_budget_analysis') {
            $('#save_budget_result').html('<a href="budgetStatusDataBudgetAnalysis.php?project_code='+this.project_code+'">View Analysis</a>');
        } else {
            $('#save_budget_result').html('Saved').fadeIn(2800, function() {
                $(this).fadeOut(2800);
            });
        }
    }

    this.set_inputs = function() {
        $('#design_input').val(this.designs);
        $('#composition_input').val(this.compositions);
        $('#template_input').val(this.templates);
        $('#templatenonrex_input').val(this.templatesnonrex);

        $('#ct_simple_input').val(this.ct_simple);
        $('#ct_complex_input').val(this.ct_complex);
        $('#ct_variations_input').val(this.ct_variations);
        $('#ct_manual_input').val(this.ct_manual);

        $('#level_4_retouching_input').val(this.level_4_retouching);
        $('#level_3_retouching_input').val(this.level_3_retouching);
        $('#level_2_retouching_input').val(this.level_2_retouching);
        $('#level_1_retouching_input').val(this.level_1_retouching);
        $('#forms_input').val(this.forms);
        $('#pickups_input').val(this.pickups);
        $('#miscs_input').val(this.miscs);
        $('#miscs_price_input').val(this.misc_price);
        $('#imposed_proofs_input').val(this.imposed_proofs);
        $('#billing_name').val(this.name);
        $('#billing_note').val(this.note);

        if(this.subject_planning_level == '')
            $('#subject_planning_select option[value=0]').attr('selected', 'selected');
        else
            $('#subject_planning_select option[value='+this.subject_planning_level+']').attr('selected', 'selected');
    }

    this.load_defaults = function(current_numbers_, selected_project_id_, _selected_project_code, current_defaults) {
        var dt;

        if(current_defaults && current_defaults !== false) {
            dt = current_defaults;
        } else {
            $.ajax({
                type: "POST",
                url: "../includes/class.Billing.php",
                data: "get_current_prices=1",
                dataType: "json",
                async: false,
                success: function(data) {
                    dt = data;
                }
            });
        }

        this.budget_id = 0;
        this.name = "Default";
        this.note = "Current numbers / Default costs";
        this.project_id = selected_project_id_;
        this.project_code = _selected_project_code;

        this.subject_planning_level = 0;
        this.subject_planning_price = 0;
        this.subject_planning_levels_arr[this.subject_planning_level] = 0;
        this.designs = parseInt(current_numbers_.current_designs);
        this.compositions = parseInt(current_numbers_.current_compositions);
        this.templatesnonrex = parseInt(current_numbers_.current_templatesnonrex);
        this.templates = parseInt(current_numbers_.current_templates);

        this.ct_simple = parseInt(current_numbers_.num_templates_simple);
        this.ct_complex = parseInt(current_numbers_.num_templates_complex);
        this.ct_variations = parseInt(current_numbers_.num_templates_variations);
        this.ct_manual = parseInt(current_numbers_.num_templates_manual);

        this.level_4_retouching = parseInt(current_numbers_.current_level4);
        this.level_3_retouching = parseInt(current_numbers_.current_level3);
        this.level_2_retouching = parseInt(current_numbers_.current_level2);
        this.level_1_retouching = parseInt(current_numbers_.current_level1);
        this.forms = parseInt(current_numbers_.current_forms);
        this.pickups = parseInt(current_numbers_.current_pickups);
        this.miscs = parseInt(current_numbers_.current_miscs);
        this.imposed_proofs = parseInt(current_numbers_.current_imposed);

        this.design_price = parseInt(0);
        this.composition_price = parseInt(dt.composition_price);
        this.template_price = parseInt(0);
        this.templatenonrex_price = parseInt(0);

        this.ct_simple_price = parseInt(dt.ct_simple_price);
        this.ct_complex_price = parseInt(dt.ct_complex_price);
        this.ct_variations_price = parseInt(dt.ct_variations_price);
        this.ct_manual_price = parseInt(dt.ct_manual_price);

        this.level_4_price = parseInt(dt.level_4_price);
        this.level_3_price = parseInt(dt.level_3_price);
        this.level_2_price = parseInt(dt.level_2_price);
        this.level_1_price = parseInt(dt.level_1_price);
        this.form_price = parseInt(dt.form_price);
        this.pickup_price = parseInt(dt.pickup_price);
        this.misc_price = parseInt(0);
        this.imposed_price = parseInt(dt.imposed_price);
    }

    this.get_current_numbers = function(project_id) {
        var nums;

        $.ajax({
            type: "POST",
            url: "class.CurrentBudgetNumbers.php",
            data: "get_current_budget_numbers="+project_id,
            dataType: "json",
            async: false,
            success: function(data) {
                nums = data.numbers;
            }
        });

        return nums;
    }

    this.load_budget = function(budget_id_) {
        var dt;

        $.ajax({
            type: "POST",
            url: "../includes/class.Billing.php",
            data: "load_budget="+budget_id_,
            dataType: "json",
            async: false,
            success: function(data) {
                dt = data;
            }
        });

        this.budget_id = parseInt(dt.id);
        this.name = dt.name;
        if(!$.trim(dt.note)) {
            this.note = 'No note provided';
        } else {
            this.note = dt.note;
        }
        this.project_id = parseInt(dt.project_id);
        this.project_code = projects[this.project_id]['code'];

        this.subject_planning_level = dt.subject_planning_level;
        this.subject_planning_price = parseInt(dt.subject_planning_price);
        this.subject_planning_levels_arr[this.subject_planning_level] = this.subject_planning_price;
        this.designs = parseInt(dt.designs);
        this.compositions = parseInt(dt.compositions);
        this.templatesnonrex = parseInt(dt.templatesnonrex);
        this.templates = parseInt(dt.templates);

        this.ct_simple = parseInt(dt.ct_simple);
        this.ct_complex = parseInt(dt.ct_complex);
        this.ct_variations = parseInt(dt.ct_variations);
        this.ct_manual = parseInt(dt.ct_manual);

        this.level_4_retouching = parseInt(dt.level_4_retouching);
        this.level_3_retouching = parseInt(dt.level_3_retouching);
        this.level_2_retouching = parseInt(dt.level_2_retouching);
        this.level_1_retouching = parseInt(dt.level_1_retouching);
        this.forms = parseInt(dt.forms);
        this.pickups = parseInt(dt.pickups);
        this.miscs = parseInt(dt.miscs);
        this.imposed_proofs = parseInt(dt.imposed_proofs);

        this.design_price = parseInt(dt.design_price);
        this.composition_price = parseInt(dt.composition_price);
        this.template_price = parseInt(dt.template_price);
        this.templatenonrex_price = parseInt(dt.templatenonrex_price);

        this.ct_simple_price = parseInt(dt.ct_simple_price);
        this.ct_complex_price = parseInt(dt.ct_complex_price);
        this.ct_variations_price = parseInt(dt.ct_variations_price);
        this.ct_manual_price = parseInt(dt.ct_manual_price);

        this.level_4_price = parseInt(dt.level_4_price);
        this.level_3_price = parseInt(dt.level_3_price);
        this.level_2_price = parseInt(dt.level_2_price);
        this.level_1_price = parseInt(dt.level_1_price);
        this.form_price = parseInt(dt.form_price);
        this.pickup_price = parseInt(dt.pickup_price);
        this.misc_price = parseInt(dt.misc_price);
        this.imposed_price = parseInt(dt.imposed_price);

        this.set_inputs();
        this.display_totals();
        $('#send_budget_to_hbs').fadeIn();
        $('#force_create_new_wrap').show();
    }

    this.set_default_name_box = function() {
        var date = new Date();
        this.name = this.project_code+'_Budget_'+date.getDate()+'_'+month_names[date.getMonth()]+'_'+date.getFullYear();
        $('#billing_name').val(this.name);
    }
}