function set_project_billed(project_id, billed, user_id, cb) {
    var billed_props = {};
    billed_props.project_id = project_id;
    billed_props.billed = billed;
    billed_props.user_id = user_id;
    billed_props.type = 'set_project_billed';

    $.ajax({
        type: "POST",
        url: "../ObjectManagementTools/Save.php",
        data: billed_props,
        dataType: 'json',
        success: cb
    });
}