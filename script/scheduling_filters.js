$('.dropdown_filters_button').click(function() {
    var that_button = $(this),
        targetid = that_button.attr('data-targetid'),
        selector = 'dropdown_filters';

    if(typeof targetid !== typeof undefined && targetid !== false) {
        selector = targetid;
    }

    var that_filters_wrap = $('#'+selector);

    if(that_filters_wrap.is(':visible')) {
        that_filters_wrap.fadeOut();
    } else {
        that_filters_wrap.fadeIn();

        var offset = that_button.position();
        var new_top = parseFloat(offset.top) + 20;
        var new_left = parseFloat(offset.left);

        that_filters_wrap.css({
            top: new_top+'px',
            left: new_left+'px',
            right: 'auto'
        });
    }
});

$(document).ready(function() {
    var dtfilters = $('#design_tasks_filters');
    var dttable = $('#design_task_table');
    if(dtfilters.length && dttable.length) {
        dtfilters.detach();
        dttable.find('thead').append(dtfilters);
    }

    var ptfilters = $('#prepress_tasks_filters');
    var pttable = $('#anyid');
    if(ptfilters.length && pttable.length) {
        ptfilters.detach();
        pttable.find('thead').append(ptfilters);
    }
});