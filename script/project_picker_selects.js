function get_projects() {
    $('#project_select').empty();
    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "getProjects=1&with_only_code=1",
        dataType: "text",
        cache: true,
        success: function(r) {
            $('#project_select').empty();
            $('#project_select').append('<option value="0">Project</option>');
            $('#project_select').append(r);
        }
    });
}

$('#project_select').change(function() {
    $('#component_select').empty();
    $('#subset_select').empty();

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "projectId="+$(this).val(),
        dataType: "text",
        cache: true,
        success: function(r) {
            $('#component_select').empty();
            $('#component_select').append('<option value="0">Component</option>');
            $('#component_select').append(r);
        }
    });

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "getSubsetsFromProject=1&prefix_component=1&projectId="+$(this).val(),
        dataType: "text",
        cache: true,
        success: function(r) {
            $('#subset_select').empty();
            $('#subset_select').append('<option value="0">Subset</option>');
            $('#subset_select').append(r);
        }
    });

    let $boardSel = $('#board_select')

    if ($boardSel.length) {
        $boardSel.empty();

        $.ajax({
            type: "POST",
            url: "../includes/projectPickerSelects.php",
            data: "getBoardsFromProjectOptions=1&projectId="+$(this).val(),
            dataType: "text",
            cache: true,
            success: function(r) {
                $boardSel.empty();
                $boardSel.append('<option value="0">Board</option>');
                $boardSel.append(r);
            }
        });
    }
});

$('#component_select').change(function() {
    $('#subset_select').empty();
    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "fetchByComponent="+$(this).val(),
        dataType: "text",
        cache: true,
        success: function(r) {
            $('#subset_select').empty();
            $('#subset_select').append('<option value="0">Subset</option>');
            $('#subset_select').append(r);
        }
    });
});