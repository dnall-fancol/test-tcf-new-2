$(document).ready(function() {
    var date_display_wrapper = $("#date_range_wrapper");
    var wrap = $('<div id="date_range_wrapper"></div>')
        .append('<h6 style="font-size: 11px; text-transform: none; float: left; margin-top: 0px; padding-top: 0px;">Filter date range</h6>')
        .append("<span class='range_label'>From</span> <input value='' name='date_range_1' id='date_range_1' class='date-pick' />")
        .append("<span class='range_label'>To</span> <input value='' name='date_range_2' id='date_range_2' class='date-pick' />")
        .append('<a href="javascript:;" id="submit_date_range" class="button2">Submit</a>');
    date_display_wrapper.replaceWith(wrap);

    Date.firstDayOfWeek = 0;
    Date.format = 'mm/dd/yyyy';
    $('.date-pick').datePicker({startDate:'03/15/2011'});
});

function show_date_range_filtered() {
    $('.hide_date_range_search').show().removeClass('hide_date_range_search');
}

function validate_date(input) {
    var validformat=/^\d{1,2}\/\d{1,2}\/\d{2,4}$/ //Basic check for format validity

    if (!validformat.test(input))
        return false;

    return true;
}

function gDateHeaderColumnIndex(table) {
    return table.find("th.date_column").first().index();
}

function gDateBodyColumnInRow(that_row, date_column_index) {
    return that_row.find('td:eq('+date_column_index+')');
}

function gDateStrInDateTd(td) {
    return td.find('font').first().text().substring(0, 8);
}

function set_date_range_first_last_dates() {
    if(typeof any_id_object === "undefined" || !any_id_object) any_id_object = $('#anyid');
    if(typeof any_id_object_tbody === "undefined" || !any_id_object_tbody) any_id_object_tbody = any_id_object.find('tbody');
    if(typeof any_id_object_tbody_rows === "undefined" || !any_id_object_tbody_rows) any_id_object_tbody_rows = any_id_object_tbody.find('tr');
    if(typeof any_id_object_tbody_rows_visible === "undefined" || !any_id_object_tbody_rows_visible) any_id_object_tbody_rows_visible = any_id_object_tbody_rows.filter(':visible');

    var date_column_index = gDateHeaderColumnIndex(any_id_object);
    var first_dt = null;
    var last_dt = null;
    var dates = [];
    var design_task_table = $('#design_task_table');

    any_id_object_tbody_rows_visible.each(function() {
        var $row = $(this);
        var $td = gDateBodyColumnInRow($row, date_column_index);
        var date = gDateStrInDateTd($td);
        if(date) {
            dates.push(date);
        }
    });

    if(design_task_table.length) {
        design_task_table.find('tbody').find('tr:visible').each(function() {
            var $that_row = $(this);
            var date_col = $that_row.find('.date-col-wrap');
            var date = date_col.find('span').first().text();
            if(date) {
                dates.push(date);
            }
        });
    }

    $.each(dates, function() {
        var date = this;
        date = fixYr(date);
        var stamp = Date.parse(date);
        if(first_dt === null && last_dt === null) {
            first_dt = stamp;
            last_dt = stamp;
        }
        else {
            if(stamp < first_dt) {
                first_dt = stamp;
            }

            if(stamp > last_dt) {
                last_dt = stamp;
            }
        }
    });

    if(first_dt && last_dt) {
        var first_dt_date = new Date(first_dt);
        var last_dt_date = new Date(last_dt);

        $('#date_range_1').val(first_dt_date.getMonth()+1 + '/' + first_dt_date.getDate() + '/' + first_dt_date.getFullYear());
        $('#date_range_2').val(last_dt_date.getMonth()+1 + '/' + last_dt_date.getDate() + '/' + last_dt_date.getFullYear());
    } else {
        $('#date_range_1').val('');
        $('#date_range_2').val('');
    }
}

function fixYr(yr) {
    var yr_a = yr.split('/');
    if(yr_a[2].length == 2) {
        yr_a[2] = '20'+yr_a[2];
    }
    return yr_a.join('/');
}

$('#submit_date_range').live('click', function() {
   show_date_range_filtered();
    var table = $('#anyid');
    var date_column_index = gDateHeaderColumnIndex(table);
    var from_text = formatDateInput($('#date_range_1').val());
    var to_text = formatDateInput($('#date_range_2').val());

    if(!from_text && !to_text) {
        return;
    }

    if(!validate_date(from_text) || !validate_date(to_text)) {
        alert('Dates must be formatted: mm/dd/yy. 7/30/11');
        return false;
    }

    var from = new Date(Date.parse(from_text));
    from = new Date(from.getFullYear(), from.getMonth(), from.getDate()).getTime();

    var to = new Date(Date.parse(to_text));
    to = new Date(to.getFullYear(), to.getMonth(), to.getDate()).getTime();

    if(from > to) {
        alert("The 'to' date must be after the 'from' date.");
        return;
    }

    table.find('tbody').find('tr:visible').each(function() {
        var that_row = $(this);
        var td = gDateBodyColumnInRow(that_row, date_column_index);
        var date_text = gDateStrInDateTd(td);
        if(date_text) {
            date_text = formatDateInput(date_text);
            var date = new Date(Date.parse(date_text));
            date = new Date(date.getFullYear(), date.getMonth(), date.getDate()).getTime();

            if((date > from && date < to) || (date_text == from_text || date_text == to_text)) {

            } else {
                that_row.addClass('hide_date_range_search');
            }
        }
    });

    $('tr.design_task_row:visible').each(function() {
        var that_row = $(this);
        var date_text = that_row.find('td.date-col-wrap').text();
        if(date_text) {
            date_text = formatDateInput(date_text);
            var date = new Date(Date.parse(date_text));
            date = new Date(date.getFullYear(), date.getMonth(), date.getDate()).getTime();

            if((date > from && date < to) || (date_text == from_text || date_text == to_text)) {

            } else {
                that_row.addClass('hide_date_range_search');
            }
        }
    });

    var design_task_table = $('#design_task_table');
    if(design_task_table.length) {
        design_task_table.find('tbody').find('tr:visible').each(function() {
            var $that_row = $(this);
            var date_col = $that_row.find('.date-col-wrap');
            var date_text = date_col.find('span').first().text();
            if(date_text) {
                date_text = formatDateInput(date_text);
                var date = new Date(Date.parse(date_text));
                date = new Date(date.getFullYear(), date.getMonth(), date.getDate()).getTime();

                if((date > from && date < to) || (date_text == from_text || date_text == to_text)) {

                } else {
                    $that_row.addClass('hide_date_range_search');
                }
            }
        });
    }

    $('.hide_date_range_search').hide();
});

function formatDateInput(dateInput) {
    var formatted = dateInput;

    if(dateInput.indexOf('/') !== -1) {
        var split = dateInput.split('/');
        var year = split.pop();
        var day = split.pop();
        var month = split.pop();
        if(month.length === 1) {
            month = '0'+month;
        }
        if(day.length === 1) {
            day = '0'+day;
        }
        if(year.length === 2) {
            year = '20'+year;
        }
        formatted = month+'/'+day+'/'+year;
    }

    return formatted;
}