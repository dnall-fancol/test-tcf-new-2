<%@ control language="C#" autoeventwireup="true" inherits="ServerSettings_ServerSettingsComponents, App_Web_serversettingscomponents.ascx.5677d613" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>

<div id="LeftDivTopBlueDivContainer">
    <xmpie:TopBlueDiv ID="ComponentsTopBlueDiv" runat="server" TitleText=""  />
</div>

<asp:table width="100%" cellspacing="0" cellpadding="0" runat="server" id="table1">
    <asp:TableRow id="PathLocatorRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/Images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="PathLocatorHyperLink" runat="server" NavigateUrl="">Path Locator</asp:HyperLink></asp:TableCell>
    </asp:TableRow>
    <asp:TableRow id="ProxyServerRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="ProxyServerHyperLink" runat="server" NavigateUrl="">Proxy Server</asp:HyperLink></asp:TableCell>
    </asp:TableRow>
    <asp:TableRow id="ProxyUtilsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="ProxyUtilsHyperLink" runat="server" NavigateUrl="">RURL Proxy Utils</asp:HyperLink></asp:TableCell>
    </asp:TableRow>
    <asp:TableRow id="PlanPartsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="PlanPartsHyperLink" runat="server" NavigateUrl="">Plan Parts</asp:HyperLink></asp:TableCell>
    </asp:TableRow>
    <asp:TableRow id="GlobalCachingRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="GlobalCachingHyperLink" runat="server" NavigateUrl="">Global Caching</asp:HyperLink></asp:TableCell>
    </asp:TableRow>
    <asp:TableRow id="TemporaryFilesRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="TemporaryFilesHyperLink" runat="server" NavigateUrl="">Temporary Files</asp:HyperLink></asp:TableCell>
    </asp:TableRow>
    <asp:TableRow id="LicenseManagerRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="LicenseManagerHyperLink" runat="server" NavigateUrl="">License Manager</asp:HyperLink></asp:TableCell>
    </asp:TableRow>
    <asp:TableRow id="DeliveryProviderRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="DeliveryProviderHyperLink" runat="server" NavigateUrl="">Delivery Providers</asp:HyperLink></asp:TableCell>
    </asp:TableRow>
    <asp:TableRow id="CustomButtonRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="CustomButtonHyperLink" runat="server" NavigateUrl="">Custom Buttons</asp:HyperLink></asp:TableCell>
    </asp:TableRow>
    <asp:TableRow id="SheetSizeRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="SheetSizeHyperLink" runat="server" NavigateUrl="">Sheet Size</asp:HyperLink></asp:TableCell>
    </asp:TableRow>
    <asp:TableRow id="PreferenceRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="PreferenceHyperLink" runat="server" NavigateUrl="">Preferences</asp:HyperLink></asp:TableCell>
      </asp:TableRow>
     <asp:TableRow id="NotificationsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText" style="width:16"><img src="/XMPieDashboard/images/ListIcons/list-settings.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="NotificationsHyperLink" runat="server" NavigateUrl="">Notifications</asp:HyperLink></asp:TableCell>
      </asp:TableRow>
</asp:table>
    