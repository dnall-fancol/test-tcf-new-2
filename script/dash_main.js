$('#dropdown_filters_button').click(function() {
    var that_filters_wrap = $('#dropdown_filters');

    if(that_filters_wrap.is(':visible')) {
        that_filters_wrap.fadeOut();
        return;
    }

    that_filters_wrap.fadeIn();
});

$(".openCumulus").live("click", function(){
    var getAttributesArr = $(this).parent().attr('id').split('_');
    var projectId = getAttributesArr[1];
    var subsetName = getAttributesArr[2];
    var toppsCardId = getAttributesArr[3];
    var reportId = '1';

    var width = 1300;
    var height = 725;
    var left = parseInt((screen.availWidth / 2) - (width / 2));
    var top = parseInt((screen.availHeight / 2) - (height / 2));
    var windowFeatures = "width=" + width + ",height=" + height + ",menubar=yes,toolbar=no,scrollbars=yes,resizable=yes,left=" + left + ",top=" + top + "screenX=" + left + ",screenY=" + top;

    child4 = window.open("../reports/reports.php?project=" + projectId + "&report=" + reportId + "", "Card Images Info", windowFeatures);
});

$("#send_message").bind("submit", function() {
    if ($("#subject").val().length < 1 || $("#message").val().length < 1) {
        $("#send_error").show();
        $.fancybox.resize();
        return false;
    }

    var subject = $("#subject").val();
    var message = $("#message").val();

    var message_type_id = "2";

    $.ajax({
        type: "POST",
        dataType: "html",
        async: false,
        url: "../Messaging/message_send_process.php",
        data: "subject=" + encodeURIComponent(subject) + "&message_type_id=" + message_type_id + "&message=" + encodeURIComponent(message) + "&recipients=" + userRecipientId + "&message_category_id=0&inResponseTo=0&assignedTo=" + userRecipientId + "&projectSelect=0&subsetSelect=0&panelSelect=0",
        success: function(msg) {
            $.fancybox.close();
        }
    });

    return false;
});

$("#cardSearch").live("change", function() {
    var searchString = $("#cardSearch").val();
    $("#searchResultsCard").fadeOut();
    $("#search_table_body").empty();

    $.ajax({
        type: "POST",
        url: "DashMiscInfo.php",
        data: "cardSearch=" + searchString + "",
        dataType: "json",
        success: function(json) {
            var previous_project_code = '';
            if(searchString.indexOf("|") === -1) {
                if($("#searchResultsCard thead tr").find('th').size() > 3) {
                    $("#searchResultsCard thead tr").find('th').eq(-1).remove();
                }
                $.each(json, function() {
                    if(this.project_code == previous_project_code) { return true; }
                    $("#search_table_body").append("<tr><td><a href='DashSubsetDetails.php?subsetId=" + this.subset_id + "&cardId=" + this.card_id + "'>" + this.topps_card_id + "</a></td><td><a href='DashProjectDetails.php?projectId=" + this.project_id + "'>" + this.project_code + "</a></td><td><a href='DashSubsetDetails.php?subsetId=" + this.subset_id + "&cardId=" + this.card_id + "'>" + this.subset_name + "</a></td></tr>");
                    previous_project_code = this.project_code;
                });
            } else {
                if($("#searchResultsCard thead tr").find('th').size() == 3) {
                    $("#searchResultsCard thead tr").append("<th>Proof Name</th>");
                }
                $.each(json, function() {
                    if(this.project_code == previous_project_code) { return true; }
                    $("#search_table_body").append("<tr><td><a href='DashSubsetDetails.php?subsetId=" + this.subset_id + "&cardId=" + this.card_id + "'>" + this.topps_card_id + "</a></td><td><a href='DashProjectDetails.php?projectId=" + this.project_id + "'>" + this.project_code + "</a></td><td><a href='DashSubsetDetails.php?subsetId=" + this.subset_id + "&cardId=" + this.card_id + "'>" + this.subset_name + "</a></td><td><a href='../ProofReviewCenter/getProofSetAnnotations.php?id=" + this.proof_set_id + "&proof_set_page_id=" + this.proof_set_page_id + "'>" + this.proof_set_name + "</a></td></tr>");
                    previous_project_code = this.project_code;
                });
            }

            $("#searchResultsCard").fadeIn('fast', function() {
                window.scrollTo(0, $('body').height());
            });
        }
    });
});