function change_assignment_shared(id, assigned_to, action_, document_type_id) {
    $.ajax({
        type: "POST",
        url: "../ProofReviewCenter/class.DesignMaster.php",
        data: "change_assignment="+id+"&new_assignment_id="+assigned_to,
        dataType: "text",
        success: function(data) {
            if(action_ == 'redirect_dm_list')
                window.location = "DesignMasterReviewList.php?document_type_id="+document_type_id;
        }
    });
}