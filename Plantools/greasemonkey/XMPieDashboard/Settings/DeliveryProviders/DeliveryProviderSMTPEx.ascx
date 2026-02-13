<%@ control language="C#" autoeventwireup="true" inherits="Settings_DeliveryProviderSMTPEx, App_Web_deliveryprovidersmtpex.ascx.f4add29a" %>
<asp:Panel ID="EditPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr>
            <td style="width:165px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="240" MaxLength="255"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Please specify a valid Name."
                    ID="NameRequiredFieldValidator" Display="None" runat="server"></asp:RequiredFieldValidator>
            </td>
        </tr>
       <tr>
            <td style="width:165px;">
                <asp:Label ID="AddressLabel" runat="server" CssClass="form-prompt" Text="SMTP Server Address:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="AddressTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <asp:CustomValidator ID="AddressCustomValidator" runat="server" ControlToValidate="AddressTextBox"
                    ErrorMessage="Please specify a valid SMTP Server Address." ClientValidationFunction="validateAddress"
                    Display="None" ValidateEmptyText="true">
                </asp:CustomValidator>
            </td>
        </tr>
       <tr>
            <td style="width:165px;">
                <asp:Label ID="PortLabel" runat="server" CssClass="form-prompt" Text="Port:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="SMTPPortTextBox" runat="server" CssClass="formtext" Width="50"></asp:TextBox>
                <asp:RequiredFieldValidator ID="PortRequiredFieldValidator" runat="server" ErrorMessage="Please specify a valid Port number (1-65535)." ControlToValidate="SMTPPortTextBox" Display="None"></asp:RequiredFieldValidator>
                <asp:RangeValidator ID="PortRangeValidator" runat="server" ErrorMessage="Please specify a valid Port number (1-65535)." ControlToValidate="SMTPPortTextBox" Display="None" MaximumValue="65535" MinimumValue="1" Type="Integer"></asp:RangeValidator>
            </td>
        </tr>
        <tr>
            <td style="width:165px;">
                <asp:Label ID="TimeoutLabel" runat="server" CssClass="form-prompt" Text="Timeout:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="TimeoutTextBox" runat="server" CssClass="formtext" Width="50"></asp:TextBox>
                <asp:Label ID="SecondsLabel" runat="server" Text="seconds" CssClass="formtext"></asp:Label>
                <asp:RequiredFieldValidator ID="TimeoutRequiredFieldValidator" runat="server" ErrorMessage="Please specify a valid Timeout (10-600)." ControlToValidate="TimeoutTextBox" Display="None"></asp:RequiredFieldValidator>
                <asp:RangeValidator ID="TimeoutRangeValidator" runat="server" ErrorMessage="Please specify a valid Timeout (10-600)." ControlToValidate="TimeoutTextBox" Display="None" MaximumValue="600" MinimumValue="10" Type="Integer"></asp:RangeValidator>
            </td>
        </tr>        
       <tr>
            <td colspan="2">
                <asp:CheckBox ID="AuthenticationCheckBox" runat="server" />
                <asp:Label ID="AuthenticationLabel" runat="server" CssClass="form-prompt" Text="Authentication Required"></asp:Label>
            </td>
        </tr>                              
       <tr >
            <td style="width:165px;padding-left:20px">
                <asp:Label ID="SMTPLoginLabel" runat="server" CssClass="form-prompt" Text="Login:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="SMTPLoginTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <asp:CustomValidator ID="SMTPLoginCustomValidator" runat="server" 
                    ErrorMessage="Please specify a valid Login." ClientValidationFunction="ValidateLogin"
                    ControlToValidate="SMTPLoginTextBox" Display="None" ValidateEmptyText="True">
                </asp:CustomValidator>
            </td>
        </tr>
       <tr>
            <td style="width:165px;padding-left:20px">
                <asp:Label ID="SMTPPasswordLabel" runat="server" CssClass="form-prompt" Text="Password:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="SMTPPasswordTextBox" runat="server" CssClass="formtext" Width="240" TextMode="Password"></asp:TextBox>
                <asp:CustomValidator ID="SMTPPasswordCustomValidator" runat="server" 
                    ErrorMessage="Please specify a valid Password." ClientValidationFunction="ValidatePassword" 
                    ControlToValidate="SMTPPasswordTextBox" Display="None" ValidateEmptyText="True">
                </asp:CustomValidator>
            </td>
        </tr>                                                        
                                                         
    </table>
</asp:Panel>

<script language="javascript" type="text/javascript">

addOnloadEvent(OnLoadDestination);

function ChangeAuthenticationEnablement(inAuthenticationCheckBox, inLoginControlArray, inPasswordControlArray)
{
    var authenticationCheckBox = document.getElementById(inAuthenticationCheckBox);
    if (authenticationCheckBox != null)
    {
        disabled = authenticationCheckBox.checked;
        ChangeEnablement(!disabled, inLoginControlArray);
        ChangeEnablement(!disabled, inPasswordControlArray); 
    }
}

function validateAddress(source, arguments)
{
    var addressTextBox = document.getElementById('<%= AddressTextBox.ClientID %>');
    
    if (addressTextBox != null)
    {
        var reg = /\s/;
        var addressValue = addressTextBox.value.trim();
        if (addressValue == "" || reg.test(addressValue))
            arguments.IsValid = false;
        else 
        {
            arguments.IsValid = true;
        }      
    }
}

function ValidateLogin(source, arguments)
{
    var authenticationCheckBox = document.getElementById('<%= AuthenticationCheckBox.ClientID %>');
    var loginTextBox = document.getElementById('<%= SMTPLoginTextBox.ClientID %>');
    
    if (authenticationCheckBox.checked)
    {
        var reg = /\s/;
        var loginValue = loginTextBox.value.trim();
        if (loginValue == "" || reg.test(loginValue))
            arguments.IsValid = false;
        else
            arguments.IsValid = true;
    }
    else
        arguments.IsValid = true;
}

function ValidatePassword(source, arguments)
{
    var authenticationCheckBox = document.getElementById('<%= AuthenticationCheckBox.ClientID %>');
    var passwordTextBox = document.getElementById('<%= SMTPPasswordTextBox.ClientID %>');
    
    if (authenticationCheckBox.checked)
    {
        var reg = /\s/;
        var passwordValue = passwordTextBox.value.trim();
        if (passwordValue == "" || reg.test(passwordValue))
            arguments.IsValid = false;
        else
            arguments.IsValid = true;
    }
    else
        arguments.IsValid = true;
}

</script>