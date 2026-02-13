<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionPrintAdvanced, App_Web_productionprintadvanced.ascx.cbb1f105" %>

<%@ Register Assembly="XMPWebCustomControls" Namespace="XMPWebCustomControls" TagPrefix="xmp" %>
<%@ Register TagPrefix="radClb" Namespace="Telerik.WebControls" Assembly="RadAjax.Net2" %>
<%@ Register Assembly="XMPWebCustomControls" Namespace="XMPWebCustomControls" TagPrefix="xmp" %> 

<radClb:RadAjaxPanel id="AdvancedAjaxPanel" runat="server" EnableAJAX="true">

<div class="ProductionSectionPadding">
<asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
<div id="AdvancedTitlePanel" runat="server" class="ProductionSectionTitle">
	<img id="AdvancedImage" src="/XMPieDashboard/images/plus.gif" alt="" runat="server" style="vertical-align:middle"/>
	<asp:Label ID="AdvancedTitleLabel" runat="server" Text="Advanced Parameters" CssClass="SectionTitle"></asp:Label>
</div>
<div id="AdvancedPanel" runat="server" class="ProductionSectionClosed" style="display:none">
    <asp:Button runat="server" id="Advanced_ChangeMeasureButton" OnClick="AdvancedChangeMeasureButton_Click" 
        style="display:none;" CausesValidation="false"></asp:Button>
    <table border="0" cellspacing="4" cellpadding="0">
        <tr valign="middle" class="JobOptions"> 
            <td>
                <span class="form-prompt">PDF Export Settings:</span>
                <asp:DropDownList ID="ddlJobOptions" runat="server" CssClass="formtext">
                </asp:DropDownList>
            </td>
        </tr>
        <tr valign="middle" class="Transparency"> 
            <td colspan="4">
                <span class="form-prompt">Transparency Implementation:</span>
            </td>
        </tr>
        <tr valign="middle">
            <td style="padding-left:30px" colspan="4" class="Transparency">
                <asp:RadioButton ID="rbFlatternTransparency" runat="server" CssClass="formtext" Text="Flattern Transparency" Checked="true" GroupName="Transparency"/>
            </td>            
        </tr>
        <tr valign="middle" class="Transparency">
            <td style="padding-left:30px; padding-bottom:10px;" colspan="4">
                <asp:RadioButton ID="rbRIPTransparency" runat="server" CssClass="formtext" Text="RIP Transparency" GroupName="Transparency"/>
            </td>
        </tr>
        <tr id="EmbedTitleTR" runat="server"> 
            <td colspan="4">
                <asp:Label id="EmbedLabel" runat="server" CssClass="form-prompt" text="Embed:"></asp:Label>                         
            </td>
        </tr>  
	    <tr style="padding-left:10pt;" id="EmbedFontsTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="EmbedFontsCheckBox" runat="server" CssClass="form-prompt" text="Complete Fonts"/>
                <xmp:InfoPopup ID="EmebedSubsetFontsToolTip" runat="server" Text="This checkbox controls embedding of 'Simple Fonts'. CJK Fonts (if used in the document), are always embedded as subsets, independent of this checkbox." ButtonImageUrl="../Images/ProductionStatus/question_mark_icon.gif"></xmp:InfoPopup>
            </td>            
	    </tr>
	    <tr style="padding-left:10pt;" id="EmbedAssetsTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="EmbedAssetsCheckBox" runat="server" CssClass="form-prompt EmbedAssetsAndResources" text="Assets"/>
                <input type="hidden" runat="server" id="hfEmbedAssetsChecked" value="0" />
            </td>            
	    </tr>		 
	    <tr style="padding-left:10pt;" id="EmbedResourcesTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="EmbedResourcesCheckBox" runat="server" CssClass="form-prompt EmbedAssetsAndResources" text="Resources"/>
                <input type="hidden" runat="server" id="hfEmbedResourcesChecked" value="0" />
            </td>            
	    </tr> 
	    <tr style="padding-left:10pt;" id="EmbedPPMLResourcesTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="EmbedPPMLResourcesCheckBox" runat="server" CssClass="form-prompt EmbedAssetsAndResources" text="Supplied Resources in PPML Stream"/>
            </td>            
	    </tr> 
	    <tr id="Tr1" runat="server" class="InDesignRendering">
            <td colspan="4">
                <span class="form-prompt">Image Rendering:</span>
            </td>            
	    </tr>
	    <tr valign="middle" class="InDesignRendering">
            <td style="padding-left:30px" colspan="4">
                <asp:RadioButton ID="rbNonInDesignRendering" runat="server" CssClass="formtext" Text="Allow non-InDesign Rendering (Optimized for performance)" Checked="true" GroupName="InDesignRendering"/>
            </td>            
        </tr>
        <tr valign="middle" class="InDesignRendering">
            <td style="padding-left:30px; padding-bottom:10px;" colspan="4">
                <asp:RadioButton ID="rbInDesignRendering" runat="server" CssClass="formtext" Text="Require InDesign Rendering (Enhanced color management)" GroupName="InDesignRendering"/>
            </td>
        </tr>
        <tr id="CacheEnvDefaultTR" runat="server"> 
            <td>
                <asp:Label id="CachEnvLabel" runat="server" CssClass="form-prompt" text="Project Name:"></asp:Label>                         
            </td>
            <td colspan="3">
                <asp:RadioButton ID="CacheEnvDefaultRadioButton" runat="server" CssClass="form-prompt" 
                                 GroupName="CacheEnv"/>
            </td>
        </tr>
        <tr id="CacheEnvNotDefaultTR" runat="server"> 
            <td>&nbsp;</td>
            <td colspan="3">
                <asp:RadioButton ID="CacheEnvRadioButton" runat="server" CssClass="form-prompt" 
                                 GroupName="CacheEnv"/>
                <asp:TextBox ID="CacheEnvTextBox" runat="server" CssClass="formtext" Width="150"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="CacheEnvTextBox" Enabled="false"
                     ErrorMessage="Please enter a Project Name, or select 'Default'."
                    ID="CacheEnvRequiredFieldValidator" Display="None" runat="server">
                </asp:RequiredFieldValidator>
                <asp:RegularExpressionValidator ID="CacheEnvRegularExpressionValidator" runat="server" 
                            ControlToValidate="CacheEnvTextBox" Display="None"
                            ErrorMessage="The Project Name cannot contain any of the following characters: '%, #, &, ;, <, >, /, \, |, :, *, ?, &quot;, space '" 
                            ValidationExpression="[^<>/\\\|:\*\?%#&;\s]*" > 
                </asp:RegularExpressionValidator>
                
            </td>
        </tr>	
        <tr id="RIPGlobalCacheTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="RIPGlobalCacheCheckBox" runat="server" CssClass="form-prompt" Text="Use RIP Global Caching"/>
            </td>
        </tr>  
        <tr id="uProduceGlobalCacheTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="uProduceGlobalCacheCheckBox" runat="server" CssClass="form-prompt" Text="Use uProduce Global Caching"/>
            </td>
        </tr>  
       	<tr id="BleedTitleTR" runat="server">
            <td style="padding-top:5px;" colspan="4">
                <span class="form-prompt">Bleed:</span>
            </td>            
	    </tr>
        <tr>
            <td style="padding-left:30px;" colspan="4">
			    <asp:CheckBox ID="chkBleedUseDoc" runat="server" CssClass="form-prompt" Text="Use Document Bleed Settings"/>                    
            </td>	
        </tr>            	      
	    <tr>
			<td style="padding-left:30px;" colspan="4">
				<asp:Label id="BleedTopLabel" runat="server" CssClass="form-prompt" text="Top" style="padding-left:10px"></asp:Label>                                 
				<xmp:DecimalTextBox ID="BleedTopTextBox" runat="server" CssClass="formtext" Width="50"></xmp:DecimalTextBox>
                <asp:HiddenField runat="server" ID="BleedTopConvertedValueHiddenField" />
				<asp:HiddenField runat="server" ID="BleedTopInPointsHiddenField" />
				<asp:RequiredFieldValidator ControlToValidate="BleedTopTextBox" 
							ErrorMessage="Bleed Top must be entered."
							ID="BleedTopRequiredFieldValidator" Display="None" runat="server" >
				</asp:RequiredFieldValidator> 
				<asp:CustomValidator ID="BleedTopRangeCustomValidator" runat="server" ControlToValidate="BleedTopTextBox"
					ErrorMessage="Bleed: Top value must be between 0 points and 432 points." Display="None" OnServerValidate="BleedTopRangeCustomValidator_ServerValidate">
				</asp:CustomValidator>
				<asp:Label id="MeasurementUnitLabel" runat="server" CssClass="form-prompt"></asp:Label>   

                <asp:Label id="BleedBottomLabel" runat="server" CssClass="form-prompt" text="Bottom" style="padding-left:15px"></asp:Label>     
				<xmp:DecimalTextBox ID="BleedBottomTextBox" runat="server" CssClass="formtext" Width="50"></xmp:DecimalTextBox>
                <asp:HiddenField runat="server" ID="BleedBottomConvertedValueHiddenField" />
				<asp:HiddenField runat="server" ID="BleedBottomInPointsHiddenField" />
				<asp:RequiredFieldValidator ControlToValidate="BleedBottomTextBox" 
							ErrorMessage="Bleed Bottom must be entered."
							ID="BleedBottomRequiredFieldValidator" Display="None" runat="server">
				</asp:RequiredFieldValidator>                
				<asp:CustomValidator ID="BleedBottomRangeCustomValidator" runat="server" ControlToValidate="BleedBottomTextBox"
					ErrorMessage="Bleed: Bottom value must be between 0 points and 432 points." Display="None" OnServerValidate="BleedBottomRangeCustomValidator_ServerValidate">
				</asp:CustomValidator>
				<asp:Label id="MeasurementUnitLabel1" runat="server" CssClass="form-prompt"></asp:Label>  

				<span id="titleLeftOrInside" runat="server" style="padding-left:15px">Left</span>
            	<xmp:DecimalTextBox ID="BleedLeftOrInsideTextBox" runat="server" CssClass="formtext" Width="50"></xmp:DecimalTextBox>
				<asp:HiddenField runat="server" ID="BleedLeftOrInsideConvertedValueHiddenField" />
				<asp:HiddenField runat="server" ID="BleedLeftOrInsideInPointsHiddenField" />
				<asp:RequiredFieldValidator ControlToValidate="BleedLeftOrInsideTextBox" 
							ErrorMessage="Bleed Left must be entered."
							ID="BleedLeftOrInsideRequiredFieldValidator" Display="None" runat="server" >
				</asp:RequiredFieldValidator> 
				<asp:CustomValidator ID="BleedLeftOrInsideRangeCustomValidator" runat="server" ControlToValidate="BleedLeftOrInsideTextBox"
					ErrorMessage="Bleed: Left value must be between 0 points and 432 points." Display="None" OnServerValidate="BleedLeftRangeCustomValidator_ServerValidate">
				</asp:CustomValidator>
				<asp:Label id="MeasurementUnitLabel2" runat="server" CssClass="form-prompt"></asp:Label>   

				<span id="titleRightOrOutside" runat="server" style="padding-left:15px">Right</span>
				<xmp:DecimalTextBox ID="BleedRightOrOutsideTextBox" runat="server" CssClass="formtext" Width="50"></xmp:DecimalTextBox>
				<asp:HiddenField runat="server" ID="BleedRightOrOutsideConvertedValueHiddenField" />
				<asp:HiddenField runat="server" ID="BleedRightOrOutsideInPointsHiddenField" />

				<asp:RequiredFieldValidator ControlToValidate="BleedRightOrOutsideTextBox" 
							ErrorMessage="Bleed Right must be entered."
							ID="BleedRightOrOutsideRequiredFieldValidator" Display="None" runat="server" >
				</asp:RequiredFieldValidator> 
				<asp:CustomValidator ID="BleedRightOrOutsideRangeCustomValidator" runat="server" ControlToValidate="BleedRightOrOutsideTextBox"
					ErrorMessage="Bleed: Right value must be between 0 points and 432 points." Display="None" OnServerValidate="BleedRightRangeCustomValidator_ServerValidate">
				</asp:CustomValidator>
				<asp:Label id="MeasurementUnitLabel3" runat="server" CssClass="form-prompt"></asp:Label>   
			</td>		                                                      		                                   
	    </tr>
	    <tr id="SeparateReusableContentTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="SeparateReusableContentCheckBox" runat="server" CssClass="form-prompt" text="Extract reusable content to external files"/>
            </td>            
	    </tr>
	    <tr id="SeparateUniqueContentTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="SeparateUniqueContentCheckBox" runat="server" CssClass="form-prompt" text="Extract unique content to external files"/>
            </td>            
	    </tr>	    
	    <tr id="MetadataTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="RecordMetadataCheckBox" runat="server" CssClass="form-prompt" text="Add metadata to each record "/>
            </td>            
	    </tr>		 
	    <tr id="DSPerDocTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="DataSetPerDocCheckBox" runat="server" CssClass="form-prompt" text="Tag each record as a document group"/>
            </td>            
	    </tr>
	    <tr id="LableMasterPagesTR" runat="server">
            <td colspan="4">
                <asp:CheckBox ID="LableMasterPagesCheckBox" runat="server" CssClass="form-prompt" text="Tag fixed background as a master page"/>
            </td>            
	    </tr>	    		    			    		           
    </table>
     <asp:customvalidator runat="server" id="VPSSeperateContentAndEmbedCustomValidator" display="None" 
                                 clientvalidationfunction="ValidateVPSSeperateContent"
                                 ErrorMessage="Embed Assets and Embed Resources must be checked when extracting reusable content to external files in VPS format." 
                                 OnServerValidate="VPSSeperateContentAndEmbedCustomValidator_ServerValidate">
    </asp:customvalidator>                
    
</div>
</div>
<script language="javascript" type="text/javascript">

var chkBleedUseDoc = null;
$(document).ready(function()
{
    var $cbEmbedAssets = $("#<%= EmbedAssetsCheckBox.ClientID %>");
    var $cbEmbedResources = $("#<%= EmbedResourcesCheckBox.ClientID %>");
    var $hfEmbedAssetsChecked = $("#<%= hfEmbedAssetsChecked.ClientID %>");
    var $hfEmbedResourcesChecked = $("#<%= hfEmbedResourcesChecked.ClientID %>");

	chkBleedUseDoc = $("*[id$=chkBleedUseDoc]").change(OnBleedFromDocChange);
	OnBleedFromDocChange();
    
    $cbEmbedResources.click(function()
    {
        if ($(this).is(':checked'))
            $hfEmbedAssetsChecked.val("1");
        else
            $hfEmbedAssetsChecked.val("0");
    });
    
    $cbEmbedResources.click(function()
    {
        if ($(this).is(':checked'))
            $hfEmbedResourcesChecked.val("1");
        else
            $hfEmbedResourcesChecked.val("0");
    });
    
    $("#<%= rbNonInDesignRendering.ClientID %>").click(function()
    {
        $(".EmbedAssetsAndResources").removeAttr("disabled");
        $cbEmbedAssets.removeAttr("disabled");
        $cbEmbedResources.removeAttr("disabled");
        
        if ($hfEmbedAssetsChecked.val() == "1")
            $cbEmbedAssets.attr("checked", "checked");
        else
            $cbEmbedAssets.removeAttr("checked");
            
        if ($hfEmbedResourcesChecked.val() == "1")
            $cbEmbedResources.attr("checked", "checked");    
        else
            $cbEmbedResources.removeAttr("checked");
    });
    
    $("#<%= rbInDesignRendering.ClientID %>").click(function()
    {
        if ($cbEmbedAssets.is(':checked'))
            $hfEmbedAssetsChecked.val("1");
        else 
            $hfEmbedAssetsChecked.val("0");
            
        if ($cbEmbedResources.is(':checked'))
            $hfEmbedResourcesChecked.val("1");
        else
            $hfEmbedResourcesChecked.val("0");
              
        $cbEmbedAssets.attr("disabled", "disabled");
        $cbEmbedAssets.attr("checked", "checked");
        $cbEmbedResources.attr("disabled", "disabled");
        $cbEmbedResources.attr("checked", "checked");
    });
});

function AdvancedDivChangeVisibility(inFormat, inDocumentType, 
                                     inEmbedFontsTR, inEmbedAssetsTR, 
                                     inEmbedResourcessTR, inEmbedPPMLResourcessTR, inEmbedTitleTR,
                                     inCacheEnvDefaultTR, inCacheEnvNotDefaultTR, inRIPGlobalCacheTR,
                                     inUProduceGolbalCacheTR, inSeparateReusableContentTR, 
                                     inSeparateUniqueContentTR, inMetadataTR, 
                                     inDSPerDocTR, inLableMasterPagesTR, inCacheEnvValidatorArray)
{
    $(".JobOptions").showIf((inFormat == 'PDFVT1' || inFormat == 'PDF') && (inDocumentType == 'INDD'));
    $(".Transparency").showIf(inFormat == 'PDFVT1' && inDocumentType == 'INDD');
    $(".InDesignRendering").showIf((inFormat == 'VPS' || inFormat == 'PS' || inFormat == 'VIPP' || inFormat == 'PPML' || inFormat == 'PDF') && (inDocumentType == 'INDD'));
    
    SetRowDisplay(inEmbedFontsTR,(inFormat != 'PDF') && (inFormat != 'VDX') && (inFormat != 'EPS') && (inFormat != 'PDFVT1'));
	
	if ((inFormat == 'PDF') ||
		(inFormat == 'VDX') ||
		(inFormat == 'PS') ||
		(inFormat == 'EPS') ||
		(inFormat == 'PDFVT1'))
	{
	    HideRow(inEmbedAssetsTR);
	    HideRow(inEmbedResourcessTR);
	}
	else
	{
	    ShowRow(inEmbedAssetsTR);
	    ShowRow(inEmbedResourcessTR);
	}
	
	SetRowDisplay(inEmbedPPMLResourcessTR,(inFormat == 'PPML') && (inDocumentType != 'XLIM'));

	//decide if to show the embed title
	if ((inEmbedFontsTR.style.display == 'none') &&
		(inEmbedAssetsTR.style.display == 'none') &&
		(inEmbedResourcessTR.style.display == 'none') &&
		(inEmbedPPMLResourcessTR.style.display == 'none'))
		HideRow(inEmbedTitleTR);
	else
	{
	    ShowRow(inEmbedTitleTR);
	}
	   
	if (inFormat == 'VIPP')
	{
	    ShowRow(inCacheEnvDefaultTR);
	    ShowRow(inCacheEnvNotDefaultTR);
	    HideRow(inRIPGlobalCacheTR);
	}
	else
	{
	    HideRow(inCacheEnvDefaultTR);
	    HideRow(inCacheEnvNotDefaultTR);
		ChangeValidatorEnablement(false, inCacheEnvValidatorArray);
		
		if ((inFormat == 'VPS') || (inFormat == 'PPML') || (inFormat == 'PDFVT1'))
		    ShowRow(inRIPGlobalCacheTR);
		else 
		    HideRow(inRIPGlobalCacheTR);
	}		

    SetRowDisplay(inSeparateReusableContentTR,((inFormat == 'PPML') ||
		                                (inFormat == 'VIPP') || (inFormat == 'VPS')));
    SetRowDisplay(inSeparateUniqueContentTR,((inFormat == 'PPML') ||
		                                (inFormat == 'VIPP')));

	if (inFormat == 'PDFVT1')
	{
        ShowRow(inMetadataTR);
	}
	else
	{	
	    HideRow(inMetadataTR);
	}
	
	if ((inFormat == 'PPML') && (inDocumentType != 'XLIM'))
	{
        ShowRow(inDSPerDocTR);
	}
	else
	{	
	    HideRow(inDSPerDocTR);
	}
	
	if ((inDocumentType == 'INDD') && 
	    ((inFormat == 'PDF') ||
		(inFormat == 'VIPP') ||
		(inFormat == 'PS') ||
		(inFormat == 'PPML') ||
		(inFormat == 'VPS')))
	{
	    ShowRow(inUProduceGolbalCacheTR);
	}
	else
	{
	    HideRow(inUProduceGolbalCacheTR);
	}

    SetRowDisplay(inLableMasterPagesTR,
                    ((inFormat == 'PPML') || (inFormat == 'VDX')) 
		            && (inDocumentType != 'XLIM'));	           	
}

function HandleSeperateContentChange(inFormatControl, inSeperateReusableContentCheckBox,
                                     inSeperateUniqueContentCheckBox,
                                     inEmbedAssetsCheckBox, inEmbedResourcesCheckBox)
{
    ProductionDivHandleCompress();
    var formatControl = document.getElementById(inFormatControl);
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    
    if (formatName == 'VPS')
    {
        var isChecked = document.getElementById(inSeperateReusableContentCheckBox).checked ||
                        document.getElementById(inSeperateUniqueContentCheckBox).checked;
        if (isChecked)
        {
             document.getElementById(inEmbedAssetsCheckBox).checked = true;
             document.getElementById(inEmbedResourcesCheckBox).checked = true;
        }
    
    }
}

function ChangeCachEnvEnablement(inCachEnvRadioButton, inControlArray, inValidatorArray)
{
    disabled = !document.getElementById(inCachEnvRadioButton).checked;
    ChangeEnablement(disabled, inControlArray);
    ChangeValidatorEnablement(!disabled, inValidatorArray);
}

function ChangeCachEnvEnablementForControls(inCachEnvRadioButton, inControlArray, inValidatorArray)
{
    disabled = !inCachEnvRadioButton.checked;
    ChangeEnablementForControls(disabled, inControlArray);
    ChangeValidatorEnablement(!disabled, inValidatorArray);
}

function ValidateBleedParameters(inValidatorArray)
{
    var isValid = true;
    for (var i = 0 ; i < inValidatorArray.length ; ++i)
    {
        var validator = document.getElementById(inValidatorArray[i]);
        if (validator != null)
        {
            ValidatorValidate(validator);
            isValid = isValid && validator['isvalid'];
        }
    }
    return isValid;
}

function ValidateVPSSeperateContent(source, arguments)
{
    var formatControl = document.getElementById('<%= FormatTypeClientID %>');
    var formatName = formatControl.options[formatControl.selectedIndex].value;
  
    var separateReusableContentCheckBox = document.getElementById('<%= SeparateReusableContentCheckBox.ClientID %>');
    var embedAssetsCheckBox = document.getElementById('<%= EmbedAssetsCheckBox.ClientID %>');
    var embedResourcesCheckBox = document.getElementById('<%= EmbedResourcesCheckBox.ClientID %>');
    
    if ((formatName == 'VPS') && 
        (separateReusableContentCheckBox.checked) &&
        (!embedAssetsCheckBox.checked && !embedResourcesCheckBox.checked))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function <%=this.ClientID %>_OnChangeMeasurementUnit()
{
    <%= Page.ClientScript.GetPostBackEventReference(Advanced_ChangeMeasureButton, "") %>;
}

function OnBleedFromDocChange()
{
	var BleedTopTextBox = $.$("BleedTopTextBox");
	var BleedBottomTextBox = $.$("BleedBottomTextBox");
	var BleedLeftOrInsideTextBox = $.$("BleedLeftOrInsideTextBox");
	var BleedRightOrOutsideTextBox = $.$("BleedRightOrOutsideTextBox");

	if(chkBleedUseDoc.is(':checked')) //Bleed from Doc
	{
		BleedTopTextBox.attr("ticketval",BleedTopTextBox.val());
		BleedBottomTextBox.attr("ticketval",BleedBottomTextBox.val());
		BleedLeftOrInsideTextBox.attr("ticketval",BleedLeftOrInsideTextBox.val());
		BleedRightOrOutsideTextBox.attr("ticketval",BleedRightOrOutsideTextBox.val());
		
		BleedTopTextBox.val(BleedTopTextBox.attr("docvalue")).attr("disabled","disabled");
		BleedBottomTextBox.val(BleedBottomTextBox.attr("docvalue")).attr("disabled","disabled");
		BleedLeftOrInsideTextBox.val(BleedLeftOrInsideTextBox.attr("docvalue")).attr("disabled","disabled");
		BleedRightOrOutsideTextBox.val(BleedRightOrOutsideTextBox.attr("docvalue")).attr("disabled","disabled");
	}
	else { //Bleed from ticket
		
		if(BleedTopTextBox.attr("ticketval")!="" && BleedTopTextBox.attr("ticketval")!=null)
			BleedTopTextBox.val(BleedTopTextBox.attr("ticketval")).removeAttr("disabled");
		if(BleedBottomTextBox.attr("ticketval")!="" && BleedBottomTextBox.attr("ticketval")!=null)
			BleedBottomTextBox.val(BleedBottomTextBox.attr("ticketval")).removeAttr("disabled");
		if(BleedLeftOrInsideTextBox.attr("ticketval")!="" && BleedLeftOrInsideTextBox.attr("ticketval")!=null)
			BleedLeftOrInsideTextBox.val(BleedLeftOrInsideTextBox.attr("ticketval")).removeAttr("disabled");
		if(BleedRightOrOutsideTextBox.attr("ticketval")!="" && BleedRightOrOutsideTextBox.attr("ticketval")!=null)
			BleedRightOrOutsideTextBox.val(BleedRightOrOutsideTextBox.attr("ticketval")).removeAttr("disabled");
	}
}

</script>
</radClb:RadAjaxPanel>                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     