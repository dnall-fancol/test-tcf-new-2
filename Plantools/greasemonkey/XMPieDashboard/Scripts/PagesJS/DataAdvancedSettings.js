//DataAdvancedSettings.js

$(document).ready(function()
{   
    DataAdvancedSettings_InitControls();
    DataAdvancedSettings_InitEvents();
});

function DataAdvancedSettings_InitControls()
{
    var selectedRecipientTable = window.parent.jQuery(".hfSelectedRecipientTable").val();
    
    var $hfCompatibleTables = window.parent.jQuery(".hfCompatibleTables");
    if ($hfCompatibleTables.val() == "")
        return;

	var showRecipientsCount = true;
	if (window.parent.jQuery("#hfShowRecipientsCount").val().toLowerCase() == "false")
		showRecipientsCount = false;

	var jsonResult = JSON.parse($hfCompatibleTables.val());
	if (showRecipientsCount)
	    jsonResult = GetRecipientsCountForCompatibleTables(jsonResult, window.parent.$("#hfPlanID").val(), window.parent.$(".ddlRecipientDataSource").val());
	var compatibleTables = jsonResult.compatibleTables;
	BuildRecipientTablesTable("tblRecipientTables", compatibleTables, showRecipientsCount);
    
    if ($("input:checkbox").size() == 1)
    {
        $("#pnlOneTable").show();
		$(".SelectionLink").attr("disabled", "disabled");
    }
    else
    {
        $("#pnlOneTable").hide();
		$(".SelectionLink").removeAttr("disabled");
    }

    //check all selected recipient tables 
    //fix for firefox bug: every time the dialog is opened, $(document).ready event is called
    var selectedRecipientTables = window.parent.jQuery(".hfSelectedRecipientTables").val();
    var selectedRecipientTablesArray = ConvertStringToArray(selectedRecipientTables, ",");
    
    var $checkbox = $("input:checkbox");
    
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
    
    //check and disable the selected recipient table
    $checkbox.each(function()
        {
            var $this = $(this);
            if ($this.attr('value') == selectedRecipientTable)
            {
                $this.attr('checked', 'checked');
                $this.attr('disabled', 'disabled');
             }
        });
        
    LoadHelpDialogs();
}

function DataAdvancedSettings_InitEvents()
{
    $("#aSelectAll").click(function() 
        {
            DataAdvancedSettings_SelectAllTables();
        });
        
     $("#aUnSelectAll").click(function() 
        { 
            DataAdvancedSettings_UnSelectAllTables();
        });
    
    $("#btnSave").click(function() 
        { 
            DataAdvancedSettings_SaveAdvancedSettings();
            DestroyJQueryDialog();
            return false;
        });
        
    $(".CloseDataAdvancedSettings").click(function() 
        { 
            DestroyJQueryDialog();
            return false;
        });
}

function DataAdvancedSettings_SelectAllTables()
{
    SelectAllCheckBoxes();
    return false;
}

function DataAdvancedSettings_UnSelectAllTables()
{
    UnSelectAllCheckBoxes();            
    return false;
}

function DataAdvancedSettings_SaveAdvancedSettings()
{
    var array = new Array();
    
    $("input:checkbox:checked").each(function()
        {
            array.push('"' + $(this).attr('value') + '"');
        });
    
    window.parent.jQuery(".hfSelectedRecipientTables").val(array.toString()); 
}

