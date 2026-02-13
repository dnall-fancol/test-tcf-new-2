<%@ page title="" language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="Document_DocumentPlaceOnline, App_Web_documentplaceonline.aspx.49b3123a" stylesheettheme="Default" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionPrintPolicies.ascx" TagName="ProductionPrintPolicies"
    TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server">
    </xmpie:CampaignComponents>
</asp:Content>

<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" style="height:100%;overflow:auto;">
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
	    <table cellSpacing="4" cellPadding="0" border="0" style="padding-top:10px;">
	        <tr valign="middle"> 
                <td style="padding-left:15px;">
                    <span class="form-prompt">Print Format:</span>
                </td>
                <td style="padding-left:10px;">
                    <span class="formtext">PDF</span>
                </td>
            </tr>
            <tr valign="middle"> 
                <td style="padding-left:15px;">
                    <span class="form-prompt">Output File Name:</span>
                </td>
                <td style="padding-left:10px;">
                    <asp:RadioButton ID="FileNamingDefaultRadioButton" runat="server" CssClass="formtext" 
                                     Text="" GroupName="FileNaming" Checked="true"/>&nbsp;
                    <asp:TextBox ID="OutputFileNameTextBox" runat="server" CssClass="formtext" Width="250"></asp:TextBox>
                    <asp:HiddenField runat="server" ID="OutputFileNameHiddenField" />
                    <asp:RegularExpressionValidator ID="OutputFileNameRegularExpressionValidator" runat="server" 
                                ControlToValidate="OutputFileNameTextBox" Display="None"
                                ErrorMessage="An output file name cannot contain any of the following characters: '<, >, /, \, |, :, *, ?, &quot; '" 
                                ValidationExpression="[^<>/\\\|:\*\?]*" > 
                    </asp:RegularExpressionValidator>
<%--                    <asp:RequiredFieldValidator ID="OutputFileNameRequiredFieldValidator" runat="server" 
                                ControlToValidate="OutputFileNameTextBox" Display="None"
                                ErrorMessage="Output File Name must be entered."></asp:RequiredFieldValidator>--%>
                </td>           
            </tr>
            <tr valign="middle">
                <td>&nbsp;</td>
                <td style="padding-left:10px" colspan="2">
                    <asp:RadioButton ID="FileNamingADORRadioButton" runat="server" Text="" GroupName="FileNaming"/>
                    &nbsp;  
                    <asp:Label ID="ADORNamingLabel" Text="ADOR:" runat="server" CssClass="form-prompt"/>
                    <asp:DropDownList ID="FileNamingADORDropDownList" runat="server" CssClass="formtext">
                    </asp:DropDownList>
                    <asp:HiddenField runat="server" ID="FileNamingADORDropHiddenField" />
                    <i><asp:Label id="FileNamingNoTextADORsLabel" runat="server" CssClass="formtext" Text="No text ADORs are defined in the plan file." Visible="false"></asp:Label></i>
                </td>
            </tr>
            <tr valign="middle" class="JobOptions" style="padding-left:15px; padding-bottom:15px;">
                <td style="padding-left:15px;">
                    <span class="form-prompt">PDF Export Settings:</span>
                </td> 
                <td style="padding-left:10px;">
                    <asp:DropDownList ID="ddlJobOptions" runat="server" CssClass="formtext">
                    </asp:DropDownList>
                </td>
            </tr>
	    </table>
	    <xmpie:ProductionPrintPolicies ID="ProductionPrintPolicies1" runat="server" />
	</div>

<script type="text/javascript">
addOnloadEvent(OnLoadPrintProduction);

function ChangeFileNameEnablement(inDefaultRadioButton, 
                                  inDefaultFileNameTextBox, 
                                  inDefaultFileNameHiddenField,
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
    
    var fileNamingADORDropDownList  = document.getElementById(inFileNamingADORDropDownList);
    if (fileNamingADORDropDownList != null)
    {
        fileNamingADORDropDownList.disabled = !disabled;
        document.getElementById(inFileNamingADORHiddenField).value = fileNamingADORDropDownList.selectedIndex;
    } 
    
    ChangeValidatorEnablement(!disabled, inValidatorArray);
}
</script>
</asp:Content>

