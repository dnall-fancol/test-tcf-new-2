//DataSection.js

function DataSection_InitControls(inPlanID, inCampaignName)
{
    if (typeof(WebWizard_OnLoadStart) != "undefined")
        WebWizard_OnLoadStart();
   
    $("#DetectingTablesDiv").show();
    $("#DataDiv").hide();
    
    if (!WizardPreValidation(inPlanID, inCampaignName))
    {
          
        $("#DetectingTablesDiv").hide();
        $("#DataDiv").show();
        
        if (typeof(WebWizard_OnLoadFailed) != "undefined")
            WebWizard_OnLoadFailed();

        return;
    }
    
    //check if Data Sources are locked
    var recipientDataSourceLocked = DataSection_IsRecipientDataSourceLocked();
    DataSection_IsAdditionalDataSourcesLocked();

    if (!recipientDataSourceLocked)
    {
        if (typeof(RecipientTable_GetCompatibleTables) != "undefined")
            RecipientTable_GetCompatibleTables(inPlanID, $(".ddlRecipientDataSource").val());
    }

	if (RecipientTable_ShowRecipientsCount() == false)
		$(".RecipientsCount").css("display", "none");
}

function DataSection_InitEvents(inPlanID)
{  
    $("#btnBuyAdditional").click(function()
    {
        OpenCreditStoreWindow('2', '1');
    });
     
    $("#btnPayPeriodic").click(function()
    {
        OpenCreditStoreWindow('2', '2');
    });
    
    $(".ddlRecipientDataSource").change(function()
        {
            $(".hfSelectedRecipientTables").val("");
            $("#CreditMessagesDiv").hide();
            
            if (!DataSection_IsRecipientDataSourceLocked())
            {
                if (typeof(RecipientTable_GetCompatibleTables) != "undefined")
                    RecipientTable_GetCompatibleTables(inPlanID, $(".ddlRecipientDataSource").val());
            }
            
            return false;
        });
    
    $(".ddlAdditionalDataSources").each(function()
        {
            var $this = $(this);
            
            $this.change(function()
                {
                    DataSection_IsAdditionalDataSourcesLocked();
                });
        });
    
    $aDataAdvancedSettings = $("#aDataAdvancedSettings");
    $aDataAdvancedSettings.click(function()
        {
            if ($aDataAdvancedSettings.attr('disabled'))
                return false;

			DataSection_LoadAdvancedSettingsDialog();      
            return false; 
        });
}

function RecipientTable_Changed(inSelectedRecipientTable)
{
    //check and disable selected recipient table in Data Advanced Settings dialog
    var $iframe = $("#iframeDataAdvancedSettings");
    
    //check all selected recipient tables 
    //fix for firefox bug: every time the dialog is opened, $(document).ready event is called
    var selectedRecipientTables = $(".hfSelectedRecipientTables").val();
    var selectedRecipientTablesArray = ConvertStringToArray(selectedRecipientTables, ",");
    
    var $checkbox = $iframe.contents().find(".cbRecipientTable:input:checkbox");
    
    for (var i=0; i < selectedRecipientTablesArray.length ; i++)
    {
        var $selectedRecipientTableCheckbox = $checkbox.filter(function(index)
            {
                return $(this).val() == selectedRecipientTablesArray[i];
            });
           
        if ($selectedRecipientTableCheckbox)
        {
            $selectedRecipientTableCheckbox.attr('checked', 'checked');
        }    
    }
    
    $checkbox.each(function()
        {
            var $this = $(this);
            if ($.trim($this.attr('value')) == $.trim(inSelectedRecipientTable))
            {
                $this.attr('checked', 'checked');
                $this.attr('disabled', 'disabled');
            }
            else
            {
                $this.removeAttr('disabled');
            }
        });
}

function DataSection_IsRecipientDataSourceExist()
{
    if ($(".ddlRecipientDataSource option").length <= 0)
        return false;
    
    return true;
}

function DataSection_LoadAdvancedSettingsDialog()
{ 
    var $iframe = $('#iframeDataAdvancedSettings');
    $iframe.attr('style', 'display:block;');
	var dialogTitle = "Advanced Data Source Settings: " + $(".ddlRecipientDataSource option:selected").text();

    $("#pnlDataAdvancedSettings").dialog(
        {
            autoOpen: true,
            modal: true,
			title: dialogTitle,
            height: 300,
            width: 520,
            position: 'center',
			draggable: true,
            close : function()
                { 
                    $iframe.attr('style', 'display:none;');
                }
        });
}
    
function GetCompatibleTables_Started()
{
    if (typeof(WebWizard_OnLoadStart) != "undefined")
        WebWizard_OnLoadStart();
        
    DataSection_SetControlsEnablement(true, false, false);
}

function GetCompatibleTables_Canceled(inErrorMessage) 
{
    $("#DetectingTablesDiv").hide();
    $("#DataDiv").show();

    if (typeof (WebWizard_OnLoadSucceed) != "undefined")
        WebWizard_OnLoadSucceed();
}

function GetCompatibleTables_Succeeded(inCompatibleTablesNum, inErrorMessage)
{
    if (inCompatibleTablesNum <= 0)
    {
        DataSection_SetControlsEnablement(false, true, false);
    }
    else
    {
        DataSection_SetControlsEnablement(false, false, true);
    }

    try 
    {
        if ($("option", ".ddlRecipientDataSource").length == 1 && inCompatibleTablesNum == 1) 
        {
            var jsonCompatibleTables = JSON.parse($(".hfCompatibleTables").val()).compatibleTables;
            var recipientsCount = GetRecipientsCount($("#hfPlanID").val(), $(".ddlRecipientDataSource").val(), jsonCompatibleTables[0].name);
            ExecuteErikLaKombin(recipientsCount);
        }
    }
    catch (er) { }  

    $("#DetectingTablesDiv").hide();
    $("#DataDiv").show();
    
    var $iframe = $('#iframeDataAdvancedSettings');
    var url = "/XMPieDashboard/Dialogs/DataAdvancedSettings.aspx?Random=" + (Math.random() * 312321);
    $iframe.attr('src', url);
    
    if (typeof(WebWizard_OnLoadSucceed) != "undefined")
        WebWizard_OnLoadSucceed();
}

//Execute the kombin when there is only one recipients data source and one recipients table
function ExecuteErikLaKombin(inRecipientsCount)
{
    var $title = $("[rel='WCW001']").prev(".form-prompt");
    $title.text($title.text().replace("Select which ", ""));
    $("#simpleDataSourceName").text($("option", ".ddlRecipientDataSource").text());
    $("#simpleDataRecipientCount").text(inRecipientsCount);
    $("#pnlSimplified").show();
    $("#pnlRecipientList").hide();
}

function GetCompatibleTables_Failed(inXMLHttpRequest, inTextStatus, inErrorThrown)
{
    DataSection_SetControlsEnablement(false, true, false);
    $("#DetectingTablesDiv").hide();
    $("#DataDiv").show();
    
    if (typeof(WebWizard_OnLoadFailed) != "undefined")
        WebWizard_OnLoadFailed();
}

function GetCompatibleTables_Aborted()
{    
    $("#lblRecipientTableTitle").html("Recipient Table (Edit Manually):");
    DisableLink($("#aDataAdvancedSettings"));
    
    if (typeof(WebWizard_OnLoadSucceed) != "undefined")
        WebWizard_OnLoadSucceed();
}

function GetCompatibleTables_Continued()
{  
    $("#lblRecipientTableTitle").html("Recipient Table (No. of recipients):");
    
    if (typeof(WebWizard_OnLoadStart) != "undefined")
        WebWizard_OnLoadStart();
}

function DataSection_SetControlsEnablement(inShowLoadingDiv, inShowNoTables, inShowOneTable)
{ 
    if (inShowLoadingDiv)
    {
        DisableLink($("#aDataAdvancedSettings"));
    }
    else if (inShowNoTables)
    {
        DisableLink($("#aDataAdvancedSettings"));
    }
    else if (inShowOneTable)
    {
        EnableLink($("#aDataAdvancedSettings"));
    }
    else //inShowAllTables
    {
        EnableLink($("#aDataAdvancedSettings"));
    }
}

function DataSection_ValidateControls()
{
    var compatibleTableExist = RecipientTable_ValidateCompatibleTableExist();
    
    //if there are compatible tables, validate that credit can be added
    if (compatibleTableExist)
    {
        if (GetSelectedTab() == 0 && !DataSection_ValidateRURLUsage())
            return WebWizard_ValidateTab(1);
    }
    
    $("#hfValidateCredit").val("1");
        
    var recipientDataSourceLocked = false;
    if (DataSection_IsRecipientDataSourceLocked())
        recipientDataSourceLocked = true;
        
    var additionalDataSourceLocked = false;
    if (DataSection_IsAdditionalDataSourcesLocked())
        additionalDataSourceLocked = true;
    
    var errorNum = 0;
    
    if (!compatibleTableExist)
        errorNum++;
    
    if (recipientDataSourceLocked)
        errorNum++;
        
    if (additionalDataSourceLocked)
        errorNum++;
      
    return WebWizard_ValidateTab(errorNum);
}

function DataSection_ValidateRURLUsage()
{
    if ($("#hfValidateCredit").val() == "0" || $(".hfIsXMS").val() == "0")
        return true;
        
    var $NotInitDiv = $("#NotInitDiv");
    var $PeriodicErrorDiv = $("#PeriodicErrorDiv");
    var $OverageErrorDiv = $("#OverageErrorDiv");

    var recipientsCount = RecipientTable_GetRecipientsCount();
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'ValidateAddRURLUsage', 
                    'RecipientsCount': recipientsCount};
    var jsonResult = GetSynchJSON(url, postData);
    
    if (typeof(jsonResult.status) == "undefined")
        return false;
    
    var validationResult = true;
    var status = jsonResult.status.toLowerCase();

    if (status == 'notinit')
    {
        $NotInitDiv.show();
        validationResult = false;;
    }
    else if (status == "paymenterror")
    {
        $PeriodicErrorDiv.show();
        validationResult = false;
    }
    else if (status == "overageerror")
    {
        $OverageErrorDiv.show();
        
        $("#aSeeCreditsDetails").click(function()
        {
            HandleOpenCreditMessage(jsonResult.creditmessageurl, $(".hfCreditDialogWidth").val(), $(".hfCreditDialogOverageErrorHeight").val());
            return false;       
        });
        
        validationResult = false;
    }
    else if (status == "warning")
    {
        //new for version 5.3 (do not show overage warning message)
        //HandleOpenCreditMessage(jsonResult.creditmessageurl, $(".hfCreditDialogWidth").val(), $(".hfCreditDialogOverageWarningHeight").val());
        //validationResult = false;
    }
    
    if (!validationResult)
    {
        $("#CreditMessagesDiv").show();
        return false;
    }
    
    return true;
}

function HandleOpenCreditMessage(inUrl, inWidth, inHeight)
{
    if (typeof(inUrl) == "undefined")
        return false;
            
    if (inUrl != "")
    {
        OpenCreditMessage(inUrl + "&XMSWizard=1", "", inWidth, inHeight);
    }
}

function DataSection_IsRecipientDataSourceLocked()
{
    var errorDiv = "pnlRecipientDataSourceError";
    $("#" + errorDiv).hide();
    
    var recipientDataSourceID = $(".ddlRecipientDataSource option:selected").val();
    
    if (GetDataSourceType(recipientDataSourceID) == "HDS")
        return false;
        
    if (IsResourceLockedByAnotherUser("DataSource", recipientDataSourceID))
    {
        ShowError(errorDiv, "This Data Source could not be checked out.");
        return true;
    }
    
    return false;
}

function DataSection_IsAdditionalDataSourcesLocked()
{
    var errorDiv = "pnlAdditionalDataSourcesError";
    $("#" + errorDiv).hide();
    
    $(".ddlAdditionalDataSources option:selected").each(function()
    {
        var $this = $(this);
        
        if (GetDataSourceType($this.val()) != "HDS" &&
            IsResourceLockedByAnotherUser("DataSource", $this.val()))
        {
            ShowError(errorDiv, "Data Source '" + $this.text() + "' could not be checked out");
            return true;
        }
    });
    
    return false;
}