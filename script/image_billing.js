var project_id, subset_id, record_id,
    shown_project = false, shown_subset = false, current_image = {},
    current_view = 'normal', show_all_in_detail_report = false,
    current_budget_numbers = null, project_table, subset_table,
    retouch_billing_summary;

function disp_img_name(i) {
    if(i.indexOf('_') !== -1)
        return i.split('_').pop();
}

function g_card_from_img(i) {
    i = disp_img_name(i);
    return i.substring(0, 4);
}

$(document).ready(function() {
    project_table = $("#retouch_billing_project");
    subset_table = $("#retouch_billing_subset");
    retouch_billing_summary = $("#retouch_billing_summary");

    $('#toggle_normal').css({color: 'red'});

    setup_summary();
    retouch_billing_summary.tablesorter({sortList: [[0,0]]});

    show_shipped = true;

    if(show_or_hide_shipped instanceof Function)
        show_or_hide_shipped();
});

$('.project_code_summary').live('click', function() {
    project_id = $(this).parent().attr('id').split('_').pop();
    $('#retouch_billing_project tbody').empty();
    $('#project_details_info').empty();
    $('#retouch_billing_subset_div').hide();
    $('#image_detail_report').hide();
    $('#images_holder').hide();
    collapse_project_details(project_id);
    $.each(billing_summary_normal[project_id]['subsets'], function(k,v) {
        var levels_sum = this.level1 + this.level2 + this.level3;
        var current_nums = null;

        if(current_budget_numbers && current_budget_numbers[project_id])
            var current_nums = current_budget_numbers[project_id]['subset_numbers'][this.subset_id];

        if(current_nums) {
            var simple = current_nums.num_templates_simple;
            var complex = current_nums.num_templates_complex;
            var variations = current_nums.num_templates_variations;
            var manual = current_nums.num_templates_manual;
            var subset_compositions = current_nums.current_compositions;
            var pu_cards_fr = current_nums.num_pickup_card_fronts;
            var pu_cards_bk = current_nums.num_pickup_card_backs;
            var stickers = current_nums.plate_sticker_hours;
        } else {
            var simple = '';
            var complex = '';
            var variations = '';
            var manual = '';
            var subset_compositions = '';
            var pu_cards_fr = '';
            var pu_cards_bk = '';
            var stickers = '';
        }

        var dnc = this.dnc;
        if(dnc != '') {
            dnc = '<span class="subset_is_dnc dnc_image_billing_view">'+dnc+'</span>'
        }

        $('#retouch_billing_project tbody').append('<tr id=\'subset_'+this.subset_id+'\'><td class=\'subset_name_summary\'>'+this.name+dnc+'</td><td>'+this.project_images+'<span class=\'levels_sum\'> / '+levels_sum+'</span></td><td>'+this.all_project_images+'</td><td>'+this.uploads_new+'</td><td>'+this.uploads_rep+'</td><td>'+this.pickups+'</td><td class=\'normal_column\'>'+this.level4+'</td><td class=\'normal_column\'>'+this.level3+'</td><td class=\'normal_column\'>'+this.level2+'</td><td class=\'normal_column\'>'+this.level1+'</td><td>'+this.num_rt_silo+'</td><td>'+this.effects+'</td><td>'+this.num_pip+'</td><td>'+this.num_pct+'</td><td class="num_templates_simple">'+simple+'</td><td class="num_templates_complex">'+complex+'</td><td class="num_templates_variations">'+variations+'</td><td class="num_templates_manual">'+manual+'</td><td class="plate_sticker_hours">'+stickers+'</td><td class="num_subset_compositions">'+subset_compositions+'</td><td>'+pu_cards_fr+'</td><td>'+pu_cards_bk+'</td></tr>');
        $('#project_details_info').empty().append('<b>'+billing_summary_normal[project_id]['project_code']+'</b> '+billing_summary_normal[project_id]['project_name']);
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
    var that_td = $(this);
    subset_id = that_td.parent().attr('id').split('_').pop();
    $('#retouch_billing_subset tbody').empty();
    $('#subset_details_info').empty();
    $('#image_detail_report').hide();
    $('#images_holder').hide();
    collapse_subset_details(subset_id);
    $.each(billing_summary_normal[project_id]['subsets'][subset_id]['records'], function(k,v) {
        $('#retouch_billing_subset tbody').append('<tr id=\'record_'+this.RECORD_ID+'\'><td class=\'image_detail_summary\'>'+g_card_from_img(this.image_name)+'</td><td>'+disp_img_name(this.image_name)+'</td><td>'+this.files+'</td><td class=\'normal_column\'>'+this.level1+'</td><td class=\'normal_column\'>'+this.level2+'</td><td class=\'normal_column\'>'+this.level3+'</td><td class=\'normal_column\'>'+this.level4+'</td><td>'+this.num_rt_silo+'</td><td>'+this.effects+'</td><td>'+this.num_pip+'</td><td>'+this.num_pct+'</td><td>'+this.pickups+'</td><td>'+this.uploads_new+'</td><td>'+this.uploads_rep+'</td></tr>');
        $('#subset_details_info').empty().append('<b>'+billing_summary_normal[project_id]['project_code']+'</b> '+billing_summary_normal[project_id]['subsets'][subset_id]['name']);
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
    var that_td = $(this);
    var that_row = that_td.parent();
    var that_card = that_td.text();
    record_id = that_row.attr('id').split('_').pop();
    var img_nm = billing_summary_normal[project_id]['subsets'][subset_id]['records'][record_id]['image_name'];
    $('#image_detail tbody').empty();
    $("#annotations tbody").empty();
    $('#image_detail_info').empty();
    $('#image_detail_info').empty().append('<b>Image Name: </b> '+img_nm);
    collapse_card_details(record_id);
    if(typeof force_archive !== 'undefined' && force_archive == true)
        var is_archive = '1';
    else
        var is_archive = '0';
    $.ajax({
        type: "POST",
        url: "ImageBillingHelper.php",
        data: 'get_image_detail=1&RECORD_ID='+record_id+'&image_name='+img_nm+'&is_archive='+is_archive,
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
                        if(!show_all_in_detail_report && billing_summary_normal[project_id]['subsets'][subset_id]['billOps']['rollup_pickups']) return;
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
                $('#image_detail tbody').append('<tr><td>'+this.line+'</td><td>'+this.date+'</td><td>'+this.action+'</td><td>'+this.username+'</td></tr>');
                line++;
            });

            $('#image_detail_report').show();
            var images_holder = $('#images_holder');
            images_holder.empty();
            var previousRow = that_row.prev();
            var nextRow = that_row.next();
            var images_nav_holder = $('<div/>');

            if(previousRow.length > 0) {
                images_nav_holder.append('<img title="Previous Card" src="../images/nav_left.png" class="images-nav-prev" id="imagesnavprev_'+that_card+'"/>');
            }

            if(nextRow.length > 0) {
                images_nav_holder.append('<img title="Next Card" src="../images/nav_right.png" class="images-nav-next" id="imagesnavnext_'+that_card+'"/>');
            }

            images_holder.append(images_nav_holder);

            $.each(data.annotations, function() {
                $('#annotations tbody').append('<tr><td>'+this.date_checked_in+'</td><td>'+this.annotation+'</td><td>'+this.username+'</td></tr>');
            });

            var location = "../api/getCropsterImage.php?imageName="+img_nm;
            images_holder.append("<a title=\""+img_nm+"\" class=\"images\" rel=\"group1\" href=\""+location+"\"><img width=\"140\" src=\""+location+"\"/></a>");

            images_holder.show();
            $("a.images").fancybox({'type' : 'image'});
        }
    });
});

$('.images-nav-prev').live('click', function() {
    var that = $(this);
    var that_card = that.attr('id').split('_').pop();
    var that_row = $('#retouch_billing_subset tbody tr td.image_detail_summary:contains("'+that_card+'")').closest('tr');
    $('#maximize_card').click();
    that_row.prev().find('.image_detail_summary').click();
});

$('.images-nav-next').live('click', function() {
    var that = $(this);
    var that_card = that.attr('id').split('_').pop();
    var that_row = $('#retouch_billing_subset tbody tr td.image_detail_summary:contains("'+that_card+'")').closest('tr');
    $('#maximize_card').click();
    that_row.next().find('.image_detail_summary').click();
});

function setup_summary() {
    var projects_shown = "";

    $.each(billing_summary_normal, function(k,v) {
        var row_classes = '';

        if(v.shipped_product == 1)
            row_classes += 'shipped_product ';

        retouch_billing_summary.append (
            $('<tr id=\'project_'+v.project_id+'\' class="'+row_classes+'"><td class=\'project_code_summary\'>'+v.project_code+'</td><td class=\'normal_column\'>'+v.level4+'</td><td class=\'normal_column\'>'+v.level3+'</td><td class=\'normal_column\'>'+v.level2+'</td><td class=\'normal_column\'>'+v.level1+'</td><td>'+v.num_rt_silo+'</td><td>'+v.pickups+'</td><td>'+v.effects+'</td><td>'+v.num_pip+'</td><td>'+v.num_pct+'</td></tr>')
                .append('<td class="composition_instances"></td><td class="forms"></td><td class="imposed"></td>')
                .append('<td class="additional_levels">'+v.uploads_new+'</td><td class="additional_levels">'+v.uploads_new_level1+'</td><td class="additional_levels">'+v.uploads_new_level2+'</td><td class="additional_levels">'+v.uploads_new_level3+'</td>')
                .append('<td class="additional_levels">'+v.uploads_rep+'</td><td class="additional_levels">'+v.uploads_rep_level1+'</td><td class="additional_levels">'+v.uploads_rep_level2+'</td><td class="additional_levels">'+v.uploads_rep_level3+'</td>')
                .append('<td class="additional_levels">'+v.pickups_level1+'</td><td class="additional_levels">'+v.pickups_level2+'</td><td class="additional_levels">'+v.pickups_level3+'</td></td>')
                .append('<td class="num_templates_simple"></td><td class="num_templates_complex"></td><td class="num_templates_variations"></td><td class="num_templates_manual"></td><td class="plate_sticker_hours"></td><td class="project_pu_card_fr"></td><td class="project_pu_card_bk"></td>')
        );

        projects_shown += v.project_id+',';
    });

    set_viewable();

    projects_shown = projects_shown.substring(0, projects_shown.length-1);

    $.ajax({
        type: "POST",
        url: "class.CurrentBudgetNumbers.php",
        data: "get_current_budget_numbers_range="+projects_shown,
        dataType: "json",
        cache: false,
        success: function(data) {
            current_budget_numbers = data;

            $.each(data, function(k,v) {
                var project_ = $('#project_'+k);

                project_.find('.composition_instances').text(v.current_compositions);
                project_.find('.forms').text(v.current_forms);
                project_.find('.imposed').text(v.current_imposed);

                project_.find('.num_templates_simple').text(v.num_templates_simple);
                project_.find('.num_templates_complex').text(v.num_templates_complex);
                project_.find('.num_templates_variations').text(v.num_templates_variations);
                project_.find('.num_templates_manual').text(v.num_templates_manual);

                project_.find('.plate_sticker_hours').text(v.plate_sticker_hours);

                project_.find('.project_pu_card_fr').text(v.num_pickup_card_fronts);
                project_.find('.project_pu_card_bk').text(v.num_pickup_card_backs);
            });
        }
    });
}

$('#project_billed').live('change', function() {
    var projectId = $('#project_filter').val();
    var billed = ($(this).is(':checked')) ? 1 : 0;
    set_project_billed(projectId, billed, userViewing.id, function(response) { });
});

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
        $('.additional_levels').hide();
        $('.levels_sum').hide();
    }
    else {
        show_all_in_detail_report = true;
        $('#show_all_in_detail_report').html('Hide All Details');
        $('.additional_levels').show();
        $('.levels_sum').css({display: 'inline'});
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

    if(show_all_in_detail_report) {
        $('.additional_levels').show();
        $('.levels_sum').css({display: 'inline'});
    }
    else {
        $('.additional_levels').hide();
        $('.levels_sum').hide();
    }
}