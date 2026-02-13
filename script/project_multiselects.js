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
    $('#subset_select').empty();

    $.ajax({
        type: "POST",
        url: "../includes/projectPickerSelects.php",
        data: "getSubsetsFromProject=1&prefix_component_table=1&projectId="+$(this).val(),
        dataType: "text",
        cache: true,
        success: function(r) {
            $('#subset_select').empty();
            $('#subset_select').append(r);
        }
    });
    
});
