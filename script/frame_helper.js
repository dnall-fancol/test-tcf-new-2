function get_project_frames(project_code) {
    $.ajax({
        type: "POST",
        url: "../includes/class.FrameHelper.php",
        data: "api_req=1&get_project_frames="+project_code,
        dataType: "json",
        cache: true,
        success: function(r) {
            //console.log(r);
            display_frames(r);
        }
    });
}