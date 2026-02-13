<%@ control language="C#" autoeventwireup="true" inherits="Document_DocumentDetailsFilePrint, App_Web_documentdetailsfileprint.ascx.49b3123a" %>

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
        <tr id="PageWidthTR" runat="server">
            <td style="width:150px">
                <asp:Label ID="PageWidthTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Page Width:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="PageWidthLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr id="PageHeightTR" runat="server">
            <td style="width:150px">
                <asp:Label ID="PageHeightTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Page Height:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="PageHeightLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr id="PageNumberTR" runat="server">
            <td style="width:150px">
                <asp:Label ID="PageNumberTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Number of Pages:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="PageNumberLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr id="WebProductionStatusTR" runat="server">
            <td style="width:150px">
                <asp:Label ID="WebProductionStatusTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Web Production Status:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="WebProductionStatusLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
    </table>
</asp:Panel>