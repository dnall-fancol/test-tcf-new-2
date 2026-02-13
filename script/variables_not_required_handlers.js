$('.vars_not_req_front').live('click', function(e) {
    change_variables_required($(this), e, 'front');
});

$('.vars_not_req_back').live('click', function(e) {
    change_variables_required($(this), e, 'back');
});

function change_variables_required(td_ele, e, side_disp) {
    if (!e.shiftKey) return;

    var subset_panel_id = td_ele.closest('tr').attr('id').split('_').pop();
    var change_to = (td_ele.text().toLowerCase() == 'yes') ? 'no' : 'yes';
    var change_to_bool = (change_to == 'yes') ? 0 : 1;

    $.ajax({
        type: "POST",
        url: "Save.php",
        data: "type=change_variables_required&subset_panel_id="+subset_panel_id+"&change_to="+change_to_bool+"&side_disp="+side_disp,
        dataType: "json",
        success: function(r) {
            //console.log(r); return;
            if(r !== true) {
                alert('This panels variable required status could not be changed.');
            } else {
                td_ele.empty();
                td_ele.append(change_to);
            }
        }
    });
}