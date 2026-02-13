var $categorySel, $projectSel;

$(document).ready(function() {
    $categorySel = $('#categorySel');
    $projectSel = $('#projectSel');

    $categorySel.change(function () {
        var id = $categorySel.val();

        if(id) {
            window.location = "manageDesignMilestones.php?projectCategoryId="+id;
        }
    });

    $projectSel.change(function () {
        var id = $projectSel.val();

        if(id) {
            window.location = "manageDesignMilestones.php?projectId="+id;
        }
    });
});