var $designTaskFilters

$(document).ready(function () {
    $designTaskFilters = $('#design_tasks_filters')

    populateDesignTaskFilters()
    filterDesignTaskChange()
})

function populateDesignTaskFilters() {
    var $targetTable = $('#' + $designTaskFilters.attr('data-targetid'));
    var $projectSelect = $designTaskFilters.find('.project_filter');
    var $milestoneSelect = $designTaskFilters.find('.milestone_filter');
    var selectCache = {projectSelect: [], milestoneSelect: []};

    $targetTable.find('tbody tr').each(function () {
        var $row = $(this);
        var projectCode = $row.attr('data-projectcode');
        var milestoneName = $row.attr('data-milestonename');

        if ($.inArray(projectCode, selectCache.projectSelect) === -1) {
            $projectSelect.append('<option value="' + projectCode + '">' + projectCode + '</option>')
            selectCache.projectSelect.push(projectCode);
        }

        if ($.inArray(milestoneName, selectCache.milestoneSelect) === -1) {
            let msSel = (['Design R1', 'Design R2'].includes(milestoneName)) ? '' : 'selected'
            $milestoneSelect.append(`<option value="${milestoneName}" ${msSel}>${milestoneName}</option>`)
            selectCache.milestoneSelect.push(milestoneName);
        }
    });

    $projectSelect.change(filterDesignTaskChange);
    $milestoneSelect.change(filterDesignTaskChange);
}

function filterDesignTaskChange() {
    var $projectSelect = $designTaskFilters.find('.project_filter');
    var $milestoneSelect = $designTaskFilters.find('.milestone_filter');
    var $targetTable = $('#' + $designTaskFilters.attr('data-targetid'));
    var projectCode = $projectSelect.val();
    var milestoneName = $milestoneSelect.val();

    $targetTable.find('tr.design_task_row').show();

    if (projectCode) {
        $targetTable.find('tr.design_task_row[data-projectcode!="' + projectCode + '"]').hide();
    }
    console.log(milestoneName)
    if (milestoneName && milestoneName.length) {
        let all_rows = $targetTable.find('tr.design_task_row')

        all_rows.each(function () {
            let $row = $(this);

            if (!milestoneName.includes($row.attr('data-milestonename'))) {
                $row.hide()
            }
        })
    }
}