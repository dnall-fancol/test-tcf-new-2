function UpdateTableHeaders() {
    $("div.divTableWithFloatingHeader").each(function() {
        var originalHeaderRow = $(".tableFloatingHeaderOriginal", this);
        var floatingHeaderRow = $(".tableFloatingHeader", this);
        var offset = $(this).offset();
        var scrollTop = $(window).scrollTop();
        if ((scrollTop > offset.top) && (scrollTop < offset.top + $(this).height())) {
            floatingHeaderRow.css("visibility", "visible");
            floatingHeaderRow.css("top", Math.min(scrollTop - offset.top, $(this).height() - floatingHeaderRow.height()) + "px");

            $("th", floatingHeaderRow).each(function(index) {
                var cellEq = $("th", originalHeaderRow).eq(index);
                $(this).css({
                    'width' : parseInt(cellEq.css('width'))+1
                });
            });

            // Copy row width from whole table
            floatingHeaderRow.css("width", $(this).css("width"));
        } else {
            floatingHeaderRow.css("visibility", "hidden");
            floatingHeaderRow.css("top", "0px");
        }
    });
}

function setFloatingTableHeaders() {
    $("table.tableWithFloatingHeader").each(function() {
        var that = $(this);
        if(that.parent().hasClass('divTableWithFloatingHeader')) return true;
        that.wrap("<div class=\"divTableWithFloatingHeader\" style=\"position:relative\"></div>");

        var originalHeaderRow = $("tr:first", this)
        originalHeaderRow.before(originalHeaderRow.clone());
        var clonedHeaderRow = $("tr:first", this)

        clonedHeaderRow.addClass("tableFloatingHeader");
        clonedHeaderRow.css("position", "absolute");
        clonedHeaderRow.css("top", "0px");
        clonedHeaderRow.css("left", that.css("margin-left"));
        clonedHeaderRow.css("visibility", "hidden");

        originalHeaderRow.addClass("tableFloatingHeaderOriginal");
    });
    UpdateTableHeaders();
    $(window).scroll(UpdateTableHeaders);
    $(window).resize(UpdateTableHeaders);
}

$(document).ready(function() {
    setFloatingTableHeaders();
});

if(typeof includeFloatingThClicker == 'undefined' || includeFloatingThClicker === true) {
    $('.tableFloatingHeader th').live('click', function() {
        var th_index = $(this).index();
        $('.tableFloatingHeaderOriginal').find('th:eq('+th_index+')').trigger('click');
        $(window).trigger('scroll');
    });
}