var possible_panel_from_dm_page_config = function(document_page_id)
{
	this.document_page_id = document_page_id;
	this.composition_method_id = null;
	this.card_type_id = null;
	this.panel_code = null;
	this.number_images_front = 0;
	this.number_images_back = 0;
	this.text_stats_vitals_required_front = null;
	this.text_stats_vitals_required_back = null;
	this.slvars_required_front = null;
	this.slvars_required_back = null;
};

possible_panel_from_dm_page_config.prototype.fetch = function(call_back)
{
	var that_config_o = this;
	$.ajax({
        type: "GET",
        url: "../includes/class.PossiblePanelConfig.php",
        data: 'api_req_possible_panel_config=1&fetch='+that_config_o.document_page_id,
        dataType: 'json',
        success: function (data) {
        	//console.log(data); return;
            $.each(data, function(k,v)
            {
            	if(that_config_o.hasOwnProperty(k))
            	{
            		that_config_o[k] = v;
            	}
            });
            call_back();
        }
    });
};

possible_panel_from_dm_page_config.prototype.save = function()
{
	var opts = encodeURIComponent(JSON.stringify(this));
	$.ajax({
        type: "POST",
        url: "../includes/class.PossiblePanelConfig.php",
        data: 'api_req_possible_panel_config=1&save='+opts,
        dataType: 'text',
        success: function (data) {

        }
    });
};

possible_panel_from_dm_page_config.prototype.append_view_to_dm_page_container = function(dm_page_container)
{
	var view = $('<div class="possible_panel_config_view"/>');
	var table = $('<table class="possible_panel_config_table"><thead><tr>'+
		'<th title="Please enter a panel code">Panel</th>'+
		'<th title="What subset composition method will it use?">Composition</th>'+
		'<th title="What card type will this subset hold?">Card Type</th>' +
		'<th title="Number of images this panel will have on the front">Num Img FR</th>'+
		'<th title="Number of images this panel will have on the back">Num Img BK</th>' +
		'<th title="Will this panel have text, stats, or vitals on the front?">TSV FR</th>'+
		'<th title="Will this panel have text, stats, or vitals on the back?">TSV BK</th>'+
		'<th title="Will this panel have Subject List variables on the front?">SL Vars FR</th>'+
		'<th title="Will this panel have Subject List variables on the back?">SL Vars BK</th></tr></thead></table>');
	var table_tbody = $('<tbody></tbody>');
	var row = $('<tr></tr>');
	var panel_code = (this.panel_code) ? this.panel_code : '';
	var number_images_front = (this.number_images_front) ? this.number_images_front : 0;
	var number_images_back = (this.number_images_back) ? this.number_images_back : 0;
	var text_stats_vitals_required_front = (this.text_stats_vitals_required_front == 1) ? 'checked="checked"' : '';
	var text_stats_vitals_required_back = (this.text_stats_vitals_required_back == 1) ? 'checked="checked"' : '';
	var slvars_required_front = (this.slvars_required_front == 1) ? 'checked="checked"' : '';
	var slvars_required_back = (this.slvars_required_back == 1) ? 'checked="checked"' : '';

	var composition_method_id = $('<select class="possible_composition_method_id"/>');
	composition_method_id.append('<option value="1">Automatic</option>');
	composition_method_id.append('<option value="2">Manual Topps</option>');
	composition_method_id.append('<option value="3">Manual Rex</option>');
	if(this.composition_method_id) composition_method_id.val(''+this.composition_method_id);

	var card_type_id = $('<select class="possible_card_type_id"/>');
	card_type_id.append('<option value="1">Normal</option>');
	card_type_id.append('<option value="7">Spined</option>');
	card_type_id.append('<option value="3">3 Hinged Book</option>');
	card_type_id.append('<option value="2">2 Hinged Book</option>');
	card_type_id.append('<option value="4">4 Hinged Book</option>');
	card_type_id.append('<option value="5">5 Hinged Book</option>');
	card_type_id.append('<option value="6">6 Hinged Book</option>');

	if(this.card_type_id) card_type_id.val(''+this.card_type_id);

	row.append('<td><input type="text" class="possible_panel_code" value="'+panel_code+'"/></td>');
	row.append($('<td/>').append(composition_method_id));
	row.append($('<td/>').append(card_type_id));
	row.append('<td><input type="text" class="possible_number_images_front" value="'+number_images_front+'"/></td>');
	row.append('<td><input type="text" class="possible_number_images_back" value="'+number_images_back+'"/></td>');
	row.append('<td><input type="checkbox" class="possible_text_stats_vitals_required_front" '+text_stats_vitals_required_front+'"/></td>');
	row.append('<td><input type="checkbox" class="possible_text_stats_vitals_required_back" '+text_stats_vitals_required_back+'"/></td>');
	row.append('<td><input type="checkbox" class="possible_slvars_required_front" '+slvars_required_front+'"/></td>');
	row.append('<td><input type="checkbox" class="possible_slvars_required_back" '+slvars_required_back+'"/></td>');
	dm_page_container.find('.possible_panel_config_view').remove();
	dm_page_container.append(view.append(table.append(table_tbody.append(row))));
};

$('.possible_panel_config_table input, .possible_panel_config_table select').live('change', function()
{
	var input_changed = $(this);
	var input_changed_new_val = input_changed.val();
	if(input_changed.attr('type') == 'checkbox')
	{
		if(input_changed.is(':checked'))
		{
			input_changed_new_val = 1;
		}
		else
		{
			input_changed_new_val = 0;
		}
	}
	var page_element = input_changed.closest('.page');
	var page = doc_.find_page(page_element.attr('id').split('_').pop());
	var possible_panel_config = page.possible_panel_config;
	var classList = input_changed.attr('class').split(/\s+/);
	$.each(classList, function(index, item){
    	var item_split = item.split('_');
    	if(item_split.shift() == 'possible')
    	{
    		var class_property = item_split.join('_');
    		if(possible_panel_config.hasOwnProperty(class_property))
    		{
    			edit_made = true;
    			possible_panel_config[class_property] = input_changed_new_val;
    		}
    	}
	});
	possible_panel_config.save();
});