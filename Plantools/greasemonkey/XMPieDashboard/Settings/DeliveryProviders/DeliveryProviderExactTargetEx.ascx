<%@ control language="C#" autoeventwireup="true" inherits="Settings_DeliveryProviderExactTargetEx, App_Web_deliveryproviderexacttargetex.ascx.f4add29a" %>
<%@ Register Src="DeliveryProviderExactTargetExSupport.ascx" TagName="DeliveryProviderExactTargetExSupport"
    TagPrefix="uc1" %>
<asp:Panel ID="EditPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left: 10px">
        <tr>
            <td style="width: 260px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="240" MaxLength="255"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Please specify a valid Name."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true"></asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width: 260px;">
                <asp:Label ID="AccountLabel" runat="server" CssClass="form-prompt" Text="Username:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:HiddenField ID="PasswordString" runat="server" ClientIDMode="Static" />
                <asp:HiddenField ID="SSHKeyPasswordString" runat="server" ClientIDMode="Static" />
                <asp:HiddenField ID="EndpointAddressURI" runat="server" ClientIDMode="Static" />
                <asp:HiddenField ID="FTPURL" runat="server" ClientIDMode="Static" />
                <asp:TextBox ID="AccountTextBox" runat="server" CssClass="formtext" Width="240" ClientIDMode="Static"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="AccountTextBox" ErrorMessage="Please specify a valid Username."
                    ID="AccountRequiredFieldValidator" Display="None" runat="server"></asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width: 260px;">
                <asp:Label ID="PasswordLabel" runat="server" CssClass="form-prompt" Text="Password:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="PasswordTextBox" runat="server" CssClass="formtext passwordCheck"
                    ClientIDMode="Static" Width="240" TextMode="Password"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="PasswordTextBox" ErrorMessage="Please specify a valid Password."
                    ID="PasswordRequiredFieldValidator" Display="None" runat="server"></asp:RequiredFieldValidator>
                <span id="UserPasswordCheckStatus" class="UserPasswordCheckStatusUnknown">&nbsp;&nbsp;&nbsp;&nbsp;</span>
            </td>
        </tr>
        <tr>
            <td style="width: 260px;">
                <asp:Label ID="FTPUserNameLabel" runat="server" CssClass="form-prompt" Text="Secured FTP Username:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="FTPUserNameTextBox" runat="server" CssClass="formtext" ClientIDMode="Static"
                    Width="240px"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="FTPUserNameTextBox" ErrorMessage="Please specify a valid Secured FTP Username."
                    ID="RequiredFieldValidator1" Display="None" runat="server"></asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width: 240px;">
                <asp:Label ID="FTPPasswordLabel" runat="server" CssClass="form-prompt" Text="Secured FTP Password:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="FTPPasswordTextBox" runat="server" CssClass="formtext" Width="240px"
                    TextMode="Password" ClientIDMode="Static"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="FTPPasswordTextBox" ErrorMessage="Please specify a valid Secured FTP Password."
                    ID="RequiredFieldValidator2" Display="None" runat="server"></asp:RequiredFieldValidator>
                <span id="UserPasswordCheckStatusFTP" class="UserPasswordCheckStatusUnknown">&nbsp;&nbsp;&nbsp;&nbsp;</span>
            </td>
        </tr>
    </table>
    <br />
    <hr />
    <br />
    <div id="SecureFTPSettingBtn">
    </div>
    <div id="SecureFTPLabel" class="form-prompt">Secure FTP Settings<br />
    </div>
    <div id="SecureFTPSettingDiv">
        <asp:RadioButtonList ID="SFTPUseKeyRadioButtonList" runat="server" ClientIDMode="Static">
            <asp:ListItem Selected="True" Value="SFTPUseDefaultKey">Use Default Key</asp:ListItem>
            <asp:ListItem Value="SFTPUseCustomKey">Custom</asp:ListItem>
        </asp:RadioButtonList>
        <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left: 30px">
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
        var oldPassword;
        var oldFTPPassword;
        var typingTimerFTP;
        var typingTimer;
        var doneTypingInterval = 3000;  //time in ms, 3 second for example 

        function CheckExactTarget()
        {
            $("#UserPasswordCheckStatus").hide();
            clearTimeout(typingTimer);
            if (($("#PasswordTextBox").val() && $("#AccountTextBox").val()) && (($("#PasswordTextBox").val() != $("#PasswordString").val())))
            {
                var endpointAddressURI;
                // if support div open use endpointAddressURI from the textbox otherwise from the hidden field
                if ($("#EndpointAddressURITextBox").Length > 1)
                    endpointAddressURI = $("#EndpointAddressURITextBox").val();
                else
                    endpointAddressURI = $("#EndpointAddressURI").val();

                $.ajax({
                    type: "POST",
                    url: "DeliveryProviders/DeliveryProviderExactTargetExWebMethods.aspx/ValidateExactTargetLogin",
                    data: "{'user':'" + $("#AccountTextBox").val() + "', 'pwd':'" + $("#PasswordTextBox").val() + "'}",
                    contentType: "application/json; charset=utf-8",
                    dataType: "json",
                    error: function (xhr, status, error)
                    {
                        // if we want to get the error from the server, we should
                        // change the web config - customErrors mode="Off" 
                        //var err = eval("(" + xhr.responseText + ")");
                        //alert(err.Message);
                        $("#UserPasswordCheckStatus").addClass("UserPasswordCheckStatusFail");
                        var err = eval("(" + xhr.responseText + ")");
                        $("#UserPasswordCheckStatus").attr('title', err.Message);
                        $("#UserPasswordCheckStatus").show();

                    },
                    success: function (msg)
                    {
                        if (msg.d == true)
                        {
                            $("#UserPasswordCheckStatus").removeClass("UserPasswordCheckStatusFail");
                            $("#UserPasswordCheckStatus").removeClass("UserPasswordCheckStatusUnknown");
                            $("#UserPasswordCheckStatus").addClass("UserPasswordCheckStatusSuccess");
                        }
                        else
                        {
                            $("#UserPasswordCheckStatus").removeClass("UserPasswordCheckStatusUnknown");
                            $("#UserPasswordCheckStatus").removeClass("UserPasswordCheckStatusSuccess");
                            $("#UserPasswordCheckStatus").addClass("UserPasswordCheckStatusFail");
                        }
                        $("#UserPasswordCheckStatus").show();
                    }
                });
            }
        }

        // can be deleted - supports ftp and not sftp
        function CheckFTP()
        {
                var ftpURL;
                // if support div open use endpointAddressURI from the textbox otherwise from the hidden field
                if ($("#FTPURLTextBox").Length > 1)
                    ftpURL = $("#FTPURLTextBox").val();
                else
                    ftpURL = $("#FTPURL").val();


            clearTimeout(typingTimerFTP);
            if (($("#FTPPasswordTextBox").val() && $("#FTPPasswordTextBox").val()) && (($("#FTPPasswordTextBox").val() != $("#PasswordString").val())))
            {
                $.ajax({
                    type: "POST",
                    url: "DeliveryProviders/DeliveryProviderExactTargetExWebMethods.aspx/ValidateExactTargetLoginFTP",
                    data: "{'ftpURL':'" + ftpURL + "', 'user':'" + $("#FTPUserNameTextBox").val() + "', 'pwd':'" + $("#FTPPasswordTextBox").val() + "'}",
                    contentType: "application/json; charset=utf-8",
                    dataType: "json",
                    error: function (xhr, status, error)
                    {
                        // if we want to get the error from the server, we should
                        // change the web config - customErrors mode="Off" 
                        //var err = eval("(" + xhr.responseText + ")");
                        //alert(err.Message);
                        $("#UserPasswordCheckStatusFTP").addClass("UserPasswordCheckStatusFail");

                    },
                    success: function (msg)
                    {
                        if (msg.d == true)
                        {
                            $("#UserPasswordCheckStatusFTP").removeClass("UserPasswordCheckStatusFail");
                            $("#UserPasswordCheckStatusFTP").addClass("UserPasswordCheckStatusSuccess");
                        }
                        else
                        {
                            $("#UserPasswordCheckStatusFTP").removeClass("UserPasswordCheckStatusSuccess");
                            $("#UserPasswordCheckStatusFTP").addClass("UserPasswordCheckStatusFail");
                        }
                    }
                });
            }
        }

        function CheckSFTP()
        {
            $("#UserPasswordCheckStatusFTP").hide();
            $("#SFTPPrivateKeyPassphraseStatus").hide();
            var ftpURL;
            // if support div open use endpointAddressURI from the textbox otherwise from the hidden field
            if ($("#FTPURLTextBox").Length > 1)
                ftpURL = $("#FTPURLTextBox").val();
            else
                ftpURL = $("#FTPURL").val();

            clearTimeout(typingTimerFTP);
            var ftpUser = $("#FTPUserNameTextBox").val();
            var ftpPassword = $("#FTPPasswordTextBox").val();
            var sshKey;
            var phrase;

            if (ftpPassword == $("#PasswordString").val())
                ftpPassword = "";
            var isDefault = $("#SFTPUseKeyRadioButtonList_0").is(':checked');
            if (isDefault)
            {
                sshKey = "";
                phrase = "";
            }
            else
            {
                sshKey = $("#SFTPOpenSSHKeyTextBox").val();
                if (sshKey == $("#SSHKeyPasswordString").val())
                    sshKey = "";
                phrase = $("#SFTPPrivateKeyPassphraseTextBox").val();
                if (phrase == $("#PasswordString").val())
                    phrase = "";  
            }

            if (ftpUser && ftpPassword)
            {
                if (((sshKey == "") && (phrase == "")) || 
                    !((sshKey == "") && (phrase == "")))
                {
                    $.ajax({
                        type: "POST",
                        url: "DeliveryProviders/DeliveryProviderExactTargetExWebMethods.aspx/ValidateExactTargetLoginSFTP",
                        data: "{'ftpURL':'" + ftpURL + "', 'user':'" + ftpUser + "', 'pwd':'" + ftpPassword + "', 'key':'" + sshKey + "', 'phrase':'" + phrase + "'}",
                        contentType: "application/json; charset=utf-8",
                        dataType: "json",
                        error: function (xhr, status, error)
                        {

                            // if we want to get the error from the server, we should
                            // change the web config - customErrors mode="Off" 
                            //var err = eval("(" + xhr.responseText + ")");
                            //alert(err.Message);
                            $("#UserPasswordCheckStatusFTP").addClass("UserPasswordCheckStatusFail");
                            var err = eval("(" + xhr.responseText + ")");
                            $("#UserPasswordCheckStatusFTP").attr('title', err.Message);
                            $("#UserPasswordCheckStatusFTP").show();
                            if ($("#SFTPPrivateKeyPassphraseTextBox").val() != $("#PasswordString").val())
                            {
                                $("#SFTPPrivateKeyPassphraseStatus").removeClass("UserPasswordCheckStatusSuccess");
                                $("#SFTPPrivateKeyPassphraseStatus").addClass("UserPasswordCheckStatusFail");
                                $("#SFTPPrivateKeyPassphraseStatus").attr('title', err.Message);
                                $("#SFTPPrivateKeyPassphraseStatus").show();
                            }
                        },
                        success: function (msg)
                        {
                            $("#UserPasswordCheckStatusFTP").removeAttr('title')
                            if (msg.d == true)
                            {
                                $("#UserPasswordCheckStatusFTP").removeClass("UserPasswordCheckStatusFail");
                                $("#UserPasswordCheckStatusFTP").addClass("UserPasswordCheckStatusSuccess");
                            }
                            else
                            {
                                $("#UserPasswordCheckStatusFTP").removeClass("UserPasswordCheckStatusSuccess");
                                $("#UserPasswordCheckStatusFTP").addClass("UserPasswordCheckStatusFail");
                            }
                            $("#UserPasswordCheckStatusFTP").show();
                            if ($("#SFTPPrivateKeyPassphraseTextBox").val() != $("#PasswordString").val())
                            {
                                $("#SFTPPrivateKeyPassphraseStatus").removeClass("UserPasswordCheckStatusFail");
                                $("#SFTPPrivateKeyPassphraseStatus").addClass("UserPasswordCheckStatusSuccess");
                                $("#SFTPPrivateKeyPassphraseStatus").show();
                            }
                        }
                    });
                }
            }
        }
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

            $("#FTPUserNameTextBox").keyup(function ()
            {
                clearTimeout(typingTimerFTP);
                if ($("#FTPUserNameTextBox").val)
                {
                    typingTimerFTP = setTimeout(CheckSFTP, doneTypingInterval);
                }
            });

            $("#FTPPasswordTextBox").keyup(function ()
            {
                clearTimeout(typingTimerFTP);
                if ($("#FTPPasswordTextBox").val)
                {
                    typingTimerFTP = setTimeout(CheckSFTP, doneTypingInterval);
                }
            });
            $("#PasswordTextBox").keyup(function ()
            {
                clearTimeout(typingTimer);
                if ($("#PasswordTextBox").val)
                {
                    typingTimer = setTimeout(CheckExactTarget, doneTypingInterval);
                }
            });

            $("#SFTPOpenSSHKeyTextBox").keyup(function ()
            {
                $("#SFTPUseKeyRadioButtonList_1").attr('checked', true);
                clearTimeout(typingTimer);
                if ($("#SFTPOpenSSHKeyTextBox").val)
                {
                    typingTimer = setTimeout(CheckSFTP, doneTypingInterval);
                }
            });
       
            $("#SFTPUseKeyRadioButtonList_1,#SFTPUseKeyRadioButtonList_2").click(function ()
            {
                clearTimeout(typingTimer);
                if ($("#SFTPPrivateKeyPassphraseTextBox").val)
                {
                    typingTimer = setTimeout(CheckSFTP, doneTypingInterval);
                }
            });

            $("#SFTPPrivateKeyPassphraseTextBox").keyup(function ()
            {
                $("#SFTPUseKeyRadioButtonList_1").attr('checked', true);
                clearTimeout(typingTimer);
                if ($("#SFTPPrivateKeyPassphraseTextBox").val)
                {
                    typingTimer = setTimeout(CheckSFTP, doneTypingInterval);
                }
            });

            $("#UserPasswordCheckStatus").click(function ()
            {
                CheckExactTarget();
            });

            $("#PasswordTextBox").focus(function ()
            {
                oldPassword = $("#PasswordTextBox").val();
                if ($("#PasswordTextBox").val() == $("#PasswordString").val())
                    $("#PasswordTextBox").val('');
            });
            $("#PasswordTextBox").blur(function ()
            {
                if ($("#PasswordTextBox").val() == '')
                    $("#PasswordTextBox").val(oldPassword);
            });
            $("#PasswordTextBox,#AccountTextBox").blur(function ()
            {
                CheckExactTarget();
            }
            );

            $("#FTPPasswordTextBox").focus(function ()
            {
                oldPassword = $("#FTPPasswordTextBox").val();
                if ($("#FTPPasswordTextBox").val() == $("#PasswordString").val())
                    $("#FTPPasswordTextBox").val('');
            });
            $("#FTPPasswordTextBox").blur(function ()
            {
                if ($("#FTPPasswordTextBox").val() == '')
                    $("#FTPPasswordTextBox").val(oldPassword);
            });

            $("#SFTPPrivateKeyPassphraseTextBox").focus(function ()
            {
                oldPassword = $("#SFTPPrivateKeyPassphraseTextBox").val();
                if ($("#SFTPPrivateKeyPassphraseTextBox").val() == $("#PasswordString").val())
                    $("#SFTPPrivateKeyPassphraseTextBox").val('');
            });
            $("#SFTPPrivateKeyPassphraseTextBox").blur(function ()
            {
                if ($("#SFTPPrivateKeyPassphraseTextBox").val() == '')
                    $("#SFTPPrivateKeyPassphraseTextBox").val(oldPassword);
            });
            $("#SFTPOpenSSHKeyTextBox").focus(function ()
            {
                oldPassword = $("#SFTPOpenSSHKeyTextBox").val();
                if ($("#SFTPOpenSSHKeyTextBox").val() == $("#SSHKeyPasswordString").val())
                    $("#SFTPOpenSSHKeyTextBox").val('');
            });
            $("#SFTPOpenSSHKeyTextBox").blur(function ()
            {
                if ($("#SFTPOpenSSHKeyTextBox").val() == '')
                    $("#SFTPOpenSSHKeyTextBox").val(oldPassword);
            });

        });
    </script>
</asp:Panel>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       