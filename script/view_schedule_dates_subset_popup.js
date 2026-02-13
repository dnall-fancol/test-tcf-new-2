$('.view_schedule_dates_subset_popup').live('click', function() {
    var click_wrap = $(this);
    var subset_id = click_wrap.attr('id').split('_').pop();
    get_and_display_schedule_dates_for_subset(subset_id);
});

function get_and_display_schedule_dates_for_subset(subset_id) {
    get_schedule_dates_for_subset(subset_id, true);
}

function show_loading_modal() {
    $.fancybox('<b>Loading...</b>', {
        'autoDimensions'	: true,
        'modal'             : true
    });
}

function close_loading_modal() {
    $.fn.fancybox.close;
}

function get_schedule_dates_for_subset(subset_id, show_popup) {
    //show_loading_modal();

    $.ajax({
        type: "GET",
        url: "../Scheduling/class.ScheduleAPI.php",
        data: "api_req=1&get_schedule_dates_subset="+subset_id,
        dataType: "json",
        success: function(dates) {
            //close_loading_modal();
            if(show_popup) {
                popup_schedule_dates(dates);
            }
        }
    });
}

function popup_schedule_dates(dates) {
    var sched_route = '../Dashboard/routing.php?goto_project_schedule_from_subset_id=';
    var scheduling_link = '<a class="view_proj_schedule_link" target="_blank" href="'+sched_route+dates.subset.id+'">View project schedule</a>';

    var popup_html = $('<div><b>'+dates.subset.name+'</b></div>')
        .append(scheduling_link);
    var table = $('<table id="schedule_popup_tb"></table>')
        .append('<thead><tr><th>Milestone</th><th>Estimate</th><th>Actual</th></tr></thead>');
    var tbody = $('<tbody/>');

    $.each(dates.dates, function() {
        var tr = $('<tr/>')
            .append('<td>'+this.milestone_name+'</td>')
            .append('<td>'+this.estimated_date_disp+'</td>')
            .append('<td>'+this.actual_date_disp+'</td>');

        tbody.append(tr);
    });

    table.append(tbody);
    popup_html.append(table);

    $.fancybox(popup_html.html(), {
        'autoDimensions'	: false,
        'width'         	: 400,
        'height'        	: 450,
        'modal'             : false
    });
}