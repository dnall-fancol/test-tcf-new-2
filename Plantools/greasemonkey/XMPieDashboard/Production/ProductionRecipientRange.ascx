<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionRecipientRange, App_Web_productionrecipientrange.ascx.cbb1f105" %>
<div class="ProductionSectionPadding">
<asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
<asp:Panel ID="RecipientRangeTitlePanel" runat="server" CssClass="ProductionSectionTitle">
	<img id="RecipientRangeImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle"/>
	<asp:Label ID="RecipientRangeTitleLabel" runat="server" Text="Range" CssClass="SectionTitle"></asp:Label>
</asp:Panel>
<asp:HiddenField ID="IsUProduceLEHiddenField" runat="server" value="0"/>
<asp:Panel ID="RecipientRangePanel" runat="server" CssClass="ProductionSection">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr valign="middle"> 
            <td colspan="4">
                <asp:RadioButton ID="RangeAllRadioButton" runat="server" CssClass="formtext" 
                                 Text="All" GroupName="Range"/>
            </td>
         </tr>    
        <tr valign="middle"> 
            <td>
                <asp:RadioButton ID="RangePartRadioButton" runat="server" CssClass="formtext" 
                                 Text="From:" GroupName="Range"/>
            </td>
            <td >
                <asp:TextBox ID="FromTextBox" runat="server" CssClass="formtext" Width="50px"></asp:TextBox>
                <asp:HiddenField runat="server" ID="FromHiddenField" />
                <asp:RequiredFieldValidator ControlToValidate="FromTextBox" 
                            ErrorMessage="For Range, please enter a value for the 'From' field, or choose 'All'."
                            ID="FromRequiredFieldValidator" Display="None" runat="server" Enabled="false">
                </asp:RequiredFieldValidator>
                <asp:CompareValidator ID="FromCompareValidator" runat="server" ControlToValidate="FromTextBox"
                                     ErrorMessage="Please enter a positive integer for the 'From' value." Display="None"
                                     Operator="GreaterThan" Type="Integer" ValueToCompare="0" Enabled="false">
                </asp:CompareValidator>
                <asp:CompareValidator ID="FromToCompareValidator" runat="server" 
                                     ControlToValidate="FromTextBox" ControlToCompare="ToTextBox" Display="None"
                                     ErrorMessage="The value of the 'From' field cannot be greater than that of the 'To' field." 
                                     Operator="LessThanEqual" Type="Integer" Enabled="false">
                </asp:CompareValidator>                                        
                &nbsp;<asp:Label ID="ToLabel" runat="server" Text="To:" CssClass="formtext"></asp:Label>
            </td> 
            <td>
                <asp:TextBox ID="ToTextBox" runat="server" CssClass="formtext" Width="50px"></asp:TextBox>
                <asp:HiddenField runat="server" ID="ToHiddenField" />
                <asp:RequiredFieldValidator ControlToValidate="ToTextBox" 
                            ErrorMessage="For Range, please enter a value for the 'To' field, or choose 'All'."
                            ID="ToRequiredFieldValidator" Display="None" runat="server" Enabled="false">
                </asp:RequiredFieldValidator>
                <asp:CompareValidator ID="ToCompareValidator" runat="server" ControlToValidate="ToTextBox"
                                     ErrorMessage="Please enter a positive integer for the 'To' value." Display="None"
                                     Operator="GreaterThan" Type="Integer" ValueToCompare="0" Enabled="false">
                </asp:CompareValidator>                
            </td>
        </tr>
        <tr valign="middle" id="SplitTR" runat="server" visible="false"> 
            <td colspan="2">
                <asp:CheckBox ID="SplitJobCheckBox" runat="server" Text="Split job to:" CssClass="form-prompt"/>
                <asp:TextBox ID="SplitRecordsNumTextBox" runat="server" CssClass="formtext" Width="40px"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="SplitRecordsNumTextBox" 
                            ErrorMessage="Please enter a positive integer value for the job split number."
                            ID="SplitRecordsNumRequiredFieldValidator" Display="None" runat="server" Enabled="false">
                </asp:RequiredFieldValidator>                
                <asp:CompareValidator ID="SplitRecordsNumCompareValidator" runat="server" ControlToValidate="SplitRecordsNumTextBox"
                                     ErrorMessage="Please enter a positive integer value for the job split number." Display="None"
                                     Operator="GreaterThan" Type="Integer" ValueToCompare="0" Enabled="false">
                </asp:CompareValidator>
		    </td>
            <td>
                <asp:DropDownList ID="SplitTypeDropDownList" runat="server" CssClass="formtext">
                    <asp:ListItem Value="0" Text="records per batch" ></asp:ListItem>
                    <asp:ListItem Value="1" Text="batches"></asp:ListItem>
                </asp:DropDownList>
		    </td>     
		    <td>
                <asp:CheckBox ID="cbMergeOutput" runat="server" Text="Merge Output" CssClass="form-prompt" />
                <asp:customvalidator runat="server" id="cvMergeOutputAvailability" display="None" 
                    clientvalidationfunction="ValidateMergeOutputAvailability"
                    ErrorMessage="Merge Output is available only for the VIPP Print Format. Please uncheck Merge Output or change the Print Format to VIPP.">
                </asp:customvalidator>   
		    </td>   
	    </tr>	
    </table>
</asp:Panel>
<asp:Panel ID="pnlStopEmailPreflight" runat="server" CssClass="ProductionSection" Visible="false">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px;">
        <tr valign="middle"> 
            <td>
                <asp:CheckBox ID="cbStopPreflight" runat="server" Text="Stop Preflight:" CssClass="form-prompt" Checked="false"/>
		        <span class="formtext" style="padding-left:10px;">After</span>
                <asp:TextBox ID="txtStopPreflight" runat="server" CssClass="formtext" Width="40px"></asp:TextBox>
                <span class="formtext">Recipient(s) emails failed the Preflight.</span>
                <asp:RequiredFieldValidator ControlToValidate="txtStopPreflight" 
                            ErrorMessage="Please enter a number in Stop Preflight field."
                            ID="StopPreflightRequiredFieldValidator" Display="None" runat="server" Enabled="false">
                </asp:RequiredFieldValidator>                
                <asp:CompareValidator ID="StopPreflightCompareValidator" runat="server" ControlToValidate="txtStopPreflight"
                                     ErrorMessage="Please enter a positive integer value in Stop Preflight field." Display="None"
                                     Operator="GreaterThan" Type="Integer" ValueToCompare="0" Enabled="false">
                </asp:CompareValidator>
            </td>
         </tr> 
    </table>  
</asp:Panel>
<asp:Panel ID="RecipientRangeForUProduceLEPanel" runat="server" CssClass="ProductionSection" Visible="false">
    <table border="0" cellspacing="4" cellpadding="0">
        <tr valign="middle"> 
            <td>
                <asp:Label ID="RecordNumLabel" runat="server" Text="Record No. :" CssClass="form-prompt"></asp:Label>
                <asp:TextBox ID="RecordNumTextBox" runat="server" CssClass="formtext" Width="50px"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="RecordNumTextBox" 
                    ErrorMessage="Please enter a value for 'Record No.' field."
                    ID="RecordNumRequiredFieldValidator" Display="None" runat="server" Enabled="false">
                </asp:RequiredFieldValidator>
                <asp:CompareValidator ID="RecordNumCompareValidator" runat="server" ControlToValidate="RecordNumTextBox"
                    ErrorMessage="Please enter a positive integer for 'Record No.' value." Display="None"
                    Operator="GreaterThan" Type="Integer" ValueToCompare="0" Enabled="false">
                </asp:CompareValidator>
            </td>
         </tr> 
    </table>  
</asp:Panel>
</div>

<script language="javascript" type="text/javascript">

function ChangeRangeEnablement(inRangeAllRadioButton, inControlArray, inHiddenControlArray, inValidatorArray)
{
    SaveHiddenValues(inControlArray, inHiddenControlArray);

    if (document.getElementById('<%= IsUProduceLEHiddenField.ClientID %>').value != "1")    
    {   
        disabled = document.getElementById(inRangeAllRadioButton).checked;
        ChangeEnablement(disabled, inControlArray);
        ChangeValidatorEnablement(!disabled, inValidatorArray);
    }
}

function GetMergeOutputAvailabilityErrorMessage()
{
    var mergeOutputAvailableFormats = new Array();
    var enableMergeOutputForPDF = '<%= ConfigurationManager.AppSettings["EnableMergeOutputForPDF"] %>';
    var enableMergeOutputForPS = '<%= ConfigurationManager.AppSettings["EnableMergeOutputForPS"] %>';
    var enableMergeOutputForPPML = '<%= ConfigurationManager.AppSettings["EnableMergeOutputForPPML"] %>';
    var enableMergeOutputForVPS = '<%= ConfigurationManager.AppSettings["EnableMergeOutputForVPS"] %>';
    
    var index = 0;
        
    if (enableMergeOutputForPDF == 'true')
    {
        mergeOutputAvailableFormats[index] = 'PDF';
        index++;
    }
        
    if (enableMergeOutputForPS == 'true')
    {
        mergeOutputAvailableFormats[index] = 'PS';
        index++;
    }
    
    if (enableMergeOutputForPPML == 'true')
    {
        mergeOutputAvailableFormats[index] = 'PPML';
        index++;
    }
    
    if (enableMergeOutputForVPS == 'true')
    {
        mergeOutputAvailableFormats[index] = 'VPS';
        index++;
    }
    
    if (mergeOutputAvailableFormats.length <= 0)
    {
        return 'Merge Output is available only for the VIPP Print Format. Please uncheck Merge Output or change the Print Format to VIPP.';
    }
    else
    {
        var mergeOutputAvailableFormatsStr = 'VIPP';
        for (var i = 1 ; i <= mergeOutputAvailableFormats.length ; ++i)
        {
            if (i < mergeOutputAvailableFormats.length)
            {
                mergeOutputAvailableFormatsStr += ', ';
            }
            
            if (i == mergeOutputAvailableFormats.length)
            {
                mergeOutputAvailableFormatsStr += ' and ';
            }
            
            mergeOutputAvailableFormatsStr += mergeOutputAvailableFormats[i-1];
        }
        
        return 'Merge Output is available only for ' + mergeOutputAvailableFormatsStr + ' Print Formats. Please uncheck Merge Output or change the Print Format to ' + mergeOutputAvailableFormatsStr.replace('and', 'or') + ' .';
    }
}

function ValidateMergeOutputAvailability(source, arguments)
{
    var cbSplitJob = document.getElementById('<%= SplitJobCheckBox.ClientID %>');
    var cbMergeOutput = document.getElementById('<%= cbMergeOutput.ClientID %>');
    var formatControl = document.getElementById('<%= FormatTypeClientID %>');
    var enableMergeOutputForPDF = '<%= ConfigurationManager.AppSettings["EnableMergeOutputForPDF"] %>';
    var enableMergeOutputForPS = '<%= ConfigurationManager.AppSettings["EnableMergeOutputForPS"] %>';
    var enableMergeOutputForPPML = '<%= ConfigurationManager.AppSettings["EnableMergeOutputForPPML"] %>';
    var enableMergeOutputForVPS = '<%= ConfigurationManager.AppSettings["EnableMergeOutputForVPS"] %>';
    if (!cbMergeOutput || !cbSplitJob || !formatControl)
        return;
        
    var formatName = formatControl.options[formatControl.selectedIndex].value;
    source.errormessage = GetMergeOutputAvailabilityErrorMessage();
    
    if (!cbMergeOutput.checked || !cbSplitJob.checked)
    {
        arguments.IsValid = true;
        return;
    }
    
    if (formatName == 'PDF' && enableMergeOutputForPDF != 'true')
    {
        arguments.IsValid = false;
        return;
    }
    if (formatName == 'PS' && enableMergeOutputForPS != 'true')
    {
        arguments.IsValid = false;
        return;
    }
    if (formatName == 'PPML' && enableMergeOutputForPPML != 'true')
    {
        arguments.IsValid = false;
        return;
    }
    if (formatName == 'VPS' && enableMergeOutputForVPS != 'true')
    {
        arguments.IsValid = false;
        return;
    }
    
    if (formatName != 'VIPP' && 
        formatName != 'PPML' && 
        formatName != 'PDF' && 
        formatName != 'PS' && 
        formatName != 'VPS')
    {
        arguments.IsValid = false;
        return;
    }
    else
    {
        arguments.IsValid = true;
        return;
    }
}

function <%=this.ClientID %>_ValidateBatchSize(inRecordsPerBatch, inBatchSize)
{
    var cbSplitJob = document.getElementById('<%= SplitJobCheckBox.ClientID %>');
    var ddlSplitType = document.getElementById('<%= SplitTypeDropDownList.ClientID %>');
    var txtSplitRecordsNum = document.getElementById('<%= SplitRecordsNumTextBox.ClientID %>');
    var splitType = ddlSplitType.options[ddlSplitType.selectedIndex].value;
    
    if (!cbSplitJob || !ddlSplitType || !splitType || !txtSplitRecordsNum || !cbSplitJob.checked)
        return;
    
    if (splitType == 0 && parseInt(txtSplitRecordsNum.value) < parseInt(inRecordsPerBatch))    // records per batch
        AddConfirmationMessage('You have requested a batch size of ' + txtSplitRecordsNum.value + ' records.');
    else if (splitType == 1 && parseInt(txtSplitRecordsNum.value) > parseInt(inBatchSize)) //batch size
        AddConfirmationMessage('You have requested to create ' + txtSplitRecordsNum.value + ' batches.');
}

</script>
