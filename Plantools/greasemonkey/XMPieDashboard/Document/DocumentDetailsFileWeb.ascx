<%@ control language="C#" autoeventwireup="true" inherits="Document_DocumentDetailsFileWeb, App_Web_documentdetailsfileweb.ascx.49b3123a" %>
<asp:Panel ID="ViewPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td class="formdivider" colspan="2">&nbsp;</td>
        </tr>    
        <tr>
            <td style="width:150px">
                <asp:Label ID="FileNameTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="File Name:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="FileNameLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="DeployedTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Deployed:" Visible="false"></asp:Label>
            </td>
            <td>
                <asp:Label ID="DeployedLabel" runat="server" CssClass="formtext" Visible="false"></asp:Label>
             </td>
        </tr>
        <tr runat="server" ID="OnDemandURLTR">
            <td style="width:150px">
                <asp:Label ID="OnDemandURLTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="On Demand URL:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="OnDemandURLLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
    </table>
</asp:Panel>
