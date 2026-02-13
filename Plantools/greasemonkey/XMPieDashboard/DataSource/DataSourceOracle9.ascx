<%@ control language="C#" autoeventwireup="true" inherits="DataSource_DataSourceOracle9, App_Web_datasourceoracle9.ascx.82cb3b16" %>
<asp:Panel ID="EditPanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px;">
        <tr>
            <td style="width:150px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Data Source Name:<font color='red'>*</font>"></asp:Label>
            </td>
            <td colspan="3">
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Data Source Name must be entered."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px;">
                <asp:Label ID="HostLabel" runat="server" CssClass="form-prompt" Text="Host:<font color='red'>*</font>"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="HostTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="HostTextBox" ErrorMessage="Host must be entered."
                    ID="HostRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
            <td>
                <asp:Label ID="PortLabel" runat="server" CssClass="form-prompt" Text="Port:<font color='red'>*</font>"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="OraclePortTextBox" runat="server" CssClass="form-input" Width="55"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="OraclePortTextBox" ErrorMessage="Port must be entered."
                    ID="PortRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px;">
                <asp:Label ID="SIDLabel" runat="server" CssClass="form-prompt" Text="SID:<font color='red'>*</font>"></asp:Label>
            </td>
            <td colspan="3">
                <asp:TextBox ID="SIDTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="SIDTextBox" ErrorMessage="SID must be entered."
                    ID="SIDRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px;">
                <asp:Label ID="UserLabel" runat="server" CssClass="form-prompt" Text="User:<font color='red'>*</font>"></asp:Label>
            </td>
            <td colspan="3">
                <asp:TextBox ID="UserTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="UserTextBox" ErrorMessage="User must be entered."
                    ID="UserRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr colspan="3">
            <td style="width:150px;">
                <asp:Label ID="PasswordLabel" runat="server" CssClass="form-prompt" Text="Password:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="PasswordTextBox" runat="server" CssClass="formtext" TextMode="Password"></asp:TextBox>
            </td>
        </tr>                
    </table>
            
</asp:Panel>

<asp:Panel ID="ViewPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td class="formdivider" colspan="2">&nbsp;</td>
        </tr>    
        <tr>
            <td style="width:150px">
                <asp:Label ID="HostTitleLabel" runat="server" CssClass="form-prompt" Text="Host:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="HostValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="PortTitleLabel" runat="server" CssClass="form-prompt" Text="Port:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="PortValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="SIDTitleLabel" runat="server" CssClass="form-prompt" Text="SID:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="SIDValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>        
        <tr>
            <td style="width:150px">
                <asp:Label ID="UserTitleLabel" runat="server" CssClass="form-prompt" Text="User:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="UserValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
    </table>
</asp:Panel>