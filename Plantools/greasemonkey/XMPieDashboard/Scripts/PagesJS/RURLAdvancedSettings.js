//RURLAdvancedSettings.js

function RURLAdvancedSettings_InitControls()
{
    var numericSuffix = window.parent.jQuery(".hfNumericSuffixDigits").val(); 
    var suffixSeparator = window.parent.jQuery(".hfSuffixSeparator").val();
    
    $("#ddlNumericSuffix").val(numericSuffix);
    $("#ddlSuffixSeparator").val(suffixSeparator);

    var isSaved = window.parent.jQuery(".hfRURLAdvancedSettingsSaved").val() == "1";
	var radioSavedVal = window.parent.jQuery(".hfModifyInsertExpression").val();

    if (isSaved) {
		if (radioSavedVal == "1") {
    		$("#rbModifiyInsertExpression").attr('checked', 'checked');
    		$("#rbKeepInsertExpression").removeAttr('checked');
    	}
    	else {
    		$("#rbModifiyInsertExpression").removeAttr('checked');
    		$("#rbKeepInsertExpression").attr('checked', 'checked');
    	}
    }
    else {
    	if ($("#hfEmptyInsertExpression").val().toLowerCase() == 'true') {
    		$("#rbModifiyInsertExpression").attr('checked', 'checked');
    		$("#rbKeepInsertExpression").removeAttr('checked');
    	}
    	else {
    		$("#rbModifiyInsertExpression").removeAttr('checked');
    		$("#rbKeepInsertExpression").attr('checked', 'checked');
    	}
    }
    
    RURLAdvancedSettings_SaveAdvancedSettings();
    LoadHelpDialogs();
}

function RURLAdvancedSettings_InitEvents(inPlanID)
{
    $("#aViewInsertExpression").click(function()
        {
            var url = "/XMPieDashboard/Utils/DownloadFile.aspx?DownloadInsertExpression=1&PlanID=" + inPlanID + "&Random=" + (Math.random() * 312321);
            $('#iframeDownloadInsertExpression').attr('src', url);
        });
        
    $("#btnSave").click(function() 
        { 
			window.parent.jQuery(".hfRURLAdvancedSettingsSaved").val("1");
            RURLAdvancedSettings_SaveAdvancedSettings();
            DestroyJQueryDialog();
            return false;
        });
        
    $(".CloseRURLAdvancedSettings").click(function() 
        { 
            DestroyJQueryDialog();
            return false;
        });
}

function RURLAdvancedSettings_SaveAdvancedSettings()
{
    window.parent.jQuery(".hfNumericSuffixDigits").val($("#ddlNumericSuffix").val()); 
    window.parent.jQuery(".hfSuffixSeparator").val($("#ddlSuffixSeparator").val());
    window.parent.jQuery(".hfModifyInsertExpression").val($("input:radio[@name=insertExpression]").filter(':checked').val());

	if (typeof(window.parent.RURLSection_UpdateRURLSample) != "undefined")
		window.parent.RURLSection_UpdateRURLSample(null, null);
}

