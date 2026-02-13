$('.date-input-verify-helper').change(function() {
    var that = $(this);
    var inputted = $.trim(that.val());
    if(inputted) {
        $.get(
            '../Scheduling/getFormattedDate.php',
            { date : inputted, format : 'm/d/Y' },
            function(result) {
                that.val(result);
            }
        );
    }
});