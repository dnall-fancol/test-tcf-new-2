var automap = true;

$$('.target_variable_select').addEvent('change',function(event) {
    if(!automap) return;
    var selected_option = this.getElement(':selected');
    var value = selected_option.value;
    var selected_value_text = selected_option.get('text');
    if(!value) return;

    var value_split = value.split('-');
    if(value_split.length != 2) return;

    var source_card_variable_id = value_split[0];
    var target_card_variable_id = value_split[1];
    var row_parent = this.getParent().getParent();
    var row_data = get_var_info_from_row(row_parent);
    if(!row_data.subject_number || !row_data.source_variable_name) return;

    var remaining_rows_in_table = row_parent.getAllNext();
    remaining_rows_in_table.each(function(el) {
        var remaining_row_data = get_var_info_from_row(el);
        if(!remaining_row_data.subject_number || !remaining_row_data.source_variable_name)
            return true;

        if(row_data.subject_number === remaining_row_data.subject_number
            && row_data.source_variable_name === remaining_row_data.source_variable_name) {
            remaining_row_data.target_variable_select_ele.getElements('option').each(function(op) {
                if(selected_value_text === op.get('text')) {
                    remaining_row_data.target_variable_select_ele.set('value', op.value);
                    return false;
                }
            });
        }
    });
});

$('automap_setting').addEvent('click', function(event){
    event.stop();
    var text = this.get('text');
    var setting_type = text.toLowerCase();

    if(setting_type === 'off') {
        var new_setting_type = 'on';
        automap = true;
    } else {
        var new_setting_type = 'off';
        automap = false;
    }

    this.set('text', new_setting_type.charAt(0).toUpperCase() + new_setting_type.slice(1));
});

$('reset_targets').addEvent('click', function(event){
    event.stop();
    var table_tbody = document.id('fetch_pu_performer_tbody_ele');
    var rows = table_tbody.getElements('tr');
    rows.each(function(tr,trCount) {
        var select_ele = tr.getElement('.target_variable_select');
        if(select_ele) {
            select_ele.set('value', '');
        }
    });
});

function get_var_info_from_row(row_parent) {
    var data = {};
    data.subject_td = row_parent.getChildren('.subject_number_td');
    data.source_variable_td = row_parent.getChildren('.source_variable_name');
    data.subject_number = data.subject_td.get('text')[0];
    data.source_variable_name = data.source_variable_td.get('text')[0];
    data.target_variable_select_ele = row_parent.getElement('.target_variable_select');
    return data;
}

function fetchDataCardVariablePerformer(fetch) {
    document.getElementById('btnSubmit').disabled = true;

    var obj = {
        method: 'get',
        url: 'requestHandler.php',
        onSuccess: callBackFuncPerformer
    }

    var myRequest = new Request(obj);
    var id = document.getElementById('project').value;
    myRequest.send('fetch=' + fetch + '&id=' + id);		//send AJAX request
}

function callBackFuncPerformer(responseText, responseXML) {
    var response = trim(unescape(responseText));

    if (response != "") {
        var component_array = response.split("|");
        //create HTML string which will creat drop down menu
        var html_string = '<select name="component" id="component"><option value="" selected>Select</option>';

        //loop though all the elements of response and attach them as an option to drop down menu
        for (var i = 0; i < component_array.length; i++) {
            var pair_array = component_array[i].split("~");
            html_string += '<option value="' + pair_array[0] + '"';

            if (pair_array[0] == selected_component) {
                html_string += ' selected';
            }

            html_string += '>' + pair_array[1] + '</option>';
        }

        html_string += '</select>';											//attach end of drop down menu
        document.getElementById('component_div').innerHTML = html_string;		//put drop down menu at proper place on HTML form
    }

    document.getElementById('btnSubmit').disabled = false;					//enable the submit button
}