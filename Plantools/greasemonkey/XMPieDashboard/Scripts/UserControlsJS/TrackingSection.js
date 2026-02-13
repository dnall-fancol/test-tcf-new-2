//TrackingSection.js

function TrackingSection_InitControls(inCbActivateTrackingID)
{
    TrackingSection_SetControlsEnablement(inCbActivateTrackingID);
    TrackingSection_SetSelectedADORsLabel();
}

function TrackingSection_InitEvents(inCbActivateTrackingID)
{
    var $aSelectAll = $("#aSelectAll");
    $aSelectAll.click(function() 
        {
            if ($aSelectAll.attr("disabled"))
                return false;
                
            TrackingSection_SelectAllADORs();
            return false;
        });
        
     var $aUnSelectAll = $("#aUnSelectAll");
     $aUnSelectAll.click(function() 
        { 
            if ($aUnSelectAll.attr("disabled"))
                return false;
                
            TrackingSection_UnSelectAllADORs(false);
            return false;
        });
        
     $(".cbTrackedADOR").click(function() 
        { 
            TrackingSection_SetSelectedADORsLabel();
        });
        
        
     var $cbActivateTracking = $("#" + inCbActivateTrackingID) ;  
     $cbActivateTracking.click(function() 
        { 
            TrackingSection_SetControlsEnablement(inCbActivateTrackingID);
        });
}

function TrackingSection_SetControlsEnablement(inCbActivateTrackingID)
{
    if ($("#" + inCbActivateTrackingID).is(':checked'))
    {
        $(".cbTrackedADOR:checkbox").removeAttr('disabled'); 
        EnableLink($("#aSelectAll")); 
        EnableLink($("#aUnSelectAll"));
    }
    else
    {
        $(".cbTrackedADOR:checkbox").attr('disabled', 'disabled'); 
        DisableLink($("#aSelectAll")); 
        DisableLink($("#aUnSelectAll"));
    }
}

function TrackingSection_SelectAllADORs()
{
    $(".cbTrackedADOR:checkbox").attr('checked', 'checked');    
    TrackingSection_SetSelectedADORsLabel();
}

function TrackingSection_UnSelectAllADORs()
{
    $(".cbTrackedADOR:checkbox").each(function()
        {
            var $this = $(this);
            if (!($this.attr('disabled')))
                $this.removeAttr('checked');
        });
        
    TrackingSection_SetSelectedADORsLabel();     
}

function TrackingSection_SetSelectedADORsLabel()
{
    var trackedADORsNum = $(".cbTrackedADOR:checkbox:checked").size();
    var selectedADORsText = "";
    
    if (trackedADORsNum <= 0)
        selectedADORsText = "No ADOR selected";
    else if (trackedADORsNum == 1)
        selectedADORsText = "1 ADOR selected";
    else
        selectedADORsText = trackedADORsNum + " ADORs selected";
        
    $("#lblSelectedADORs").text(selectedADORsText); 
}    

function TrackingSection_ValidateControls(inCbActivateTrackingID)
{
    if (!TrackingSection_ConfirmAllADORsSelected(inCbActivateTrackingID))
        return false;
        
    var isValid = TrackingSection_ValidateAllADORsUnSelected(inCbActivateTrackingID);
    
    var errorNum = 0;
    
    if (!isValid)
        errorNum++;
    
    return WebWizard_ValidateTab(errorNum);
}

function TrackingSection_ConfirmAllADORsSelected(inCbActivateTrackingID)
{
    var activateTracking = $("#" + inCbActivateTrackingID).is(':checked');
    var ADORsNum = $(".cbTrackedADOR:checkbox").size();
    var trackedADORs = $(".cbTrackedADOR:checkbox:checked").size();
    
    if (activateTracking && ADORsNum == trackedADORs)
    {
        return confirm("All ADORs are selected. To optimize Tracking performance, it is recommended to select only the ADORs that will be required in reports.\n\nContinue with the current selection?");
    }
    
    return true;
}

function TrackingSection_ValidateAllADORsUnSelected(inCbActivateTrackingID)
{
    var errorDiv = "pnlTrackingValidation";
    
    $("#" + errorDiv).hide();
    
    var activateTracking = $("#" + inCbActivateTrackingID).is(':checked');
    var ADORsNum = $(".cbTrackedADOR:checkbox").size();
    var trackedADORs = $(".cbTrackedADOR:checkbox:checked").size();
    
    if (activateTracking && ADORsNum > 0 && trackedADORs == 0)
    {
        ShowError(errorDiv, "Select one or more ADORs to save a value for.");
        return false;
    }
    
    return true;
}

