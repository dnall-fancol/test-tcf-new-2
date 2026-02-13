<%@ control language="C#" autoeventwireup="true" inherits="Settings_DeliveryProviderGeneric, App_Web_deliveryprovidergeneric.ascx.f634c32f" %>

<asp:Panel ID="EditPanel" runat="server">
    <asp:table  runat="server" id="DeliveryProviderGenericTable" width="100%" BorderWidth="0" 
        cellspacing="4" cellpadding="0" style="padding-left:10px">
        <asp:TableRow>
            <asp:TableCell style="width:160px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </asp:TableCell>
            <asp:TableCell>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="240" MaxLength="255"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Please specify a valid Name."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true"></asp:RequiredFieldValidator>
            </asp:TableCell>
        </asp:TableRow>                                                                                      
    </asp:table>
</asp:Panel>