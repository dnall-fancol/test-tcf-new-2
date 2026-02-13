<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="Tracking_TouchPointEdit, App_Web_touchpointedit.aspx.f616a23e" stylesheettheme="Default" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
    <xmpie:TopBlueDiv ID="TouchPointTopBlueDiv" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div  >
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px;">
        <asp:Panel runat="server" ID="EditTouchPointOptions" Visible="true">
        <tr>
            <td colspan="2">
                <br /><asp:RadioButton ID="SelectExistingRadioButton" runat="server" Text="Select existing:"
                   CssClass="form-prompt" GroupName="EditTouchPointOptions" Width="130"/>
                <asp:DropDownList ID="TouchPointDropDownList" runat="server" CssClass="formtext" Width="230">
                </asp:DropDownList>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <asp:RadioButton ID="CreateNewRadioButton" runat="server" Text="Create new:"
                   CssClass="form-prompt" GroupName="EditTouchPointOptions"/>
            </td>
        </tr>
        </asp:Panel>
        <tr>
            <td>
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" 
                   Text='Name:<font color="red">*</font>' Width="100"
                   style="padding-left:20px;"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="230" MaxLength="50"></asp:TextBox>
                <asp:CustomValidator ID="NameCustomValidator" runat="server" 
                      ErrorMessage="Please specify a valid Touchpoint Name." 
                      ClientValidationFunction="ValidateTouchPointName" ControlToValidate="NameTextBox" Display="None"
                      OnServerValidate="TouchPointNameCustomValidator_ServerValidate" ValidateEmptyText="True">
                </asp:CustomValidator>
            </td>
        </tr>
        <tr>
            <td valign="top">
                <asp:Label ID="DescriptionLabel" runat="server" CssClass="form-prompt" 
                  Text="Description:" style="padding-left:20px;"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="DescriptionTextBox" runat="server" CssClass="formtext" 
                  TextMode="MultiLine" Rows="5" style="overflow:auto;" Width="230"></asp:TextBox>
                <asp:Label ID="Label1" runat="server"></asp:Label>
            </td>
        </tr>
    </table>
    </div>

<script language="javascript" type="text/javascript">

function ValidateTouchPointName(source, arguments)
{
    var touchPointNameTextBox = document.getElementById('<%= NameTextBox.ClientID %>');
    var selectExistingRadioButton = document.getElementById('<%= SelectExistingRadioButton.ClientID %>');
    
    if (selectExistingRadioButton!= null && selectExistingRadioButton.checked)
        arguments.IsValid = true;
    else 
    {
        if (touchPointNameTextBox.value.replace(/\s*/g,"") == "")
            arguments.IsValid = false;
        else
            arguments.IsValid = true;
   }
}

function ChangeTouchPointEnablement(inNameControlArray, inDescriptionControlArray)
{                   
    var selectExistingRadioButton = document.getElementById('<%= SelectExistingRadioButton.ClientID %>');   
    if (selectExistingRadioButton != null)
    {
        disabled = selectExistingRadioButton.checked;           
        ChangeEnablement(disabled, inNameControlArray);
        ChangeEnablement(disabled, inDescriptionControlArray);  
    } 
    else 
    {
        var nameLabel = document.getElementById('<%= NameLabel.ClientID %>');  
        var descriptionLabel = document.getElementById('<%= DescriptionLabel.ClientID %>'); 
        var nameTextBox = document.getElementById('<%= NameTextBox.ClientID %>');  
        var descriptionTextBox = document.getElementById('<%= DescriptionTextBox.ClientID %>'); 
        if (nameLabel != null && descriptionLabel != null)
        {
            nameLabel.style.padding = '20px 0px 0px 0px';
            descriptionLabel.style.padding = '5px 0px 0px 0px';
        }
        if (nameTextBox != null && descriptionTextBox != null)
        {
            nameTextBox.style.margin = '20px 0px 0px 0px';
            descriptionTextBox.style.margin = '5px 0px 0px 0px';
        }
    }
}

addOnloadEvent(OnLoadTouchPoint);

</script>
    
</asp:Content>

