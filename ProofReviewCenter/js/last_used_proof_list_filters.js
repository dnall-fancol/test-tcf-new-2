var filter_types = [
    'project', 'subset', 'side', 'type',
    'status', 'type'
];

var get_filter_called = 0;

$('#filter_form').submit(function() {
    save_prc_filters();
    return true;
});

function save_prc_filters() {
    if(typeof(localStorage) == undefined) return false;
    
    localStorage['project'] = $('#projectSelect').val();
    localStorage['subset'] = $('#subsetSelect').val();
    localStorage['side'] = $('#side').val();
    localStorage['type'] = $('#type').val();
    
    if(typeof(page_origin) != undefined && page_origin == 'active_proofs') {
        localStorage['status'] = $('#status').val();
        localStorage['sport'] = $('#sport').val();
        localStorage['division'] = $('#division').val();
    }
}

function get_prc_filters(force_submit, from_user_select) {
    if(typeof(localStorage) == undefined) return false;
    var force_submit = force_submit || false;
    var from_user_select = from_user_select || false;

    $.each(filter_types, function() {
        if(typeof(localStorage[this]) != undefined && localStorage[this]) {
            var id_ = '#'+this;

            if(this == 'project') {
                id_ = '#projectSelect';
                if(from_user_select)
                    return true;
            } else if(this == 'subset') {
                id_ = '#subsetSelect';
            }

            $(id_).val(''+localStorage[this]);
        }
    });

    if(get_filter_called == 0 && !from_user_select)
        getSubsets(true);

    if(force_submit)
        $('#filter_form').submit();

    get_filter_called++;
}

function filter_subset_loaded(force_submit, from_user_select) {
    var force_submit = force_submit || false;
    var from_user_select = from_user_select || false;
    get_prc_filters(force_submit, from_user_select);
}

$('#load_previous_filters').click(function() {
    get_filter_called = 0;
    if(typeof(page_origin) != undefined && page_origin == 'active_proofs') {
        window.location = 'selectProofSet.php?project='+localStorage['project']+'&subset='+localStorage['subset']+'&side='+localStorage['side']+'&status='+localStorage['status']+'&sport='+localStorage['sport']+'&division='+localStorage['division']+'&type='+localStorage['type'];
    } else {
        get_prc_filters();
    }
});

function has_previous_filters_set() {
    if(typeof(localStorage) == undefined) return false;
    var found_filters = false;

    $.each(filter_types, function() {
        if(typeof(localStorage[this]) != undefined && localStorage[this]) {
            found_filters = true;
            return false;
        }
    });

    if(found_filters)
        return true;

    return false;
}