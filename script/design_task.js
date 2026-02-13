$('.set_checked_design_tasks').click(function(e) {
    e.preventDefault();
    var $button = $(this);
    $button.attr('disabled', true);
    var to_satisfy_params = [];
    var to_satisfy_wraps = [];

    $('.design_task_satisfy:checked:visible').each(function() {
        var $chk = $(this);
        var $wrap = $chk.closest('tr');
        to_satisfy_wraps.push($wrap);

        to_satisfy_params.push({
            subset_id: $wrap.attr('data-subsetid'),
            satisfy_col: $wrap.attr('data-estimateddatecol')
        });
    });

    if(confirm('Are you sure you want to complete these tasks ('+to_satisfy_params.length+')?')) {
        $.post(
            '../Scheduling/designScheduleHelper.php',
            { tasks_to_complete: to_satisfy_params },
            function() {
                window.location.reload(true);
            }
        );
    } else {
        $button.attr('disabled', false);
    }

    return false;
});