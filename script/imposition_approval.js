$(document).ready(function() {

    $('.approve_all_check').change(function() {
        var impo_id_str = $(this).parent().parent().attr('id');
        var impo_id_arr = impo_id_str.split('_');
        var impo_id = impo_id_arr[1];
        var cpside = impo_id_arr[2];
        var impo_str = ''+impo_id+'_'+cpside;
        if($(this).is(':checked')) {
            imposition_ids.push(impo_str);
        } else {
            imposition_ids.splice(imposition_ids.indexOf(impo_str), 1);
        }
        //console.log(imposition_ids);
    });

    $('#approve_all_cps').click(function() {
        var note = $('textarea#approve_all_cps_note').val();
        if(!note) { alert('Please provide a note for reference purposes.'); return; }
        var con = confirm('This will approve ALL cards panel sides in this imposition. Are you sure?');
        if(con) {
            var info_text = 'Pages have been approved. This page will refresh automatically when the dashboard has been updated with the changes.';
            $('#approve_all_holder').replaceWith('<p>'+info_text+'</p>');
            var imp_id, imp_side, imp_arr, imposition_req_str = 'approve_all_in_imposition=[';
            $.each(imposition_ids, function() {
                imp_arr = this.split('_');
                imp_id = imp_arr[0];
                imp_side = imp_arr[1];
                imposition_req_str += JSON.stringify({ 'imposition_id': imp_id, 'imposition_side': imp_side, 'note': note })+',';
            });
            imposition_req_str = imposition_req_str.slice(0, -1) + ']';
            //console.log(imposition_req_str); return;
            approve_all_cps_in_impo(imposition_req_str);
        }
    });

    function approve_all_cps_in_impo(imposition_req_str) {
        $.ajax({
            type: "POST",
            url: "DashMiscInfo.php",
            data: imposition_req_str,
            dataType: "json",
            success: function(data) {
                update_cps_card_list(data, 0);
            }
        });
    }

    function update_cps_card_list(data, key) {
        $.ajax({
            type: "GET",
            url: "_cron_updateCardList_panel_side.php",
            data: "updateBySubset="+data[key],
            success: function() {
                if(key < data.length) {
                    update_cps_card_list(data, key+1);
                    //console.log("Subset: "+data[key]+" Done.");
                } else {
                    if(is_single_imposition) {
                        window.location = "DashImpositionDetails.php?imposition_id="+imposition_ident+"&side="+imposition_side_;
                    } else {
                        window.location = "DashProjectDetails.php?projectId="+imposition_in_project+"&dashboardView=&showByImposition=1";
                    }
                }
            }
        });
    }
});