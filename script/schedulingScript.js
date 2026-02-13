function trim (str, charlist)
{
    str += '';

    if (!charlist) {
         whitespace = " \n\r\t\f\x0b\xa0\u2000\u2001\u2002\u2003\u2004\u2005\u2006\u2007\u2008\u2009\u200a\u200b\u2028\u2029\u3000";
    } else {
        charlist += '';
        whitespace = charlist.replace(/([\[\]\(\)\.\?\/\*\{\}\+\$\^\:])/g, '$1');
    }

    l = str.length;

    for (i = 0; i < l; i++) {
        if (whitespace.indexOf(str.charAt(i)) === -1) {
            str = str.substring(i);
            break;
        }
    }

    l = str.length;

    for (i = l - 1; i >= 0; i--) {
        if (whitespace.indexOf(str.charAt(i)) === -1) {
            str = str.substring(0, i + 1);
            break;
        }
    }

    return whitespace.indexOf(str.charAt(0)) === -1 ? str : '';
}

function validateFrmManageMilestoneTypes()
{
	if(document.getElementById('name').value == "")
	{
		newBox.error('Please enter name for new milestone type');
		document.getElementById('name').focus();
		return false;
	}
}

function validateEditMilestoneTypes(no, id)
{
	if(document.getElementById('type_'+no).value == "")
	{
		newBox.error('Please enter milestone type on row no '+no);
		document.getElementById('type_'+no).focus();
		return false;
	}
	document.getElementById('id').value = id;
	document.getElementById('operation').value = "update";
	document.getElementById('row_no').value = no;
	document.forms["frmExistingMilestoneTypes"].submit();
}

function validateDeleteMilestoneTypes(no, id)
{
    newBox.confirm("<strong><font color='red'>Are you sure you want to delete this milestone type?</font></strong>", {
        onComplete: function(returnvalue) {
            if (returnvalue)
            {
                document.getElementById('id').value = id;
                document.getElementById('operation').value = "delete";
                document.getElementById('row_no').value = no;
                document.forms["frmExistingMilestoneTypes"].submit();
            }
            else
            {
                return false;
            }
        }
    });
}

function validateFrmCreateMilestone()
{
	if(document.getElementById('name').value == "")
	{
		newBox.error('Please enter a name for milestone');
		return false;
	}
	if(document.getElementById('type').value == "")
	{
		newBox.error('Please select milestone type');
		return false;
	}
	if(document.getElementById('seq_no').value == "")
	{
		newBox.error('Please enter a sequence no for milestone');
		return false;
	}
	else
	{
		if(isNaN(document.getElementById('seq_no').value))
		{
			newBox.error('Sequence no can be numeric only');
			return false;
		}
		var rows = document.getElementById('rows').value;
		var new_seq_no = document.getElementById('seq_no').value;
		for(var i=1; i<rows; i++)
		{
			current_seq_no = document.getElementById('sequence_no_'+i).value;
			if(current_seq_no == new_seq_no)
			{
				newBox.error('Sequence number '+new_seq_no+' is already assigned, please use a unique sequence number');
				return false;
			}
		}
	}
	if(document.getElementById('days').value == "")
	{
		newBox.error('Please enter default number of days for milestone');
		return false;
	}
	else
	{
		if(isNaN(document.getElementById('days').value))
		{
			newBox.error('Default no of days can be numeric only');
			return false;
		}
		var name_lowercase = document.getElementById('name').value.toLowerCase();
		if(name_lowercase.indexOf("printer") != -1)
		{
			if(document.getElementById('days').value != 0)
			{
				newBox.error("Number of days for Printer milestone should be 0 only");
				return false;
			}
			else if(document.getElementById('days').value <= 0)
			{
				newBox.error("Number of days should be at least 1 ");
				return false;
			}
		}
		else
		{

		}
	}
	if(document.getElementById('threshold').value == "")
	{
		newBox.error("Please enter threshold for milestone");
		return false;
	}
	else
	{
		if(isNaN(document.getElementById('threshold').value))
		{
			newBox.error("Threshold value can be numeric only");
			return false;
		}
		if(document.getElementById('threshold').value > 100 || document.getElementById('threshold').value <=0)
		{
			newBox.error("Threshold value can be between 1 to 100 only");
			return false;
		}
	}
	if(document.getElementById('role').value == "")
	{
		newBox.error("Please select user role responsible for milestone");
		return false;
	}
}

function validateFrmFetchMilestone()
{
	if(document.getElementById('type').value == "")
	{
		newBox.error('Please select milestone type');
		return false;
	}
}

function validateFrmManageMilestones()
{
	var rows = document.getElementById('rows').value;
	var sequence_array = new Array();
	for(i=1; i<rows; i++)
	{
		if(document.getElementById('type_'+i).value == "")
		{
			newBox.error('Please select milestone type at row no '+i);
			return false;
		}
		if(document.getElementById('threshold_'+i).value == "")
		{
			newBox.error('Please enter threshold value at row no '+i);
			return false;
		}
		else
		{
			if(isNaN(document.getElementById('threshold_'+i).value))
			{
				newBox.error('Threshold value at row '+i+' can be numeric only');
				return false;
			}
			if(document.getElementById('threshold_'+i).value < 1 || document.getElementById('threshold_'+i).value > 100)
			{
				newBox.error('Threshold value at row '+i+' can be between 1 and 100 only');
				return false;
			}
		}
		if(document.getElementById('sequence_no_'+i).value == "")
		{
			newBox.error('Please enter sequesnce no at row no '+i);
			return false;
		}
		else
		{
			if(isNaN(document.getElementById('sequence_no_'+i).value))
			{
				newBox.error('Sequence no at row '+i+' can be numeric only');
				return false;
			}
		}
		if(document.getElementById('name_'+i).value == "")
		{
			newBox.error('Please enter milestone name at row no '+i);
			return false;
		}
		else
		{
			sequence_array.push(document.getElementById('sequence_no_'+i).value);
		}
		if(document.getElementById('days_'+i).value == "")
		{
			newBox.error('Please enter default no of days at row no '+i);
			return false;
		}
		else
		{
			if(isNaN(document.getElementById('days_'+i).value))
			{
				newBox.error('Default no of days at row '+i+' can be numeric only');
				return false;
			}
			var lowecase_name = document.getElementById('name_'+i).value.toLowerCase();
			if(lowecase_name.indexOf("printer") != -1)
			{
				if(document.getElementById('days_'+i).value != 0)
				{
					newBox.error("Default days for printer milestone should be 0");
					return false;
				}
			}
			else if(document.getElementById('days_'+i).value == 0)
			{
				newBox.error('Default no of days can not be 0 at row no '+i);
				return false;
			}
		}
		if(document.getElementById('role_'+i).value == "")
		{
			newBox.error('Please select user role responsible for milestone at row no '+i);
			return false;
		}
	}
	var sorted_no = sequence_array.sort();
	for(i=0; i < sorted_no.length; i++)
	{
		if(sorted_no[i+1] == sorted_no[i])
		{
			newBox.error("Sequence number '"+sorted_no[i]+"' is given to two milestones, please assign unique sequence number to each milestone");
			return false;
		}
	}
}

function validateFrmManageProjectMilestones()
{
	if(document.getElementById('project').value == "")
	{
		newBox.error('Please select a project');
		document.getElementById('project').focus();
		return false;
	}
}

function validateFrmUpdateMilestones()
{
	var rows = document.getElementById('rows').value;
	var flag = false;
	for(i=1; i<rows; i++)
	{
		if(document.getElementById('milestone_'+i).checked)
		{
			flag = true;
		}
		if(document.getElementById('days_'+i).value == "")
		{
			newBox.error('Please enter estimated no of days at row no '+i);
			return false;
		}
		else
		{
			if(isNaN(document.getElementById('days_'+i).value))
			{
				newBox.error('Estimated no of days at row '+i+' can be numeric only');
				return false;
			}
			if(document.getElementById('milestone_'+i).value == document.getElementById('max_id').value)
			{
				if(document.getElementById('days_'+i).value != 0)
				{
					newBox.error("Estimated no of days for last milestone should be 0");
					return false;
				}
			}
			/*else if(document.getElementById('days_'+i).value <= 0 || document.getElementById('days_'+i).value > 100)
			{
				newBox.error('Estimated no of days can not be 0 at row no '+i);
				return false;
			}*/
		}
	}
	if(!flag)
	{
		newBox.error('Please select at least one milestone for project');
		return false;
	}
}

function validateFrmManageProjectSchedule()
{
	if(document.getElementById('project').value == "")
	{
		alert('Please select a project');
		document.getElementById('project').focus();
		return false;
	}
}

function validateDate(self, milestone_id, target_type, target_id, files_to_printer_confirm)
{
	if(typeof files_to_printer_confirm === "undefined") files_to_printer_confirm = false;
	var box_value = self.value;
	var max_id = document.getElementById('max_id').value;
	var new_value;
	var previously_empty = false;
	if(box_value == "")
	{
		//self.style.backgroundColor = "white";
		return false;
	}
	else if(box_value=="N/A" || box_value=="NA" || box_value=="n/a" || box_value=="na")
	{
		//self.style.backgroundColor = "white";
		return false;
	}
	else
	{
		var url = "../Scheduling/getFormattedDate.php?";
        url += "date="+box_value+"&format=m/d/Y";
        var xmlhttp=false;
        /* IE7, Firefox, Safari, Opera...  */
        if (!xmlhttp) try
        {
            xmlhttp=new XMLHttpRequest();
        } catch(e) {
            xmlhttp=false;
        }
        /* IE6 */
        if (typeof ActiveXObject != "undefined")
        {
            if (!xmlhttp) try
            {
                            xmlhttp=new ActiveXObject("MSXML2.XMLHTTP");
            } catch(e) {
                            xmlhttp=false;
            }
            if (!xmlhttp) try
            {
                            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
            } catch(e) {
                            xmlhttp=false;
            }
        }
        /* IceBrowser */
        if (!xmlhttp) try
        {
            xmlhttp=createRequest();
        } catch(e) {
            xmlhttp=false;
        }

        xmlhttp.open("GET", url, 0);
        xmlhttp.send("");
        new_value = xmlhttp.responseText;
        var xmlhttp = null;
	}
	if(new_value == "")
	{
		return false;
	}
	if(old_dates_array[target_id] == undefined)
	{
		previously_empty = true;
	}
	self.value = new_value;
	if(milestone_id == max_id)
	{
		if(previously_empty)
		{
			var unique_string = target_id+"|"+target_type+"|new|"+new_value;
		}
		else
		{
			var unique_string = target_id+"|"+target_type+"|edit|"+old_dates_array[target_id]+"|"+new_value;
		}

		edit_array.push(unique_string);

		var current_node = self;

        var this_input = $(self);
        var this_td = this_input.parent();
        var this_td_is_files_to_printer = this_td.hasClass('files_to_printer');

        if(this_td_is_files_to_printer && !files_to_printer_confirm)
        	return true;

        var this_row = this_td.parent();
        var this_row_has_locks = (this_row.find('.edit_proj_schedule_lock').length > 0);
		var previous_node = current_node.parentNode.previousSibling.firstChild;
		var lastPrepressTask = null;

		while(!this_row_has_locks && previous_node)
		{
			if(previous_node.type === "text")
			{
				var val = previous_node.value.toLowerCase();
				if( val=="n/a" ||val=="na")
				{
					previous_node = current_node.parentNode.previousSibling.previousSibling.firstChild;
				}
				else
				{
					var previousIsDesignTask = false;
					var currentIsDesignTask = false;
					var value = current_node.parentNode.previousSibling.firstChild.value.toLowerCase();

					if (previous_node.dataset.days) {
						previousIsDesignTask = true;
					}

					if (current_node.dataset.days) {
						currentIsDesignTask = true;
					}

					if(value == "na" || value == "n/a")
					{
						var days = subset_days_array[current_node.parentNode.previousSibling.firstChild.id] + subset_days_array[previous_node.id];
					}
					else
					{
						if (previousIsDesignTask && previous_node.dataset.days) {
							var days = +previous_node.dataset.days
						} else if (currentIsDesignTask) {
							var days = subset_days_array[lastPrepressTask.id];
						} else {
							var days = subset_days_array[current_node.id];
						}
					}

					console.log(`Current Name: ${current_node.name} Days: ${days} Previous Name: ${previous_node.name} Last Name: ${lastPrepressTask ? lastPrepressTask.name : ''}`)

					if (currentIsDesignTask && !previousIsDesignTask && lastPrepressTask) {
						var dateValSep = lastPrepressTask.value.split("/");
					} else {
						var dateValSep = current_node.value.split("/");
					}

					var splitted_date = dateValSep;
					var current_date = new Date(splitted_date[2], (splitted_date[0]-1), splitted_date[1]);
					var new_date = current_date.addbizDays(-days);

					var curr_date = "0"+new_date.getDate();
					curr_date = curr_date.substr(curr_date.length-2);
					var curr_month = new_date.getMonth();
					curr_month++;
					var curr_year = new_date.getFullYear();

                    var previous_node_q = $(previous_node);

                    if(previous_node_q.parent().find('.edit_proj_schedule_lock').length == 0)
					    previous_node.value = curr_month+"/"+curr_date+"/"+curr_year;

					if (!currentIsDesignTask) {
						lastPrepressTask = current_node;
					}

					current_node = previous_node;
					previous_node = current_node.parentNode.previousSibling.firstChild;
				}
			}
			else
			{
				break;
			}
		}
	}
	//self.style.backgroundColor = "white";
	return true;
}

function checkDefaultOn(self)
{
	if(!self.checked)
	{
		var default_ids = document.getElementById('default_milestones').value;
		if(default_ids != "")
		{
			var default_ids_array = default_ids.split(",");
			var current_id = self.value;
			if(default_ids_array.indexOf(current_id) != -1)
			{
				newBox.error('This milestone is default for project, it can not be removed');
				self.checked = true;
			}
			else
			{
				var name = self.name;
				var split_array = name.split("_");
				var line_no = split_array[1];
				document.getElementById("days_"+line_no).disabled = true;
				document.getElementById('date_'+id_map_array[line_no]).innerHTML = "<font class=\"one_week\">----------</font>";
			}
		}
	}
	else
	{
		var name = self.name;
		var split_array = name.split("_");
		var line_no = split_array[1];
		if(document.getElementById("days_"+line_no).disabled)
		{
			document.getElementById("days_"+line_no).disabled = false;
			document.getElementById('date_'+id_map_array[line_no]).innerHTML = "";
		}
	}
}

function processMilestone(action, milestone_id)
{
	document.getElementById('action').value = action;
	document.getElementById('milestone_id').value = milestone_id;
	document.forms["frmManageMilestones"].submit();
}

function fetchDataCardVariable(fetch)
{
	document.getElementById('btnSubmit').disabled = true;
	var obj = {
			  	method: 'get',
				url: 'requestHandler.php',
				onSuccess:callBackFunc
			  }
	var myRequest = new Request(obj);
	var id = "";
	if(fetch == "component")
	{
		id = document.getElementById('project').value;
	}
	if(fetch == "subset")
	{
		id = document.getElementById('component').value;
	}
	myRequest.send('fetch='+fetch+'&id='+id);
}

function callBackFunc(responseText, responseXML)
{
	var response = trim(unescape(responseText));
	if(response!="")
	{
		var component_array = response.split("|");
		var html_string = '<select name="component" id="component"><option value="" selected>Select</option>';
		for(var i=0; i < component_array.length; i++)
		{
			var pair_array = component_array[i].split("~");
			html_string += '<option value="'+pair_array[0]+'"';
			if(pair_array[0]==selected_component)
			{
				html_string += ' selected';
			}
			html_string += '>'+pair_array[1]+'</option>';
		}
		html_string += '</select>';
		document.getElementById('component_div').innerHTML = html_string;
	}
	document.getElementById('btnSubmit').disabled = false;
}

function validateFrmManageManualMilestones()
{
	if(document.getElementById('project').value == "")
	{
		newBox.error('Please select a project');
		document.getElementById('project').focus();
		return false;
	}
	if(document.getElementById('component').value == "")
	{
		newBox.error('Please select a subset');
		return false;
	}
}

function submitFrmUpdateManualMilestone(proofGroupId)
{
	document.getElementById('proofGroupId').value = proofGroupId;
	document.forms["frmUpdateManualMilestones"].submit();
}

function showHiddenRows()
{
	var rows = document.getElementById('rows').value;
	for(i=1; i<=rows; i++)
	{
		if(document.getElementById('row_'+i).style.display == "none")
		{
			document.getElementById('row_'+i).style.display = "";
		}
	}
	document.getElementById('hide_show_row').innerHTML = "<a href='#' onclick='hideHiddenRows()' class='showHideDiv'>Hide Rows with No Ship Date</a>";
}
function hideHiddenRows()
{
	var rows = document.getElementById('rows').value;
	for(i=1; i<=rows; i++)
	{
		var hide_row = true;
		for(j=0; j<document.getElementById('row_'+i).cells.length; j++)
		{
			if(document.getElementById('row_'+i).cells[j].title != null && document.getElementById('row_'+i).cells[j].title != "")
			{
				var title = document.getElementById('row_'+i).cells[j].title;
				if(title != "" && title != "Milestone not applicable")
				{
					hide_row = false;
				}
			}
		}
		//alert(hide_row);
		if(hide_row)
		{
			document.getElementById('row_'+i).style.display = "none";
			document.getElementById('hide_show_row').innerHTML = "<a href='#' onclick='showHiddenRows()' class='showHideDiv'>Show All</a>";
			document.getElementById('hide_show_row').style.display = "inline";
		}
	}
}

function is_inactive_from_cell(cell) {
    if(cell == "00/00/00" || cell == '<font class="">00/00/00</font>' || cell == '<font class="">00/00/00 !</font>' || (cell.indexOf('<font class="past_due"></font>') > -1 ) || (cell.indexOf('<font class="achieved">') > -1 ))
        return true;
    else
        return false;
}

function hideRows()
{
	var rows = document.getElementById('rows').value;
	var rows_hidden = false;
	for(var i=1; i<=rows; i++)
	{
        var row = $('#row_'+i);
		var cell = document.getElementById('cell_'+i).innerHTML;
        var cell_info = row.find('.milestoneinfoholder');
        var is_manually_closed = false;

        var is_inactive_from_cell_ = is_inactive_from_cell(cell);

        if(cell_info && cell_info.length) {
            if(cell_info.hasClass('manual_closed'))
                is_manually_closed = true;

            if(is_inactive_from_cell_)
                cell_info.addClass('inactive');
        }

		if(is_manually_closed || is_inactive_from_cell_)
		{
			document.getElementById('row_'+i).style.display = "none";
			rows_hidden = true;
            row.addClass('hidden_on_start');
		}
	}

	if(rows_hidden && (typeof show_all_my_projects === "undefined" || !show_all_my_projects))
	{
		document.getElementById('hide_show_row').innerHTML = get_show_all_link();
		document.getElementById('hide_show_row').style.display = "inline";
	}

    if(typeof reset_filters !== 'undefined')
        reset_filters();
}

function get_show_all_link() {
    return "<a href='#' onclick='showRows()' class='showHideDiv'>Show All</a>";
}

function showRows()
{
	var rows = document.getElementById('rows').value;
	for(i=1; i<=rows; i++)
	{
		if(document.getElementById('row_'+i).style.display == "none")
		{
			document.getElementById('row_'+i).style.display = "";
		}
	}
	document.getElementById('hide_show_row').innerHTML = "<a href='#' onclick='hideRows()' class='showHideDiv'>Show Incomplete</a>";

    if(typeof reset_filters !== 'undefined')
        reset_filters();
}

function setMilestone(proofgroup_milestone_id, row_no)
{
	$.ajax({
	    type: "GET",
	    url: "requestHandler.php",
	    data: "fetch=setMilestone&id="+proofgroup_milestone_id+"&row_no="+row_no,
	    dataType: "text",
	    success: function(return_data) {
	        var response = trim(unescape(return_data));
			if(response!="")
			{
				var response_array = response.split("-");
				if(response_array[0] == 1)
				{
					document.getElementById('row_'+response_array[1]).style.display = "none";
				}
				else
				{
					alert(response_array[2]);
				}
			}
	    }
	});
}

function populateEditArray()
{
	var array_string = edit_array.toString();
	document.getElementById('edit_array_string').value = array_string;

}

function populateTestDates()
{
	var test_date = document.getElementById('printer_date').value;

	if(test_date == "")
	{
		return false;
	}
	else
	{
		var url = "../Scheduling/getFormattedDate.php?";
        url += "date="+test_date+"&format=m/d/Y";
        var xmlhttp=false;
        /* IE7, Firefox, Safari, Opera...  */
        if (!xmlhttp) try
        {
                        xmlhttp=new XMLHttpRequest();
        } catch(e) {
                        xmlhttp=false;
        }
        /* IE6 */
        if (typeof ActiveXObject != "undefined")
        {
                        if (!xmlhttp) try
                        {
                                        xmlhttp=new ActiveXObject("MSXML2.XMLHTTP");
                        } catch(e) {
                                        xmlhttp=false;
                        }
                        if (!xmlhttp) try
                        {
                                        xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
                        } catch(e) {
                                        xmlhttp=false;
                        }
        }
        /* IceBrowser */
        if (!xmlhttp) try
        {
                        xmlhttp=createRequest();
        } catch(e) {
                        xmlhttp=false;
        }

        xmlhttp.open("GET", url, 0);
        xmlhttp.send("");
        new_value = xmlhttp.responseText;
        var xmlhttp = null;
	}
	if(new_value == "")
	{
		newBox.error("Entered date is not in a valid format");
		return false;
	}
	document.getElementById('printer_date').value = new_value;
	var start_point = (document.getElementById('rows').value - 1);
	for(i=start_point; i>=1; i--)
	{
		if(document.getElementById('days_'+i).disabled)
		{
			document.getElementById('date_'+id_map_array[i]).innerHTML = "<font class=\"one_week\">----------</font>";
			continue;
		}
		var days = document.getElementById('days_'+(i+1)).value;
		var start_date = new_value;
		var splitted_date = start_date.split("/");
		var current_date = new Date(splitted_date[2], (splitted_date[0]-1), splitted_date[1]);
		var new_date = current_date.addbizDays(-days);
		var curr_date = "0"+new_date.getDate();
		curr_date = curr_date.substr(curr_date.length-2);
		var curr_month = new_date.getMonth();
		curr_month++;
		var curr_year = new_date.getFullYear();
		new_date = curr_month+"/"+curr_date+"/"+curr_year;

		document.getElementById('date_'+id_map_array[i]).innerHTML = new_date;

		new_value = new_date;

	}
}

function editUserMilestoneClickHandler(anchor, pgmId) {
	if (window.jQuery && window.jQuery.fancybox) {
		$.fancybox({
			'type': 'iframe',
			'width': 640,
			'height': 480,
			'href': anchor.href,
			'onClosed': function () {
				if (pgmId) {
					let $handlerAnchor = $('a.edit-user-milestone-estimated-handler.pgm-handler-search-id-' + pgmId)

					if ($handlerAnchor.length > 0) {
						$.get(
							'_loadPGM.php?pgm_id=' + pgmId,
							function (data) {
								if (data
									&& data.hasOwnProperty('estimated_date_formatted_disp')
									&& data.estimated_date_formatted_disp) {
									let $colWrap = $handlerAnchor.closest('td');
									let $estDateWrap = $colWrap.find('font:first')
									let classNameEst = (data.hasOwnProperty('date_display_class')) ? data.date_display_class : 'default_text';

									$estDateWrap.replaceWith(`<font class="${classNameEst}">${data.estimated_date_formatted_disp}</font>`);
								} else {
									window.location.reload();
								}
							},
							'json'
						);

						return;
					}
				}

				window.location.reload();
			},
		});
	}
}
