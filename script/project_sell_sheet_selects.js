function get_projects() {
    $('#project_select').empty();
    console.log('ddd');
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

$('#project_sell_sheet_select').change(function() {
    $('#component_select').empty();
       $.ajax({
            type: "POST",
            url: "../includes/projectPickerSelects.php",
            data: "projectSellSheet='projectSellSheet'&project=" + $('#project_sell_sheet_select option:selected').html()+'&subset_id='+subset_id,
            dataType: "text",
            cache: true,
            success: function (r) {
                console.log(r);
                
            console.log('aaa');
                $('#component_select').empty().append(r);
            }
        });

});
