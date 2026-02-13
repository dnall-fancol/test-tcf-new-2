var project_id, subset_id, record_id,
    shown_project = false, shown_subset = false, current_image = {},
    current_view = 'normal', show_all_in_detail_report = false;

function disp_img_name(i) {
    if(i.indexOf('_') !== -1)
        return i.split('_').pop();
}

function g_card_from_img(i) {
    i = disp_img_name(i);
    return i.substring(0, 4);
}

$(document).ready(function() {

    //console.log(billing_summary); return;
    var project_table = $("#retouch_billing_project");
    var subset_table = $("#retouch_billing_subset");
    $('#toggle_normal').css({color: 'red'});

    $('.project_code_summary').live('click', function() {
        project_id = $(this).parent().attr('id').split('_').pop();
        $('#retouch_billing_project tbody').empty();
        $('#project_details_info').empty();
        $('#retouch_billing_subset_div').hide();
        $('#image_detail_report').hide();
        $('#images_holder').hide();
        collapse_project_details(project_id);
        $.each(billing_summary[project_id]['subsets'], function(k,v) {
            var norm_l_3 = billing_summary_normal[project_id]['subsets'][k]['level3'];
            var norm_l_2 = billing_summary_normal[project_id]['subsets'][k]['level2'];
            var norm_l_1 = billing_summary_normal[project_id]['subsets'][k]['level1'];
            $('#retouch_billing_project tbody').append('<tr id=\'subset_'+this.subset_id+'\'><td class=\'subset_name_summary\'>'+this.name+'</td><td>'+this.project_images+'</td><td>'+this.uploads+'</td><td>'+billing_summary_normal[project_id]['subsets'][k]['pickups']+'</td><td class=\'single_column\'>'+this.level3+'</td><td class=\'total_column\'>'+this.total_level3+'</td><td class=\'normal_column\'>'+norm_l_3+'</td><td class=\'single_column\'>'+this.level2+'</td><td class=\'total_column\'>'+this.total_level2+'</td><td class=\'normal_column\'>'+norm_l_2+'</td><td class=\'single_column\'>'+this.level1+'</td><td class=\'total_column\'>'+this.total_level1+'</td><td class=\'normal_column\'>'+norm_l_1+'</td><td>'+this.effects+'</td></tr>');
            $('#project_details_info').empty().append('<b>'+billing_summary[project_id]['project_code']+'</b> '+billing_summary[project_id]['project_name']);
        });
        if(shown_project) {
            project_table.trigger("update")
                .trigger("sorton", [project_table.get(0).config.sortList])
                .trigger("appendCache")
                .trigger("applyWidgets");
        }
        $('#retouch_billing_project_div').show();
        if(!shown_project) {
            $("#retouch_billing_project").tablesorter({sortList: [[0,0]]});
            shown_project = true;
        }
        set_viewable();
    });

    $('.subset_name_summary').live('click', function() {
        subset_id = $(this).parent().attr('id').split('_').pop();
        $('#retouch_billing_subset tbody').empty();
        $('#subset_details_info').empty();
        $('#image_detail_report').hide();
        $('#images_holder').hide();
        collapse_subset_details(subset_id);
        $.each(billing_summary[project_id]['subsets'][subset_id]['records'], function(k,v) {
            var norm_l_4 = billing_summary_normal[project_id]['subsets'][subset_id]['records'][k]['level4'];
            var norm_l_3 = billing_summary_normal[project_id]['subsets'][subset_id]['records'][k]['level3'];
            var norm_l_2 = billing_summary_normal[project_id]['subsets'][subset_id]['records'][k]['level2'];
            var norm_l_1 = billing_summary_normal[project_id]['subsets'][subset_id]['records'][k]['level1'];
            $('#retouch_billing_subset tbody').append('<tr id=\'record_'+this.RECORD_ID+'\'><td class=\'image_detail_summary\'>'+g_card_from_img(this.image_name)+'</td><td>'+disp_img_name(this.image_name)+'</td><td>'+this.files+'</td><td class=\'single_column\'>'+this.level1+'</td><td class=\'total_column\'>'+this.total_level1+'</td><td class=\'normal_column\'>'+norm_l_1+'</td><td class=\'single_column\'>'+this.level2+'</td><td class=\'total_column\'>'+this.total_level2+'</td><td class=\'normal_column\'>'+norm_l_2+'</td><td class=\'single_column\'>'+this.level3+'</td><td class=\'total_column\'>'+this.total_level3+'</td><td class=\'normal_column\'>'+norm_l_3+'</td><td class=\'single_column\'>'+this.level4+'</td><td class=\'total_column\'>'+this.total_level4+'</td><td class=\'normal_column\'>'+norm_l_4+'</td><td>'+this.effects+'</td><td>'+billing_summary_normal[project_id]['subsets'][subset_id]['records'][k]['pickups']+'</td><td>'+this.uploads+'</td></tr>');
            $('#subset_details_info').empty().append('<b>'+billing_summary[project_id]['project_code']+'</b> '+billing_summary[project_id]['subsets'][subset_id]['name']);
        });
        if(shown_subset) {
            subset_table.trigger("update")
                .trigger("sorton", [subset_table.get(0).config.sortList])
                .trigger("appendCache")
                .trigger("applyWidgets");
        }
        $('#retouch_billing_subset_div').show();
        if(!shown_subset) {
            $("#retouch_billing_subset").tablesorter({sortList: [[0,0]]});
            shown_subset = true;
        }
        set_viewable();
    });

    $('.image_detail_summary').live('click', function() {
        record_id = $(this).parent().attr('id').split('_').pop();
        var img_nm = billing_summary[project_id]['subsets'][subset_id]['records'][record_id]['image_name'];
        $('#image_detail tbody').empty();
        $("#annotations tbody").empty();
        $('#image_detail_info').empty();
        $('#image_detail_info').empty().append('<b>Image Name: </b> '+img_nm);
        collapse_card_details(record_id);
        var versions_to_display = [];
        $.ajax({
            type: "POST",
            url: "ImageBillingHelper.php",
            data: 'get_image_detail=1&RECORD_ID='+record_id+'&image_name='+img_nm,
            dataType: 'json',
            success: function (data) {
                //console.log(data); return;
                var pickup_shown = false;
                var line = 1;
                $.each(data.summary, function() {
                    if($.trim(this.action) == 'New Upload' || $.trim(this.action) == 'Replacement Upload') {
                        pickup_shown = false;
                    }
                    if($.trim(this.action) == 'Pickup') {
                        if(pickup_shown) {
                            if(!show_all_in_detail_report) return;
                        }
                        pickup_shown = true;
                    }
                    if($.trim(this.action) == '' || $.trim(this.action) == 'PIP' || $.trim(this.action) == 'RM' || $.trim(this.action.toUpperCase()) == 'RETOUCH MASTER') {
                        if(!show_all_in_detail_report) return;
                    }
                    this.line = line;
                    if(this.action_comment != '') {
                        this.action += this.action_comment;
                    }
                    versions_to_display.push(this);
                    $('#image_detail tbody').append('<tr><td>'+this.line+'</td><td>'+this.date+'</td><td>'+this.action+'</td><td>'+this.username+'</td></tr>');
                    line++;
                });

                $('#image_detail_report').show();
                $("#images_holder").empty();

                $.each(data.annotations, function() {
                    $('#annotations tbody').append('<tr><td>'+this.date_checked_in+'</td><td>'+this.annotation+'</td><td>'+this.username+'</td></tr>');
                });

                $.each(versions_to_display, function() {
                    var location = "../api/getCumulusImageVersion.php?record_id="+record_id+"&version="+this.version;
                    $("#images_holder").append("<a title=\""+img_nm+" - "+this.line+" - "+this.action+"\" class=\"images\" rel=\"group1\" href=\""+location+"\"><img width=\"140\" src=\""+location+"\"/></a>");
                });

                $('#images_holder').show();
                $("a.images").fancybox({'type' : 'image'});
            }
        });
    });

    setup_summary();
    $("#retouch_billing_summary").tablesorter({sortList: [[0,0]]});
});

function setup_summary() {
    $.each(billing_summary, function(k,v) {
        var norm_l_3 = billing_summary_normal[k]['level3'];
        var norm_l_2 = billing_summary_normal[k]['level2'];
        var norm_l_1 = billing_summary_normal[k]['level1'];
        $('#retouch_billing_summary').append('<tr id=\'project_'+v.project_id+'\'><td class=\'project_code_summary\'>'+v.project_code+'</td><td></td><td class=\'single_column\'>'+v.level3+'</td><td class=\'total_column\'>'+v.total_level3+'</td><td class=\'normal_column\'>'+norm_l_3+'</td><td class=\'single_column\'>'+v.level2+'</td><td class=\'total_column\'>'+v.total_level2+'</td><td class=\'normal_column\'>'+norm_l_2+'</td><td class=\'single_column\'>'+v.level1+'</td><td class=\'total_column\'>'+v.total_level1+'</td><td class=\'normal_column\'>'+norm_l_1+'</td><td>'+billing_summary_normal[k]['pickups']+'</td></tr>');
    });
    set_viewable();
}

$('#maximize_project').live('click', function() {
    $(this).hide();
    $('#retouch_billing_summary tbody tr').each(function() {
        $(this).show();
    });
});

$('#maximize_subset').live('click', function() {
    $(this).hide();
    $('#retouch_billing_project tbody tr').each(function() {
        $(this).show();
    });
});

$('#maximize_card').live('click', function() {
    $(this).hide();
    $('#retouch_billing_subset tbody tr').each(function() {
        $(this).show();
    });
    var rowpos = $('#record_'+record_id).position();
    $('#subset_table_holder').scrollTop(rowpos.top - 400);
});

function collapse_project_details(to_keep_showing) {
    $('#retouch_billing_summary tbody tr').each(function() {
        var id = $(this).attr('id').split('_').pop();
        if(id != to_keep_showing) {
            $(this).hide();
        }
    });
    $('#maximize_project').show();
}

function collapse_subset_details(to_keep_showing) {
    $('#retouch_billing_project tbody tr').each(function() {
        var id = $(this).attr('id').split('_').pop();
        if(id != to_keep_showing) {
            $(this).hide();
        }
    });
    $('#maximize_subset').show();
}

function collapse_card_details(to_keep_showing) {
    $('#retouch_billing_subset tbody tr').each(function() {
        var id = $(this).attr('id').split('_').pop();
        if(id != to_keep_showing) {
            $(this).hide();
        }
    });
    $('#maximize_card').show();
}

$('#toggle_totals').click(function() {
    current_view = 'total';
    $('#toggle_totals').css({color: 'red'});
    $('#toggle_low').css({color: '#067EBD'});
    $('#toggle_normal').css({color: '#067EBD'});
    set_viewable();
});

$('#toggle_low').click(function() {
    current_view = 'low';
    $('#toggle_totals').css({color: '#067EBD'});
    $('#toggle_low').css({color: 'red'});
    $('#toggle_normal').css({color: '#067EBD'});
    set_viewable();
});

$('#toggle_normal').click(function() {
    current_view = 'normal';
    $('#toggle_totals').css({color: '#067EBD'});
    $('#toggle_low').css({color: '#067EBD'});
    $('#toggle_normal').css({color: 'red'});
    set_viewable();
});

$('#show_all_in_detail_report').click(function() {
    if(show_all_in_detail_report) {
        show_all_in_detail_report = false;
        $('#show_all_in_detail_report').html('Show All Details');
    }
    else {
        show_all_in_detail_report = true;
        $('#show_all_in_detail_report').html('Hide All Details');
    }
    $('#record_'+record_id+' td:first').trigger('click');
});

function set_viewable() {
    if(current_view == 'total') {
        $('.total_h').show();
        $('.total_column').show();
        $('.single_h').hide();
        $('.single_column').hide();
        $('.normal_h').hide();
        $('.normal_column').hide();
    } else if(current_view == 'normal') {
        $('.total_h').hide();
        $('.total_column').hide();
        $('.single_h').hide();
        $('.single_column').hide();
        $('.normal_h').show();
        $('.normal_column').show();
    } else if(current_view == 'low') {
        $('.total_h').hide();
        $('.total_column').hide();
        $('.single_h').show();
        $('.single_column').show();
        $('.normal_h').hide();
        $('.normal_column').hide();
    }
}