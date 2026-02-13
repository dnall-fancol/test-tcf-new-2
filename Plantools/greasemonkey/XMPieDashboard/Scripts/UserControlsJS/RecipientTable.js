// RecipientTable.js

var selectOption = "--Select--";
var lineOption = "--------------------";
var addTableOption = "Add Table..."; 

function RecipientTable_InitControls(inLinkCssClass, inRecipientTablesDropDownCssClass, inNoTablesErrorMessage, inNoTablesErrorMessageCssClass, inIsPostBack)
{
    $(".Link").addClass(inLinkCssClass);
    var $ddlRecipientTables = $("#ddlRecipientTables");
    $ddlRecipientTables.addClass(inRecipientTablesDropDownCssClass);

    var isAdaptForWebPage = $("#hfAdaptForWebPage").val().toLowerCase() === "true";

    //Fix bug 23681 (IE9->Dashboard->Recipients->Long table name appears cuts in the table name field_
    //The problem occurs when getting recipients table in server side
    //Since adapt for web wizard get recipients table always in client side, this hack is not needed for it. 
    if (!isAdaptForWebPage)
        $ddlRecipientTables.css("width", ($ddlRecipientTables.width() + 10).toString());

    var $lblNoTablesMessage = $("#lblNoTablesMessage");
    if (inNoTablesErrorMessage != "")
        $lblNoTablesMessage.html(inNoTablesErrorMessage);
    
    if (inNoTablesErrorMessageCssClass != "")
    {
        $lblNoTablesMessage.removeClass();
        $lblNoTablesMessage.addClass(inNoTablesErrorMessageCssClass);
    }

    var isPortPage = $("#hfPortPage").val().toLowerCase() === "true";
    var noRecipientTables = ($(".hfNoRecipientTables").val() == "1");
    var fileBasedDataSource = ($.$("hfFileBasesDataSource").val() == "1");
    var errorConnectingDB = ($.$("hfErrorConnectingDB").val() == "1");
    $.$("lblNoTablesMessage").showIf(noRecipientTables);
    $("#ddlRecipientTables").showIf(!errorConnectingDB && ((!isPortPage && !noRecipientTables) || (isPortPage && !fileBasedDataSource && !noRecipientTables)));
    $("#lblFileBasedDataSourceMessage").showIf(isPortPage && fileBasedDataSource); 
    $("#lblConnectionErrorMessage").showIf(errorConnectingDB);

    //get recipients count for selected recipient table
    RecipientTable_GetRecipientCountForSelectedTable();
    
    if (inIsPostBack.toLowerCase() == 'false')
        return;

    //Load state in case of post back
    var state = $(".hfState").val();
    if (state.length <= 0)
        return;
            
    var jsonState = JSON.parse(state);
    var showErrorDetectingTables = jsonState.ShowErrorDetectingTables.toLowerCase() === 'true';
    var showNoTablesMessage = jsonState.ShowNoTablesMessage.toLowerCase() === 'true';
    var showRecipientTablesDropDown = jsonState.ShowRecipientTablesDropDown.toLowerCase() === 'true';
    var showConnectionErrorMessage = jsonState.ShowConnectionErrorMessage.toLowerCase() === 'true';
    var showFileBasedDataSourceMessage = jsonState.ShowFileBasedDataSourceMessage.toLowerCase() === 'true';
        
    RecipientTable_SetControlsVisibility(false, 
                                         showErrorDetectingTables, 
                                         showNoTablesMessage, 
                                         showRecipientTablesDropDown,
                                         showConnectionErrorMessage,
                                         showFileBasedDataSourceMessage);  
}

function RecipientTable_InitEvents() 
{
    $("#aAddTables").click(function () 
    {
        RecipientTable_OpenAddRecipientTable();
    });

    $("#ddlRecipientTables").change(function () 
    {
        //clean get recipients count text
        RecipientTable_CleanRecipientsCountText();

        var $this = $(this);
        var selectedRecipientTable = $this.find('option').filter(':selected').val();

        var dropDownRowsNum = $("#ddlRecipientTables option").length;
        var selectedIndex = $this[0].selectedIndex;

        if (selectedIndex == dropDownRowsNum - 1 && selectedRecipientTable == addTableOption) //Add Table link
        {
            RecipientTable_OpenAddRecipientTable();
            return;
        }

        if ((selectedIndex == 0 && selectedRecipientTable == selectOption) ||  //first index is "--select--"
            (selectedIndex == dropDownRowsNum - 2 && selectedRecipientTable == lineOption)) //there is a line in this option
        {
            selectedRecipientTable = "";
            $(".hfSelectedRecipientTable").val("");
            return;
        }

        if (typeof (RecipientTable_Changed) != "undefined")
            RecipientTable_Changed($.trim(selectedRecipientTable));

        RecipientTable_GetRecipientCountForSelectedTable(selectedRecipientTable);

        $(".hfSelectedRecipientTable").val($.trim(selectedRecipientTable));
    });
}

function RecipientTable_GetRecipientCountForSelectedTable(inSelectedRecipientTable)
{
    if (RecipientTable_ShowRecipientsCount())
    {
        var selectedRecipientTable = "";
        if (arguments.length == 1) //check if selected recipient table is passed as an argument
            selectedRecipientTable = inSelectedRecipientTable;
        else
            selectedRecipientTable = $("#ddlRecipientTables").find('option').filter(':selected').val();

        if (selectedRecipientTable != null && selectedRecipientTable.length > 0 && 
            selectedRecipientTable != selectOption && selectedRecipientTable != lineOption && 
            selectedRecipientTable != addTableOption)
        {
            GetRecipientsCountAsync($(".hfPlanID").val(), $(".hfDataSourceID").val(), selectedRecipientTable, 
                RecipientTable_GetRecipientsCount_Succeeded, RecipientTable_GetRecipientsCount_Failed);
        }
    }
}

function RecipientTable_GetRecipientsCount_Succeeded(inData, inTextStatus)
{
    if (inData != null && typeof(inData.count) != "undefined")
    {
        $(".lblRecipientsCount").text($.trim(inData.count.toString()));
        $("#divRecipientsCount").show();
    }
    else
    {
        RecipientTable_CleanRecipientsCountText();
    }
}

function RecipientTable_GetRecipientsCount_Failed(inXMLHttpRequest, inTextStatus, inErrorThrown) 
{
    RecipientTable_CleanRecipientsCountText();
}

function RecipientTable_CleanRecipientsCountText()
{
    $(".lblRecipientsCount").text("");
    $("#divRecipientsCount").hide();
}

function RecipientTable_OpenAddRecipientTable(inRecipientTableId, inRecipientTableName) 
{
    OpenAddRecipientTableWithLoadingDiv($(".hfAccountID").val(), $(".hfCampaignID").val(), $(".hfDataSourceID").val(), 
        inRecipientTableId, inRecipientTableName, "GetRecipientTables", true); 
}

function RecipientTable_IsFileBasedDataSource(inDataSourceID)
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = { 'Method': 'IsFileBasedDataSource', 
                     'DataSourceID': inDataSourceID};
    var jsonResult = GetSynchJSON(url, postData);

    if (typeof (jsonResult.result) != "undefined" && jsonResult.result.toLowerCase() == "true") 
    {
        return true;
    }

    return false;
}

function RecipientTable_IsLocalDataSource(inDataSourceID) 
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = { 'Method': 'IsLocalDataSource',
                     'DataSourceID': inDataSourceID
                   };
    var jsonResult = GetSynchJSON(url, postData);

    if (typeof (jsonResult.result) != "undefined" && jsonResult.result.toLowerCase() == "true") {
        return true;
    }

    return false;
}

function RecipientTable_IsLocalDataSourceAdaptedForWeb(inDataSourceID) 
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = { 'Method': 'IsLocalDataSourceAdaptedForWeb',
                     'DataSourceID': inDataSourceID
                   };
    var jsonResult = GetSynchJSON(url, postData);

    if (typeof (jsonResult.result) != "undefined" && jsonResult.result.toLowerCase() == "true") {
        return true;
    }

    return false;
}

function RecipientTable_GetCompatibleTables(inPlanID, inDataSourceID)
{   
    //Recipients Data Source is not found
    if (inDataSourceID == null || inDataSourceID == "" || inDataSourceID <= 0)
        return;

    $(".hfPlanID").val(inPlanID);
    $(".hfDataSourceID").val(inDataSourceID);

    //clean get recipients count text
    RecipientTable_CleanRecipientsCountText();

    var cancelGetComptaibleTables = false;

    var isAdaptForWebPage = $("#hfAdaptForWebPage").val().toLowerCase() === "true";
    var isPortPage = $("#hfPortPage").val().toLowerCase() === "true";
    var isFileBasedMessage = false;
    if (isAdaptForWebPage || isPortPage) 
    {
        var isFileBaseDataSource = RecipientTable_IsFileBasedDataSource(inDataSourceID);
        //if the data source if file based (old data source), display an error message 
        if (isFileBaseDataSource) 
        {
            RecipientTable_SetControlsVisibility(false, false, false, false, false, true);
            isFileBasedMessage = true;
            cancelGetComptaibleTables = true;
        }
    }

    //GetCompatibleTables_Canceled event
    if (cancelGetComptaibleTables) 
    {
        if (typeof (GetCompatibleTables_Canceled) != "undefined") 
        {
            var errorMessge = "";
            if (isFileBasedMessage)
                errorMessge = $("#lblFileBasedDataSourceMessage").html();

            GetCompatibleTables_Canceled(errorMessge);
        }

        return false;
    }

    RecipientTable_SetControlsVisibility(true, false, false, false, false, false);
    
    //GetCompatibleTables_Started event
    if (typeof(GetCompatibleTables_Started) != "undefined")
        GetCompatibleTables_Started();
    
    //the default method is GetRecipientTables, in adapt for web wizards the method is GetCompatibleTablesForHosting
    var methodName = $("#hfGetCompatibleTablesFunctionName").val();
    if (methodName == "")
        methodName = "GetRecipientTables"; 
    
    //Important: if the Data Source is new, the Data Source object is saved in Session
    //(for security reasons, connection string is saved in server side and not passed via client side)
    //Session should be cleared in parent page.
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': methodName, 
                    'PlanID': inPlanID,
                    'DataSourceID': inDataSourceID};
    
    $(".hfPlanID").val(inPlanID);
    $(".hfDataSourceID").val(inDataSourceID);
    $("#hfGetCompatibleTablesInProcess").val("1");               
     
    GetAsynchJSON(url, postData, RecipientTable_GetCompatibleTables_Succeeded, RecipientTable_GetCompatibleTables_Failed);
}

function RecipientTable_GetCompatibleTables_Succeeded(inData, inTextStatus)
{   
    $("#hfGetCompatibleTablesInProcess").val("0");
	var jsonResult = inData;

    //Save compatible tables in hidden field
    RecipientTable_SaveCompatibleTablesInHiddenField(jsonResult, ""); 
    
    //Set controls by compatible tables result     
    RecipientTable_SetControlsCompatibleTablesResult(jsonResult);
    
    var compatibleTables = jsonResult.compatibleTables;
    var errorMessage = jsonResult.errorMessage;
    
    //GetCompatibleTables_Succeeded event
    if (typeof (GetCompatibleTables_Succeeded) != "undefined") 
    {
        GetCompatibleTables_Succeeded(compatibleTables.length, errorMessage);
    }
}

function RecipientTable_GetCompatibleTables_Failed(inXMLHttpRequest, inTextStatus, inErrorThrown) 
{
    RecipientTable_SetControlsVisibility(false, true, false, false, false, false);
    $(".hfSelectedRecipientTable").val("");
    
    //GetCompatibleTables_Failed event
    if (typeof(GetCompatibleTables_Failed) != "undefined")
        GetCompatibleTables_Failed();
}

function RecipientTable_SetRecipientTableDropDownValues(inSelectedRecipientTable) 
{
    var $hfCompatibleTables = $(".hfCompatibleTables");
    var compatibleTables = null;
    if ($hfCompatibleTables.val() != "" || $hfCompatibleTables.val().length > 0) 
    {
        var jsonData = JSON.parse($hfCompatibleTables.val());
        if (jsonData != null && typeof(jsonData) != "undefined")
            compatibleTables = JSON.parse($hfCompatibleTables.val()).compatibleTables;
    }

    if (compatibleTables == null)
        return;
    
    var $ddlRecipientTables = $("#ddlRecipientTables");
    $ddlRecipientTables.find('option').remove();
    
    var dropDownValues = new Array();
    var isAdaptForWebPage = $("#hfAdaptForWebPage").val().toLowerCase() === "true";
    if (!isAdaptForWebPage)
	    dropDownValues.push('<option value="">--Select--</option>');

    for (var i = 0 ; i < compatibleTables.length ; i++)
    {
        if (compatibleTables[i].name == inSelectedRecipientTable)
            dropDownValues.push('<option selected="selected" value="');
        else
            dropDownValues.push('<option value="');

		dropDownValues.push(compatibleTables[i].name + '">' + 
			compatibleTables[i].name + '</option>');
    }

    if (!isAdaptForWebPage)
    {
        dropDownValues.push('<option>--------------------</option>');
        dropDownValues.push('<option>Add Table...</option>');
    }
    
    $ddlRecipientTables.html(dropDownValues.join(''));
}

function RecipientTable_SetControlsVisibility(inShowLoadingDiv, 
                                              inShowErrorDetectingTables, 
                                              inShowNoTablesMessage, 
                                              inShowRecipientTablesDropDown,
                                              inShowConnectionErrorMessage,
                                              inShowFileBasedDataSourceMessage) 
{
    var isAdaptForWebPage = $("#hfAdaptForWebPage").val().toLowerCase() === "true";
    $.$("lblNoTablesMessage").showIf(inShowNoTablesMessage);
    $("#aDataAdvancedSettings").showIf(!inShowNoTablesMessage && isAdaptForWebPage); 
    $("#ddlRecipientTables").showIf(inShowRecipientTablesDropDown);
    $("#RecipientTableLoadingDiv").showIf(inShowLoadingDiv);
    $("#lblConnectionErrorMessage").showIf(inShowConnectionErrorMessage);
    $("#lblFileBasedDataSourceMessage").showIf(inShowFileBasedDataSourceMessage);
    $("#lblDetectingTablesFailedMessage").showIf(inShowErrorDetectingTables);

    var array = new Array();
    array.push("{\"ShowErrorDetectingTables\":\"" + inShowErrorDetectingTables + "\", ");
    array.push("\"ShowNoTablesMessage\":\"" + inShowNoTablesMessage + "\", ");
    array.push("\"ShowConnectionErrorMessage\":\"" + inShowConnectionErrorMessage + "\", ");
    array.push("\"ShowFileBasedDataSourceMessage\":\"" + inShowFileBasedDataSourceMessage + "\", ");
    array.push("\"ShowRecipientTablesDropDown\":\"" + inShowRecipientTablesDropDown + "\"}");
    //Save visibility state in hidden field
    $(".hfState").val(array.join(''));
}

function RecipientTable_SaveCompatibleTablesInHiddenField(inData, inAddedTables)
{
    var compatibleTablesArray = new Array();
    var jsonResult = "{\"compatibleTables\" : [";

    if (inData != null && typeof(inData.compatibleTables) != "undefined")
    {
        for (var i in inData.compatibleTables)
        { 
            compatibleTablesArray.push('"' + inData.compatibleTables[i].name + '"');
			jsonResult += "{\"name\":\"" + inData.compatibleTables[i].name + "\"},";
        }
    }

    var isAddTables = (inAddedTables != null && inAddedTables.length > 0);
    if (isAddTables) //Add table
    {
        for( var j = 0; j < inAddedTables.length; j++ )
        {
		    jsonResult += "{\"name\":\"" + inAddedTables[j] + "\"},";
        }
    }
    
    if ((inData!= null && typeof(inData.compatibleTables) != "undefined" && inData.compatibleTables.length > 0) || isAddTables)
        jsonResult = jsonResult.substring(0, jsonResult.length - 1);

    var errorMessage = "";
    if (inData != null && typeof(inData.errorMessage) != "undefined")
        errorMessage = inData.errorMessage;
    jsonResult += "],\"errorMessage\":\"" + errorMessage + "\"}";

    var $hfCompatibleTables = $(".hfCompatibleTables");
    $hfCompatibleTables.val(jsonResult);
    
    //The selected recipient table is empty after detecting recipient tables, the user should select a table
    //When adding table the selected table should be the added table
    $(".hfSelectedRecipientTable").val(isAddTables ? inAddedTables[0] : "");

    //In adapt for web pages there is no "--select--" line, the selected table is the first one
    if ($("#hfAdaptForWebPage").val().toLowerCase() === "true" && inData != null && inData.compatibleTables.length > 0)
        $(".hfSelectedRecipientTable").val($.trim(inData.compatibleTables[0].name));
}

function RecipientTable_SetControlsCompatibleTablesResult(inData)
{  
    var errorMessage = inData.errorMessage;
    var compatibleTables = inData.compatibleTables;
    
    if (errorMessage != null && errorMessage.length > 0)
    {
        $(".hfSelectedRecipientTable").val("");

        RecipientTable_SetControlsVisibility(false, false, false, false, true, false);
        return;
    }

    if (compatibleTables.length <= 0) 
    {
        RecipientTable_SetControlsVisibility(false, false, true, false, false, false);
        return;
    }

    if (compatibleTables.length > 0) 
    {
        RecipientTable_SetRecipientTableDropDownValues("");
        RecipientTable_SetControlsVisibility(false, false, false, true, false, false);
        RecipientTable_GetRecipientCountForSelectedTable();
    }
}

function RecipientTable_IsGetCompatibleTablesInProcess()
{
    if ($("#RecipientTableLoadingDiv").is(":visible"))
        return true;
    else
        return false;
}

function RecipientTable_ValidateCompatibleTableExist() 
{
    var $hfCompatibleTables = $(".hfCompatibleTables");
    if ($hfCompatibleTables.val() == "" || $hfCompatibleTables.val().length <= 0)
        return false;

    var compatibleTableExist = true;
    var compatibleTables = JSON.parse($hfCompatibleTables.val()).compatibleTables;
    if (compatibleTables.length <= 0)
        compatibleTableExist = false;

    return compatibleTableExist;
}

function RecipientTable_ValidateSelectedTableName() 
{
    if (!$("#ddlRecipientTables").is(":visible"))
        return false;

    var $ddlRecipientTables = $("#ddlRecipientTables");
    var dropDownRowsNum = $("#ddlRecipientTables option").length;
    var selectedIndex = $ddlRecipientTables[0].selectedIndex;
    var selectedRecipientTable = $ddlRecipientTables.find('option').filter(':selected').val();

    if ((selectedIndex == 0 && selectedRecipientTable == selectOption) ||                      //--select--
        (selectedIndex == dropDownRowsNum - 2 && selectedRecipientTable == lineOption) ||      //line
        (selectedIndex == dropDownRowsNum - 1 && selectedRecipientTable == addTableOption) ||  //Add Table link
        $(".hfSelectedRecipientTable").val() == "")      
    {
        selectedRecipientTable = "";
        $(".hfSelectedRecipientTable").val("");
        return false;
    }

    return true;
}

function RecipientTable_GetRecipientsCount()
{
    return $(".lblRecipientsCount").text();
}

function RecipientTable_ShowRecipientsCount()
{
	if ($("#hfShowRecipientsCount").val().toLowerCase() == "true")
		return true;
	else
		return false;
}

function RecipientTable_AddTables(inTablesNames)
{
    //convert the tables names string to array, the separator is comma
    var tablesNamesArray = ConvertStringToArray(inTablesNames, ",");

    var tablesNamesExist = (tablesNamesArray != null && tablesNamesArray.length > 0);
    if (!tablesNamesExist)
        return;

    var addedTablesNamesArray = new Array();

	//Add tables that do not exist in the recipient tables drop down to addedTablesNamesArray 
    var $ddlRecipientTables = $("#ddlRecipientTables");
    if ($ddlRecipientTables && $ddlRecipientTables.is(":visible"))
    {
        for( var i = 0; i < tablesNamesArray.length; i++ )
        {
            //push to array recipient tables that do not exist in the drop down
            if ($ddlRecipientTables.find("option[value='" + tablesNamesArray[i] + "']").length == 0)
                addedTablesNamesArray.push(tablesNamesArray[i]);
        }
	}

    //if there are no tables, no need to check if the added table exist in the drop down
    if ($.$("lblNoTablesMessage").is(":visible"))
    {
        addedTablesNamesArray = tablesNamesArray;
    }

    if (addedTablesNamesArray == null || addedTablesNamesArray.length <= 0)
    {
        if (tablesNamesExist) //if the added table exist in the drop down, select this table
        {
            $("#ddlRecipientTables option[value=" + tablesNamesArray[0] + "]").attr('selected', 'selected');
            $(".hfSelectedRecipientTable").val(tablesNamesArray[0]);
        }

        return;
    }
	
	var $hfCompatibleTables = $(".hfCompatibleTables");
    var compatibleTables = null;
    if ($hfCompatibleTables.val() != "" || $hfCompatibleTables.val().length > 0)
        compatibleTables = JSON.parse($hfCompatibleTables.val());

    RecipientTable_SaveCompatibleTablesInHiddenField(compatibleTables, addedTablesNamesArray);
    RecipientTable_SetRecipientTableDropDownValues(addedTablesNamesArray[0]);
    RecipientTable_SetControlsVisibility(false, false, false, true, false, false);
}                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         