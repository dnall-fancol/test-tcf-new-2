$(document).ready(function() {
    $('div.sched-wrap').each(function() {
        var that_wrap = $(this);
        var that_body = that_wrap.find('div.sched-wrap-body');
        var that_body_table = that_body.find('table');

        if(that_body_table.length) {
            var rows_selector = 'tr';
            if(!$('#hide_show_row').find('a').length) {
                rows_selector = 'tr:visible';
            }
            var rows = that_body_table.find('tbody').find(rows_selector);
            if(!rows.length) {
                var item_name_plural = 'items';

                if(that_wrap.is('[data-itemnameplural]') && that_wrap.attr('data-itemnameplural')) {
                    item_name_plural = that_wrap.attr('data-itemnameplural');
                }

                that_body_table.replaceWith('<p>No '+item_name_plural+' to display.</p>');

                that_wrap.addClass('has-no-items');
            }
        }
    });

    var sched_wraps_with_rows = $('div.sched-wrap:not(.has-no-items)');
    var sched_wraps_without_rows = $('div.sched-wrap.has-no-items');

    if(sched_wraps_with_rows.length && sched_wraps_without_rows.length) {
        var i = 0;
        while(!sched_displays_sorted() && i < 100) {
            $('div.sched-wrap:not(.has-no-items)').each(function() {
                var that_with_rows = $(this);
                var prev = that_with_rows.prev('div.sched-wrap');
                if(prev && prev.hasClass('has-no-items')) {
                    that_with_rows.insertBefore(prev);
                }
                i++;
            });
        }
    }
});

function sched_displays_sorted() {
    var num_has_no_items = 0;
    var num_has_items = 0;
    var num_has_items_start_in_row = 0;

    $('div.sched-wrap').each(function() {
        var that = $(this);
        if(that.hasClass('has-no-items')) {
            num_has_no_items++;
        }
        else {
            num_has_items++;

            if(!num_has_no_items) {
                num_has_items_start_in_row++;
            }
        }
    });

    return (!num_has_no_items || num_has_items === num_has_items_start_in_row);
}
