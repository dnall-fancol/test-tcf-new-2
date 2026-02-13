$(document).ready(function() {
    $.each(projects_for_select_, function() {
        projects_for_select[this.id] = this;
    });
});

$("#projSelect").bind("change", function() {
    var projectId = $(this).val();
    var currentView = $('#dashboardView').val();
    var newLoc = "DashProjectDetails.php?projectId="+projectId;
    if(currentView) {
        newLoc += '&dashboardView='+currentView;
    }
    window.location = newLoc;
});

$("#projSelect").live("focus", function() {
    var sel = $(this);
    sel.find('option').each(function() {
        var op = $(this);
        var p_id = op.val();
        op.text(projects_for_select[p_id].code + ' :: '+projects_for_select[p_id].name);
    });
});

$("#projSelect").live("blur", function() {
    var sel = $(this);
    sel.find('option').each(function() {
        var op = $(this);
        var p_id = op.val();
        op.text(projects_for_select[p_id].code);
    });
});