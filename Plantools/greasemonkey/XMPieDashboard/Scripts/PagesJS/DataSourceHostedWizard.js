// DataSourceHostedWizard.js

function DataSourceHostedWizard_InitControls()
{
    $("#tabs").tabs();
    $("#tabs").data("disabled.tabs", [1, 2, 3]);
    
    $("#tabs").data("0_disabled", false);
    $("#tabs").data("1_disabled", true);
    $("#tabs").data("2_disabled", true);
    $("#tabs").data("3_disabled", true);
    $("#tabs").data("ActivateValidation", true);

    addOnFocusEventToControls();
    OnLoadPrintProduction();
    LoadHelpDialogs();
}

function DataSourceHostedWizard_InitEvents(inPlanID, inHostExisting)
{
	$(window).bind('beforeunload', 
        function (event) 
        { 
            var $hfRefreshParentWindow = $("#hfRefreshParentWindow");
            
            //Do not refresh parent page in beforeunload event occurs not as a result of closing the window
            if ($hfRefreshParentWindow.val() == "0")
            {
                $hfRefreshParentWindow.val("1");
                return;
            }
            
            ClearDataSourceObjectSession();
            WebWizard_RefreshParentAndCloseWindow(inHostExisting); 
        });
    
    $("#btnCancel").click(function()
        {
            window.close();   
        });
        
    $("#btnPrevious").click(function()
        {
            OnClickPreviousTab();   
        });
    
    $("#btnNext").click(function()
        {
            OnClickNextTab(false);    
        });
        
    $("#btnFinish").click(function()
        {
            var url = "/XMPieDashboard/DataSource/DataSourceHostedWizard.aspx?Method=StartProcess";
            OnClickFinish(url);   
        });
        
    $('#tabs').bind('tabsselect', function(event, ui) 
        {
            var currentTab = GetSelectedTab();
            var selectedTab = ui.index;
            var validationResult = true;
            
            if (currentTab == 0)
            {
                RecipientsSection_SaveSelectedCompatibleTablesInHiddenField();
            }
            
            if ($("#tabs").data("ActivateValidation") &&
                selectedTab > currentTab && 
                selectedTab != $("#tabs").tabs("length"))
            {
                validationResult = ValidateControlsByTabIndex(currentTab, inPlanID);
            }
            
            $("#tabs").data("ValidationResult", validationResult);
            
            if (!validationResult)
                return false;
                
            HideMessageBar();
            $("#tabs").data(selectedTab.toString() + "_disabled", false);
            SetButtonsByTabIndex(selectedTab);
            //document.location.hash = selectedTab;
            return true;
        });
}

function WebWizard_OnLoadStart()
{
    WebWizards_SetButtonsProperties(true, false, false, false, false, false, false, false, "Cancel");
}

function WebWizard_OnLoadSucceed(inTablesNum, isShowClose)
{
	WebWizard_SetControlsByTablesNum(inTablesNum, isShowClose);

	//On 1 Table Hide select:
	if (inTablesNum == 1) {
		$("#lblTablesNum").hide();
		$("#contSelectTitle").html("Recipients Data Sources and Recipient Table to adapt for the Web:");
		$("#aSelectAll").hide();
		$("#aUnSelectAll").hide();
		$(":checkbox").attr("disabled", "disabled");
	}
}

function WebWizard_OnLoadFailed()
{
    WebWizards_SetButtonsProperties(true, false, false, false, false, false, false, false, "Close");
}

function WebWizard_OnLoadSummarySucceed(inCampaignName)
{
	WebWizards_SetButtonsProperties(true, false, false, false, false, false, false, false, "Close");

	var msg = "<b>" + inCampaignName + "</b> was successfully adapted for the web";
	if (inCampaignName == null || inCampaignName == "")
		msg = "Adapt for web was completed successfully";

	ShowMessageBar(msg, 4);
}

function WebWizard_OnLoadSummaryFailed(inDataSourceName, inErrorsNum)
{
    if (inErrorsNum == 1)
        ShowMessageBar("An error was issued, see details below. Please correct it and try again.<br /><b>" + inDataSourceName + "</b> was not adapted for the Web.", 1);
    else
        ShowMessageBar(inErrorsNum + " errors were issued, see details below. Please correct them and try again.<br /><b>" + inDataSourceName + "</b> was not adapted for the Web.", 1);          
            
    WebWizards_SetButtonsProperties(true, false, false, false, false, false, false, false, "Close"); 
}

function WizardPreValidation(inPlanID, inDataSourceID, inCampaignName)
{
    var errorsNum = 0;
    var errorMessages = new Array();
    
    //check if Plan is locked
    if (IsResourceLockedByAnotherUser("Plan", inPlanID))
    {
        errorsNum++;
        errorMessages.push("The Plan of the Campaign <b>" + inCampaignName + 
            "</b> could not be checked out. Make sure that the Plan is not checked out and try again.");
    }
    
    if (inDataSourceID != "" && 
        parseInt(inDataSourceID) > 0 && 
        IsResourceLockedByAnotherUser("DataSource", inDataSourceID))
    {
        isResourceLocked = true;
        ShowMessageBar("This Data Source could not be checked out.", 1);
    }
    
    if (errorsNum > 0)
    {
        $("#RecipientsContentDiv").hide();
        var $errorDiv = $("#ErrorDiv");
        ShowMessageBar("This Campaign cannot be adapted for the Web. See details below.", 1);
        
        for (var i=0 ; i < errorsNum ; i++)
        {
            $errorDiv.append("<div class='ErrorMessage'>" + errorMessages[i] + "</div><br />");
        }
        
        $errorDiv.show();
        WizardPreValidation_Failed();
        return false;
    }
    
    return true;
}

function WebWizard_SetControlsByTablesNum(inTablesNum, isShowClose)
{
	if (parseInt(inTablesNum) > 0)
    {   
        $("#liRurlTab").css("display","list-item");
        $("#tabs").data("1_hidden", false);
        $("#tabs").tabs("disable", 1);
        WebWizards_SetButtonsProperties(true, false, true, false, false, false, true, false, "Cancel");
        return;
    }
    
	//No table selected:
    $("#liRurlTab").css("display","none");
    $("#tabs").data("1_hidden", true);
    WebWizards_SetButtonsProperties(true, false, !isShowClose, false, false, false, true, true, (isShowClose ? "Close" : "Cancel"));
}

//Data Source object is saved in Session in case of new Data Source
function ClearDataSourceObjectSession()
{
    var url = "/XMPieDashboard/DataSource/DataSourceHostedWizard.aspx?Method=ClearSession";
    var postData = {};
    GetSynchJSON(url, postData);
}

function ValidateControlsByTabIndex(inCurrentTabIndex, inPlanID)
{
    HideMessageBar();

    switch (inCurrentTabIndex)
    {
        case 0: 
            {
                return RecipientsSection_ConfirmNoRecipientTableSelected(); break;
            }
        case 1: 
            if ($("#tabs").data("1_hidden") != true)
            {
                return RURLSection_ValidateControls(inPlanID, false); break;
            }
        default: 
            {
                return true; break;  
            }
    }
}

function SetButtonsByTabIndex(inSelectedTab)
{
    var tabsNum;

    switch (inSelectedTab)
    {
        case 0:             
            WebWizards_SetButtonsProperties(true, false, true, false, false, false, true, false, "Cancel"); break;
        case 1: 
            WebWizards_SetButtonsProperties(true, true, false, true, false, false, false, false, "Cancel"); break;
        case 2: 
            WebWizards_SetButtonsProperties(false, false, false, false, false, false, false, false, "Cancel"); break;
        case 3: 
            WebWizards_SetButtonsProperties(true, false, false, false, false, false, false, false, "Close"); break;
        default:
            WebWizards_SetButtonsProperties(false, false, false, false, false, false, false, false, "Cancel"); break;
    }
}



