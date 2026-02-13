<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="ServerSettings_PathLocatorEdit, App_Web_pathlocatoredit.aspx.5677d613" stylesheettheme="Default" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>
 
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
                    <asp:Label ID="PathLocatorNameTitleLabel" runat="server" Text="Name:" CssClass="form-prompt"></asp:Label>
                </td>
                <td>
                    <asp:Label ID="PathLocatorNameLabel" runat="server" CssClass="formtext"></asp:Label>
                </td>
            </tr>
            <tr>
                <td style="width:160px;">
                    <asp:Label ID="PathLocatorValueLabel" runat="server" Text="Value:" CssClass="form-prompt"></asp:Label>
                    <span runat="server" class='RedFont'>*</span>
                </td>
                <td>
                    <asp:TextBox ID="PathLocatorValueTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="PathLocatorValueTextBox"
                        ErrorMessage="Please enter a value in Path Locator Value."
                        ID="RequiredFieldValidator1" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                </td>
            </tr>
        </table>
    </div>
</asp:Content>

