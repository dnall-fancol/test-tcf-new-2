<%@ control language="C#" autoeventwireup="true" inherits="Settings_DeliveryProviderXMPieEmailServiceEx, App_Web_deliveryproviderxmpieemailserviceex.ascx.f4add29a" %>
<%@ Register Src="DeliveryProviderExactTargetExSupport.ascx" TagName="DeliveryProviderExactTargetExSupport"
    TagPrefix="uc1" %>
<asp:Panel ID="EditPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left: 10px">
        <tr>
            <td style="width: 160px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="240" MaxLength="255"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Please specify a valid Name."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true"></asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr id="ETLicenseTR" runat="server">
            <td style="width: 160px;">
                <asp:Label ID="LicenseLabel" runat="server" CssClass="form-prompt" Text="License:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="LicenseTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <asp:Label ID="lblLicenseKey" runat="server" CssClass="formtext" Visible="false"></asp:Label>
                <asp:HiddenField ID="PasswordString" runat="server" ClientIDMode="Static" />
                <asp:HiddenField ID="SSHKeyPasswordString" runat="server" ClientIDMode="Static" />
                <asp:HiddenField ID="EndpointAddressURI" runat="server" ClientIDMode="Static" />
                <asp:HiddenField ID="FTPURL" runat="server" ClientIDMode="Static" />
                <asp:RequiredFieldValidator ControlToValidate="LicenseTextBox" ErrorMessage="Please specify a valid License."
                    ID="LicenseRequiredFieldValidator" Display="None" runat="server"></asp:RequiredFieldValidator>
            </td>
        </tr>
    </table>
    <br />
    <hr />
    <br />
    <div id="SecureFTPSettingBtn">
    </div>
    <div class="form-prompt">
        Secure FTP Settings<br />
    </div>
    <div id="SecureFTPSettingDiv">
        <asp:RadioButtonList ID="SFTPUseKeyRadioButtonList" runat="server" ClientIDMode="Static">
            <asp:ListItem Selected="True" Value="SFTPUseDefaultKey">Use Default Key</asp:ListItem>
            <asp:ListItem Value="SFTPUseCustomKey">Custom</asp:ListItem>
        </asp:RadioButtonList>
        <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left: 10px">
            <tr class="alignTop">
                <td style="width: 10px;">
                </td>
                <td style="width: 240px;">
                    <asp:Label ID="LabelSFTPOpenSSHKey" runat="server" CssClass="form-prompt" Text="SSH Key:"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="SFTPOpenSSHKeyTextBox" runat="server" CssClass="formtext" Width="240px"
                        Height="82px" TextMode="MultiLine" ClientIDMode="Static"></asp:TextBox>
                </td>
            </tr>
            <tr>
                <td style="width: 10px;">
                </td>
                <td style="width: 240px;">
                    <asp:Label ID="LabelSFTPPrivateKeyPassphrase" runat="server" CssClass="form-prompt"
                        Text="Key passphrase:"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="SFTPPrivateKeyPassphraseTextBox" runat="server" CssClass="formtext"
                        Width="240" TextMode="Password" ClientIDMode="Static"></asp:TextBox>
                    <span id="SFTPPrivateKeyPassphraseStatus" class="UserPasswordCheckStatusUnknown">&nbsp;&nbsp;&nbsp;&nbsp;</span>
                </td>
            </tr>
        </table>
    </div>
    <br />
    <br />
    <asp:PlaceHolder ID="DeliveryProviderSupportPlaceHolder" runat="server"></asp:PlaceHolder>
    <script language="JavaScript" type="text/javascript">
        $(function ()
        {
            $("#SecureFTPSettingBtn").addClass("SecureFTPSettingBtnExpand");
            $("#SecureFTPSettingDiv").hide();
            $("#SecureFTPSettingBtn").click(function ()
            {
                if ($(this).hasClass("SecureFTPSettingBtnCollepse"))
                {
                    $(this).removeClass("SecureFTPSettingBtnCollepse");
                    $(this).addClass("SecureFTPSettingBtnExpand");
                    $("#SecureFTPSettingDiv").hide();
                }
                else
                {
                    $(this).addClass("SecureFTPSettingBtnCollepse");
                    $(this).removeClass("SecureFTPSettingBtnExpand");
                    $("#SecureFTPSettingDiv").show();
                }
            });
        });
    </script>
</asp:Panel>
