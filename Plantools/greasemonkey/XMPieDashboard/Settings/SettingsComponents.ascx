<%@ control language="C#" autoeventwireup="true" inherits="Settings_SettingsComponents, App_Web_settingscomponents.ascx.f634c32f" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>

    <uc2:TopBlueDiv ID="TopBlueDiv1" runat="server" TitleText="" />
    <div id="divSettingsComponents">
 	    <asp:table width="100%" cellspacing="0" cellpadding="0" runat="server" id="table1">
          <asp:TableRow id="DestinationRow" CssClass="NonSelectedLine" runat="server"> 
            <asp:TableCell CssClass="FilterText" style="width:40px"><img src="/XMPieDashboard/Images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
            <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="DestinationHyperLink" runat="server" NavigateUrl="">Destinations</asp:HyperLink></asp:TableCell>
          </asp:TableRow>
          <asp:TableRow id="ConfigurationRow" CssClass="NonSelectedLine" runat="server"> 
            <asp:TableCell CssClass="FilterText" style="width:40px"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
            <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="ConfigurationHyperLink" runat="server" NavigateUrl="">Configuration Files</asp:HyperLink></asp:TableCell>
          </asp:TableRow>
          <asp:TableRow id="CustomButtonRow" CssClass="NonSelectedLine" runat="server"> 
            <asp:TableCell CssClass="FilterText" style="width:40px"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
            <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="CustomButtonHyperLink" runat="server" NavigateUrl="">Custom Buttons</asp:HyperLink></asp:TableCell>
          </asp:TableRow>
          <asp:TableRow id="DeliveryProviderRow" CssClass="NonSelectedLine" runat="server"> 
            <asp:TableCell CssClass="FilterText" style="width:40px"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
            <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="DeliveryProviderHyperLink" runat="server" NavigateUrl="">Delivery Providers</asp:HyperLink></asp:TableCell>
          </asp:TableRow>
          <asp:TableRow id="PreferenceRow" CssClass="NonSelectedLine" runat="server"> 
            <asp:TableCell CssClass="FilterText" style="width:40px"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
            <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="PreferenceHyperLink" runat="server" NavigateUrl="">Preferences</asp:HyperLink></asp:TableCell>
          </asp:TableRow>
        </asp:table>
    </div>