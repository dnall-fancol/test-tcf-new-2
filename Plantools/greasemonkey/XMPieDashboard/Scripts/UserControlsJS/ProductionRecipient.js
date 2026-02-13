//ProductionRecipient.js

function ProductionRecipient_InitControls($rbPort, 
    $ddlPort, 
    $rbRecipients, 
    $rbTable, 
    $rbFilter, 
    $rbQuery, 
    $ddlRecipientDataSource, 
    $lbDefinePort,
    inPlanID, 
    $lblFilterTypeTable, 
    inSelectedRecipientTable, 
    inIsPostBack, 
    $ddlFilter)
{
    var $lblAdditionalDataSources = $("#lblAdditionalDataSources");
    
    //uProduce LE and Print Only
    if ($rbPort && $rbPort.is(':visible') && $lblAdditionalDataSources.is(':visible'))
    {
        $lblAdditionalDataSources.attr('style', 'padding:0px;');
    }
    
    //Port page (when filter and query options are not available)
    if ($lblFilterTypeTable && $lblFilterTypeTable.is(':visible'))
    {
        $lblFilterTypeTable.attr('style', 'padding:0px 0px 0px 20px;');
    }
       
    ProductionRecipient_SetControlsEnablement($rbRecipients, $ddlRecipientDataSource, $rbPort, $rbTable, $rbFilter, $rbQuery, $ddlFilter, $lbDefinePort);
    
    if (inIsPostBack.toLowerCase() == 'true')
        return;
}

function ProductionRecipient_InitEvents($rbPort, 
    $ddlPort, 
    $rbRecipients, 
    $rbTable, 
    $rbFilter, 
    $rbQuery, 
    $ddlRecipientDataSource, 
    $lbDefinePort,
    inPlanID, 
    $ddlFilter)
{  
    $rbPort.click(function()
        {
            EnableButton("SubmitButton");
            ProductionRecipient_SetControlsEnablement($rbRecipients, $ddlRecipientDataSource, $rbPort, $rbTable, $rbFilter, $rbQuery, $ddlFilter, $lbDefinePort);
        });
        
    $rbRecipients.click(function()
        {
            ProductionRecipient_DisableSumbitButton();
            ProductionRecipient_SetControlsEnablement($rbRecipients, $ddlRecipientDataSource, $rbPort, $rbTable, $rbFilter, $rbQuery, $ddlFilter, $lbDefinePort);
        });
        
    $rbTable.click(function()
        {
            ProductionRecipient_DisableSumbitButton();
            ProductionRecipient_SetControlsEnablementByFilterType($rbTable, $rbFilter, $rbQuery, $ddlFilter);
        });
        
    $rbFilter.click(function()
        {
            EnableButton("SubmitButton");
            ProductionRecipient_SetControlsEnablementByFilterType($rbTable, $rbFilter, $rbQuery, $ddlFilter);
        });
        
    $rbQuery.click(function()
        {
            EnableButton("SubmitButton");
            ProductionRecipient_SetControlsEnablementByFilterType($rbTable, $rbFilter, $rbQuery, $ddlFilter);
        });

	$lbDefinePort.click(function()
		{
			if ($lbDefinePort.attr("disabled"))
				return false;
		});
        
    $ddlRecipientDataSource.change(function()
        {
            ProductionRecipient_SetControlsEnablementByDataSourceType($rbRecipients, $ddlRecipientDataSource, $rbTable, $rbFilter, $rbQuery, $ddlFilter);
            
            if (typeof(RecipientTable_GetCompatibleTables) != "undefined")
            {
                RecipientTable_GetCompatibleTables(inPlanID, $(this).find('option').filter(':selected').val());
            }
            
            return false;
        });
}

function ProductionRecipient_DisableSumbitButton()
{
    var $rbTable = $("#" + $("#hfTableRadioButtonClientID").val());
    if ($rbTable.is(':checked') && RecipientTable_IsGetCompatibleTablesInProcess())
    {
        DisableButton("SubmitButton");
    }
}

function ProductionRecipient_SetControlsEnablement($rbRecipients, $ddlRecipientDataSource, $rbPort, $rbTable, $rbFilter, $rbQuery, $ddlFilter, $lbDefinePort)
{
    if ($rbPort.is(':checked'))
    {
        $(".Port").removeAttr('disabled');
        $(".Recipients").attr('disabled', 'disabled');
        //Fix Firefox bug (radio buttons are not disabled after disabling .Recipients group)
        $rbTable.attr('disabled', 'disabled');
        $rbFilter.attr('disabled', 'disabled');
        $rbQuery.attr('disabled', 'disabled');
		$.$("ddlRecipientTables").attr('disabled', 'disabled');

		if ($lbDefinePort != null && $lbDefinePort.is(":visible"))
		{
			$lbDefinePort.removeAttr("disabled");
			$lbDefinePort.css("cursor", "pointer");
		}

        if (typeof(RecipientTable_SetControlsEnablement) != "undefined")
            RecipientTable_SetControlsEnablement(false);
    }
    else
    {
        $(".Port").attr('disabled', 'disabled');
        $(".Recipients").removeAttr('disabled');
        //Fix Firefox bug (radio buttons are not enabled after enabling .Recipients group)
        $rbTable.removeAttr('disabled');
		$.$("ddlRecipientTables").removeAttr('disabled');

        
        //Disabled filter radio button in case there are no filters
        if ($ddlFilter.is(":visible"))
        {
            $rbFilter.removeAttr('disabled');
        }
        else
        {
            $rbFilter.attr('disabled', 'disabled');
            
            if ($rbFilter.is(':checked'))
            {
                $rbTable.attr('checked', 'checked');  
            }
        }

		if ($lbDefinePort != null && $lbDefinePort.is(":visible"))
		{
			$lbDefinePort.attr("disabled", "disabled");
			$lbDefinePort.css("cursor", "default");
		}
            
        $rbQuery.removeAttr('disabled');
        if (typeof(RecipientTable_SetControlsEnablement) != "undefined")
            RecipientTable_SetControlsEnablement(true);

        ProductionRecipient_SetControlsEnablementByFilterType($rbTable, $rbFilter, $rbQuery, $ddlFilter);
        ProductionRecipient_SetControlsEnablementByDataSourceType($rbRecipients, $ddlRecipientDataSource, $rbTable, $rbFilter, $rbQuery, $ddlFilter);
    }
}

function ProductionRecipient_SetControlsEnablementByFilterType($rbTable, $rbFilter, $rbQuery, $ddlFilter)
{
    if ($rbTable.is(':checked'))
    {
        $(".Table").removeAttr('disabled');
        if (typeof(RecipientTable_SetControlsEnablement) != "undefined")
            RecipientTable_SetControlsEnablement(true);
            
        $(".Filter").attr('disabled', 'disabled');
        $(".Query").attr('disabled', 'disabled');
    }
    else if ($rbFilter.is(':checked'))
    {
        $(".Table").attr('disabled', 'disabled');
        if (typeof(RecipientTable_SetControlsEnablement) != "undefined")
            RecipientTable_SetControlsEnablement(false);
            
        $(".Filter").removeAttr('disabled');
        $(".Query").attr('disabled', 'disabled');
    }
    else if ($rbQuery.is(':checked'))
    {
        $(".Table").attr('disabled', 'disabled');
        if (typeof(RecipientTable_SetControlsEnablement) != "undefined")
            RecipientTable_SetControlsEnablement(false);
            
        $(".Filter").attr('disabled', 'disabled');
        $(".Query").removeAttr('disabled');
    }
    
    if ($ddlFilter.is(":visible"))
        $rbFilter.removeAttr('disabled');
    else
        $rbFilter.attr('disabled', 'disabled');
}

function ProductionRecipient_SetControlsEnablementByDataSourceType($rbRecipients, $ddlRecipientDataSource, $rbTable, $rbFilter, $rbQuery, $ddlFilter)
{
    var recipientsRadioButtonChecked = $rbRecipients.is(':checked');
    if (!recipientsRadioButtonChecked)
        return;
        
    var dataSourceID = $ddlRecipientDataSource.find('option').filter(':selected').val();
    if (parseInt(dataSourceID) <= 0)
        return;
    
    var dataSourceType = GetDataSourceType(dataSourceID);
    if (dataSourceType != "COUNTER" && dataSourceType != "XML")
    {
        $rbTable.removeAttr('disabled');
        $rbFilter.removeAttr('disabled');
        $rbQuery.removeAttr('disabled');
        ProductionRecipient_SetControlsEnablementByFilterType($rbTable, $rbFilter, $rbQuery, $ddlFilter);
        return;
    }

    if ($rbRecipients.is(':checked'))
    {  
        $rbTable.attr('checked', 'checked');
        $rbTable.removeAttr('disabled');
        $rbFilter.removeAttr('checked');
        $rbFilter.attr('disabled', 'disabled');
        $rbQuery.removeAttr('checked');
        $rbQuery.attr('disabled', 'disabled');
        $(".Filter").attr('disabled', 'disabled');
        $(".Query").attr('disabled', 'disabled');
    }
}

function GetCompatibleTables_Started()
{
    ProductionRecipient_DisableSumbitButton();
    ExecuteGetCompatibleTablesValidator("");
}

function GetCompatibleTables_Canceled(inErrorMessage) 
{
    EnableButton("SubmitButton");
    ExecuteGetCompatibleTablesValidator(inErrorMessage);
}

function GetCompatibleTables_Succeeded(inCompatibleTablesNum, inErrorMessage)
{
    EnableButton("SubmitButton");
    ExecuteGetCompatibleTablesValidator(inErrorMessage);
}

function GetCompatibleTables_Failed()
{
    EnableButton("SubmitButton");
    //ExecuteGetCompatibleTablesValidator("Error detecting Recipient Tables");  
}

function GetCompatibleTables_Aborted()
{
    EnableButton("SubmitButton"); 
}

function GetCompatibleTables_Continued()
{
    ProductionRecipient_DisableSumbitButton();
}

function ValidateGetCompatibleTables(sender, args)
{
    if ($("#hfConnectionError").val().length > 0)
    {
        args.IsValid = false;
    }
    else
    {
        args.IsValid = true;
    }
}

function ExecuteGetCompatibleTablesValidator(inErrorMessage)
{
	if (inErrorMessage == null)
		inErrorMessage = "";

    $("#hfConnectionError").val(inErrorMessage);

    for (var i = 0; i < Page_Validators.length; i++) 
    {
        var validatorID = Page_Validators[i].id;
        
        if (validatorID == $("#hfCustomerValidator1ClientID").val())
        {
            Page_Validators[i].errormessage = inErrorMessage;
            ValidatorEnable(Page_Validators[i], true);
            ValidatorValidate(Page_Validators[i]);
            ValidatorUpdateIsValid();
            ValidationSummaryOnSubmit();
            break;
        }
    }
}

function ProductionRecipient_IsPortSelected()
{
    return ($.$("rbPort").is(':checked'));
}

function ProductionRecipient_IsPortExist()
{
    return ($.$("ddlPort").is(':visible'));
}

function ProductionRecipient_GetPortName()
{
    var portName = "";

    if (ProductionRecipient_IsPortSelected())
    {
        portName = $.$("ddlPort").find('option').filter(':selected').text();        
    }

    return portName;
}