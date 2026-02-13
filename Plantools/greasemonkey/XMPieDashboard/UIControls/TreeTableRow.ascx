<%@ control language="C#" autoeventwireup="true" inherits="UIControls_TreeTableRow, App_Web_treetablerow.ascx.ccb98de5" %>
<asp:TableRow id="aRow" CssClass="NonSelectedLine" runat="server"> 
    <asp:TableCell CssClass="listtext" style="width:16"><img runat="server" id="TreeImage" src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></asp:TableCell>
    <asp:TableCell CssClass="listtext" style="width:24"><img runat="server" style="border-width:0" id="NodeImage" src="" width="24" height="22" alt=""/></asp:TableCell>
    <asp:TableCell CssClass="listtext"><asp:HyperLink ID="rowHyperLink" runat="server" NavigateUrl="" Text=""></asp:HyperLink></asp:TableCell>
</asp:TableRow>