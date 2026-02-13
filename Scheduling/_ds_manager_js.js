var clicked_submit = false;

$(document).ready(function() {
    setup_page_status_leaver_handlers();
    setup_form_submit_handlers();
    setup_date_input_verification_handlers();
    setup_design_notes_handlers();
    setup_disabled_rows();
    setup_dnr_handlers();
    setup_final_approval_auto_update_handlers();
    setup_color_change_on_edit_handlers();

    set_final_approval_if_master_due_is_set();
    disable_solicit_if_cards_for_solicitation_empty();

    setup_manage_designers();

    setupSignoffHandler();
    setupSubsetDesignTaskHandler();
});

function setupSignoffHandler() {
    $('.signoff-input').change(function() {
        var $signOffInput = $(this);
        var $columnErrors = $('.column-error');

        if($signOffInput.is(':checked') && $columnErrors.length) {
            $signOffInput.prop('checked', false);
            alert('Cannot sign-off with errors.');
        }
    });
}

function setupSubsetDesignTaskHandler() {
    $('.subset-design-task-input').change(function() {
        var $input = $(this);
        var $td = $input.closest('td');
        var milestoneId = $input.data('milestone-id');
        var $inputBy = $td.find('.'+milestoneId+'_by');
        $inputBy.val(user.id)
    });
}

function setup_page_status_leaver_handlers() {
    $('#dm_manager_form :input').not('.hide_from_input_watcher_leaver').each(function() {
        var that = $(this);
        that.data('initialValue', get_input_val(that));
    });

    window.onbeforeunload = function(){
        if(!clicked_submit) {
            var msg = 'Are you sure you want to leave the page before saving your changes?';
            var isDirty = false;

            $('#dm_manager_form :input').not('.hide_from_input_watcher_leaver').each(function () {
                var that = $(this);
                if(that.data('initialValue') != get_input_val(that)){
                    isDirty = true;
                }
            });

            if(isDirty == true){
                return msg;
            }
        }
    };
}

function get_input_val($input) {
    var val = $input.val();
    if($input.attr('type') === 'checkbox') {
        if($input.is(':checked')) {
            val = 'on';
        }
        else {
            val = 'off';
        }
    }
    return val;
}

function setup_form_submit_handlers() {
    $('#dm_manager_form').submit(function(e) {
        clicked_submit = true;
        return true;
    });
}

function setup_date_input_verification_handlers() {
    $('.date-input').change(function() {
        var that = $(this);
        var inputted = $.trim(that.val());
        if(inputted) {
            $.get(
                'getFormattedDate.php',
                { date : inputted, format : 'n/j/y' },
                function(result) {
                    that.val(result);

                    if(that.hasClass('design_card_solicitation_date')) {
                        auto_update_final_approval();
                    }
                }
            );
        }
    });
}

function setup_design_notes_handlers() {
    $('.design_notes_show_edit').click(function() {
        var $that_button = $(this);
        var $wrap = $that_button.closest('td');
        $wrap.find('.design_notes_disp').remove();
        $wrap.find('.design_notes').show();
    });

    $('.mastering_notes_show_edit').click(function() {
        var $that_button = $(this);
        var $wrap = $that_button.closest('td');
        $wrap.find('.mastering_notes_disp').remove();
        $wrap.find('.mastering_notes').show();
    });
}

function setup_dnr_handlers() {
    $('.design_not_required').change(function() {
        var that_chk = $(this);
        var that_row = that_chk.closest('tr');
        that_row.removeClass('design_not_required');
        if(that_chk.is(':checked')) {
            that_row.addClass('design_not_required');
        }
        set_disabled_for_row(that_row);
    });
}

function setup_disabled_rows() {
    $('.subset-row').each(function() {
        var that_row = $(this);
        set_disabled_for_row(that_row);
    });
}

function set_disabled_for_row(row) {
    var inputs = row.find('.design_solicit, .design_R1_due_at, .design_R2_due_at, .design_final_approval_due_at, .design_licensor_due_at, .engineering_meeting_due_at, .design_dropped_for_mastering_due_at, .design_dropped_for_eng_due_at');
    var disabled_status = false;

    if(row.hasClass('design_milestone_not_set') || row.hasClass('design_not_required')) {
        disabled_status = true;
    }

    inputs.prop('disabled', disabled_status);
}

function setup_final_approval_auto_update_handlers() {
    $('input.design_solicit').change(function() {
        auto_update_final_approval_row($(this).closest('tr'), true);
    });
}

function auto_update_final_approval() {
    $('tr.subset-row').each(function() {
        auto_update_final_approval_row($(this), false);
    });
}

function auto_update_final_approval_row(that_row, from_specific_row_update) {
    var design_final_approval_due_at = that_row.find('input.design_final_approval_due_at');
    var design_card_solicitation_date_v = $('input.design_card_solicitation_date').val();
    var design_solicit = that_row.find('input.design_solicit');

    if(design_solicit.first().is(':checked') &&
        design_card_solicitation_date_v &&
        ((!design_final_approval_due_at.val()) || (design_card_solicitation_date_v != design_final_approval_due_at.val() && from_specific_row_update && confirm('Would you like to overwrite the current final approval date with the Cards for Solicitation date?')))) {
        design_final_approval_due_at.val(design_card_solicitation_date_v);
    }

    if(design_card_solicitation_date_v) {
        design_solicit.prop('disabled', false);
    }
}

function set_final_approval_if_master_due_is_set() {
    $('tr.subset-row').each(function() {
        var that_row = $(this);
        var design_master_due_date = that_row.data('designmasterduedate');
        if(design_master_due_date) {
            var design_final_approval_due_at = that_row.find('input.design_final_approval_due_at');
            if(!design_final_approval_due_at.val()) {
                var dm_due_date = new Date(design_master_due_date);
                dm_due_date.setDate(dm_due_date.getDate() - 14);

                design_final_approval_due_at.val((dm_due_date.getMonth()+1)+'/'+dm_due_date.getDate()+'/'+dm_due_date.getFullYear().toString().substr(2,2));
            }
        }
    });
}

function disable_solicit_if_cards_for_solicitation_empty() {
    var design_card_solicitation_date_v = $('input.design_card_solicitation_date').val();
    if(!design_card_solicitation_date_v) {
        $('tr.subset-row').each(function() {
            var that_row = $(this);
            that_row.find('input.design_solicit').prop('disabled', true);
        });
    }
}

function setup_manage_designers() {
    $('.view_edit_designers').click(function(e) {
        e.preventDefault();
        var subset_id = $(this).closest('tr').attr('id').split('_').pop();
        show_designer_load_out(subset_id);
        return false;
    });
}

function show_designer_load_out(subset_id) {
    $.getJSON(
        'designScheduleHelper.php',
        { get_subset_designers_load_out: 1, subset_id: subset_id },
        display_designer_load_out
    );
}

function display_designer_load_out(load_out) {
    var $wrap = $('#designer_role_popup');
    var $tbl = $wrap.find('.drp_panel_tbl');
    var $tbody = $tbl.find('tbody');
    $tbody.empty();

    $wrap.find('.drp_project_code').text(load_out.project.code);
    $wrap.find('.drp_component').text(load_out.component.name);
    $wrap.find('.drp_subset').text(load_out.subset.name);

    $.each(load_out.subset_panels, function() {
        var $row = $('<tr />');
        $row.append('<td>'+this.panel_code+'</td>');
        $row.append(getDesignersTd(load_out, this.id));
        $tbody.append($row);
    });

    $.fancybox.open($wrap, {
        minWidth: 320
    });
}

function getDesignersTd(load_out, subset_panel_id) {
    var $designer_td = $('<td />');

    $.each(load_out.subset_panels[subset_panel_id].role_designers, function() {
        var $designer_div = $('<div class="designer-wrap" />');
        $designer_div.append(this['_roleDesigner'].first_name +' '+ this['_roleDesigner'].last_name);
        $designer_div.append(' <img src="../images/red_x.png" data-del-role-designer-id="'+this.id+'" data-subset-panel-id="'+subset_panel_id+'" onclick="delete_role_designer(this)" class="drp_delete_designer"/>')
        $designer_td.append($designer_div);
    });

    $designer_td.append(get_designer_select_for_panel(load_out, subset_panel_id))

    return $designer_td;
}

function get_designer_select_for_panel(load_out, subset_panel_id) {
    var $sel = $('<select data-subset-panel-id="'+subset_panel_id+'" class="designer_panel_sel" onchange="add_designer(this)" />');
    $sel.append('<option value=""></option>');
    $.each(load_out.designers, function() {
        if(!load_out.subset_panels[subset_panel_id].role_designers.hasOwnProperty(this.id)) {
            $sel.append('<option value="'+this.id+'">'+this.name+'</option>');
        }
    });
    return $sel;
}

function add_designer(sel) {
    var $that_sel = $(sel);
    var designer_user_id = $that_sel.val();
    var subset_panel_id = $that_sel.data('subset-panel-id');

    if(!designer_user_id) {
        alert('Please select a designer.');
        return;
    }

    if(!subset_panel_id) {
        alert('Error finding panel.');
        return;
    }

    $.post(
        'designScheduleHelper.php',
        {
            assign_subset_panel_designer: 1,
            subset_panel_id: subset_panel_id,
            role_designer: designer_user_id,
            updated_by: user.id
        },
        function(load_out) {
            setDesignersTd($that_sel.closest('td'), load_out, subset_panel_id);
            update_subset_row(load_out);
        },
        'json'
    )
}

function delete_role_designer(button) {
    var $that_button = $(button);
    var role_designer_id = $that_button.data('del-role-designer-id');

    $.post(
        'designScheduleHelper.php',
        {
            delete_subset_panel_designer: role_designer_id,
            updated_by: user.id
        },
        function(load_out) {
            if(load_out) {
                if(load_out.hasOwnProperty('messages') && load_out.messages.length) {
                    alert(load_out.messages.join('\n'));
                }
                setDesignersTd($that_button.closest('td'), load_out, $that_button.data('subset-panel-id'));
                update_subset_row(load_out);
            }
        },
        'json'
    )
}

function setDesignersTd($inTd, load_out, subset_panel_id) {
    $td = getDesignersTd(load_out, subset_panel_id);
    $inTd.replaceWith($td);
}

function update_subset_row(load_out) {
    var $row = $('#dssubrowid_'+load_out.subset.id);
    $row.find('.sub-assigned-initials').html(load_out.subset.designers_panel_initials);
}

function setup_color_change_on_edit_handlers() {
    $('.color-change-on-edit').change(function() {
        var $that = $(this);
        $that.addClass('design-task-edited-field');
    });
}