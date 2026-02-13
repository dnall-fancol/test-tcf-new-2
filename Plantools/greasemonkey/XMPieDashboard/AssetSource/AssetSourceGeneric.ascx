<%@ control language="C#" autoeventwireup="true" inherits="AssetSource_AssetSourceGeneric, App_Web_assetsourcegeneric.ascx.b7550bbe" %>

<asp:Panel ID="EditPanel" runat="server">
    <asp:table runat="server" id="AssetSourceGenericTable" width="100%" BorderWidth="0" 
        cellspacing="4" cellpadding="0" style="padding-left:10px;">
        <asp:TableRow>
            <asp:TableCell style="width:120px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </asp:TableCell>
            <asp:TableCell>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Asset Source Name must be entered."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true"></asp:RequiredFieldValidator>
            </asp:TableCell> 
        </asp:TableRow>                                                                                  
    </asp:table>
</asp:Panel>
