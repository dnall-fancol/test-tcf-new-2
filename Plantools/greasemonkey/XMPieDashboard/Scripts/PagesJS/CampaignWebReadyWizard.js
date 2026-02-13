//CampaignWebReadyWizard.js

function CampaignWebReadyWizard_InitControls()
{
    $("#tabs").tabs();
    $("#tabs").data("disabled.tabs", [1, 2, 3, 4]);
    
    $("#tabs").data("0_disabled", false);
    $("#tabs").data("1_disabled", true);
    $("#tabs").data("2_disabled", true);
    $("#tabs").data("3_disabled", true);
    $("#tabs").data("4_disabled", true);
    $("#tabs").data("ActivateValidation", true);

    addOnFocusEventToControls();
    OnLoadPrintProduction();
    LoadHelpDialogs();
}

function CampaignWebReadyWizard_InitEvents(inPlanID, 
    inCampaignID, 
    inActivateTracking, 
    inAdaptExisting)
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
            
            WebWizard_RefreshParentAndCloseWindow(inAdaptExisting); 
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
            var url = "/XMPieDashboard/Campaign/CampaignWebReadyWizard.aspx?CampaignID=" + inCampaignID + "&Method=StartProcess";
            OnClickFinish(url);   
        });
        
    $("#btnRestartAdapting").click(function()
        {
            $("#hfRefreshParentWindow").val("0");
            //document.location.hash = 0;
            location.reload(true);
        });
        
    $('#tabs').bind('tabsselect', function(event, ui) 
        {
            var currentTab = GetSelectedTab();
            var selectedTab = ui.index;
            var validationResult = true;
            
            if ($("#tabs").data("ActivateValidation") &&
                selectedTab > currentTab && 
                selectedTab != $("#tabs").tabs("length"))
            {
                if ($("#tabs").data("FinishedButtonClicked") == true)
                {
                    validationResult = ValidateControls(inActivateTracking, inPlanID);
                }
                else
                {
                    validationResult = ValidateControlsByTabIndex(currentTab, inActivateTracking, inPlanID);
                }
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
    WebWizards_SetButtonsProperties(true, true, true, false, false, false, true, true, "Cancel");
    
    var tabsNum = $("#tabs").tabs("length");
    for (var i=1 ; i < tabsNum - 2 ; i++)
    {
        $("#tabs").tabs("disable", i);
    }
}

function WebWizard_OnLoadSucceed()
{
    WebWizards_SetButtonsProperties(true, true, true, false, false, false, true, false, "Cancel");
    WebWizard_OnLoadFinish();
}

function WebWizard_OnLoadFailed()
{
    WebWizards_SetButtonsProperties(true, false, false, false, false, false, false, false, "Close");
    WebWizard_OnLoadFinish();
}

function WebWizard_OnLoadFinish()
{
    var tabsNum = $("#tabs").tabs("length");
    for (var i=1 ; i < tabsNum - 2 ; i++)
    {
        if ($("#tabs").data(i.toString() + "_disabled") == false)
            $("#tabs").tabs("enable", i);
    }
}

function WebWizard_OnLoadSummarySucceed(inCampaignName)
{
    WebWizards_SetButtonsProperties(true, false, false, false, true, false, false, false, "Close");
    ShowMessageBar("<b>" + inCampaignName + "</b> was successfully adapted for the web", 4);
}

function WebWizard_OnLoadSummaryFailed(inCampaignName, inErrorsNum)
{
    if (inErrorsNum == 1)
        ShowMessageBar("An error was issued, see details below. Please correct it and try again.<br /><b>" + inCampaignName + "</b> was not adapted for the Web.", 1);
    else
        ShowMessageBar(inErrorsNum + " errors were issued, see details below. Please correct them and try again.<br /><b>" + inCampaignName + "</b> was not adapted for the Web.", 1);          
            
    WebWizards_SetButtonsProperties(true, false, false, false, false, true, false, false, "Close"); 
}

function WizardPreValidation(inPlanID, inCampaignName)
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
    
    //Recipients Data Source is not found
    if (!DataSection_IsRecipientDataSourceExist())
    {
        errorsNum++;
        errorMessages.push("The Campaign <b>" + inCampaignName + "</b> doesn't have any Data Source that contains a Recipient Table.<br/><br/>To fix this:<br/>1.  Add a Data Source that contains a Recipient Table to this Campaign.<br/>2.  Adapt the Campaign for the Web.", 1);
    }

    if (errorsNum > 0)
    {
        $("#DataContentDiv").hide();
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

function ValidateControls(inActivateTracking, inPlanID)
{
    HideMessageBar();

    if (!DataSection_ValidateControls())
    {
        $("#tabs").tabs("select", 0);
        return false;
    }
    else if (!RURLSection_ValidateControls(inPlanID, true))
    {
        $("#tabs").tabs("select", 1);
        return false;
    }
    else if (!TrackingSection_ValidateControls(inActivateTracking))
    {
        $("#tabs").tabs("select", 2);
        return false;
    }
    
    return true;
}

function ValidateControlsByTabIndex(inCurrentTab, inActivateTracking, inPlanID)
{
    HideMessageBar();

    switch (inCurrentTab)
    {
        case 0: return DataSection_ValidateControls(); break;
        case 1: return RURLSection_ValidateControls(inPlanID, true); break;
        case 2: return TrackingSection_ValidateControls(inActivateTracking); break;
        default: return true; break;  
    }
}

function SetButtonsByTabIndex(inSelectedTab)
{
    switch (inSelectedTab)
    {
        case 0:            
            WebWizards_SetButtonsProperties(true, true, true, false, false, false, true, false, "Cancel"); break;
        case 1:
            WebWizards_SetButtonsProperties(true, true, true, false, false, false, false, false, "Cancel"); break;
        case 2:
            WebWizards_SetButtonsProperties(true, true, false, true, false, false, false, false, "Cancel"); break;
        case 3:
            WebWizards_SetButtonsProperties(false, false, false, false, false, false, false, false, "Cancel"); break;
        case 4:
            break;
        default:
            WebWizards_SetButtonsProperties(false, false, false, false, false, false, false, false, "Cancel"); break;
    }
}