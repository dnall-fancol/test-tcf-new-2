<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="ServerSettings_SheetSizeEdit, App_Web_sheetsizeedit.aspx.5677d613" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>
 
<%@ Register Assembly="XMPWebCustomControls" Namespace="XMPWebCustomControls" TagPrefix="xmp" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../ServerSettings/ServerSettingsComponents.ascx" TagName="ServerSettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:ServerSettingsComponents id="ServerSettingsComponentsList" runat="server">
    </xmpie:ServerSettingsComponents>
</asp:Content>

<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" > 
        <xmpie:StatusBar ID="StatusBar1" runat="server" />   
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
        <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-top:2px;">
            <tr>
                <td style="width:160px;">
                    <asp:Label ID="NameTitleLabel" runat="server" Text="Name:" CssClass="form-prompt"></asp:Label>
                    <span id="Span1" runat="server" class='RedFont'>*</span>
                </td>
                <td>
                    <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="160px"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="NameTextBox"
                        ErrorMessage="Please enter a value in Name."
                        ID="NameRequiredFieldValidator" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                </td>
            </tr>
            <tr>
                <td style="width:160px;">
                    <asp:Label ID="WidthLabel" runat="server" Text="Width:" CssClass="form-prompt"></asp:Label>
                    <span runat="server" class='RedFont'>*</span>
                </td>
                <td>
                    <xmp:DecimalTextBox ID="WidthTextBox" runat="server" CssClass="formtext"></xmp:DecimalTextBox>
                    <asp:Label ID="MeasurementWidthLabel" runat="server" CssClass="form-prompt"></asp:Label>
                    <asp:RequiredFieldValidator ControlToValidate="WidthTextBox"
                        ErrorMessage="Please enter a value in Width."
                        ID="WidthRequiredFieldValidator" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                    <asp:customvalidator runat="server" id="WidthIsNumberCustomValidator" display="None" 
                        clientvalidationfunction="ValidateWidthIsNumber" ControlToValidate="WidthTextBox" 
                        ErrorMessage="Please enter a positive real number in Width." />
                </td>
            </tr>
            <tr>
                <td style="width:160px;">
                    <asp:Label ID="HeightLabel" runat="server" Text="Height:" CssClass="form-prompt"></asp:Label>
                    <span id="Span2" runat="server" class='RedFont'>*</span>
                </td>
                <td>
                    <xmp:DecimalTextBox ID="HeightTextBox" runat="server" CssClass="formtext"></xmp:DecimalTextBox>
                    <asp:Label ID="MeasurementHeightLabel" runat="server" CssClass="form-prompt"></asp:Label>
                    <asp:RequiredFieldValidator ControlToValidate="HeightTextBox"
                        ErrorMessage="Please enter a value in Height."
                        ID="HeightRequiredFieldValidator" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                    <asp:customvalidator runat="server" id="HeightIsNumberCustomValidator" display="None" 
                        clientvalidationfunction="ValidateHeightIsNumber" ControlToValidate="HeightTextBox" 
                        ErrorMessage="Please enter a positive real number in Height." />
                </td>
            </tr>
        </table>
    </div>
    
    <script language="javascript" type="text/javascript">
        function ValidateWidthIsNumber(source, arguments)
        {
            var widthTextBox = document.getElementById('<%= WidthTextBox.ClientID %>');
            if (widthTextBox.value.replace(/\s*/g,"") != "")
            {
                if (isPositiveFloat(widthTextBox.value))
                    arguments.IsValid = true;
                else
                    arguments.IsValid = false;
            }
            else
            {
                arguments.IsValid = true;
            }    
        }  
        
        function ValidateHeightIsNumber(source, arguments)
        {
            var heightTextBox = document.getElementById('<%= HeightTextBox.ClientID %>');
            if (heightTextBox.value.replace(/\s*/g,"") != "")
            {
                if (isPositiveFloat(heightTextBox.value))
                    arguments.IsValid = true;
                else
                    arguments.IsValid = false;
            }
            else
            {
                arguments.IsValid = true;
            }    
        }        
    </script>
</asp:Content>

