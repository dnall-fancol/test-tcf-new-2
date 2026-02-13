<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionPrintCopies, App_Web_productionprintcopies.ascx.cbb1f105" %>
<div id="CopiesVisibilityDiv" runat="server" class="ProductionSectionPadding">
<asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
<div id="CopiesTitlePanel" runat="server" class="ProductionSectionTitle">
	<img id="CopiesImage" src="/XMPieDashboard/images/plus.gif" alt="" runat="server" style="vertical-align:middle"/>
	<asp:Label ID="CopiesTitleLabel" runat="server" Text="Copies" CssClass="SectionTitle"></asp:Label>
</div>
<div id="CopiesPanel" runat="server" class="ProductionSectionClosed" style="display:none">
    <table border="0" cellspacing="4" cellpadding="0">
       <tr valign="middle"> 
            <td colspan="3">
                <asp:Label id="CopiesLabel" Text="Copies per Record:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
        </tr>
        <tr valign="middle" style="padding-left:10px"> 
            <td>
                <asp:RadioButton ID="RepeatEachRecordRadioButton" runat="server" CssClass="form-prompt" 
                                 Text="Number of copies:" GroupName="CopiesNum"/>
            </td>
            <td>
                <asp:TextBox ID="RecordRepeatNumTextBox" runat="server" CssClass="formtext" Width="50"></asp:TextBox>
                <asp:HiddenField runat="server" ID="RecordRepeatNumHiddenField" />
                <asp:RequiredFieldValidator ControlToValidate="RecordRepeatNumTextBox" 
                    ErrorMessage="Please enter a positive integer value for the number of copies." Enabled="false"
                    ID="RecordRepeatNumRequiredFieldValidator" Display="None" runat="server">
                </asp:RequiredFieldValidator>                
                <asp:RangeValidator ID="RecordRepeatNumCompareValidator" runat="server" ControlToValidate="RecordRepeatNumTextBox"
                    ErrorMessage="Please enter a number between 1 and 30000 for the 'Number of copies' value." Display="None"
                    MinimumValue="1" MaximumValue="30000" Type="Integer" Enabled="false">
                </asp:RangeValidator>
                <asp:CustomValidator ID="PDFMultiSingleCopyCustomValidator" runat="server" Display="None" 
                    ErrorMessage="Multiple copies are not supported with the 'Separate file for each record' feature. Set the number of copies to 1, or uncheck 'Separate file for each record'."
                    Enabled="false" ControlToValidate="RecordRepeatNumTextBox" ClientValidationFunction="ValidatePDFMultiSingleCopy"></asp:CustomValidator>
            </td> 
        </tr>
        <tr valign="middle" style="padding-left:10px"> 
            <td>
                 <asp:RadioButton ID="RepeatPlanValueRadioButton" runat="server" CssClass="form-prompt" 
                                 Text="Based on value of:" GroupName="CopiesNum"/>
		    </td>
            <td>
                <asp:DropDownList ID="RepeatPlanVarNameDropDownList" runat="server" CssClass="formtext">
                </asp:DropDownList>
                <i><asp:Label id="NoPlanVarLabel" runat="server" CssClass="formtext" Text="No text ADORs are defined in the plan file." Visible="false"></asp:Label></i>
		    </td>        
	    </tr>		
    </table>
</div>
</div>
<script language="javascript" type="text/javascript">
function CopiesDivChangeVisibility(formatName, inCopiesDiv)
{
	if(formatName == 'PDFVT1')
		inCopiesDiv.style.display = 'none';
	else
		inCopiesDiv.style.display = 'block';
}

function ChangeCopiesEnablement(inRadioButton, inRecordRepeatNumTextBox, 
                                inRecordRepeatNumHiddenValue,
                                inRepeatPlanVarNameDropDownList, 
                                inValidatorArray)
{
    disabled = !document.getElementById(inRadioButton).checked;
    var recordRepeatNum  = document.getElementById(inRecordRepeatNumTextBox);
    if (recordRepeatNum != null)
    {
        recordRepeatNum.disabled = disabled; 
        var hiddenRecordRepeatNum = document.getElementById(inRecordRepeatNumHiddenValue);
        hiddenRecordRepeatNum.value = recordRepeatNum.value;
    }
    var repeatPlanVarNameDropDown  = document.getElementById(inRepeatPlanVarNameDropDownList);
    if (repeatPlanVarNameDropDown != null)
        repeatPlanVarNameDropDown.disabled = !disabled; 
    
    ChangeValidatorEnablement(!disabled, inValidatorArray);
}

function ValidatePDFMultiSingleCopy(source, arguments)
{
    var formatControl = document.getElementById('<%= FormatTypeClientID %>');
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    var separateContent = document.getElementById('<%= PDFMultiSingleClientID %>');
    var txtRecordRepeatNum= document.getElementById('<%= RecordRepeatNumTextBox.ClientID %>');
    
    if (!formatControl || !separateContent || !txtRecordRepeatNum)
        return;
    
    if (formatName == 'PDF' && separateContent.checked && (parseInt(txtRecordRepeatNum.value) > 1))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}
</script>