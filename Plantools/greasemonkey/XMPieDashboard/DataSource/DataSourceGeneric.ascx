<%@ control language="C#" autoeventwireup="true" inherits="DataSource_DataSourceGeneric, App_Web_datasourcegeneric.ascx.82cb3b16" %>
<asp:Panel ID="EditPanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr>
            <td style="width:150px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Data Source Name:<font color='red'>*</font>"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Data Source Name must be entered."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px;" valign="top">
                <asp:Label ID="ConnectionStringLabel" runat="server" CssClass="form-prompt" Text="Connection String:<font color='red'>*</font>"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="ConnectionStringTextBox" runat="server" CssClass="formtext" width="400" TextMode="MultiLine" Rows="5" style="overflow:auto;"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="ConnectionStringTextBox" ErrorMessage="Connection String must be entered."
                    ID="ConnectionStringRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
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
            <td style="width:150px" valign="top">
                <asp:Label ID="ConnectionStringTitleLabel" runat="server" CssClass="form-prompt" Text="Connection String:" Width="150px"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="ConnectionStringValueLabel" runat="server" CssClass="formtext" TextMode="MultiLine" Rows="5" BorderWidth="0px" BorderStyle="None" ReadOnly="True" Width="400px" style="overflow:auto;"></asp:TextBox>
             </td>
        </tr>
    </table>
</asp:Panel>