var licensor_production_server = 'http://170.55.134.215/';
var licensor_archive_server = 'http://64.135.71.232:8010/';

function openAnchorInFancybox(anchor) {
    anchor.fancybox({showNavArrows:false});
    anchor.trigger('click');
}

var licensor_source_builder = function(project_code, topps_card_id, panel_code, side, version,
                                       show_thumbnail, img_tag_classes) {
    var img_tag_classes = (typeof img_tag_classes !== 'undefined') ? img_tag_classes : [];
    var that = this;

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
    this.prod_licensor_server = licensor_production_server;
    this.archive_licensor_server = licensor_archive_server;
    this.image_source_no_server = project_code+'/'+project_code+'_Forms/images/'+image_str+'?'+tstamp;
    this.image_source = this.prod_licensor_server+this.image_source_no_server;
    this.licensor_script_image_disp = project_code+'_'+topps_card_id+'_'+side;
    this.image_tag_loaded_num = 1;
    this.anchor_tag = $("<a class='grouped_elements' rel='group1' href='"+this.image_source+"'/>");
    this.image_tag = $("<img/>")
        .error(function() {
            if(that.image_tag_loaded_num === 1) {
                that.image_source = that.archive_licensor_server+that.image_source_no_server;
                that.image_tag.attr('src', that.image_source);
                that.anchor_tag.attr('href', that.image_source);
            }
            that.image_tag_loaded_num++;
        })
        .attr("src", this.image_source);
    $.each(img_tag_classes, function(v) {
        if(v) {
            this.image_tag.addClass(v);
        }
    });
};

licensor_source_builder.prototype.get_img_tag = function() {
    return this.image_tag;
}

licensor_source_builder.prototype.get_fancy_box_tags = function() {
    return this.anchor_tag.append(this.get_img_tag());
}

licensor_source_builder.prototype.get_fancy_box_tags_with_eye = function(anchor_tag_classes) {
    var anchor_tag_classes = (typeof anchor_tag_classes !== 'undefined') ? anchor_tag_classes : [];
    $.each(anchor_tag_classes, function(v) {
        if(v && !this.anchor_tag.hasClass(v)) {
            this.anchor_tag.addClass(v);
        }
    });
    return this.anchor_tag.append($('<img title="View licensor" width="12" height="12" src="../images/eye2.png"/>'));
}

licensor_source_builder.prototype.get_licensor_creation_time = function(display_where) {
    //get_licensor_creation_time_(this.image_source, display_where); // spec change
    get_licensor_creation_time_(this.licensor_script_image_disp, display_where);
}

licensor_source_builder.prototype.display_licensor_creation_time_after_refresh_button = function() {
    this.get_licensor_creation_time('after_refresh_button');
}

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
