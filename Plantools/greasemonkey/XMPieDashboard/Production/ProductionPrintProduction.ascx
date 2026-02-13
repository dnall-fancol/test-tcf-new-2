<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionPrintProduction, App_Web_productionprintproduction.ascx.cbb1f105" %>
<%@ Register TagPrefix="radClb" Namespace="Telerik.WebControls" Assembly="RadAjax.Net2" %>
<div class="ProductionSectionPadding">
<asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
<asp:Panel ID="SectionTitlePanel" runat="server" CssClass="ProductionSectionTitle" Width="100%">
	<img id="ProductionImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle"/>
	<asp:Label ID="SectionTitleLabel" runat="server" Text="Production and Deployment" CssClass="SectionTitle"></asp:Label>
</asp:Panel>
<asp:Panel ID="ProductionPanel" runat="server" CssClass="ProductionSection">
<radClb:RadAjaxPanel ID="ProductionAjaxPanel" runat="server" EnableAJAX="true">
    <table border="0" cellspacing="4" cellpadding="0">
        <asp:Panel ID="pnlProduction" runat="server">
        <tr valign="middle"> 
            <td colspan="2">
                <asp:Label id="OutputFormatLabel" runat="server" CssClass="form-prompt" text="Print Format:"></asp:Label> 
                &nbsp;
                <asp:DropDownList id="OutputFormatDropDownList" runat="server" CssClass="formtext"></asp:DropDownList>
                &nbsp;<asp:Label id="VersionLabel" Text="Version:" runat="server" CssClass="form-prompt" style="display: inline"></asp:Label>
                <asp:DropDownList id="VersionDropDownList" runat="server" CssClass="formtext" style="display: inline">
                    <asp:ListItem Text="1.5" Value="1.5"></asp:ListItem>
                    <asp:ListItem Text="2.1" Value="2.1"></asp:ListItem>
                </asp:DropDownList> 
            </td>
            <td id="PDFMultiSingleTD" runat="server" style="display: block">
                <asp:CheckBox ID="PDFMultiSingleCheckBox" runat="server" CssClass="form-prompt" text="Separate file for each record"/>                
                 <asp:customvalidator runat="server" id="PDFSeperateFileAndCreateVPCCustomValidator" display="None" 
                                             clientvalidationfunction="ValidatePDFSeperateFileAndCreateVPC"
                                             ErrorMessage="VI Container (VPC) is not supported when creating a separate file for each record." 
                                             OnServerValidate="PDFSeperateFileAndCreateVPCCustomValidator_ServerValidate">
                </asp:customvalidator>                   
            </td>
        </tr>
        <tr valign="middle"> 
            <td colspan="3">
                <asp:Label id="OutputFileNameLabel" Text="Output File Name:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
        </tr>
        <tr valign="middle">
            <td style="padding-left:20px" colspan="2">
                <asp:RadioButton ID="FileNamingDefaultRadioButton" runat="server" CssClass="formtext" 
                                 Text="" GroupName="FileNaming"/>&nbsp;
                <asp:TextBox ID="OutputFileNameTextBox" runat="server" CssClass="formtext" Width="250"></asp:TextBox>
                <asp:HiddenField runat="server" ID="OutputFileNameHiddenField" />
                <asp:RegularExpressionValidator ID="OutputFileNameRegularExpressionValidator" runat="server" 
                            ControlToValidate="OutputFileNameTextBox" Display="None"
                            ErrorMessage="An output file name cannot contain any of the following characters: '<, >, /, \, |, :, *, ?, &quot; '" 
                            ValidationExpression="[^<>/\\\|:\*\?]*" > 
                </asp:RegularExpressionValidator>
            </td> 
            <td>
                <asp:CheckBox ID="AppendJobIDCheckBox" runat="server" CssClass="form-prompt" text="Append Job ID to File Name"/>
                <asp:HiddenField runat="server" ID="AppendJobIDHiddenField" />
            </td>            
        </tr>
        <tr valign="middle">
            <td style="padding-left:20px" colspan="3">
                <asp:RadioButton ID="FileNamingADORRadioButton" runat="server" Text="" GroupName="FileNaming"/>
                &nbsp;  
                <asp:Label ID="ADORNamingLabel" Text="ADOR:" runat="server" CssClass="form-prompt"/>
                <asp:DropDownList ID="FileNamingADORDropDownList" runat="server" CssClass="formtext">
                </asp:DropDownList>
                <asp:Label ID="FirstRecordAdorNameNoteLabel" Text="The ADOR value in the first record of each file will be used." runat="server" CssClass="formtext"/>
                <asp:HiddenField runat="server" ID="FileNamingADORDropHiddenField" />
                <i><asp:Label id="FileNamingNoTextADORsLabel" runat="server" CssClass="formtext" Text="No text ADORs are defined in the plan file." Visible="false"></asp:Label></i>
            </td>
        </tr>
       <tr valign="middle"> 
            <td colspan="3">
                <asp:Label id="CompressionLabel" Text="Compression:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
        </tr>
        <tr valign="middle" > 
            <td colspan="3" style="padding-left:20px">
                <asp:RadioButton ID="NoCompressionRadioButton" runat="server" CssClass="formtext" 
                                 Text="No Compression" GroupName="Compression"/>
            </td>
        </tr>
        <tr valign="middle"> 
            <td colspan="3" style="padding-left:20px">
                <asp:RadioButton ID="CompressOutputRadioButton" runat="server" CssClass="formtext" 
                                 Text="Compress Output (ZIP)" GroupName="Compression"/>            
            </td>
        </tr>
        <tr valign="middle"> 
            <td colspan="3" style="padding-left:20px">
                <asp:RadioButton ID="CreateVPCRadioButton" runat="server" CssClass="formtext" 
                                 Text="Create VI Container (VPC)" GroupName="Compression"/>   
                <div id="ConfigurationFileDiv" runat="server" style="display:inline">                
                    <asp:DropDownList id="ConfigurationFileDropDownList" runat="server" CssClass="formtext"></asp:DropDownList> 
                    <asp:Label ID="NoConfigurationLabel" runat="server" CssClass="formtext" Text="(No configuration file defined.)"></asp:Label>
                </div>  
                 <asp:customvalidator runat="server" id="VIContainerAndFormatCustomValidator" display="None" 
                                             clientvalidationfunction="ValidateVIContainerAndFormat"
                                             ErrorMessage="Create VI Container is not supported for VDX." 
                                             OnServerValidate="VIContainerAndFormatCustomValidator_ServerValidate">
                </asp:customvalidator>                
            </td>
        </tr>
       <tr valign="middle"> 
            <td colspan="3">
                <asp:Label id="CopyLabel" Text="Copy Output To:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
        </tr>
        <tr valign="middle" > 
            <td colspan="3" style="padding-left:20px">
                <asp:RadioButton ID="NoDestinationRadioButton" runat="server" CssClass="formtext" 
                                 Text="No Copying" GroupName="CopyOutput"/>
            </td>
        </tr>
        <tr valign="middle"> 
            <td colspan="3" style="padding-left:20px">
                <asp:RadioButton ID="PrimaryDestinationRadioButton" runat="server" CssClass="formtext" 
                                 Text="All to Primary Destination" GroupName="CopyOutput"/>            
            </td>
        </tr>
       <tr valign="middle"> 
            <td colspan="3" style="padding-left:20px">
                <asp:RadioButton ID="PrimaryAndSecondaryDestinationRadioButton" runat="server" CssClass="formtext" 
                                 Text="Separate to Primary and Secondary Destinations" GroupName="CopyOutput"/>            
                 <asp:customvalidator runat="server" id="SecondaryDestinationHasContentCustomValidator" display="None" 
                                             clientvalidationfunction="ValidateSecondaryDestinationHasContent"
                                             ErrorMessage="Separation to Primary and Secondary Destinations is selected. Specify what to copy to the Secondary Destination by checking Copy Assets or Copy Resources, or by choosing to create Extracted Content." 
                                             OnServerValidate="SecondaryDestinationHasContentCustomValidator_ServerValidate">
                </asp:customvalidator> 
                <asp:customvalidator runat="server" id="PPMLSecondaryDestinationHasContentCustomValidator" display="None" 
                                             clientvalidationfunction="PPMLValidateSecondaryDestinationHasContent"
                                             ErrorMessage="Separation to Primary and Secondary Destinations is selected. Specify what to copy to the Secondary Destination by checking Copy Assets or Copy Resources, by choosing to create Extracted Content, or by choosing not to embed supplied resources." 
                                             OnServerValidate="PPMLSecondaryDestinationHasContentCustomValidator_ServerValidate">
                </asp:customvalidator>                                                     
           </td>
        </tr>  
       <tr id="SecondaryDestinationMessageTR" valign="middle" runat="server"> 
            <td colspan="3" style="padding-left:40px">
                <asp:Label id="Label1" Text="Main output stream to the Primary Destination, all others to the Secondary Destination." runat="server" CssClass="smallformtext"></asp:Label>
            </td>
        </tr> 
        <tr>
        <td>&nbsp;</td>
        </tr>                                  
        <tr valign="middle"> 
            <td>
                <asp:Label id="PrimaryDestinationLabel" Text="Primary Destination:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
            <td>
                <asp:DropDownList id="PrimaryDestinationDropDownList" runat="server" CssClass="formtext"></asp:DropDownList>
                <i><asp:Label id="NoDestinationLabel" runat="server" CssClass="formtext" Text="No destination was defined." Visible="false"></asp:Label></i>                
            </td>
        </tr>
       <tr id="FFPMQueuesTR" valign="middle" runat="server" style="display: none"> 
            <td>&nbsp;</td>
            <td>
                <asp:DropDownList id="FFPMQueuesDropDownList" runat="server" CssClass="formtext"></asp:DropDownList>
                <i><asp:Label id="NoFFPMQueuesLabel" runat="server" CssClass="formtext" Text="(No queues defined for FFPM.)" Visible="false"></asp:Label></i>
                <asp:Button ID="RefreshQueuesButton" runat="server" Text="Refresh Queues" CssClass="Button110" 
                            height="21px" 
                            onmouseover="changeButton(this, 'ButtonOver110')" 
                            onmouseout="changeButton(this, 'Button110')" 
                            meta:resourcekey="RefreshQueuesButtonResource" 
                            OnClick="RefreshQueuesButton_Click" CausesValidation="False" />
                <asp:Image ID="ProgressBar" runat="server" Visible="false" ImageUrl="~/Images/proc.gif"></asp:Image>
                <asp:customvalidator runat="server" id="FFPMQueuesCustomValidator" display="None" 
                                             clientvalidationfunction="ValidateFFPMQueues"
                                             ErrorMessage="When selecting an FFPM printer manager target, please select also the target queue/printer." 
                                             OnServerValidate="FFPMQueuesCustomValidator_ServerValidate">
                </asp:customvalidator> 
                
            </td>
        </tr>                      
        <tr valign="middle"> 
            <td>
                <asp:Label id="SecondaryDestinationLabel" Text="Secondary Destination:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
            <td>
                <asp:DropDownList id="SecondaryDestinationDropDownList" runat="server" CssClass="formtext"></asp:DropDownList>
                <i><asp:Label id="NoNetworkDestinationLabel" runat="server" CssClass="formtext" Text="No network destination was defined." Visible="false"></asp:Label></i>                
            </td>
        </tr>        
        <tr id="NewDestinationLinkTR" valign="middle" runat="server" style="display: none"> 
            <td >&nbsp;</td>
            <td>
                <asp:HyperLink ID="NewDestinationHyperLink" runat="server" NavigateUrl="~/Settings/DestinationEdit.aspx" CssClass="hyperlinkformtext">Define a new destination</asp:HyperLink>
            </td>
        </tr>
        <tr valign="middle"> 
            <td colspan="3">
                <asp:CheckBox id="CopyAssetsCheckBox" runat="server" CssClass="formtext" text="Copy Assets"/>
                <asp:customvalidator runat="server" id="CopyAssetsAndEmbedCustomValidator" display="None" 
                                             clientvalidationfunction="ValidateCopyAssetsAndEmbed"
                                             ErrorMessage="Assets cannot be copied to a Destination when Embed Assets is selected." 
                                             OnServerValidate="CopyAssetsAndEmbedCustomValidator_ServerValidate">
                </asp:customvalidator>                                      
            </td>
        </tr> 
        <tr valign="middle"> 
            <td colspan="3">
                <asp:CheckBox id="CopyResourcesCheckBox" runat="server" CssClass="formtext" text="Copy Resources"/>
                <asp:customvalidator runat="server" id="CopyResourcesAndEmbedCustomValidator" display="None" 
                                             clientvalidationfunction="ValidateCopyResourcesAndEmbed"
                                             ErrorMessage="Resources cannot be copied to a Destination when Embed Resources is selected." 
                                             OnServerValidate="CopyResourcesAndEmbedCustomValidator_ServerValidate">
                </asp:customvalidator>
                <asp:customvalidator runat="server" id="CopyAssetsOrResourcesToInvalidDestinstionCustomValidator" display="None" 
                                             OnServerValidate="CopyAssetsOrResourcesToInvalidDestinstionCustomvalidator_ServerValidate"
                                             ErrorMessage="When using a single Destination, which is not a network path, Assets and Resources cannot be copied.">
                </asp:customvalidator>                                       
                
            </td>
        </tr>
       <tr valign="middle"> 
            <td>
                <asp:CheckBox id="DeleteOutputCheckBox" runat="server" CssClass="formtext" text="Delete Output After Copying"/>
            </td>
        </tr>  
        </asp:Panel>
        <asp:Panel ID="pnlJobPriority" runat="server" Visible="false">
        <tr valign="middle"> 
            <td colspan="4">
                <span class="form-prompt">Job Priority:</span>
                <asp:DropDownList ID="ddlJobPriority" runat="server" CssClass="formtext" style="margin-left:10px;">
                    <asp:ListItem Text="Immediately" Value="Highest"></asp:ListItem>
                    <asp:ListItem Text="High" Value="High"></asp:ListItem>
                    <asp:ListItem Text="Normal" Value="Normal"></asp:ListItem>
                    <asp:ListItem Text="Low" Value="Low"></asp:ListItem>
                </asp:DropDownList>
            </td>
        </tr> 
        </asp:Panel>                    
      </table>
 </radClb:RadAjaxPanel>       
</asp:Panel>
</div>
<script language="javascript" type="text/javascript">

function ProductionDivChangeVisibility1(inFormatControl, inDocType, inPDFMultiSingleTD, 
                                       inPDFMultiSingleCheckBox, inConfigurationFileDiv,
                                       inVersionDropDown, inVersionLabel, inNoCompressionRadioButton,
                                       inCreateVPCRadioButton, inCompressRadioButton,
                                       inNoStubLabel, inNoStubMsg, inStubDropDown,
                                       inFFPMQueuesTR, inNewDestinationLinkTR,
                                       inNoDestinationRadioButton, inPrimaryDestinationRadioButton,
                                       inSecondaryDestinationRadioButton,
                                       inPrimaryDestinationDropDown, inSecondaryDestinationDropDown,
                                       inCopyAssetsCheckBox, inCopyResourcesCheckBox, inDeleteOutputCheckBox)                                       
{
    ProductionDivChangeVisibility(inFormatControl, inDocType, inPDFMultiSingleTD, 
                                   inPDFMultiSingleCheckBox, inConfigurationFileDiv,
                                   inVersionDropDown, inVersionLabel, inNoCompressionRadioButton,
                                   inCreateVPCRadioButton, inCompressRadioButton,
                                   inNoStubLabel, inNoStubMsg, inStubDropDown,
                                   inFFPMQueuesTR, inNewDestinationLinkTR,
                                   inNoDestinationRadioButton, inPrimaryDestinationRadioButton,
                                   inSecondaryDestinationRadioButton,
                                   inPrimaryDestinationDropDown, inSecondaryDestinationDropDown,
                                   inCopyAssetsCheckBox, inCopyResourcesCheckBox, inDeleteOutputCheckBox)
    AdvancedDiv();
    ImpositionDiv();
    PoliciesDiv();	
    CopiesDiv();	
}

function ProductionDivChangeVisibility(inFormatControl, inDocType, inPDFMultiSingleTD, 
                                       inPDFMultiSingleCheckBox, inConfigurationFileDiv,
                                       inVersionDropDown, inVersionLabel, inNoCompressionRadioButton,
                                       inCreateVPCRadioButton, inCompressRadioButton,
                                       inNoStubLabel, inNoStubMsg, inStubDropDown, 
                                       inFFPMQueuesTR, inNewDestinationLinkTR,
                                       inNoDestinationRadioButton, inPrimaryDestinationRadioButton,
                                       inSecondaryDestinationRadioButton,
                                       inPrimaryDestinationDropDown, inSecondaryDestinationDropDown,
                                       inCopyAssetsCheckBox, inCopyResourcesCheckBox, inDeleteOutputCheckBox)
{
    var formatControl = document.getElementById(inFormatControl);
    var formatName = formatControl.options[formatControl.selectedIndex].value;

	if(formatName == 'VIPP' || formatName == 'EPS')
	    document.getElementById(inConfigurationFileDiv).style.display = 'none';
	else
	    document.getElementById(inConfigurationFileDiv).style.display = 'inline';

	if (formatName == 'PDF' || (formatName == 'EPS' && inDocType != 'XLIM'))
		document.getElementById(inPDFMultiSingleTD).style.display = 'block';
	else
	{
		if (document.getElementById(inPDFMultiSingleCheckBox) != null)
    		document.getElementById(inPDFMultiSingleCheckBox).checked = false;
		document.getElementById(inPDFMultiSingleTD).style.display = 'none';
	}

	if (((formatName == 'PDF') || (formatName == 'EPS') ||
	     (formatName == 'VDX') || (formatName == 'PS')  ||
	     (formatName == 'PDF Direct')) &&
	    (document.getElementById(inSecondaryDestinationRadioButton).checked))
	    document.getElementById(inPrimaryDestinationRadioButton).checked = true;

    PPMLVersionChangeVisibility(formatName, inVersionDropDown, inVersionLabel);
    
    HandleVPCPack(inFormatControl, inCreateVPCRadioButton, 
                  inNoStubLabel, inNoStubMsg, inStubDropDown);
    HandleDestinationSelection(inFormatControl, inFFPMQueuesTR, inNewDestinationLinkTR,
                               inNoDestinationRadioButton, inPrimaryDestinationRadioButton,
                               inSecondaryDestinationRadioButton, 
                               inPrimaryDestinationDropDown, inSecondaryDestinationDropDown,
                               inCopyAssetsCheckBox, inCopyResourcesCheckBox,
                               inDeleteOutputCheckBox, inNoCompressionRadioButton);
}

function PPMLVersionChangeVisibility(inFormatName, inVersionDropDown, inVersionLabel)
{
	if (inFormatName == 'PPML') 
	{
		document.getElementById(inVersionDropDown).style.display = 'inline';
		document.getElementById(inVersionLabel).style.display = 'inline';
    }
	else
	{
		document.getElementById(inVersionDropDown).style.display = 'none';
		document.getElementById(inVersionLabel).style.display = 'none';
    }
}

function HandleVPCPack(inFormatControl, inCreateVPCRadioButton, 
                       inNoStubLabel, inNoStubMsg, inStubDropDown)
{
    var formatControl = document.getElementById(inFormatControl);
    var formatName = formatControl.options[formatControl.selectedIndex].value;

    var VIPPPack = document.getElementById(inCreateVPCRadioButton);
    
    if (formatName == 'EPS' || formatName == 'PDFVT1')
        VIPPPack.disabled = true;
    else
        VIPPPack.disabled = false;
        
    var VIPPPackChecked = false;
    if (VIPPPack != null)
        VIPPPackChecked = VIPPPack.checked;
	if (formatName != 'VIPP' && VIPPPackChecked)
	{
	    var noStubLabel = document.getElementById(inNoStubLabel);
	    if (noStubLabel != null)
	    {
			alert(inNoStubMsg);
			VIPPPack.checked = false;
		}
	}

    var stubDropDown = document.getElementById(inStubDropDown);
	if(stubDropDown != null)
		stubDropDown.disabled = !VIPPPack.checked;	
		
}    

function HandleCompress(formatName, inCompressRadioButton,  
                        inPDFMultiSingleCheckBox)
{
	if ((formatName == 'PDF' ||  formatName == 'EPS') && inPDFMultiSingleCheckBox.checked) 
	{
		inCompressRadioButton.checked = true;
	}
}

function HandleCompressionSelection(inFormatControl, inNoCompressionRadioButton,
                                    inCreateVPCRadioButton, inCompressOutputRadioButton,
                                    inNoStubLabel, inNoStubMsg, inStubDropDown,
                                    inFFPMQueuesTR, inNewDestinationLinkTR,
                                    inNoDestinationRadioButton,
                                    inPrimaryDestinationRadioButton, inPrimaryDestinationDropDown,
                                    inSecondaryDestinationRadioButton, inSecondaryDestinationDropDown,
                                    inCopyAssetsCheckBox, inCopyResourcesCheckBox, inDeleteOutputCheckBox)
{
    HandleVPCPack(inFormatControl, inCreateVPCRadioButton, 
                  inNoStubLabel, inNoStubMsg, inStubDropDown);
              
    HandleDestinationSelection(inFormatControl, inFFPMQueuesTR, inNewDestinationLinkTR,
                                inNoDestinationRadioButton, inPrimaryDestinationRadioButton,
                                inSecondaryDestinationRadioButton, 
                                inPrimaryDestinationDropDown, inSecondaryDestinationDropDown,
                                inCopyAssetsCheckBox, inCopyResourcesCheckBox,
                                inDeleteOutputCheckBox, inNoCompressionRadioButton);                  
}

function HandleDestinationSelection(inFormatControl, inFFPMQueuesTR, inNewDestinationLinkTR,
                                    inNoDestinationRadioButton, inPrimaryDestinationRadioButton,
                                    inSecondaryDestinationRadioButton, 
                                    inPrimaryDestinationDropDown, inSecondaryDestinationDropDown,
                                    inCopyAssetsCheckBox, inCopyResourcesCheckBox,
                                    inDeleteOutputCheckBox, inNoCompressionRadioButton)
{
    var formatControl = document.getElementById(inFormatControl);
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    var primaryDestinationRadioButton = document.getElementById(inPrimaryDestinationRadioButton);
    var primaryDestinationDropDown = document.getElementById(inPrimaryDestinationDropDown);
    var secondaryDestinationRadioButton = document.getElementById(inSecondaryDestinationRadioButton);
    var secondaryDestinationDropDown = document.getElementById(inSecondaryDestinationDropDown);
    var noCompressionRadioButton = document.getElementById(inNoCompressionRadioButton);

    if (primaryDestinationDropDown == null)
        primaryDestinationRadioButton.disabled = true;
    else
        primaryDestinationRadioButton.disabled = false;
    
    if ((primaryDestinationDropDown != null) && 
        (secondaryDestinationDropDown != null) &&
        (noCompressionRadioButton.checked) &&
        ((formatName == 'VIPP') || (formatName == 'VPS') || (formatName == 'PPML')))
        secondaryDestinationRadioButton.disabled = false;
    else
        secondaryDestinationRadioButton.disabled = true;
      
    if ((secondaryDestinationRadioButton.checked) &&
	    (!noCompressionRadioButton.checked))
	    primaryDestinationRadioButton.checked = true;
	          
    ShowHideNewDestinationLink(inNewDestinationLinkTR, primaryDestinationDropDown, secondaryDestinationDropDown);      

    ShowHideFFPMQueues(inFFPMQueuesTR, 
                       primaryDestinationRadioButton, primaryDestinationDropDown, 
                       secondaryDestinationRadioButton);

    if (secondaryDestinationRadioButton.checked)
        EnableDisableSecondaryDestinationDropDown(secondaryDestinationDropDown, false);
    else
        EnableDisableSecondaryDestinationDropDown(secondaryDestinationDropDown, true);
    
    var noDestinationRadioButton = document.getElementById(inNoDestinationRadioButton);
    if ((!noDestinationRadioButton.checked) &&
        (noCompressionRadioButton.checked) &&
       ((formatName == 'VIPP') || (formatName == 'VPS') || (formatName == 'PPML')))
        EnableDisableCopyAssetsAndResources(inCopyAssetsCheckBox, inCopyResourcesCheckBox, false);
    else
        EnableDisableCopyAssetsAndResources(inCopyAssetsCheckBox, inCopyResourcesCheckBox, true);        
        
    EnableDisableDeleteOutput(noDestinationRadioButton, inDeleteOutputCheckBox);

}

function EnableDisableDeleteOutput(noDestinationRadioButton, inDeleteOutputCheckBox)
{
    var deleteOutputCheckBox = document.getElementById(inDeleteOutputCheckBox);
    if (!noDestinationRadioButton.checked)  
    {          
        if (deleteOutputCheckBox != null)
            deleteOutputCheckBox.disabled = false;
    }
    else
    {
        if (deleteOutputCheckBox != null)
            deleteOutputCheckBox.disabled = true;
    }
    if ((deleteOutputCheckBox != null) && (deleteOutputCheckBox.disabled))
        deleteOutputCheckBox.checked = false;        
}

function EnableDisableSecondaryDestinationDropDown(inSecondaryDestinationDropDown, inDisable)
{
    if (inSecondaryDestinationDropDown != null)
        inSecondaryDestinationDropDown.disabled = inDisable;  
}

function ShowHideNewDestinationLink(inNewDestinationLinkTR, inPrimaryDestinationDropDown, inSecondaryDestinationDropDown)
{
    var newDestinationLinkTR = document.getElementById(inNewDestinationLinkTR);
    if ((inPrimaryDestinationDropDown == null) || (inSecondaryDestinationDropDown == null)) 
    {
        if (newDestinationLinkTR != null)         
            ShowRow(newDestinationLinkTR);
    }
    else
    {
        if (newDestinationLinkTR != null)         
            HideRow(newDestinationLinkTR);
    }
}


function ShowHideFFPMQueues(inFFPMQueuesTR, 
                            inPrimaryDestinationRadioButton, inPrimaryDestinationDropDown, 
                            inSecondaryDestinationRadioButton)
{
    var ffpmQueuesTR = document.getElementById(inFFPMQueuesTR);        
    if ((inPrimaryDestinationRadioButton.checked) || (inSecondaryDestinationRadioButton.checked))
    {
        if (inPrimaryDestinationDropDown != null)
            inPrimaryDestinationDropDown.disabled = false;
	    if(ffpmQueuesTR != null)
	    {
            var destinationID = 0;
            if (inPrimaryDestinationDropDown != null)
                destinationID = inPrimaryDestinationDropDown.options[inPrimaryDestinationDropDown.selectedIndex].value;
		    var isFFPM = false;
		    if(destinationID.length >= 2)
			    if(destinationID.substr(destinationID.length - 2) == ";1")
				    isFFPM = true;
    			
		    if(isFFPM)
                ShowRow(ffpmQueuesTR);
		    else
        	    HideRow(ffpmQueuesTR);
	    }
    }
    else
    {
        if (inPrimaryDestinationDropDown != null)
            inPrimaryDestinationDropDown.disabled = true;
        if (ffpmQueuesTR != null)            
            HideRow(ffpmQueuesTR);
    }
}

function EnableDisableCopyAssetsAndResources(inCopyAssetsCheckBox, inCopyResourcesCheckBox, inDisable)
{
    var copyAssetsCheckBox = document.getElementById(inCopyAssetsCheckBox);
    var copyResourcesCheckBox = document.getElementById(inCopyResourcesCheckBox);
    copyAssetsCheckBox.disabled = inDisable;
    copyResourcesCheckBox.disabled = inDisable;
    if (copyAssetsCheckBox.disabled)
        copyAssetsCheckBox.checked = false;
    if (copyResourcesCheckBox.disabled)
        copyResourcesCheckBox.checked = false;
}

function ChangeFileNameEnablement(inDefaultRadioButton, 
                                  inDefaultFileNameTextBox, 
                                  inDefaultFileNameHiddenField,
                                  inAppendJobIDCheckBox,
                                  inAppendJobIDHiddenField,
                                  inFileNamingADORDropDownList, 
                                  inFileNamingADORHiddenField,
                                  inValidatorArray)
{
    disabled = !document.getElementById(inDefaultRadioButton).checked;
    var defaultFileNameTextBox  = document.getElementById(inDefaultFileNameTextBox);
    if (defaultFileNameTextBox != null)
    {
        defaultFileNameTextBox.disabled = disabled; 
        var defaultFileNameHiddenField = document.getElementById(inDefaultFileNameHiddenField);
        defaultFileNameHiddenField.value = defaultFileNameTextBox.value;
    }
    var appendJobIDCheckBox = document.getElementById(inAppendJobIDCheckBox);
    if(appendJobIDCheckBox != null)
    {
        appendJobIDCheckBox.disabled = disabled;
        document.getElementById(inAppendJobIDHiddenField).value = appendJobIDCheckBox.checked;
    }
    
    var fileNamingADORDropDownList  = document.getElementById(inFileNamingADORDropDownList);
    if (fileNamingADORDropDownList != null)
    {
        fileNamingADORDropDownList.disabled = !disabled;
        document.getElementById(inFileNamingADORHiddenField).value = fileNamingADORDropDownList.selectedIndex;
    } 
    
    ChangeValidatorEnablement(!disabled, inValidatorArray);
}

function ToggleFirstRecordNote(inNoteLabel,inPDFMultiSingleCheckBox,inFormatsDropDownList)
{

    var formatControl = document.getElementById(inFormatsDropDownList);
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    
    var shouldDisplay = !document.getElementById(inPDFMultiSingleCheckBox).checked  || ('PDF' != formatName) || ('EPS' != formatName);
    document.getElementById(inNoteLabel).style.display = shouldDisplay ? 'inline':'none';
}

function ValidateFFPMQueues(source, arguments)
{
    var ffpmQueuesTR = document.getElementById('<%= FFPMQueuesTR.ClientID %>');        
    var secondaryDestinationRadioButton = document.getElementById('<%= PrimaryAndSecondaryDestinationRadioButton.ClientID %>');
    var primaryDestinationRadioButton = document.getElementById('<%= PrimaryDestinationRadioButton.ClientID %>');    
    var primaryDestinationDropDown = document.getElementById('<%= PrimaryDestinationDropDownList.ClientID %>');    
    var ffpmQueuesDropDownList = document.getElementById('<%= FFPMQueuesDropDownList.ClientID %>');    
   
    if (((primaryDestinationRadioButton.checked) || (secondaryDestinationRadioButton.checked)) &&
        (ffpmQueuesTR != null) &&
        (primaryDestinationDropDown != null))
    {
        var destinationID = primaryDestinationDropDown.options[primaryDestinationDropDown.selectedIndex].value;
        var isFFPM = false;
	    if (destinationID.length >= 2)
		    if(destinationID.substr(destinationID.length - 2) == ";1")
			    isFFPM = true;
        if (isFFPM) 
        {
            if ((ffpmQueuesDropDownList == null) ||
                (ffpmQueuesDropDownList.options[ffpmQueuesDropDownList.selectedIndex].value == ""))
                arguments.IsValid = false;
            else
                arguments.IsValid = true;
        }
        else
            arguments.IsValid = true;
    }
    else
        arguments.IsValid = true;
}

function ValidateVIContainerAndFormat(source, arguments)
{
    var formatControl = document.getElementById('<%= FormatTypeClientID %>');
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    var createVPCRadioButton = document.getElementById('<%= CreateVPCRadioButton.ClientID %>');
    
    if (((formatName == 'VPS') || (formatName == 'VDX')) && 
        (createVPCRadioButton.checked ))
    {
        if (formatName == 'VPS')
            source['errormessage'] = source['errormessage'].replace('VDX', formatName);
        else
            source['errormessage'] = source['errormessage'].replace('VPS', formatName);                    
        arguments.IsValid = false;
    }
    else
        arguments.IsValid = true;
}

function ValidatePDFSeperateFileAndCreateVPC(source, arguments)
{
    var formatControl = document.getElementById('<%= FormatTypeClientID %>');
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    var createVPCRadioButton = document.getElementById('<%= CreateVPCRadioButton.ClientID %>');
    var pdfMultiSingleCheckBox = document.getElementById('<%= PDFMultiSingleCheckBox.ClientID %>');
    
    if ((formatName == 'PDF' || formatName == 'EPS') && (pdfMultiSingleCheckBox.checked) &&
        (createVPCRadioButton.checked ))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateSecondaryDestinationHasContent(source, arguments)
{
    var formatControl = document.getElementById('<%= FormatTypeClientID %>');
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    var secondaryDestinationRadioButton = document.getElementById('<%= PrimaryAndSecondaryDestinationRadioButton.ClientID %>');
    var copyAssetsCheckBox = document.getElementById('<%= CopyAssetsCheckBox.ClientID %>');
    var copyResourcesCheckBox = document.getElementById('<%= CopyResourcesCheckBox.ClientID %>');
    var separateReusableContentCheckBox = document.getElementById('<%= SeparateReusableContentClientID %>');
    var separateUniqueContentCheckBox = document.getElementById('<%= SeparateUniqueContentClientID %>');
    
    if (((formatName == 'VPS') || (formatName == 'VIPP')) && 
        (secondaryDestinationRadioButton.checked) &&
        (!separateReusableContentCheckBox.checked) &&
        (!separateUniqueContentCheckBox.checked) &&
        (!copyAssetsCheckBox.checked) &&
        (!copyResourcesCheckBox.checked))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function PPMLValidateSecondaryDestinationHasContent(source, arguments)
{
    var formatControl = document.getElementById('<%= FormatTypeClientID %>');
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    var secondaryDestinationRadioButton = document.getElementById('<%= PrimaryAndSecondaryDestinationRadioButton.ClientID %>');
    var copyAssetsCheckBox = document.getElementById('<%= CopyAssetsCheckBox.ClientID %>');
    var copyResourcesCheckBox = document.getElementById('<%= CopyResourcesCheckBox.ClientID %>');
    var separateReusableContentCheckBox = document.getElementById('<%= SeparateReusableContentClientID %>');
    var separateUniqueContentCheckBox = document.getElementById('<%= SeparateUniqueContentClientID %>');
    var embedPPMLResourcesCheckBox = document.getElementById('<%= EmbedPPMLResourcesClientID %>');

    if ((formatName == 'PPML') && 
        (secondaryDestinationRadioButton.checked) &&
        (embedPPMLResourcesCheckBox.checked) &&
        (!separateReusableContentCheckBox.checked) &&
        (!separateUniqueContentCheckBox.checked) &&
        (!copyAssetsCheckBox.checked) &&
        (!copyResourcesCheckBox.checked))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateCopyAssetsAndEmbed(source, arguments)
{
    var formatControl = document.getElementById('<%= FormatTypeClientID %>');
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    var secondaryDestinationRadioButton = document.getElementById('<%= PrimaryAndSecondaryDestinationRadioButton.ClientID %>');
    var primaryDestinationRadioButton = document.getElementById('<%= PrimaryDestinationRadioButton.ClientID %>');    
    var copyAssetsCheckBox = document.getElementById('<%= CopyAssetsCheckBox.ClientID %>');
    var embedAssetsCheckBox = document.getElementById('<%= EmbedAssetsClientID %>');
    
    if (((formatName == 'PPML') || (formatName == 'VIPP') || (formatName == 'VPS')) && 
        ((secondaryDestinationRadioButton.checked) || (primaryDestinationRadioButton.checked)) &&
        (copyAssetsCheckBox.checked) &&
        (embedAssetsCheckBox.checked))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateCopyResourcesAndEmbed(source, arguments)
{
    var formatControl = document.getElementById('<%= FormatTypeClientID %>');
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    var secondaryDestinationRadioButton = document.getElementById('<%= PrimaryAndSecondaryDestinationRadioButton.ClientID %>');
    var primaryDestinationRadioButton = document.getElementById('<%= PrimaryDestinationRadioButton.ClientID %>');    
    var copyResourcesCheckBox = document.getElementById('<%= CopyResourcesCheckBox.ClientID %>');
    var embedResourcesCheckBox = document.getElementById('<%= EmbedResourcesClientID %>');
    
    if (((formatName == 'PPML') || (formatName == 'VIPP') || (formatName == 'VPS')) && 
        ((secondaryDestinationRadioButton.checked) || (primaryDestinationRadioButton.checked)) &&
        (copyResourcesCheckBox.checked) &&
        (embedResourcesCheckBox.checked))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

</script>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             