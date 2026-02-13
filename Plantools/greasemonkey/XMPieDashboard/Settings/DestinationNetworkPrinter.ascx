<%@ control language="C#" autoeventwireup="true" inherits="Settings_DestinationNetworkPrinter, App_Web_destinationnetworkprinter.ascx.f634c32f" %>
<asp:Panel ID="EditPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr>
            <td style="width:160px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                <font color='red'>*</font>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Name must be entered."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
       <tr>
            <td style="width:160px;">
                <asp:Label ID="AddressLabel" runat="server" CssClass="form-prompt" Text="Network Printer:"></asp:Label>
                <font color='red'>*</font>
            </td>
            <td>
                <asp:DropDownList ID="AddressDropDownList" runat="server" CssClass="formtext"></asp:DropDownList>
                <asp:Label ID="NoNetworkPrinterLabel" runat="server" CssClass="formtext" Text="(No Network Printer defined.)" Visible="false"></asp:Label>
                 <asp:customvalidator runat="server" id="NetworkPrinterCustomValidator" display="None" 
                                             clientvalidationfunction="ValidateNetworkPrinter" 
                                             ErrorMessage="Network Printer must be entered.">
                 </asp:customvalidator>                
                
                <asp:RequiredFieldValidator ControlToValidate="AddressDropDownList" ErrorMessage="Network Printer must be entered."
                    ID="AddressRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
    </table>
</asp:Panel>
<script language="javascript" type="text/javascript">
function ValidateNetworkPrinter(source, arguments)
{
    var printerDropDown = document.getElementById('<%= AddressDropDownList.ClientID %>');
    if (printerDropDown == null)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}
</script>