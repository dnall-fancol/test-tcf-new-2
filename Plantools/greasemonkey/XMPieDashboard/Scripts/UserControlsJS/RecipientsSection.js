//RecipientsSection.js

function RecipientsSection_InitControls(inPlanID, inDataSourceID, inCampaignName)
{ 
    WebWizard_OnLoadStart();
    $("#DetectingTablesDiv").show();
    $(".RecipientsContent").hide();
    
    if (!WizardPreValidation(inPlanID, inDataSourceID, inCampaignName))
    {
        $(".RecipientsContent").hide();
        $("#RecipientsDiv").show();
        WebWizard_OnLoadFailed();
        return;
    }

    RecipientsSection_GetRecipientTables(inPlanID, inDataSourceID);
}

function RecipientsSection_InitEvents()
{
    $("#aSelectAll").click(function() 
        {
            RecipientsSection_SelectAllTables();
        });
        
     $("#aUnSelectAll").click(function() 
        { 
            RecipientsSection_UnSelectAllTables();
        });
}

function RecipientsSection_GetRecipientTables(inPlanID, inDataSourceID)
{
    RecipientsSection_SetLoadingDivVisibility(true, false);
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = { 'Method': 'GetRecipientTables', 'PlanID': inPlanID, 'DataSourceID': inDataSourceID };
    GetAsynchJSON(url, postData, RecipientsSection_GetRecipientTables_Succeeded, RecipientsSection_GetRecipientTables_Failed);
}

function RecipientsSection_GetRecipientTables_Succeeded(inData, inTextStatus)
{
	var jsonResult = inData;
	var showRecipientsCount = true;
	
	if ($("#hfShowRecipientsCount").val().toLowerCase() == "false")
		showRecipientsCount = false;

	if (showRecipientsCount)
		jsonResult = GetRecipientsCountForCompatibleTables(inData, $("#hfPlanID").val(), $("#hfDataSourceID").val());
    var compatibleTables = jsonResult.compatibleTables;
    BuildRecipientTablesTable("tblRecipientTables", compatibleTables, showRecipientsCount);
    
    $(".cbRecipientTable").click(function() 
        { 
            WebWizard_SetControlsByTablesNum($(".cbRecipientTable:checkbox:checked").size());
        });

    var $lblTablesNum = $("#lblTablesNum");
    if (inData.compatibleTables.length > 0)
    {
        $(".cbRecipientTable:checkbox:first").attr('checked', 'checked');
        $lblTablesNum.html("This Recipients Data Source contains one or more Recipient Tables.");
        $lblTablesNum.removeClass("formtext");
        $lblTablesNum.addClass("form-prompt");
        
        RecipientsSection_SetLoadingDivVisibility(false, false);
    }
    else
    {
        $lblTablesNum.html("No Recipient table was defined for this Data Source.<br />To define a Recipients table, click <b>Add tables...</b> In the main Data Source page.");
        $lblTablesNum.removeClass("form-prompt");
        $lblTablesNum.addClass("formtext");
        RecipientsSection_SetLoadingDivVisibility(false, true);       
    }
    
    WebWizard_OnLoadSucceed(inData.compatibleTables.length,true);
}

function RecipientsSection_GetRecipientTables_Failed(inXMLHttpRequest, inTextStatus, inErrorThrown)
{
    RecipientsSection_SetLoadingDivVisibility(false, false);
    WebWizard_OnLoadFailed();
}

function RecipientsSection_SaveSelectedCompatibleTablesInHiddenField()
{
    var array = new Array();
    
    $(".cbRecipientTable:checkbox:checked").each(function()
        {
            var compatibleTable = $(this).attr('value');
            array.push('"' + compatibleTable + '"');
        });
    
    $(".hfSelectedRecipientTables").val(array.toString()); 
}

function RecipientsSection_SetLoadingDivVisibility(inShowLoadingDiv, inShowNoTables)
{
    if (inShowLoadingDiv)
    {
        $(".RecipientsContent").hide();
        $("#DetectingTablesDiv").show();
    }
    else if (inShowNoTables)
    {
        $(".RecipientsContent").hide();
        $("#pnlTablesNum").show();
        $("#DetectingTablesDiv").hide();  
    }
    else
    {
        $(".RecipientsContent").show();
        $("#pnlTablesNum").show();
        $("#DetectingTablesDiv").hide();
    }
}

function RecipientsSection_SelectAllTables()
{
	SelectAllCheckBoxes();
	WebWizard_SetControlsByTablesNum($(".cbRecipientTable:checkbox:checked").size());
    return false;
}

function RecipientsSection_UnSelectAllTables()
{
	UnSelectAllCheckBoxes();
	WebWizard_SetControlsByTablesNum($(".cbRecipientTable:checkbox:checked").size());
    return false;
}

function RecipientsSection_ConfirmNoRecipientTableSelected()
{
    var recipientTablesNum = $(".cbRecipientTable:checkbox").size();
    var selectedRecipientTablesNum = $(".cbRecipientTable:checkbox:checked").size();
    
    if (recipientTablesNum > 0 && selectedRecipientTablesNum == 0)
    {
        return confirm("No Recipient Table is selected. Only selected tables can later be used as Recipient Tables.\n\nContinue with the current selection?");
    }
    
    return true;
}

