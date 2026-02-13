var variable_info = function(card_panel_id, side)
{
	this.card_panel_id = card_panel_id;
	this.side = side;
	this.variable_data = null;
	this.variable_display = null;
};

variable_info.prototype.fetch_info = function(callback)
{
	var this_var_info = this;
	var default_callback = function(r)
	{
		this_var_info.variable_data = r;
	};
	callback = typeof callback !== 'undefined' ? callback : default_callback;
	$.ajax (
	{
        type: "GET",
        url: "../api/getCardPanelVariableInfo.php",
        data: "card_panel_id="+this.card_panel_id+"&side="+this.side,
        dataType: "json",
        success: callback
    });
};

variable_info.prototype.get_variable_display = function()
{
	var data_wrap = $('<div id="variable_info_display_wrap"/>');
	if(this.variable_data === null)
	{
		data_wrap.append('No variables to display');
		return data_wrap;
	}
	var nonsourced = $('<table class="variable_info_table" id="nonsourced_variable_info_display_wrap"><thead><tr><th>Var Name</th><th>Status</th></tr></thead></table>');
	var nonsourced_tbody = $('<tbody/>');
	var slsourced = $('<table class="variable_info_table" id="slsourced_variable_info_display_wrap"><thead><tr><th>Var Name</th><th>SL Col</th><th>Status</th></tr></thead></table>');
	var slsourced_tbody = $('<tbody/>');
	$.each(this.variable_data.sl, function()
	{
		var row = $('<tr/>');
		var status_col = (this.missing === true) ? 'Missing' : 'Received';
		row.append('<td>'+this.subset_variable.name+'</td>');
		row.append('<td>'+this.source_field_formatted+'</td>');
		row.append('<td>'+status_col+'</td>');
		slsourced_tbody.append(row);
	});
	$.each(this.variable_data.nonsourced, function()
	{
		var row = $('<tr/>');
		var status_col = (this.missing === true) ? 'Missing' : 'Received';
		row.append('<td>'+this.subset_variable.name+'</td>');
		row.append('<td>'+status_col+'</td>');
		nonsourced_tbody.append(row);
	});
	data_wrap.append($('<h4 class="sourced_title">SL Sourced Variables</h4>'));
	data_wrap.append(slsourced.append(slsourced_tbody));
	data_wrap.append($('<h4 class="sourced_title">Non Sourced Variables</h4>'));
	data_wrap.append(nonsourced.append(nonsourced_tbody));
	this.variable_display = data_wrap;
	return data_wrap;
};

variable_info.prototype.show_variable_display_in_lightbox = function()
{
	var popup_html = $('<div/>').append(this.variable_display);
    $.fancybox (
        popup_html.html(),
        {
            'autoDimensions'	: true
        }
    );
};

$('.slvars_cps_wrap').live('click', function()
{
	var that = $(this);
	var that_split_id = that.attr('id').split('_');
	var side = that_split_id.pop();
	var card_panel_id = that_split_id.pop();

	var this_var_info = new variable_info(card_panel_id, side);
	var fetch_var_cb = function(r)
	{
		this_var_info.variable_data = r;
		this_var_info.get_variable_display();
		this_var_info.show_variable_display_in_lightbox();
	};
	this_var_info.fetch_info(fetch_var_cb);
});