String.prototype.count=function(match) {
	//return (this.length - this.replace(new RegExp(s1,"g"), '').length) / s1.length;
	var res = this.match(new RegExp(match,"g"));
	if (res==null) { return 0; }
	return res.length;
}

function trim (str, charlist)
{
    str += '';

    if (!charlist) {
         whitespace = " \n\r\t\f\x0b\xa0\u2000\u2001\u2002\u2003\u2004\u2005\u2006\u2007\u2008\u2009\u200a\u200b\u2028\u2029\u3000";
    } else {
        // preg_quote custom list
        charlist += '';
        whitespace = charlist.replace(/([\[\]\(\)\.\?\/\*\{\}\+\$\^\:])/g, '$1');    }

    l = str.length;
    for (i = 0; i < l; i++) {
        if (whitespace.indexOf(str.charAt(i)) === -1) {            str = str.substring(i);
            break;
        }
    }
        l = str.length;
    for (i = l - 1; i >= 0; i--) {
        if (whitespace.indexOf(str.charAt(i)) === -1) {
            str = str.substring(0, i + 1);
            break;        }
    }

    return whitespace.indexOf(str.charAt(0)) === -1 ? str : '';
}

//this is callback function to process response obtained from AJAX request made by fetchData function
function cbFunc(responseText, responseXML)
{
	var response = trim(unescape(responseText));												//catch the response
	var selected_component = "<?php echo $component; ?>";
	var selected_subset = "<?php echo $subset ?>";
	if(response!="")
	{
		var component_array = response.split(",");											//as response will be comma separated, split it
		var next = (component_array[0]=="component")?"onchange=fetchData('subset');checkDependency();":"checkDependency();";	//determine whether to include onchange function or not
		//create HTML string which will creat drop down menu
		var html_string = '<select name="'+component_array[0]+'" id="'+component_array[0]+'" '+next+'><option value="" selected>Select '+component_array[0]+'</option>';
		//loop though all the elements of response and attach them as an option to drop down menu
		for(var i=1; i < component_array.length; i++)
		{
			var pair_array = component_array[i].split("~");
			html_string += '<option value="'+pair_array[0]+'"';
			if(component_array[0]=="component" && pair_array[0]==selected_component)
			{
				html_string += ' selected';
			}
			if(component_array[0]=="subset" && pair_array[0]==selected_subset)
			{
				html_string += ' selected';
			}
			html_string += '>'+pair_array[1]+'</option>';
		}
		html_string += '</select>';											//attach end of drop down menu
		var component_id = component_array[0]+'_div';
		document.getElementById(component_id).innerHTML = html_string;		//put drop down menu at proper place on HTML form
	}
	document.getElementById('btnSubmit').disabled = false;					//enable the submit button
};
//this is the function called to fetch components and subsets through AJAX request
function fetchData(fetch)
{
	document.getElementById('btnSubmit').disabled = true;		//disable the submit button, so untill we get AJAX response and process it, form can't be submitted
	var obj = {													//create object to make AJAX request
			  	method: 'get',
				url: 'requestHandler.php',
				onSuccess:cbFunc
			  }

	var myRequest = new Request(obj);							//AJAX request made using MooTools
	var id = "";
	if(fetch == "component")
	{
		id = document.getElementById('project').value;
	}
	if(fetch == "subset")
	{
		id = document.getElementById('component').value;
	}
	myRequest.send('fetch='+fetch+'&id='+id);		//send AJAX request
}
//this function will make AJAX request to check various conditions regarding selected project/component/subset/card
function checkDependency()
{
	document.getElementById('btnSubmit').disabled = true;		//disable the submit button, so untill we get AJAX response and process it, form can't be submitted
	var doc_type = document.getElementById('type').value;		//get selected document type
	var check_level = "";										//variable to determine organization level
	var check_value = "";										//id of selected organization level
	//based on what has been selected on HTML form, determine organization level and corresponding ID
	if(document.getElementById('project').value != "")
	{
		check_level = "projectCheck";
		check_value = document.getElementById('project').value;
	}
	if(document.getElementById('component').value != "")
	{
		check_level = "componentCheck";
		check_value = document.getElementById('component').value;
	}
	if(document.getElementById('subset').value != "")
	{
		check_level = "subsetCheck";
		check_value = document.getElementById('subset').value;
	}
	if(document.getElementById('card_id').value != "")
	{
		check_level = "cardCheck";
		check_value = document.getElementById('card_id').value;
	}
	var obj = {																			//create object to make AJAX request
			  	method: 'get',
				url: 'requestHandler.php',
				onSuccess:cbAction
			  }

	var myRequest = new Request(obj);													//AJAX request made using MooTools
	myRequest.send('fetch='+check_level+'&id='+check_value+'&type='+doc_type);			//send AJAX request
}
//this is callback function to process response obtained from AJAX request made by checkDependency function
function cbAction(responseText, responseXML)
{
	var response = trim(unescape(responseText));										//catch the response
	var response_array = response.split(",");											//as response will be comma separated, split it
	//first element will represent check has been performed at what organization level
	//so base on the set the corresponding hidden variables
	if(response_array[0] == "project")
	{
		if(parseInt(response_array[1]) == 0)
		{
			document.getElementById("action").selectedIndex = 1;
		}
		else
		{
			document.getElementById('projectExists').value = "1";
		}
	}
	else if(response_array[0] == "component")
	{
		if(parseInt(response_array[1]) == 0)
		{
			document.getElementById("action").selectedIndex = 1;
		}
		else
		{
			document.getElementById('componentExists').value = "1";
		}
		if(parseInt(response_array[3]) == 1)
		{
			document.getElementById('componentSubsetExists').value = "1";
		}
	}
	else if(response_array[0] == "subset")
	{
		if(parseInt(response_array[1]) == 0)
		{
			document.getElementById("action").selectedIndex = 1;
		}
		else
		{
			document.getElementById('subsetExists').value = "1";
		}
		if(parseInt(response_array[3]) == 1)
		{
			document.getElementById("subsetCardExists").value = "1";
		}
	}
	else if(response_array[0] == "card")
	{
		if(parseInt(response_array[1]) == 0)
		{
			document.getElementById("action").selectedIndex = 1;
		}
		else
		{
			document.getElementById('cardExists').value = "1";
		}
	}
	else
	{
		//newBox.alert('Something went wrong please select again');
		//alert("Something went worng please select again");
	}
	document.getElementById('btnSubmit').disabled = false;									//enable the submit button
};

function validateUploadForm()
{
	if(document.getElementById('project').value == "")
	{
		newBox.error('Please select a project');
		document.getElementById('project').focus();
		return false;
	}
	if(document.getElementById('upload_file').value == "")
	{
		newBox.error("Please select a file to upload");
		document.getElementById('upload_file').focus();
		return false;
	}
	if(document.getElementById('action').value == "")
	{
		newBox.error('Please select the action');
		document.getElementById('action').focus();
		return false;
	}
	if(document.getElementById('type').value == "")
	{
		newBox.error('Please select the document type');
		document.getElementById('type').focus();
		return false;
	}
	if((document.getElementById('project').value!="") &&
	   (document.getElementById('component').value=="") &&
	   (document.getElementById('subset').value=="") &&
	   (document.getElementById('card_id').value==""))
	{
		if(document.getElementById('type').value != "Subject List")
		{
			newBox.error('Only subject list can be uploaded at project level');
			return false;
		}
	}
	if(document.getElementById('type').value == "Subject List")
	{
		if(document.getElementById('component').value!="" ||
		   document.getElementById('subset').value!="" ||
		   document.getElementById('card_id').value!="")
			{
				newBox.error('Subject List can be uploaded at project level only \n Please do not selct anything in Component and Subset drop down menu');
				document.getElementById('component').focus();
				return false;
			}
	}
	else
	{
		if( document.getElementById('project').value != "" &&
		    document.getElementById('component')=="" &&
		    document.getElementById("subset").value=="" &&
			document.getElementById("card_id").value=="")
		{
			newBox.error("Statistics/Vitals/Text can not be uploaded at project level \n Please select Component/Subset or enter Card ID");
			document.getElementById("project").focus();
			return false;
		}
	}
	return true;
}

function checkIfAllowed()
{
	var validate = validateUploadForm();
	if(!validate)
	{
		return false;
	}
	var selected_action = document.getElementById('action').value;
	var organization_level = "";
	if(document.getElementById('project').value != "")
	{
		organization_level = "project";
	}
	if(document.getElementById('component').value != "")
	{
		organization_level = "component";
	}
	if(document.getElementById('subset').value != "")
	{
		organization_level = "subset";
	}
	if(document.getElementById('card_id').value != "")
	{
		organization_level = "card";
	}
	else
	{
		if(organization_level == "")
		{
			newBox.error("Error in determining organization level");
			return false;
		}
	}

	switch(organization_level)
	{
		case "project":
			if((selected_action=="New Document" || selected_action=="Append") && (parseInt(document.getElementById('projectExists').value)==1))
			{
				newBox.error("Document already exists for this project \n Please upload replacement document only");
				return false;
			}
			else if((selected_action!="New Document") && (parseInt(document.getElementById('projectExists').value)==0))
			{
				newBox.error("No document exists fot selected project \n Please upload this as New Document");
				return false;
			}
			break;
		case "component":
			if((selected_action!="New Document") && (parseInt(document.getElementById('componentExists').value)==0))
			{
				newBox.error("No document exists for selected component \n Please upload it as a new document");
				return false;
			}
			if((selected_action=="New Document") && (parseInt(document.getElementById('componentExists').value)==1))
			{
				newBox.error("Document already exists for selected component \n Please upload it as Append / Replace");
				return false;
			}
			if((parseInt(document.getElementById('componentSubsetExists').value)==1) && (selected_action!="Append"))
			{
				newBox.error("You can upload append document only for selcted component");
				return false;
			}
			if((parseInt(document.getElementById('componentSubsetExists').value)==0) &&
				(parseInt(document.getElementById('componentExists').value)==1) &&
				(selected_action!="Append" && selected_action!="Replace"))
			{
				newBox.error("Document already exists for one subset of selected component \n You can upload append/replace document only for selected component");
				return false;
			}
			break;
		case "subset":
			if((selected_action!="New Document") && (parseInt(document.getElementById('subsetExists').value)==0))
			{
				newBox.error("No document exists for selected subset \n Please upload it as a new document");
				return false;
			}
			if((selected_action=="New Document") && (parseInt(document.getElementById('subsetExists').value)==1))
			{
				newBox.error("Document already exists for selected subset \n Please upload it as Append/Replace");
				return false;
			}
			if((parseInt(document.getElementById('subsetCardExists').value)==1) && (selected_action!="Append"))
			{
				newBox.error("You can upload append document only for selected subset");
				return false;
			}
			if((parseInt(document.getElementById('subsetCardExists').value)==0) &&
				(parseInt(document.getElementById('subsetExists').value)==1) &&
				(selected_action!="Append" && selected_action!="Replace"))
			{
				newBox.error("You can upload append/replace document only for selected subset");
				return false;
			}
			break;
		case "card":
			if((selected_action!="New Document") && (parseInt(document.getElementById('cardExists').value)==0))
			{
				newBox.error("No document exists for entered card id \n Please upload it as a new document");
				return false;
			}
			if((selected_action=="New Document") && (parseInt(document.getElementById('cardExists').value)==1))
			{
				newBox.error("Document already exists for given card id \n Please upload append/replace document");
				return false;
			}
			break;
		default:
			newBox.error("error in switch");;
	}
}

function validateDownloadForm()
{
	if(document.getElementById('project').value == "" &&
	   document.getElementById('component').value == "" &&
	   document.getElementById('subset').value == "" &&
	   document.getElementById('type').value == "" &&
	   document.getElementById('card_id').value == "" &&
	   document.getElementById('file_name').value == "")
	{
		newBox.error("Please selct at least one search criteria");
		return false;
	}
}

function downloadFile(fileId)
{
	var url='downloadFile.php?fileId='+fileId;
	window.open(url,'Download');
}

function downloadFile_cumulus(file_name, file_version)
{
	var url = "downloadFile_cumulus.php?file_name="+file_name+"&file_version="+file_version;
	window.open(url, 'Download');
}

function showFileHistory(file_id)
{
	var url='fileHistory.php?fileId='+file_id;
	window.open(url,'FileHistory', 'status=0,toolbar=0,location=0,menubar=0,directories=0,resizable=1,scrollbars=1,height=300,width=1200');
}

function replaceFile(file_id)
{
	var url='fileReplace.php?fileId='+file_id;
	window.open(url,'FileReplace', 'status=0,toolbar=0,location=0,menubar=0,directories=0,resizable=1,scrollbars=1,height=200,width=1200');
}

function valiadateVariableUploadForm(from)
{
	if(from == "file")
	{
		if(document.getElementById('projectId').value=="")
		{
			newBox.error("Please select a project");
			document.getElementById('projectId').focus();
			return false;
		}
		var file_name = document.getElementById('file_name').value;
		if(file_name=="")
		{
			newBox.error("Please select file to upload");
			return false;
		}
		var file_name_array = file_name.split(".");
		if(file_name_array.length != 2)
		{
			newBox.error("file name is invalid, only one dot in filename is allowed");
			return false;
		}
		if(!(file_name_array[0].indexOf("_")>0))
		{
			newBox.error("file name is invalid, no underscore in filename");
			return false;
		}
		else
		{
			var project_code_array = document.getElementById('project_code_string').value.split("|");
			var file_name_part = file_name_array[0].split("_");
			if(!(project_code_array.join().indexOf(file_name_part[0])>=0))
			{
				newBox.error("file name is invalid, does not have valid project code at the begining of file name");
				return false;
			}
		}
		var file_extension = file_name_array[file_name_array.length-1].toLowerCase();
		if(file_extension!="txt")
		{
			newBox.error("You can upload only txt file");
			return false;
		}
	}
	else if(from=="text")
	{
		if(document.getElementById('projectId_text').value=="")
		{
			newBox.error("Please select a project");
			document.getElementById('projectId_text').focus();
			return false;
		}
		if(document.getElementById('text').value == "")
		{
			newBox.error("Please enter variable text");
			document.getElementById('text').focus();
			return false;
		}
	}
	else if(from=="variable_text")
	{
		if(document.getElementById('text').value == "")
		{
			newBox.error("Please enter text");
			document.getElementById('text').focus();
			return false;
		}
	}
}

function selectRelatedVariables(selectBox)
{
	var selected_index = selectBox.selectedIndex;
	var selected_name = selectBox.name;
	var name_array = selected_name.split("[");
	var selected_subset_id = name_array[1].substring(0,(name_array[1].length-1));
	var selected_card_id = name_array[2].substring(0,(name_array[2].length-1));
	var selected_variable = name_array[3].substring(0,(name_array[3].length-1));
	for(i=0, max_i=document.variableTextForm.elements.length; i<max_i; i++)
	{
		if(document.variableTextForm.elements[i].type=="select-one")
		{
			var element_name = document.variableTextForm.elements[i].name;
			var element_name_array = element_name.split("[");
			var current_subset_id = element_name_array[1].substring(0,(element_name_array[1].length-1));
			var current_card_id = element_name_array[2].substring(0,(element_name_array[2].length-1));
			var current_variable = element_name_array[3].substring(0,(element_name_array[3].length-1));
			if(selected_subset_id == current_subset_id)
			{
				if(selected_card_id != current_card_id)
				{
					if(selected_variable == current_variable)
					{
						if(document.variableTextForm[element_name].selectedIndex==0)
						{
							document.variableTextForm[element_name].selectedIndex = selected_index;
						}
					}
				}
			}
		}
	}
}

function selectRelated(selectBox, data_repository_id, topps_card_id)
{
	document.getElementById('btnUpdate').disabled = true;
	var selected_index = selectBox.selectedIndex;
	var selected_name = selectBox.name;
	var name_array = selected_name.split("[");
	var selected_subset_id = name_array[1].substring(0,(name_array[1].length-1));
	var selected_card_id = name_array[2].substring(0,(name_array[2].length-1));
	var selected_variable = name_array[3].substring(0,(name_array[3].length-1));
	for(i=0, max_i=document.variableTextForm.elements.length; i<max_i; i++)
	{
		if(document.variableTextForm.elements[i].type=="select-one")
		{
			var element_name = document.variableTextForm.elements[i].name;
			var element_name_array = element_name.split("[");
			var current_subset_id = element_name_array[1].substring(0,(element_name_array[1].length-1));
			var current_card_id = element_name_array[2].substring(0,(element_name_array[2].length-1));
			var current_variable = element_name_array[3].substring(0,(element_name_array[3].length-1));
			if(selected_subset_id == current_subset_id)
			{
				//if(selected_card_id != current_card_id)
				//{
					//alert('card IDs are not equal');
					//if(selected_variable == current_variable)
					//{
						if(document.variableTextForm[element_name].selectedIndex==0)
						{
							alert('not selected');
							document.variableTextForm[element_name].selectedIndex = selected_index;
							populateUpdateString(document.variableTextForm.elements[i], data_repository_id, topps_card_id);
							alert('function called');
						}
					//}
				//}
			}
		}
	}
	document.getElementById('btnUpdate').disabled = false;
}

function populateUpdateString(selectBox, data_repository_id, topps_card_id)
{
	var selected_variable_id = selectBox.value;
	var updateString = document.getElementById("updateString").value;
	var value_array = updateString.split("|");
	var flag = false;
	if(selected_variable_id!="")
	{
		if(updateString == "")
		{
			document.getElementById('updateString').value = data_repository_id+"-"+selected_variable_id+"-"+topps_card_id+"|";
		}
		else
		{
			for(i=0, max_i=value_array.length; i < max_i; i++)
			{
				pair = value_array[i].split("-");
				if(pair[0]==data_repository_id)
				{
					flag = true;
					break;
				}
			}
			if(!flag)
			{
				new_value = updateString+data_repository_id+"-"+selected_variable_id+"-"+topps_card_id+"|";
				document.getElementById('updateString').value = new_value;
			}
		}
	}else{
		var regex = new RegExp(data_repository_id+"\\-"+"\\d{1,}"+"\\-"+topps_card_id+"\\|","i");
		document.getElementById('updateString').value = updateString.replace( regex ,'');
	}
}

function populateArray()
{
	//document.getElementById('temp_array').value = update_array;
	//alert(update_array);
	//alert(document.getElementById('updateString').value)
	//alert(document.getElementById('temp_array').value);
	//return false;
}

function validateVariableTextForm()
{
	var flag = 0;
	for(i=0, max=document.variableTextForm.elements.length; i<max; i++)
	{
		if(document.variableTextForm.elements[i].type=="select-one")
		{
			var element_name = document.variableTextForm.elements[i].name;
			if(document.variableTextForm[element_name].selectedIndex!=0)
			{
				flag = 1;
			}
		}
	}
	if(flag==0)
	{
		newBox.error("Please select at least one variable name");
		return false;
	}
}

function validateReplaceFileForm()
{
	if(document.getElementById('replace_file').value=="")
	{
		newBox.error("Please select a replace file");
		return false;
	}

	if(document.getElementById('replace_file').value != document.getElementById('old_file_name').value)
	{
		newBox.error("Name of new file must be same as previous file name");
		return false;
	}
}

function validateFrmSetPassword()
{
	/*if(document.getElementById('old_password').value=="")
	{
		newBox.error("Please enter old password");
		document.getElementById('old_password').focus();
		return false;
	}*/
	if(document.getElementById('new_password').value=="")
	{
		newBox.error("Please enter new password");
		document.getElementById('new_password').focus();
		return false;
	}
	if(document.getElementById('retype_password').value=="")
	{
		newBox.error("Please enter password once more");
		document.getElementById('retype_password').focus();
		return false;
	}
	if(document.getElementById('new_password').value != document.getElementById('retype_password').value)
	{
		newBox.error("New passwords do not match ");
		document.getElementById('new_password').focus();
		return false;
	}
	/*if(document.getElementById('old_password').value == document.getElementById('new_password').value)
	{
		newBox.error("Old password and new password can not be the same");
		document.getElementById('new_password').focus();
		return false;
	}*/
}

function loadUserList()
{
	window.open("userList.php", "_self");
}

function gotoUserList()
{
	window.open("userList.php", "_self");
}

function viewUserDetails(user_id)
{
	window.open('viewUserDetails.php?user_id='+user_id, '_self');
}

function editUserDetails(user_id)
{
	window.open('editUserDetails.php?user_id='+user_id,'_self');
}

function manageUserRoles(user_id)
{
	window.open('manageUserRoles.php?user_id='+user_id, '_self');
}

function removeUserRole(user_id, role_id)
{
	var url='removeUserRole.php?user_id='+user_id+'&role_id='+role_id;
	window.open(url,'RemoveUserRoles', 'status=0,toolbar=0,location=0,menubar=0,directories=0,resizable=1,scrollbars=1,height=50,width=50');
}

function validateFrmEditUserDetails()
{
	if(document.getElementById('first_name').value=="")
	{
		newBox.error("First name can not be empty");
		document.getElementById('first_name').focus();
		return false;
	}
	if(document.getElementById('last_name').value=="")
	{
		newBox.error("Last name can not be empty");
		document.getElementById('last_name').focus();
		return false;
	}
	if(document.getElementById('username').value=="")
	{
		newBox.error("username can not be empty");
		document.getElementById('username').focus();
		return false;
	}
	if(document.getElementById('email').value=="")
	{
		newBox.error("Email can not be empty");
		document.getElementById('email').focus();
		return false;
	}
	if(document.getElementById('company').value=="")
	{
		newBox.error("Company name can not be emty");
		document.getElementById('company').focus();
		return false;
	}
}

function loadRoleList()
{
	window.open("roleList.php", "_self");
}

function viewRoleResources(role_id)
{
	window.open("roleResources.php?role_id="+role_id, "_self");
}

function editRoleResources(role_id)
{
	window.open("editRoleResources.php?role_id="+role_id, "_self");
}

function addNewRole()
{
	window.open("addNewRole.php", "_self");
}

function validateFrmAddNewRole()
{
	if(document.getElementById('role_name').value=="")
	{
		newBox.error("Please enter name for the role");
		document.getElementById('role_name').focus();
		return false;
	}
}

function validateFrmAddNewResource()
{
	if(document.getElementById('new_resource').value=="")
	{
		newBox.error("Please select resource");
		document.getElementById('new_resource').focus();
		return false;
	}

	var flag = 0;
	for(i=0, max=document.frmAddNewResource.elements.length; i<max; i++)
	{
		if(document.frmAddNewResource.elements[i].type=="checkbox")
		{
			if(document.frmAddNewResource.elements[i].checked)
			{
				flag = 1;
			}
		}
	}
	if(flag==0)
	{
		newBox.error("Please assign at least one permission");
		return false;
	}
}

function validateFrmUpdateRoleResources()
{
	var flag = 0;
	for(i=0, max=document.frmUpdateRoleResources.elements.length; i<max; i++)
	{
		if(document.frmUpdateRoleResources.elements[i].type=="checkbox")
		{
			if(document.frmUpdateRoleResources.elements[i].checked)
			{
				flag = 1;
			}
		}
	}
	if(flag==0)
	{
		newBox.error("Please assign at least one permission");
		return false;
	}
}

function createNewUser()
{
	window.open("createUser.php", "_self");
}

function validateFrmLogin(called)
{
	if(called=="login")
	{
		if(document.getElementById('username').value=="")
		{
			newBox.error('Please enter username');
			document.getElementById('username').focus();
			return false;
		}
		if(document.getElementById('password').value=="")
		{
			newBox.error('Please enter password');
			document.getElementById('password').focus();
			return false;
		}
	}

	if(called=="forgot")
	{
		if(document.getElementById('username').value=="")
		{
			newBox.error('Please enter username');
			document.getElementById('username').focus();
			return false;
		}
	}

	return true;
}

function loadForgotPassword()
{
	window.open("forgotPassword.php", "_self");
}

function makeFileCurrent(file_id, file_repository_id)
{
	window.open('makeFileCurrent.php?file_id='+file_id+'&file_repository_id='+file_repository_id, '_self');
}

function backToUploadvariableText()
{
	window.open('uploadVariableText.php','_self');
}

function enableVariableEdit(id)
{
	document.getElementById('name_'+id).disabled=false;
	document.getElementById('variable_type_'+id).disabled=false;
	document.getElementById('source_table_'+id).disabled=false;
	document.getElementById('source_field_'+id).disabled=false;
	document.getElementById('source_position_'+id).disabled=false;
	document.getElementById('data_field_'+id).disabled=false;
	document.getElementById('is_csv_'+id).disabled=false;
	document.getElementById('parser_method_'+id).disabled=false;
	document.getElementById('plate_no_'+id).disabled=false;
	document.getElementById('variable_position_'+id).disabled=false;
	var html_text  = "<input type='submit' name='updateVariable' value='Update' onclick='doSubmit();return validateFrmEditSubsetPanelVariable("+id+")'>";
		html_text += "&nbsp;&nbsp;<input type='button' name='cancel_"+id+"' value='Cancel' onclick='disableVariableEdit("+id+")'>";
		html_text += "&nbsp;&nbsp;<input type='button' name='delete' value='Delete' onclick='doSubmit();return deleteVariable("+id+")'>";
	document.getElementById(id).innerHTML = html_text;
	setTimeout("document.getElementById('name_"+id+"').focus();",0);
}

function disableVariableEdit(id)
{
	document.getElementById('name_'+id).disabled=true;
	document.getElementById('variable_type_'+id).disabled=true;
	document.getElementById('source_table_'+id).disabled=true;
	document.getElementById('source_field_'+id).disabled=true;
	document.getElementById('source_position_'+id).disabled=true;
	document.getElementById('data_field_'+id).disabled=true;
	document.getElementById('is_csv_'+id).disabled=true;
	document.getElementById('parser_method_'+id).disabled=true;
	document.getElementById('plate_no_'+id).disabled=true;
	document.getElementById('variable_position_'+id).disabled = true;
	document.getElementById(id).innerHTML="<a href=\"#\" onclick=\"enableVariableEdit('"+id+"')\">Edit</a>";
}

function deleteVariable(id)
{
	newBox.confirm("<strong><font color='red'>This will delete subset variable and all associated card variables</font> <br><br> Are you sure you want to perform this operation?</strong>"
					, {
						onComplete:
									function(returnvalue) {
																if (returnvalue)
																{
																	document.getElementById('row').value = id;
																	document.getElementById('btnDelete').value = "deleteVariable";
																	document.forms["frmEditSubsetPanelVariable"].submit();
																}
																else
																{
																	return false;
																}
														  }
					});
}

function validateFrmAddSubsetPanelVariable()
{
	if(document.getElementById('name').value=="")
	{
		newBox.error('Please enter name');
		document.getElementById('name').focus();
		return false;
	}
	if(document.getElementById('source_table').value=="")
	{
		if(document.getElementById("variable_type").value == "")
		{
			newBox.error('Please select variable type');
			document.getElementById('source_table').focus();
			return false;
		}
	}
	/*if(document.getElementById('source_table').value=="")
	{
		newBox.error('Please select source table');
		document.getElementById('source_table').focus();
		return false;
	}*/
	/*if(document.getElementById('source_field').value=="")
	{
		newBox.error('Please enter source field');
		document.getElementById('source_field').focus();
		return false;
	}*/
	if(document.getElementById('source_table').value != "")
	{
		if(document.getElementById('source_field').value == "")
		{
			newBox.error("Please select source field");
			document.getElementById('source_field').focus();
			return false;
		}
	}
	if(document.getElementById('source_position').value=="")
	{
		newBox.error('Please enter source position');
		document.getElementById('source_position').focus();
		return false;
	}
	if(document.getElementById('source_position').value!="")
	{
		if(document.getElementById('source_position').value.length > 2)
		{
			newBox.error('Source position can be of maximum 2 characters only');
			document.getElementById('source_position').focus();
			return false;
		}
	}
	if(document.getElementById('source_table').value=="card_images")
	{
		var source_position = document.getElementById('source_position').value;
		var pattern = new RegExp("(F|B)([1-9])");
		var result = pattern.test(source_position);
		if(!result)
		{
			newBox.error("source position can be 'F1/2/3' or 'B1/2/3' only");
			document.getElementById('source_position').focus();
			return false;
		}
	}
	else
	{
		if(!IsNumeric(document.getElementById('source_position').value))
		{
			newBox.error("source position can be numeric only");
			document.getElementById('source_position').focus();
			return false;
		}
	}
	if(document.getElementById('data_field').value=="")
	{
		newBox.error('Please select composition data target field');
		document.getElementById('data_field').focus();
		return false;
	}
	if(document.getElementById('plate_no').value == "")
	{
		newBox.error('Please enter plate number');
		document.getElementById('plate_no').focus();
		return false;
	}
	else
	{
		if(!IsNumeric(document.getElementById('plate_no').value))
		{
			newBox.error('Plate number can be numeric only');
			document.getElementById('plate_no').focus();
			return false;
		}
	}
	if(document.getElementById('variable_position').value=="")
	{
		newBox.error("Please select variable side");
		document.getElementById('variable_position').focus();
		return false;
	}
}

function validateFrmEditSubsetPanelVariable(id)
{
	if(document.getElementById('name_'+id).value=="")
	{
		newBox.error('Please enter name');
		document.getElementById('name_'+id).focus();
		return false;
	}
	if(document.getElementById('source_table_'+id).value=="")
	{
		if(document.getElementById('variable_type_'+id).value == "")
		{
			newBox.error('Please select variable type');
			document.getElementById('source_table_'+id).focus();
			return false;
		}
	}
	/*if(document.getElementById('source_table_'+id).value=="")
	{
		newBox.error('Please select source table');
		document.getElementById('source_table_'+id).focus();
		return false;
	}*/
	/*if(document.getElementById('source_field_'+id).value=="")
	{
		newBox.error('Please enter source field');
		document.getElementById('source_field_'+id).focus();
		return false;
	}*/
	if(document.getElementById('source_table_'+id).value != "")
	{
		if(document.getElementById('source_field_'+id).value == "")
		{
			newBox.error("Please select source field");
			document.getElementById('source_field_'+id).focus();
			return false;
		}
	}
	if(document.getElementById('source_position_'+id).value=="")
	{
		newBox.error('Please enter source position');
		document.getElementById('source_position_'+id).focus();
		return false;
	}
	if(document.getElementById('source_position_'+id).value!="")
	{
		if(document.getElementById('source_position_'+id).value.length > 2)
		{
			newBox.error('Source position can be of maximum 2 characters only');
			document.getElementById('source_position_'+id).focus();
			return false;
		}
	}

	if(document.getElementById('source_table_'+id).value=="card_images")
	{
		var source_position = document.getElementById('source_position_'+id).value;
		var pattern = new RegExp("(F|B)([1-9])");
		var result = pattern.test(source_position);
		if(!result)
		{
			newBox.error("source position can be 'F1/2/3' or 'B1/2/3' only");
			document.getElementById('source_position_'+id).focus();
			return false;
		}
	}
	else
	{
		if(!IsNumeric(document.getElementById('source_position_'+id).value))
		{
			newBox.error("source position can be numeric only");
			document.getElementById('source_position_'+id).focus();
			return false;
		}
	}

	if(document.getElementById('data_field_'+id).value=="")
	{
		newBox.error('Please select composition data target field');
		document.getElementById('data_field_'+id).focus();
		return false;
	}
	if(document.getElementById('plate_no_'+id).value == "")
	{
		newBox.error('Please enter plate number');
		document.getElementById('plate_no_'+id).focus();
		return false;
	}
	else
	{
		if(!IsNumeric(document.getElementById('plate_no_'+id).value))
		{
			newBox.error('Plate number can be numeric only');
			document.getElementById('plate_no_'+id).focus();
			return false;
		}
	}
	if(document.getElementById('variable_position_'+id).value=="")
	{
		newBox.error("Please select variable side");
		document.getElementById('variable_position_'+id).focus();
		return false;
	}
	document.getElementById('row').value = id;
}

function IsNumeric(text)
{
   var ValidChars = "0123456789.";
   var IsNumber=true;
   var Char;
   for (i = 0; i < text.length && IsNumber == true; i++)
      {
      Char = text.charAt(i);
      if (ValidChars.indexOf(Char) == -1)
         {
         	IsNumber = false;
         }
      }
   return IsNumber;
}

function valiadeFrmUploadADOR()
{
	if(document.getElementById('ADOR_file').value=="")
	{
		newBox.error("Please select ADOR file to upload");
		document.getElementById('ADOR_file').focus();
		return false;
	}
	else
	{
		var name_array = document.getElementById('ADOR_file').value.split(".");
		if(name_array.length != 2)
		{
			newBox.error("file name is invalid");
			document.getElementById('ADOR_file').focus();
			return false;
		}
		else
		{
			if(name_array[1].toLowerCase()!="zip" && name_array[1].toLowerCase()!="dpkg" && name_array[1].toLowerCase()!="xml")
			{
				newBox.error("You can upload zip/dpkg/xml file");
				document.getElementById('ADOR_file').focus();
				return false;
			}
		}
	}
}

function validateFrmUpdateSubsetPanelVariable()
{
	var row = document.getElementById('row').value;
	var name_row = 0;
	var source_row = 0;
	for(i=1; i<=row; i++)
	{
		if(document.getElementById('name_'+i).value=="")
		{
			name_row = i;
			break;
		}
		if(document.getElementById('source_position_'+i).value!="")
		{
			if(document.getElementById('source_position_'+i).value.length > 2)
			{
				source_row = i;
				break;
			}
		}
	}
	if(name_row > 0)
	{
		newBox.error("Please enter name at row no "+name_row);
		setTimeout("document.getElementById('name_"+name_row+"').focus();",0);
		return false;
	}
	if(source_row > 0)
	{
		newBox.error("Source position can have maximum 2 characters at row no "+source_row);
		setTimeout("document.getElementById('_"+source_row+"').focus();",0);
		return false;
	}
}

function editCard(projectId, cardId, subsetId, panelId, topps_card_id)
{
	url = 'updateCardVariables.php?projectId=' + projectId + '&cardId=' + cardId + '&subsetId=' + subsetId + '&panelId=' + panelId + '&topps_card_id=' + topps_card_id + '&isPopoup=1';
	editwindow=window.open(url,'edit','height=800,width=1600,scrollbars=1,resizable=1');
	if (window.focus) {editwindow.focus()}
	return false;
}

function validateFrmCardVariableStatus()
{
	if(document.getElementById('project').value=="")
	{
		newBox.error("Please select project");
		setTimeout("document.getElementById('project').focus();",0);
		return false;
	}
	if(document.getElementById('component').value=="")
	{
		newBox.error("Please select component");
		setTimeout("document.getElementById('component').focus();",0);
		return false;
	}
	/*if(document.getElementById('subset').value=="")
	{
		newBox.error("Please select subset");
		setTimeout("document.getElementById('subset').focus();",0);
		return false;
	}*/
}

function validateFrmAddTeamVariables()
{
	if(document.getElementById('add').value=="")
	{
		newBox.error('Please select variable(s) to add');
		setTimeout("document.getElementById('add').focus();",0);
		return false;
	}
	if(document.getElementById('no').value=="")
	{
		newBox.error('Please select no of variables to be added');
		setTimeout("document.getElementById('no').focus();",0);
		return false;
	}
}

function callBackFunc(responseText, responseXML)
{
	var response = trim(unescape(responseText));
	if(response!="")
	{
		var component_array = response.split("|");
		//create HTML string which will creat drop down menu
		var html_string = '<select name="component" id="component"><option value="" selected>Select</option>';
		//loop though all the elements of response and attach them as an option to drop down menu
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
		html_string += '</select>';											//attach end of drop down menu
		document.getElementById('component_div').innerHTML = html_string;		//put drop down menu at proper place on HTML form
	}
	document.getElementById('btnSubmit').disabled = false;					//enable the submit button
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
	myRequest.send('fetch='+fetch+'&id='+id);		//send AJAX request
}

function fetchSourceFieldOptions(row, subpanelID)
{
	if(row=="0")
	{
		var fetch = document.getElementById('source_table').value;
	}
	else
	{
		var fetch = document.getElementById('source_table_'+row).value;
	}
	if(fetch!="")
	{
		document.getElementById('addVariable').disabled = true;
		var obj = {
				  	method: 'get',
					url: 'requestHandler.php',
					onSuccess:processResponse
				  }
		var myRequest = new Request(obj);
		var id = subpanelID;
		myRequest.send('fetch='+fetch+'&id='+id+'&row='+row);
	}
	else
	{
		if(row=="0")
		{
			var response_text = "<select name=\"source_field\" id=\"source_field\" style=\"color: #781351;background: #fee3ad;border: 1px solid #781351\">";
			response_text += "<option value=\"\">Select Source Field</option>";
			response_text += "</select>";
			document.getElementById('divSourceField').innerHTML = response_text;
		}
		else
		{
			var response_text = "<select name=\"source_field\" id=\"source_field\">";
			response_text += "<option value=\"\">Select Source Field</option>";
			response_text += "</select>";
			document.getElementById('divSourceField_'+row).innerHTML = response_text;
		}
	}
}

function processResponse(responseText, responseXML)
{
	var response = trim(unescape(responseText));
	var split_response = response.split("|");
	if(split_response[1]=="0")
	{
		if(split_response[0]!="")
		{
			document.getElementById('divSourceField').innerHTML = split_response[0];
		}
		else
		{
			alert("There are no variables defined for subset panel");
			var response_text = "<select name=\"source_field\" id=\"source_field\" style=\"color: #781351;background: #fee3ad;border: 1px solid #781351\">";
			response_text += "<option value=\"\">Select Source Field</option>";
			response_text += "</select>";
			document.getElementById('divSourceField').innerHTML = response_text;
		}
	}
	else
	{
		if(split_response[0]!="")
		{
			document.getElementById('divSourceField_'+split_response[1]).innerHTML = split_response[0];
		}
		else
		{
			alert("There are no variables defined for subset panel");
			var response_text = "<select name=\"source_field\" id=\"source_field\">";
			response_text += "<option value=\"\">Select Source Field</option>";
			response_text += "</select>";
			document.getElementById('divSourceField_'+split_response[1]).innerHTML = response_text;
		}
	}
	document.getElementById('addVariable').disabled = false;
}

function Site( val ){
			var tar = val;
			this.start = function(){
				this.accordion(tar);
			},
			accordion = function(tar){
				var list = $$('#' + tar + ' li div.collapse');
				var headings = $$('#' + tar + ' li h6');
				var collapsibles = new Array();
				var spans = new Array();
				headings.each( function(heading, i) {
					var collapsible = new Fx.Slide(list[i], {
						duration: 500,
						transition: Fx.Transitions.quadIn
					});
					collapsibles[i] = collapsible;
					spans[i] =  $(document.body).getElements('span');
					heading.onclick = function(){
						/*var span = $(this).getElements(':contains("+")');
						if(span){
							var newHTML = span.get('html') == '+' ? '-' : '+';
							span.set({html: newHTML});
						}*/
						for(var j = 0; j < collapsibles.length; j++){
							if(j!=i) {
								collapsibles[j].slideOut();
								//if(spans[j]){
									//spans[j].set({html: '+'});
								//}
							}
						}
						collapsible.toggle();
						return false;
					}
					collapsible.hide();
				});
			}
		};

function func_body_load()
{
	setTimeout("fetchDataCardVariable('subset')",500);
}

//////////////////////////////////////////////////////


function fetchSubsetListDUPE_VARS(srcdes)
{

	if(document.getElementById(srcdes+'project').value!="")
	{
		document.getElementById('submitDuplicateVariables').disabled = true;
		var obj1 = {
				  	method: 'get',
					url: 'requestHandler.php',
					onSuccess:createSubsetListDUPE_VARS
				  };

		var myRequest1 = new Request(obj1);
		var id1 = document.getElementById(srcdes+'project').value;

		myRequest1.send('fetch=subsetMultiSelectDupe&id='+id1+'&srcdes='+srcdes);
	}
	else
	{
		var html_text = "<select name='subsetIds' id='"+srcdes+"subset'><option value=''>Select Subset</option></select>";
		document.getElementById('divSubsetMultiSelect'+srcdes).innerHTML = html_text;
	}

	var html_pan ="<select name='subsetpan"+srcdes+"' id='subsetpan"+srcdes+"'>";
	html_pan += "<option value=''>Select Subset Panel</option>";
	html_pan += "</select><input type='button' style='padding: 1px 1px;' value='Edit' name='btnEdit' id='btnEdit' class='button' onclick='return validateVariableEditDupe(\""+srcdes+"\");'/>";
	document.getElementById('divSubsetPanelSelect'+srcdes).innerHTML = html_pan;

}

function createSubsetListDUPE_VARS(responseText, responseXML)
{
	var response = trim(unescape(responseText));

	if(response != "")
	{
		var split_response = response.split("|");
		
		var srcdes = split_response[0];
		var html_text = "<select name='"+srcdes+"subset' id='"+srcdes+"subset' onchange='return fetchSubsetPanelsListDUPEVARS(\""+srcdes+"\");'><option value=''>Select Subset</option>";
		for(var i=1; i < split_response.length; i++)
		{
			var split_name = split_response[i].split("~");
			html_text += "<option value='"+split_name[0]+"'";
			if(srcdes == "SRC" && selsrc_subset == split_name[0])
			{
				html_text += " selected";
			}
			else
			if(srcdes == "DES" && seldes_subset == split_name[0])
			{
				html_text += " selected";
			}
			html_text += ">"+split_name[1]+"</option>";
		}
		html_text += "</select>"
	
		document.getElementById('divSubsetMultiSelect'+srcdes).innerHTML = html_text;

	}
	document.getElementById('submitDuplicateVariables').disabled = false;
	fetchSubsetPanelsListDUPEVARS(srcdes);

}

function fetchSubsetPanelsListDUPEVARS(srcdes)
{
	var requireSubVars = 'true';
	if (!document.getElementById("subvarsel")){
			requireSubVars = 'false';
	}

	if(document.getElementById(srcdes+'subset').value!="")
	{
		var obj1 = {
				  	method: 'get',
					url: 'GenerateCompTools.php',
					onSuccess:createSubPanelMultiDUPE
				  };

		var myRequest1 = new Request(obj1);
		var id1 = document.getElementById(srcdes+'subset').value;
		myRequest1.send('fetch=subsetPanelsMultiSelect&SRC_DES='+srcdes+'&subsetIds='+id1+'&reqSubVars='+requireSubVars);
	}

}

function createSubPanelMultiDUPE(responseText)
{
	var response = trim(unescape(responseText));
	var splitresponse = response.split("|");

	if(splitresponse[0]=='SRC')
	{
		textboxpanel = 'sourcePanelId';
	}
	else
	{
		textboxpanel = 'targetPanelId';
	}

	if(document.getElementById(splitresponse[0]+'subset').value!="")
	{
		//var response = trim(unescape(responseText));
		document.getElementById('divSubsetPanelSelect'+splitresponse[0]).innerHTML = splitresponse[1];
		if(splitresponse[0]==''){
		document.getElementById('btnEdit').disabled = false;
		}
		if(document.getElementById('divVariableSelect')){
			fetchPanelVariables();
		}
	}

	if(document.getElementById('subsetpan'+splitresponse[0]).value!="")
	{
		//document.getElementById(textboxpanel).value = document.getElementById('subsetpan'+splitresponse[0]).value;
	}

}

function validateVariableEditDUPE(srcdes)
{

	if(srcdes=='SRC')
	{
		src_desSPELLED = 'SOURCE';
	}
	else
	{
		src_desSPELLED = 'DESTINATION';
	}

	if(document.getElementById('subsetpan'+srcdes).value == "")
	{
		newBox.error("No "+src_desSPELLED+" panel selected");
		document.getElementById('subsetpan'+srcdes).focus();
		return false;
	}
	else
	{
		window.open("/ObjectManagementTools/manageSubsetPanelVariables.php?subpanelID="+document.getElementById('subsetpan'+srcdes).value+"&userID="+user_id);
	}

}

function validateVariableEdit(srcdes)
{
	if(document.getElementById('subsetpanelvars').value == "")
	{
		newBox.error("Please select Panel");
		document.getElementById('subsetpanelvars').focus();
		return false;
	}
	else
	{
		window.open(document.getElementById('subsetpanelvars').value);
	}
}

function load_comp_tools(responseText)
{
	if(document.getElementById('subset').value!="")
	{
		var response = trim(unescape(responseText));
		var subID = document.getElementById('subset').value;
		document.getElementById('data_tools').innerHTML = response;
	}
}

function fetchCompTools() {
	let subsetEle = document.getElementById('subset')
	let subsetVal = null

	if (subsetEle) {
		subsetVal = subsetEle.value
	}

	if (subsetVal) {
		var obj1 = {
			method: 'get',
			url: 'GenerateCompTools.php',
			onSuccess: load_comp_tools
		};

		var myRequest1 = new Request(obj1);
		var id1 = document.getElementById('subset').value;
		let fetchUrl = 'fetch=generate_tools&subsetIds=' + id1
		let projectElement = document.getElementById('project');

		if (projectElement && projectElement.value) {
			fetchUrl += '&projectId=' + projectElement.value;
		}

		myRequest1.send(fetchUrl);
	} else {
		document.getElementById('data_tools').innerHTML = "";
	}
}

function disableSubsetInputAfterBoardSelection() {
	let subsetElement = document.getElementById('subset')
	let boardElement = document.getElementById('board')

	if (subsetElement && boardElement) {
		if (!boardElement.value) {
			subsetElement.selectedIndex = 0;
			subsetElement.disabled = false;
		} else {
			subsetElement.selectedIndex = 0;
			subsetElement.disabled = true;
		}
	}
}

function disableBoardInputAfterSubsetSelection() {
	let boardElement = document.getElementById('board')
	let subsetElement = document.getElementById('subset')

	if (boardElement && subsetElement) {
		if (!subsetElement.value) {
			boardElement.selectedIndex = 0;
			boardElement.disabled = false;
		} else {
			boardElement.selectedIndex = 0;
			boardElement.disabled = true;
		}
	}
}

function createBoardMultiSelectList(responseText, responseXML) {
	let boardWrap = document.getElementById('divBoardMultiSelect')
	let response = trim(unescape(responseText));

	if (boardWrap) {
		boardWrap.innerHTML = '';
		boardWrap.style.display = 'none';
		document.getElementById('boardDescWrap').style.display = 'none';

		if (response !== "") {
			var split_response = response.split("|");
			var html_text = "<select name='boardNums' id='board' onchange='disableSubsetInputAfterBoardSelection(); fetchCompTools();'><option value=''>Select Board</option>";

			var subsetGroupAppender = function (data) {
				html_text += data;
			};

			var currentAppender = subsetGroupAppender;

			for (let i = 0; i < split_response.length; i++) {
				currentAppender("<option value='" + split_response[i] + "'");

				if (parseInt(selected_board) === parseInt(split_response[i])) {
					currentAppender(" selected");
				}

				currentAppender(">Board " + split_response[i] + "</option>");
			}

			html_text += "</select>";
			boardWrap.innerHTML = html_text;

			if (split_response.length) {
				boardWrap.style.display = 'block';
				document.getElementById('boardDescWrap').style.display = 'inline';
			}

			document.id('board').addEvent('change', function () {
				dataToolsShowTemplateIfReady();
			});

			dataToolsShowTemplateIfReady();
		}
	}

	document.getElementById('btnSubmit').disabled = false;
}

function createSubsetMultiSelectList(responseText, responseXML)
{
	var response = trim(unescape(responseText));
	if(response != "")
	{
		var split_response = response.split("|");
		var html_text = "<select name='subsetIds' id='subset' onchange='disableBoardInputAfterSubsetSelection(); fetchCompTools();'><option value=''>Select Subset</option>";
		var subset_text = "<optgroup label='Subsets'>";
		var dnc_text = "<optgroup label='Do Not Compose'>";
		var has_dnc = false;

		var subsetGroupAppender = function (data) {
			subset_text += data;
		};

		var dncGroupAppender = function (data) {
			dnc_text += data;
		};

		var currentAppender = subsetGroupAppender;

		for(var i=0; i < split_response.length; i++)
		{
			var split_name = split_response[i].split("~");

			if(split_name[1].indexOf('(DNC)') !== -1) {
				currentAppender = dncGroupAppender;
				has_dnc = true;
				split_name[1] = split_name[1].replace(' (DNC)', '');
			} else {
				currentAppender = subsetGroupAppender;
			}

			currentAppender("<option value='"+split_name[0]+"'");
			if(selected_subset == split_name[0])
			{
				currentAppender(" selected");
			}
			currentAppender(">"+split_name[1]+"</option>");
		}

		subset_text += "</optgroup>";
		dnc_text += "</optgroup>";

		html_text += subset_text;
		if(has_dnc) {
			html_text += dnc_text;
		}
		html_text += "</select>";

		document.getElementById('divSubsetMultiSelect').innerHTML = html_text;
		document.id('subset').addEvent('change', function() {
			dataToolsShowTemplateIfReady();
		});
		dataToolsShowTemplateIfReady();
	}
	document.getElementById('btnSubmit').disabled = false;
}

function createSubsetMultiSelectListnoTools(responseText, responseXML)
{
	var response = trim(unescape(responseText));
	if(response != "")
	{
		var split_response = response.split("|");
		var html_text = "<select name='subsetIds' id='subset' onchange='fetchSubsetPanelsListDUPEVARS(\"\");'><option value=''>Select Subset</option>";
		for(var i=0; i < split_response.length; i++)
		{
			var split_name = split_response[i].split("~");
			html_text += "<option value='"+split_name[0]+"'";
			if(selected_subset == split_name[0])
			{
				html_text += " selected";
			}
			html_text += ">"+split_name[1]+"</option>";
		}
		html_text += "</select>"
		document.getElementById('divSubsetMultiSelect').innerHTML = html_text;
	}
	document.getElementById('btnSubmit').disabled = false;
	fetchSubsetPanelsListDUPEVARS("");

	if (document.getElementById("subvarsel")){
			fetchPanelVariables();
	}

}

function dataToolsShowTemplateIfReady() {
	var projectVal = document.getElementById('project').value;
	var subsetVal = document.getElementById('subset').value;
	var sideVal = document.getElementById('cps').value;
	let boardEle = document.getElementById('board')
	let boardVal = null

	if (boardEle) {
		boardVal = boardEle.value
	}

	document.getElementById('templateTypeUser').innerHTML = "";

	if (projectVal && sideVal && (subsetVal || boardVal)) {
		var obj1 = {
			method: 'get',
			url: 'requestHandler.php',
			onSuccess: function (tempType) {
				if (!parseInt(tempType.type) || parseInt(tempType.type) < 1) {
					document.getElementById('templateType').value = '0';
				} else {
					document.getElementById('templateType').value = tempType.type;
					if (tempType.user) {
						document.getElementById('templateTypeUser').innerHTML = "Set by " + tempType.user.first_name + " " + tempType.user.last_name;
					}
				}
				document.getElementById('templateTypeWrap').style.display = "block";
			}
		};

		var myRequest1 = new Request.JSON(obj1);
		myRequest1.send('fetch=templateType&subsetId=' + subsetVal + `&projectId=${projectVal}&boardNum=${boardVal}` + '&side=' + sideVal);
	} else {
		document.getElementById('templateType').selectedIndex = 0;
		document.getElementById('templateTypeWrap').style.display = "none";
	}
}

function ifToolsExist()
{
	if(document.getElementById('data_tools').innerHTML.length > 1)
	{
		document.getElementById('data_tools').innerHTML = '';
	}
	var fsml = fetchSubsetMultiSelectList();
	fetchBoardMultiSelectList()

	return fsml;
}

function fetchSubsetMultiSelectList()
{
	if(document.getElementById('project').value!="")
	{
		document.getElementById('btnSubmit').disabled = true;
		var obj1 = {
				  	async: false,
				  	method: 'get',
					url: 'requestHandler.php',
					onSuccess:createSubsetMultiSelectList
				  };

		var myRequest1 = new Request(obj1);
		var id1 = document.getElementById('project').value;
		myRequest1.send('fetch=subsetMultiSelect&id='+id1);
	}
	else
	{
		var html_text = "<select name='subsetIds' id='subset'><option value=''>Select Subset</option></select>";
		document.getElementById('divSubsetMultiSelect').innerHTML = html_text;
	}
}

function fetchBoardMultiSelectList() {
	let boardWrap = document.getElementById('divBoardMultiSelect')

	if (boardWrap) {
		if (document.getElementById('project').value != "") {
			document.getElementById('btnSubmit').disabled = true;
			var obj1 = {
				async: false,
				method: 'get',
				url: 'requestHandler.php',
				onSuccess: createBoardMultiSelectList
			};

			var myRequest1 = new Request(obj1);
			var id1 = document.getElementById('project').value;
			myRequest1.send('fetch=boardMultiSelect&id=' + id1);
		} else {
			var html_text = "<select name='boardNums' id='board'><option value=''>Select Board</option></select>";
			boardWrap.innerHTML = html_text;
		}
	}
}

function fetchSubsetMultiSelectListnoTools()
{
	if(document.getElementById('project').value!="")
	{
		document.getElementById('btnSubmit').disabled = true;
		var obj1 = {
				  	method: 'get',
					url: 'requestHandler.php',
					onSuccess:createSubsetMultiSelectListnoTools
				  };

		var myRequest1 = new Request(obj1);
		var id1 = document.getElementById('project').value;
		myRequest1.send('fetch=subsetMultiSelect&id='+id1);

		var html_text = "<option value=''>Select Subset Panel</option>";
		document.getElementById('subsetpan').innerHTML = html_text;
	}
	else
	{
		var html_text = "<select name='subsetIds' id='subset'><option value=''>Select Subset</option></select>";
		document.getElementById('divSubsetMultiSelect').innerHTML = html_text;
	}
}



function editCardVariables()
{
	if(document.getElementById('cardId').value == "")
	{
		newBox.error("Please Select Card");
		document.getElementById('cardId').focus();
		return false;
	}
	else
	{
		var subset_sel_value = document.getElementById('subset').value;
		var subpanel_id = document.getElementById('subsetPanelId').value;
		var card_id_edit = document.getElementById('cardId').value;
		var editCardVarPath = "/CardRevisionCenter/updateCardVariablesBySubset.php?subsetId=";
		window.open(editCardVarPath+subset_sel_value+"&cardId="+card_id_edit+"&subsetPanelId="+subpanel_id,'Update Card Variables|_blank');
	}
}

function fetchPanelVariables()
{
	if(document.getElementById('subsetpan').value!="")
	{
		var obj1 = {
				  	method: 'get',
					url: 'GenerateCompTools.php',
					onSuccess:createSubVarSel
				  };

		var myRequest1 = new Request(obj1);
		var id1 = document.getElementById('subsetpan').value;
		myRequest1.send('fetch=getPanelVariables&panelId='+id1+'&subsetId='+selected_subset);
	}else{
		document.getElementById('subvarsel').innerHTML = '<option value="">Select Subset Variable</option>';
	}
}

function createSubVarSel(responseText)
{
	var response = trim(unescape(responseText));
	document.getElementById('subvarsel').innerHTML = response;

}

//////////////////////////////////////////////////////////////////


function validateFrmDataSetDriver()
{
	if(document.getElementById('project').value == "")
	{
		newBox.error("Please select Project");
		document.getElementById('project').focus();
		return false;
	}
}

function validateFrmAddSubjectVariables()
{
	var flag = 0;
	for(i=0, max=document.frmAddTeamVariables.elements.length; i<max; i++)
	{
		if(document.frmAddTeamVariables.elements[i].type=="checkbox")
		{
			if(document.frmAddTeamVariables.elements[i].checked)
			{
				flag = 1;
			}
		}
	}
	if(flag==0)
	{
		newBox.error("Please select at least one varible to create");
		return false;
	}

	if(document.getElementById('no_subject').value=="")
	{
		newBox.error("Please select number of times subject variabled needs to be added");
		document.getElementById('no_subject').focus();
		return false;
	}
}

function backToVariableText()
{
	var subsetID = document.getElementById('subsetId').value;
	window.open('variableTextBySubset.php?subsetId='+subsetID,'_self');
}

function validateFrmPickupMapManager()
{
	var rows = document.getElementById('rows').value;
	var flag = false;
	for(i=1; i<rows; i++)
	{
		if(document.getElementById('row_'+i).value != "")
		{
			flag = true;
		}
	}
	if(!flag)
	{
		newBox.error("Please select at least variable to map");
		return false;
	}
	return true;
}

function validateFrmVariableRepository()
{
	if(document.getElementById('projectId').value == "")
	{
		newBox.error('Please select project');
		document.getElementById('projectId').focus();
		return false;
	}
	if(document.getElementById('type').value == "")
	{
		newBox.error('Please select variable type');
		document.getElementById('type').focus();
		return false;
	}
	if(document.getElementById('text').value == "")
	{
		newBox.error('Please enter text');
		document.getElementById('text').focus();
		return false;
	}
	if(document.getElementById('text_type').value == "")
	{
		newBox.error('Please select data format');
		document.getElementById('text_type').focus();
		return false;
	}
}

function backToDataRepository()
{
	window.open('dataRepository.php','_self');
}

function validateFrmAddStatsBodyVitals()
{

}

function validateFrmVariableRepositoryReport()
{
	if(document.getElementById('project').value=="")
	{
		newBox.error("Please select a project");
		document.getElementById('project').focus();
		return false;
	}
	if(document.getElementById('component').value=="")
	{
		newBox.error("Please select a subset");
		document.getElementById('component').focus();
		return false;
	}
}

function validateFrmVariableRepositoryDistributor()
{

}

function varifyUserDeactivate(userID)
{
	newBox.confirm("<strong><font color='red'>This will deactivate user and he will no longer able to access Topps Card Factory</font> <br><br> Are you sure you want to perform this action?</strong>"
					, {
						onComplete:
									function(returnvalue) {
																if (returnvalue)
																{
																	document.getElementById('hiddenDeactivate').value = "Deactivate User";
																	document.forms["frmUserDetails"].submit();
																}
																else
																{
																	return false;
																}
														  }
					});
}

function submitForm()
{
	document.forms["frmUserList"].submit();
}

function validateFrmPickupPerformer()
{
	if(document.getElementById('project').value=="")
	{
		newBox.error("Please select a project");
		document.getElementById('project').focus();
		return false;
	}
	if(document.getElementById('component').value=="")
	{
		newBox.error("Please select a subset");
		document.getElementById('component').focus();
		return false;
	}
}

function validateFrmChangeCardSubset()
{
	if(document.getElementById('project').value=="")
	{
		newBox.error("Please select a project");
		document.getElementById('project').focus();
		return false;
	}
	if(document.getElementById('component').value=="")
	{
		newBox.error("Please select a subset");
		document.getElementById('component').focus();
		return false;
	}
}

function validateChangeForm()
{
	if(document.getElementById('newSubsetName').value == "")
	{
		newBox.error("Please enter new subset name");
		document.getElementById('newSubsetName').focus();
		return false;
	}
	var flag = 0;
	for(i=0, max=document.frmChangeCardTable.elements.length; i<max; i++)
	{
		if(document.frmChangeCardTable.elements[i].type=="checkbox")
		{
			if(document.frmChangeCardTable.elements[i].checked)
			{
				flag = 1;
			}
		}
	}
	if(flag==0)
	{
		newBox.error("Please select at least one card to move");
		return false;
	}
}

function validateFrmManagePaveJobs()
{
	if(document.getElementById('project').value=="")
	{
		newBox.error("Please select a project");
		document.getElementById('project').focus();
		return false;
	}
}

function validateFrmAddNewPaceJob()
{
	if(document.getElementById('job_number').value=="")
	{
		newBox.error("Please enter job number");
		document.getElementById('job_number').focus();
		return false;
	}
	if(document.getElementById('job_number').value.length > 6)
	{
		newBox.error("Job number can contain six alphanumeric characters only");
		document.getElementById('job_number').focus();
		return false;
	}
	var re = /^[a-zA-Z_0-9]+$/;
	if(!re.test(document.getElementById('job_number').value))
	{
		newBox.error("Job number can contain alphanumeric characters only");
		document.getElementById('job_number').focus();
		return false;
	}
	var rows = document.getElementById('rows').value;
	var flag = false;
	var part_no_array = new Array();
	var val;
	var numericExpression = /^[0-9]+$/;
	for(i=1; i<rows; i++)
	{
		if(document.getElementById(i).value != "")
		{
			flag = true;
			val = document.getElementById(i).value;
            let backedByPace = true
            let maxLen = 3

            if (val.length && val.charAt(0) === 'x') {
                backedByPace = false
                maxLen = 4
            }

			if(backedByPace && val < 10 && val.length==1)
			{
				val = '0'+val;
			}

			part_no_array.push(val);

			if(document.getElementById(i).value.length > maxLen)
			{
				newBox.error("Part number can be three digits only");
				document.getElementById('job_number').focus();
				return false;
			}

			if(backedByPace && !numericExpression.test(document.getElementById(i).value))
			{
				newBox.error("Part number can contain numbers only");
				document.getElementById('job_number').focus();
				return false;
			}
		}
	}
	if(!flag)
	{
		newBox.error("No subset/bord are selected as a part of this job, please select at least one by giving job number");
		document.getElementById('job_number').focus();
		return false;
	}
	var sorted_no = part_no_array.sort();
	for(i=0; i < sorted_no.length; i++)
	{
		if(sorted_no[i+1] == sorted_no[i])
		{
			newBox.error("Part number '"+sorted_no[i]+"' is given to two job parts, please assign unique number to each job part");
			document.getElementById('job_number').focus();
			return false;
		}
	}
}