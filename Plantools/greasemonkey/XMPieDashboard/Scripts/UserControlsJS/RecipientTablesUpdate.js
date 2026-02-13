function OnSaveRecipientTablesUpdate() {
    setTimeout(function(){$('.LoadingDivWithMargin').show(); $('.defaultGridDiv').hide();}, 100);

    var result = false;
	if (IsOnEdit)
		result = OnSaveEditMapping();
	else
		result = OnSaveAddTables();

    if (!result)
        setTimeout(function(){$('.LoadingDivWithMargin').hide(); $('.defaultGridDiv').show();}, 100);

    return result;
}

//Save Add Tables:
function OnSaveAddTables() {
	var arrData = [];
	var i = 0;

	//Check Manual search: Check if any table was selected in ddl:
	$("#contRecTblAddTable").find("*[id$=ddlDsTables]").each(function (index) {
		var value = $(this).val();
		if (value == null || value == "") { //Try getting free text from select 2
			value = $(this).data("FreeText");
		}


		if (value!=null && value!="" && $.inArray(value, arrData) < 0) { //If selected a value and it's not in array already
			arrData[i] = value;
			i++;
		}
	});

	//Check Auto Search:
	$("#contAutoSearchTblSelect").find("input:checked").each(function (index) {
		var value = $(this).siblings("*[name=tableName]").html();
		if ($.inArray(value, arrData) < 0) { //If selected a value and it's not in array already
			arrData[i] = value;
			i++;
		}
	});

	if (arrData.length <= 0) {
		ShowError("At least one table must be selected");
		return false;
	}

	$("*[id$=hidData]").val(ToJSON(arrData));

	return true;
}


//Save Mapping:
function OnSaveEditMapping() {


	var isValid = true;
	var arrData = [];
	var i = 0;

	$("#contRecTblEditTable").find('select').each(function (index) {

		//Check if all mapping selected:
		if ($(this)[0].selectedIndex == 0) {
			ShowError(msgErrorMatchEdit);
			isValid = false;
			return false; //Exit each
		}

		var name = $(this).closest("tr").find("*[name=PlanFieldName]").html();
		var value = $(this).val();
		var staticValue = "";
			
		//Static Value:
		if (value == "Static") {
			staticValue = $(this).closest("td").find("*[name=tbxStaticValue]").val();
				
			//Check if static value is not empty:
			if ($.trim(staticValue) == "") {
				$(this).closest("tr").find("*[name=iconV]").addClass("Hid");
				ShowError(msgErrorMatchEdit);
				isValid = false;
				return false; //Exit each
			}
		}

		//Build array of strings: [name, value, staticValue, name, value, staticValue, ...]
		arrData[i] = name;
		i++;
		arrData[i] = value;
		i++;
		arrData[i] = staticValue;
		i++;
	});

	if(isValid)
		$("*[id$=hidData]").val(ToJSON(arrData));

	return isValid;
}

function ShowError(msg) {
	$("#contError").html(msg).removeClass("Hid");
}

function OnDdlMatchChange() {
	var contStaticValue = $(this).closest("td").find("*[name=contStaticValue]");

	if ($(this).val() == "Static")
		contStaticValue.removeClass("Hid");
	else
		contStaticValue.addClass("Hid");

	//Show Hide iconV:
	var iconV = $(this).closest("tr").find("*[name=iconV]");
	if ($(this)[0].selectedIndex == 0)
		iconV.addClass("Hid")
	else
		iconV.removeClass("Hid");
}

//Add another table - JS only
function OnAddAnotherTable() {
	var lastCont = $($("*[name=contTableSelect]")[$("*[name=contTableSelect]").length - 1]);
	var newClone = lastCont.clone();
	lastCont.after(newClone);

	//Remove old Select2 object:
	newClone.find(".select2-container").remove(); 
	//Create new select2 object:
	newClone.find("select[id$=ddlDsTables]").change(OnDdlAddTableChange).select2({ placeholder: select2PH, allowClear: true });

	$("*[name=addRectable]").addClass("Hid");
}

function OnDdlAddTableChange() {
	
	//Show Hide Add Table:
	var addRectable = $("*[name=addRectable]");
	if ($(this)[0].selectedIndex == 0)
		addRectable.addClass("Hid")
	else {
		//Allow Add table only if Rec Tables smaller then DS tables numbers
		var ddlAddRecTable = $("#contRecTblAddTable").find('select')
		var MaxAddRecTables = $(ddlAddRecTable[0]).find("option").length - 1;
		if(ddlAddRecTable.length<MaxAddRecTables)
			addRectable.removeClass("Hid");
	}
}

//On get compatible tables click:
function OnRunAutoGetCompatible() {
	$("#lnkRunAutoSearch").addClass("Hid");
	$("#progressFrameGetCompatibleTbls").removeClass("Hid");

	GetCompatibleTablesJson();
}


function GetCompatibleTablesJson(){

	var methodName = "GetCompatibleTables";
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': methodName, 
                    'PlanID': PlanID, 
                    'DataSourceID': DataSourceID};
    
	GetAsynchJSON(url, postData, RecipientTable_GetCompatibleTables_Succeeded, RecipientTable_GetCompatibleTables_Failed);
}

function RecipientTable_GetCompatibleTables_Succeeded(inData, inTextStatus) {
	if (inData == null || inData.compatibleTables == null)
		return;

	$("#countCompatibleTbls").html(inData.compatibleTables.length);
	if(inData.compatibleTables.length!=1)
		$("#countCompatibleTblManyOrOne").html("s");
	$("#progressFrameGetCompatibleTbls").addClass("Hid");
	$("#contResultGetCompatibleTbls").removeClass("Hid");
	$(".contRecTblUpdateAddSubTitle").addClass("Hid");

	//If no tables found:
	if (inData.compatibleTables.length == 0) {
		$("#contSelectAutoTitle").addClass("Hid");
		return;
	}

	//Add tables to html:
	var dynListTables = $("<div/>");
	for (var i in inData.compatibleTables) {
		dynListTables.append("<div><input type=\"checkbox\" checked=\"checked\" />&nbsp;<span name=\"tableName\">" + inData.compatibleTables[i].name + "</span></div>");
	}
	$("#contAutoSearchTblSelect").html(dynListTables.html());
}

function RecipientTable_GetCompatibleTables_Failed(inXMLHttpRequest, inTextStatus, inErrorThrown) {
	$("#progressFrameGetCompatibleTbls").addClass("Hid");
	$("#contResultGetCompatibleTbls").html("Error on GetCompatibleTables: " + inErrorThrown).removeClass("Hid");
}	