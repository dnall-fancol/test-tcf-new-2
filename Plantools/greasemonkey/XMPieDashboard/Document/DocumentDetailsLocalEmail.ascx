<%@ control language="C#" autoeventwireup="true" inherits="Document_DocumentDetailsLocalEmail, App_Web_documentdetailslocalemail.ascx.49b3123a" %>

<asp:Panel ID="ViewPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td class="formdivider" colspan="2">&nbsp;</td>
        </tr>    
        <tr>
            <td style="width:150px">
                <asp:Label ID="EmailPageTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Email Page:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="EmailPageLabel" runat="server" CssClass="formtext"></asp:Label>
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