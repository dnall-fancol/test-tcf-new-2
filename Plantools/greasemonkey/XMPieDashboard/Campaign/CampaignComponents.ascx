<%@ control language="C#" autoeventwireup="true" inherits="Campaign_CampaignComponents, App_Web_campaigncomponents.ascx.c1567390" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
    <xmpie:TopBlueDiv ID="ComponentsTopBlueDiv" runat="server" />
    <div id="LeftDiv" style="height:100%;overflow:auto"> 
    <table width="100%" cellspacing="0" cellpadding="0" class="treetop-normal"> 
      <col width="26px"/><col width="*" />
      <tr> 
        <td><img style="border-width:0" src="/XMPieDashboard/Images/ListIcons/list-campaign.png" alt=""/></td>
        <td class="FilterText" ><asp:Label ID="CampaignNameLabel" runat="server"></asp:Label></td>
      </tr>
    </table>
 	<table width="100%" cellspacing="0" cellpadding="0" id="table1">
 	  <col width="18px"/><col width="28px"/><col width="*"/>
      <tr id="PlanRow" class="NonSelectedLine" runat="server">
        <td><img src="/XMPieDashboard/Images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></td>
        <td><img style="border-width:0" id="itemIcon1" src="/XMPieDashboard/Images/CampaignComponents/plans.gif" width="24" height="22" alt=""/></td>
        <td class="FilterText"><asp:HyperLink ID="PlanHyperLink" runat="server" NavigateUrl="" Text="Plan"></asp:HyperLink></td>
      </tr>
      <tr id="DataSourceRow" class="NonSelectedLine" runat="server"> 
        <td><img src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></td>
        <td><img style="border-width:0" id="itemIcon2" src="/XMPieDashboard/images/CampaignComponents/data.gif" width="24" height="22" alt=""/></td>
        <td class="FilterText"><asp:HyperLink ID="DataSourceHyperLink" runat="server" NavigateUrl="" Text="Data Sources"></asp:HyperLink></td>
      </tr>
      <tr id="AssetSourceRow" class="NonSelectedLine" runat="server"> 
        <td><img src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></td>
        <td><img style="border-width:0" id="itemIcon3" src="/XMPieDashboard/images/CampaignComponents/assets.gif" width="24" height="22" alt=""/></td>
        <td class="FilterText"><asp:HyperLink ID="AssetSourceHyperLink" runat="server" NavigateUrl="" Text="Asset Sources"></asp:HyperLink></td>
      </tr>
      <tr id="FontRow" class="NonSelectedLine" runat="server"> 
        <td><img src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></td>
        <td><img style="border-width:0" id="itemIcon4" src="/XMPieDashboard/images/CampaignComponents/fonts.gif" width="24" height="22" alt=""/></td>
        <td class="FilterText"><asp:HyperLink ID="FontsHyperLink" runat="server" NavigateUrl="" Text="Fonts"></asp:HyperLink></td>
      </tr>
      <tr id="DocumentRow" class="NonSelectedLine" runat="server">
        <td class="FilterText"><img runat="Server" id="DocumentTreeImage" src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></td>
        <td class="FilterText"><img style="border-width:0" id="itemIcon5" src="/XMPieDashboard/images/CampaignComponents/documents.gif" width="24" height="22" alt=""/></td>
        <td class="FilterText"><asp:HyperLink ID="DocumentHyperLink" runat="server" NavigateUrl="" Text="Documents"></asp:HyperLink></td>
      </tr>
      <tr id="PortRow" class="NonSelectedLine" runat="server"> 
        <td class="FilterText"><img runat="Server" id="PortTreeImage" src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></td>
        <td class="FilterText"><img style="border-width:0" id="itemIcon6" src="/XMPieDashboard/images/CampaignComponents/port.gif" width="22" height="18" alt=""/></td>
        <td class="FilterText"><asp:HyperLink ID="PortHyperLink" runat="server" NavigateUrl="" Text="Ports"></asp:HyperLink></td>
      </tr>   
      <tr id="EmailMarketingRow" class="NonSelectedLine" runat="server">
        <td class="FilterText"><img src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></td>
        <td class="FilterText"><img style="border-width:0" id="itemIcon7" src="/XMPieDashboard/images/CampaignComponents/email.gif" width="22" height="18" alt=""/></td>
        <td class="FilterText"><asp:HyperLink ID="EmailMarketingHyperLink" runat="server" NavigateUrl="" Text="Email"></asp:HyperLink></td>
      </tr>   
      <tr id="TrackingRow" class="NonSelectedLine" runat="server">
        <td class="FilterText"><img src="/XMPieDashboard/images/CampaignComponents/file-tree-lastbranch.gif" width="16" height="22" alt=""/></td>
        <td class="FilterText"><img style="border-width:0" id="itemIcon8" src="/XMPieDashboard/images/CampaignComponents/tracking.gif" width="20" height="13" alt=""/></td>
        <td class="FilterText"><asp:HyperLink ID="TrackingHyperLink" runat="server" NavigateUrl="" Text="Tracking"></asp:HyperLink></td>
      </tr> 
    </table>
</div>