function get_popup_dr_set(set_id) {
    /*$.ajax({
        type: 'POST',
        url: '../DataRepository/class.DataRepositoryHelper.php',
        data: 'api_req=1&get_dr_set='+set_id,
        dataType: 'json',
        success: function(data) {
            popup_set(set);
        }
    });*/

    var req = new Request.JSON({
        method: 'get',
        url: '../DataRepository/class.DataRepositoryHelper.php',
        data: { 'api_req' : '1', 'get_dr_set' : set_id },
        onComplete: function(set) { popup_set(set); }
    }).send();
}

var ctrlDown = false;

function popup_set(set) {
    //console.log(set); return;
    /*var popup_html = $('<div/>')
        .append('<div id="raw_set_wrapper">'+set.raw_data+'</div>');

    $.fancybox(popup_html.html(), {
        'autoDimensions'	: true
    });*/

    var popup = '<textarea id="raw_set_area" class="raw_set_wrapper">'+set.raw_data+'</textarea>';

    Shadowbox.open({
        content:    popup,
        player:     "html",
        title:      'Set: '+set.id,
        width:      830,
        height:     575,
        options : {
            onOpen : function() {
                $(document.body).addEvent("keydown:relay(.raw_set_wrapper)", function(event, element) {
                    if (event.key.toLowerCase() == 'control' || event.key.toLowerCase() == '[' || event.meta) ctrlDown = true;

                    if (ctrlDown && (event.key.toLowerCase() == 'f' ||event.key.toLowerCase() == 'a' || event.key.toLowerCase() == 'c' || event.key.toLowerCase() == 'v')) return true;

                    event.stop();
                    return false;
                });

                $(document.body).addEvent("keyup:relay(.raw_set_wrapper)", function(event, element) {
                    if (event.key.toLowerCase() == 'control' || event.key.toLowerCase() == '[' || event.meta) ctrlDown = false;
                });
            }
        }
    });
}

function dr_set_popup_handler(id) {
    var set_id = id.split('_').pop();
    get_popup_dr_set(set_id);
}