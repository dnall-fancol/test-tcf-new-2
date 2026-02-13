function buildFilterString()
{
    var dashboardViewId = $("#dashboardView").val();
    if(dashboardViewId == "grid")
        window.open('DashMain_V2.php');
    else if(dashboardViewId == "image_view") {
        var loc = 'DashMainImageView.php?';
        if($("#showMyProjects").is(":checked"))
            loc += "&showMyProjects=1";
        if($("#showAllProjects").is(":checked"))
            loc += "&showAllProjects=1";
        window.location = loc;
    }
    else if(dashboardViewId == "billing")
        window.open('imageBillingView.php');
    else if(dashboardViewId == "user_settings")
        window.location = "../Messaging/userPreferences.php";
    else {
        var projectDivisionId = $("#projectDivision").val();

        if($("#showMyProjects").is(":checked") || $("#showFullProjectName").is(":checked") || $("#showAllProjects").is(":checked")
            || $("#showShipped").is(":checked") || $("#excludeBilled").is(":checked") || projectDivisionId) {
            var loc = "DashMain.php?dashboardView="+dashboardViewId;

            if($("#showMyProjects").is(":checked")) {
                loc += '&showMyProjects=1';
            }

            if($("#showFullProjectName").is(":checked")) {
                loc += '&showFullProjectName=1';
            }

            if($("#showAllProjects").is(":checked")) {
                loc += '&showAllProjects=1';
            }

            if($("#showShipped").is(":checked")) {
                loc += '&showShipped=1';
            }

            if($("#excludeBilled").is(":checked")) {
                loc += '&excludeBilled=1';
            }

            if(projectDivisionId) {
                loc += '&projectDivisionId='+projectDivisionId;
            }

            window.location = loc;
        } else {
            var loc = "DashMain.php?clearFilters=1&dashboardView=" + dashboardViewId + "";

            window.location = loc;
        }
    }
}

$("#showMyProjects").live("click", buildFilterString);
$("#showAllProjects, #showFullProjectName, #dashboardView, #showShipped, #excludeBilled, #projectDivision").live("change", buildFilterString);

function get_dash_views(selectedViewId, remove_first) {
    if(typeof remove_first === 'undefined')
        remove_first = true;

    $.ajax({
        type: "POST",
        url: "../Messaging/class.dashboardView.php",
        data: "getDashboardViews="+user_id,
        dataType: "json",
        cache: true,
        success: function(data) {
            $.each(data, function() {
                if(this.id != 20 && this.id != 29 && this.id != 19 && this.id != 37) { // don't show image view on main dashboard
                    if(selectedViewId == this.id) {
                        $("#dashboardView").append("<option selected value='" + this.id + "'>" + this.name + "</option>");
                    } else {
                        $("#dashboardView").append("<option value='" + this.id + "'>" + this.name + "</option>");
                    }
                }
            });
            if(remove_first) $("#dashboardView option:eq(0)").remove();
            $("#dashboardView").append("<option value='grid'>Grid View</option>");
            $("#dashboardView").append("<option value='image_view'>Image View</option>");
            if(user_type == 'rex') {
                $("#dashboardView").append("<option value='billing'>Billing View</option>");
            }
            $("#dashboardView").append("<option value='user_settings'>User Settings</option>");
            if(current_view_name) {
                $("#dashboardView option[value="+current_view_name+"]").attr('selected', 'selected');
            }
        }
    });
}