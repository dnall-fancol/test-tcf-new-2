var ps_container_filtered = false;

$('.dispute_task').live('change', function() {
    var task_wrap = $(this);

    if(!task_wrap.is(':checked'))
        return;

    var pg_info_id = task_wrap.parent().parent().find('.milestoneinfoholder').attr('id');
    var pg_info_arr = pg_info_id.split('_');
    var proofgroup_milestone_id = pg_info_arr[3];

    var popup_html = $('<div/>')
        .append('<input type="hidden" id="proofgroup_milestone_id_" value="'+proofgroup_milestone_id+'"/>')
        .append('<input type="hidden" id="milestone_info_id_" value="'+pg_info_id+'"/>')
        .append('Add a dispute note: <br/>')
        .append('<textarea id="dispute_note_"></textarea>')
        .append("<a href='javascript:;' class='button2' id='submit_dispute_task'>Dispute</a>");

    $.fancybox(
        popup_html.html(),
        {
            'autoDimensions'	: false,
            'width'         	: 250,
            'height'        	: 150
        }
    );
});

function setup_ps_container() {
    setup_sort_container_table();
    setup_filters_on_ps_container();
}

function setup_sort_container_table() {
    var ps_cont = $("#ps_container_table");

    if(ps_cont.find('tbody').find('tr').length > 0) {
        ps_cont.tablesorter({
            sortList: [[1,1], [3,0], [0,0]]
        });
    }
}

$('.supplied_complete_column').click(function() {
    flip_supplied_required_percent_col('supplied_required');
});

$('.percent_column').click(function() {
    flip_supplied_required_percent_col('percent');
});

$('.percent_column_wrap').click(function() {
    flip_supplied_required_percent_col('percent');
});

$('.supplied_complete_wrap').click(function() {
    flip_supplied_required_percent_col('supplied_required');
});

function flip_supplied_required_percent_col(class_type_calling) {
    if(class_type_calling == 'percent') {
        $('.supplied_complete_column').show();
        $('.supplied_complete_wrap').show();
        $('.percent_column').hide();
        $('.percent_column_wrap').hide();
    } else if(class_type_calling == 'supplied_required') {
        $('.percent_column').show();
        $('.percent_column_wrap').show();
        $('.supplied_complete_column').hide();
        $('.supplied_complete_wrap').hide();
    }
}

function g_user_initial(user_a) {
    return user_a['first_name'].substring(0, 1) + '. ' + user_a['last_name'];
}

function getUserIdsViewing() {
    var viewing = [user_id];

    if(typeof users_viewing !== 'undefined') {
        viewing = users_viewing;
    }

    return viewing;
}

function setup_filters_on_ps_container() {
    if(typeof user_id === 'undefined' && typeof users_viewing === 'undefined')
        return;

    var ps_cont_body = $("#ps_container_table").find('tbody');
    var num_assigned_to_user = 0;

    $.each(getUserIdsViewing(), function(index, userId) {
        var proofs_assigned_to_user = ps_cont_body.find('.psassignedtouserid_'+userId);
        num_assigned_to_user += proofs_assigned_to_user.length;
    });

    var filter_wrap = $('#ps_cotainer_filter_wrap');

    var assigned_num_text = $('<span>Selected users have '+num_assigned_to_user+' related proof(s) assigned.</span>');

    if(num_assigned_to_user > 0) {
        assigned_num_text.append(' <span id="filter_assigned_to_user">Show</span>');
    }

    filter_wrap.append(assigned_num_text);
}

$('#filter_assigned_to_user').live('click', function() {
    var all_rows = $('.ps_container_row');
    all_rows.hide();

    $.each(getUserIdsViewing(), function(index, userId) {
        $('.ps_container_row.psassignedtouserid_'+userId).show();
    });

    set_ps_container_filtered();
});

function set_ps_container_filtered() {
    ps_container_filtered = true;
    var filter_wrap = $('#ps_cotainer_filter_wrap');
    var remove_filter_button = $('#remove_ps_container_filters');

    if(remove_filter_button.length == 0)
        filter_wrap.append('<span title="Reset filters" id="remove_ps_container_filters"><img src="../images/delete.png" /></span>');
}

$('#remove_ps_container_filters').live('click', function() {
    ps_container_filtered = false;
    $('.ps_container_row').show();
    $(this).remove();
});

$('#submit_dispute_task').live('click', function() {
    var dispute_arr = {};
    dispute_arr.proofgroup_milestone_id = $('#proofgroup_milestone_id_').val();
    dispute_arr.disputed_by = user_id;
    dispute_arr.disputed_note = $('#dispute_note_').val();

    dispute_arr = encodeURIComponent(JSON.stringify(dispute_arr));

    var info_id_ = $('#milestone_info_id_').val();

    $.ajax({
        type: 'POST',
        url: '../Scheduling/requestHandler.php',
        data: 'dispute='+dispute_arr,
        dataType: 'json',
        success: function(data) {
            //console.log(data);
            $('#'+info_id_).parent().find('.dispute_task').replaceWith(data.user_assigned_to.first_name + ' ' + data.user_assigned_to.last_name + ' to follow up');
        }
    });

    $.fancybox.close();
});

function make_text_class_ready(name) {
    return name.replace(/[^a-z0-9]/g, function(s) {
        var c = s.charCodeAt(0);
        if (c == 32) return '-';
        if (c >= 65 && c <= 90) return '_' + s.toLowerCase();
        return '__' + ('000' + c.toString(16)).slice(-4);
    });
}

function add_dispute_task_links(compile_filter_info) {
    if(typeof compile_filter_info === "undefined") var compile_filter_info = true;
    var milestones_in_request = {};
    var project_codes_in_request = {};

    if(typeof any_id_object === "undefined" || !any_id_object) any_id_object = $('#anyid');
    if(typeof any_id_object_tbody === "undefined" || !any_id_object_tbody) any_id_object_tbody = any_id_object.find('tbody');
    if(typeof any_id_object_tbody_rows === "undefined" || !any_id_object_tbody_rows) any_id_object_tbody_rows = any_id_object_tbody.find('tr');

    var thead_row = any_id_object.find('thead > tr').first();
    var num_cols_th = thead_row.find('th').length;

    if(typeof is_topps_coord !== 'undefined' && is_topps_coord)
        var show_dispute_column = false;
    else
        var show_dispute_column = true;

    if(show_dispute_column)
        thead_row.append('<th class="dispute_column" title="Mark this if you believe the task is complete. Prod Coord will review.">Complete?</th>');

    any_id_object_tbody_rows.each(function() {
        var tr_obj = $(this);
        var row_is_visible = tr_obj.is(':visible');
        var num_col_diff = num_cols_th - tr_obj.find('td').length;
        var tds_to_app = '';
        var task_id_wrap = null;

        if(num_col_diff) {
            for(var ii=0; ii<num_col_diff;ii++)
                tds_to_app += '<td></td>';
        }

        if(row_is_visible && compile_filter_info) {
            task_id_wrap = tr_obj.find('.milestoneinfoholder');
            var milestone_name_txt = task_id_wrap.find('.milestone_name_txt').text();
            var class_ready = make_text_class_ready(milestone_name_txt);
            tr_obj.addClass(class_ready);
            milestones_in_request[class_ready] = {
                'name_text' : milestone_name_txt,
                'class_text' : class_ready
            };

            var project_code_td = tr_obj.find('.project_code_td');
            var project_code_ = project_code_td.text();
            project_codes_in_request[project_code_] = project_code_;
            tr_obj.addClass(project_code_);
        }

        if(show_dispute_column) {
            var to_append = '';
            if(task_id_wrap === null) task_id_wrap = tr_obj.find('.milestoneinfoholder');

            if(task_id_wrap.length == 0) {
                to_append = '';
            } else if(task_id_wrap.hasClass('manual_closed')) {
                to_append = 'Closed';
            } else if(task_id_wrap.hasClass('disputed')) {
                var dispute_nm_wrap = task_id_wrap.find('.dispute_assigned_to_name_str');
                if(dispute_nm_wrap.length > 0) {
                    to_append = dispute_nm_wrap.text();
                } else {
                    to_append = 'Disputed';
                }
            } else {
                var task_info_arr = task_id_wrap.attr('id').split('_');

                if(task_id_wrap.hasClass('inactive') || !task_info_arr[1] || !task_info_arr[2] || !task_info_arr[3])
                    to_append = '';
                else if(task_info_arr[1] == user_id) {
                    to_append = '<input type="checkbox" title="Mark this if you believe the task is complete. Prod Coord will review." class="dispute_task"/>';

                    var past_due_wrap = tr_obj.find('.past_due');

                    if(past_due_wrap.length > 0 && tr_obj.find('.open_message').length == 0)
                        past_due_wrap.after('<img class="open_message" src="../ProofReviewCenter/img/add.png"/>');
                }
            }

            tds_to_app += '<td class="dispute_column">'+to_append+'</td>';
        }

        tr_obj.append(tds_to_app);
    });

    if(compile_filter_info) {
        var milestone_filter_ = $('.milestone_filter.prepress');
        var project_filter_ = $('.project_filter.prepress');

        milestone_filter_.append('<option value="">Milestones</option>');
        // sort the milestone filters
        var keys = [];
        for (var key in milestones_in_request) {
          if (milestones_in_request.hasOwnProperty(key)) {
            keys.push(key);
          }
        }
        keys.sort ();
        for (i in keys) {
          var key = keys[i];
          var value = milestones_in_request[key];
          milestone_filter_.append('<option value="'+value.class_text+'">'+value.name_text+'</option>');
        }
        // end milestone filter sort

        project_filter_.append('<option value="">Projects</option>');
        // sort the project filters
        var keys = [];
        for (var key in project_codes_in_request) {
          if (project_codes_in_request.hasOwnProperty(key)) {
            keys.push(key);
          }
        }
        keys.sort ();
        for (i in keys) {
          var key = keys[i];
          var value = project_codes_in_request[key];
          project_filter_.append('<option value="'+value+'">'+value+'</option>');
        }
        // end project filter sort
    }
}

function reset_filters() {
    $('.project_filter.prepress').val('');
    $('.milestone_filter.prepress').val('');
}

$('.project_filter.prepress').change(set_filters);
$('.milestone_filter.prepress').change(set_filters);

function set_filters() {
    var $that = $(this);
    var wrapper = $('#'+$that.attr('data-targetid'));
    $('.showHideDiv').not('#hide_show_row').replaceWith(get_show_all_link());
    var table_body = wrapper.find('tbody');
    table_body.find('tr').hide();

    var mile_class_to_filter = $('.milestone_filter.prepress').val();
    var proj_class_to_filter = $('.project_filter.prepress').val();
    var filter_str = '';

    if(mile_class_to_filter)
        filter_str += '.'+mile_class_to_filter;

    if(proj_class_to_filter)
        filter_str += '.'+proj_class_to_filter;

    if(filter_str) {
        table_body.find('tr.'+filter_str).not('.hidden_on_start').show();
    } else {
        table_body.find('tr').not('.hidden_on_start').show();
    }

    /*var $all_design_task_rows = $('tr.design_task_row');
    $all_design_task_rows.show();

    $all_design_task_rows.each(function() {
        var $row = $(this);
        if(proj_class_to_filter) {
            if($row.attr('data-projectcode') != proj_class_to_filter) {
                $row.hide();
            }
        }
    });*/
}

$('#submit_note_').live('click', function() {
    var note_arr = {};
    var pgm_id = $('#proofgroup_milestone_id_note').val();
    note_arr.proofgroup_milestone_id = pgm_id;
    note_arr.disputed_by = user_id;
    note_arr.disputed_note = $('#cant_complete_note').val();

    note_arr = encodeURIComponent(JSON.stringify(note_arr));

    var info_id_ = $('#milestone_info_id_note').val();

    $.ajax({
        type: 'POST',
        url: '../Scheduling/requestHandler.php',
        data: 'add_note='+note_arr,
        dataType: 'text',
        success: function(data) {
            if(info_id_)
                $('#'+info_id_).parent().find('.open_message').addClass('message_opened').attr('src', '../images/comment.png');
        }
    });

    $.fancybox.close();
});

function show_proofgroup_note_popup(proofgroup_milestone_id, pg_info_id, notes) {
    var popup_html = $('<div/>');

    $.each(notes, function() {
        popup_html.append('<div class="proofgroup_note_display">'+this.note_display+'</div>');
    });

    var add_a_note_wrap = $('<div class="add_a_proofgroup_note_wrapper"></div>')
        .append('Note: <br/>')
        .append('<textarea id="cant_complete_note"></textarea>')
        .append("<a href='javascript:;' class='button2' id='submit_note_'>Submit Note</a>");

    popup_html
        .append('<input type="hidden" id="proofgroup_milestone_id_note" value="'+proofgroup_milestone_id+'"/>')
        .append('<input type="hidden" id="milestone_info_id_note" value="'+pg_info_id+'"/>')
        .append(add_a_note_wrap);

    $.fancybox(
        popup_html.html(),
        {
            'autoDimensions'	: false,
            'width'         	: 500,
            'height'        	: 450
        }
    );
}

$('.open_message').live('click', function() {
    var task_wrap = $(this);
    var schedule_page_file_name_ = (typeof schedule_page_file_name !== 'undefined') ? schedule_page_file_name : null;

    if(schedule_page_file_name_ && schedule_page_file_name_ == 'projectScheduleStatus') {
        var pg_info_id = '';
        var proofgroup_milestone_id = task_wrap.attr('id').split('_').pop();
    } else {
        var pg_info_id = task_wrap.parent().parent().find('.milestoneinfoholder').attr('id');
        var pg_info_arr = pg_info_id.split('_');
        var proofgroup_milestone_id = pg_info_arr[3];
    }

    if(task_wrap.hasClass('message_opened')) {
        $.ajax({
            type: 'POST',
            url: '../Scheduling/requestHandler.php',
            data: 'get_notes_for_proofgroup_milestone='+proofgroup_milestone_id,
            dataType: 'json',
            success: function(data) {
                //console.log(data);
                show_proofgroup_note_popup(proofgroup_milestone_id, pg_info_id, data);
            }
        });
    } else {
        show_proofgroup_note_popup(proofgroup_milestone_id, pg_info_id, []);
    }
});

$('.pg_star').live('click', function(){
    var that = $(this);
    var pgm_id = that.attr('id').split('_').pop();

    if(that.hasClass('pg_starred')) {
        if(that.hasClass('pg_starred_sub')) {
            alert('Subset is starred and overrides proof group milestone stars.');
            return;
        }
        var op = 'remove_star';
        that.removeClass('pg_starred');
        that.attr('src', '../Messaging/images/off_star.gif');
    } else {
        var op = 'add_star';
        that.addClass('pg_starred');
        that.attr('src', '../Messaging/images/on_star.png');
    }

    $.ajax({
        type: 'POST',
        url: '../Scheduling/requestHandler.php',
        data: op+'='+pgm_id,
        dataType: 'text',
        success: function(data) {}
    });
});

function put_starred_first() {
    if(typeof any_id_object === "undefined" || !any_id_object) any_id_object = $('#anyid');
    if(typeof any_id_object_tbody === "undefined" || !any_id_object_tbody) any_id_object_tbody = any_id_object.find('tbody');
    if(typeof any_id_object_tbody_rows === "undefined" || !any_id_object_tbody_rows) any_id_object_tbody_rows = any_id_object_tbody.find('tr');
    if(typeof any_id_object_tbody_rows_visible === "undefined" || !any_id_object_tbody_rows_visible) any_id_object_tbody_rows_visible = any_id_object_tbody_rows.filter(':visible');
    if(typeof any_id_object_tbody_rows_visible_starred === "undefined" || !any_id_object_tbody_rows_visible_starred) any_id_object_tbody_rows_visible_starred = any_id_object_tbody_rows_visible.find('img.pg_starred');

    var starred_rows = [];

    any_id_object_tbody_rows_visible_starred.each(function() {
        var that_star = $(this);
        var star_row_ = that_star.parent().parent();
        var star_row = star_row_.clone();
        star_row_.remove();
        starred_rows.push(star_row);
    });

    $.each(starred_rows, function() {
        any_id_object_tbody.prepend(this);
    });

    var ps_container_table = $('#ps_container_table');

    if(ps_container_table.find('tbody').find('tr').length == 0)
        ps_container_table.remove();
}