<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="ServerSettings_PlanPartEdit, App_Web_planpartedit.aspx.5677d613" stylesheettheme="Default" %>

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
                    <asp:Label ID="DllNameTitleLabel" runat="server" CssClass="form-prompt" Text="Dll Name:"></asp:Label>
                    <span runat="server" id="dllNameRedFont" class='RedFont'>*</span>
                </td>
                <td>
                    <asp:TextBox ID="DllNameTextBox" runat="server" CssClass="formtext" Width="240" MaxLength="255"></asp:TextBox>
                    <asp:Label ID="DllNameLabel" runat="server" CssClass="formtext" Width="240"></asp:Label>
                    <asp:RequiredFieldValidator ControlToValidate="DllNameTextBox"
                        ErrorMessage="Please enter a value in Dll Name."
                        ID="DllNameRequiredFieldValidator" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                </td>
            </tr>
            <tr>
                <td style="width:160px;">
                    <asp:Label ID="FuncNameTitleLabel" runat="server" CssClass="form-prompt" Text="Function Name:"></asp:Label>
                    <span runat="server" id="funcNameRedFont" class='RedFont'>*</span>
                </td>
                <td>
                    <asp:TextBox ID="FuncNameTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                    <asp:Label ID="FuncNameLabel" runat="server" CssClass="formtext" Width="240"></asp:Label>
                    <asp:RequiredFieldValidator ControlToValidate="FuncNameTextBox"
                        ErrorMessage="Please enter a value in Function Name."
                        ID="FuncNameRequiredFieldValidator" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                </td>
            </tr>
            <tr>
                <td style="width:160px;">
                    <asp:Label ID="CacheLabel" runat="server" CssClass="form-prompt" Text="Cache:"></asp:Label>
                </td>
                <td>
                    <asp:DropDownList ID="CacheDropDownList" runat="server" CssClass="formtext">
                        <asp:ListItem>True</asp:ListItem>
                        <asp:ListItem>False</asp:ListItem>
                    </asp:DropDownList>
                </td>
            </tr>
            <tr>
                <td style="width:160px;">
                    <asp:Label ID="SyncLabel" runat="server" CssClass="form-prompt" Text="Sync:"></asp:Label>
                </td>
                <td>
                    <asp:DropDownList ID="SyncDropDownList" runat="server" CssClass="formtext">
                        <asp:ListItem>True</asp:ListItem>
                        <asp:ListItem>False</asp:ListItem>
                    </asp:DropDownList>
                </td>
            </tr>
        </table>
    </div>
</asp:Content>

