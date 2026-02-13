<%@ page title="" language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="Settings_UserPreferences, App_Web_userpreferences.aspx.f634c32f" stylesheettheme="Default" %>

 <%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>
 
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../ServerSettings/ServerSettingsComponents.ascx" TagName="ServerSettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="SettingsComponents.ascx" TagName="SettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:SettingsComponents id="SettingsComponentList" runat="server" Visible="false">
    </xmpie:SettingsComponents>
    <xmpie:ServerSettingsComponents id="ServerSettingsComponentsList" runat="server" Visible="false">
    </xmpie:ServerSettingsComponents>
</asp:Content>

<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv"> 
        <xmpie:StatusBar ID="StatusBar1" runat="server" />   
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
        <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-top:2px;">
            <tr>
                <td style="width:160px;">
                    <span class="form-prompt">Measurement Units:</span>
                </td>
                <td>
                    <asp:DropDownList ID="ddlMeasurementUnit" runat="server" CssClass="formtext">
                    </asp:DropDownList>
                </td>
            </tr>
            </table>
        <asp:Panel ID="PanelMonitorTools" runat="server">
        <br />
       <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-top:2px;">

            <tr class="alignTop">
                <td style="width:160px;">
                    <span class="form-prompt">Enable monitoring tools:</span>
                </td>
                <td >
                    <asp:RadioButtonList ID="RadioButtonListMonitoringToolsEnable" runat="server" CssClass="formtext">
                        <asp:ListItem Value="0">Admin only</asp:ListItem>
                        <asp:ListItem Value="1">All Users</asp:ListItem>
                    </asp:RadioButtonList>

                </td>
            </tr>
        </table>

        </asp:Panel>
    </div>
</asp:Content>

