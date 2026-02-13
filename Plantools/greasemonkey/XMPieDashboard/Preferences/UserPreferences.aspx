<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="Preferences_UserPreferences, App_Web_userpreferences.aspx.475a53d1" stylesheettheme="Default" %>
   
<%@ MasterType VirtualPath="~/DashboardNoHeaderMaster.master" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" >
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
        <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-top:40px;">
            <tr>
                <td style="width:160px; padding-left:10px;">    
                    <asp:Label runat="server" Text="Measurement Units:" CssClass="form-prompt"></asp:Label>
                </td>
                <td>
                    <asp:DropDownList ID="MeasurementUnitDropDownList" runat="server" CssClass="formtext">
                    </asp:DropDownList>
                </td>
            </tr>
        </table>
    </div>
    <asp:Label ID="Label1" runat="server"></asp:Label>
</asp:Content>

