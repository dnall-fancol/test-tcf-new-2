<%@ control language="C#" autoeventwireup="true" inherits="Document_DocumentDetailsURL, App_Web_documentdetailsurl.ascx.49b3123a" %>
<asp:Panel ID="ViewPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td class="formdivider" colspan="2">&nbsp;</td>
        </tr>    
        <tr>
            <td style="width:150px">
                <asp:Label ID="UrlTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="URL:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="UrlViewLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
       <tr runat="server" ID="BaseURLTR">
            <td style="width:150px">
                <asp:Label ID="BaseUrlTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Base URL:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="BaseUrlViewLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>    
       <tr>
            <td style="width:150px">
                <asp:Label ID="CharacterSetTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Character Set:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="CharacterSetViewLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>                            
    </table>
</asp:Panel>