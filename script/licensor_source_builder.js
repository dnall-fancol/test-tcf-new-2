var licensor_production_server = 'http://170.55.134.215/';
var licensor_archive_server = 'http://64.135.71.232:8010/';

function openAnchorInFancybox(anchor) {
    anchor.fancybox({showNavArrows:false});
    anchor.trigger('click');
}

var licensor_source_builder = function(project_code, topps_card_id, panel_code, side, version, show_thumbnail) {
    var image_str = project_code+'_'+topps_card_id;

    if(panel_code && panel_code != 'A')
        image_str += panel_code;

    if(side == 'F')
        side = 'FR';

    if(side == 'B')
        side = 'BK';

    if(side != 'FR' && side != 'BK')
        side = 'FR';

    image_str += '_'+side;

    /*if(version && version != 1)
        image_str += '_V'+version;*/ // Todo: Per Leo 5/5/14

    image_str += '.jpg';

    if(show_thumbnail)
        image_str = 'th'+image_str;

    var tstamp = new Date().getTime();
    this.image_source = 'http://170.55.134.215/'+project_code+'/'+project_code+'_Forms/images/'+image_str+'?'+tstamp;
    this.licensor_script_image_disp = project_code+'_'+topps_card_id+'_'+side;
};

function get_licensor_creation_time_(licensor_src, display_where) {
    var is = encodeURIComponent(licensor_src);
    $('#licensor_creation_time').remove();

    $.ajax({
        type: "POST",
        url: "../includes/class.LicensorHelper.php",
        data: "api_req=1&get_file_creation_date="+is,
        dataType: "text",
        cache: false,
        success: function(r) {
            if(display_where == 'after_refresh_button') {
                $('#fancybox-refresh').after('<div id="licensor_creation_time">'+r+'</div>');
            }
        }
    });
}

licensor_source_builder.prototype.get_licensor_creation_time = function(display_where) {
    //get_licensor_creation_time_(this.image_source, display_where); // spec change
    get_licensor_creation_time_(this.licensor_script_image_disp, display_where);
}

licensor_source_builder.prototype.display_licensor_creation_time_after_refresh_button = function() {
    this.get_licensor_creation_time('after_refresh_button');
}