<%@ control language="C#" autoeventwireup="true" inherits="Settings_DeliveryProviderExactTargetExSupport, App_Web_deliveryproviderexacttargetexsupport.ascx.f4add29a" %>
<asp:Panel ID="EditPanelSupport" runat="server">
    <hr />
    &nbsp;&nbsp;&nbsp; <a id="SupportLink" href="#">Support</a>
    <div id="Support">
        <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left: 10px">
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="EndpointAddressURILabel" runat="server" CssClass="form-prompt" Text="Endpoint Address URI:"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="EndpointAddressURITextBox" runat="server" CssClass="formtext " Width="240"
                        MaxLength="255" ClientIDMode="Static"></asp:TextBox>
                </td>
            </tr>
                    <tr>
            <td style="width: 260px;">
                <asp:Label ID="FTPURLLabel" runat="server" CssClass="form-prompt" Text="FTP URL:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="FTPURLTextBox" runat="server" CssClass="formtext" Width="240" ClientIDMode="Static"></asp:TextBox>
            </td>
        </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="LabelAllowExactTargetAutomaticAdors" runat="server" CssClass="form-prompt"
                        Text="Allow Automatic Adors:"></asp:Label>
                </td>
                <td>
                    <asp:CheckBox ID="AllowExactTargetAutomaticAdorsCheckBox" runat="server" />
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="LabelDeduplicateByEmail" runat="server" CssClass="form-prompt" Text="One message is sent to a single email address:"></asp:Label>
                </td>
                <td>
                    <asp:CheckBox ID="DeduplicateByEmailCheckBox" runat="server" />
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="LabelUseSFTP" runat="server" CssClass="form-prompt"
                        Text="Use SFTP:"></asp:Label>
                </td>
                <td>
                    <asp:CheckBox ID="UseSFTPCheckBox" runat="server" />
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="ResponseAddressLabel" runat="server" CssClass="form-prompt" Text="Response Address:"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="ResponseAddressTextBox" runat="server" CssClass="formtext" Width="240"
                        MaxLength="255"></asp:TextBox>
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="DebugModeLabel" runat="server" CssClass="form-prompt" Text="Debug mode:"></asp:Label>
                </td>
                <td>
                    <asp:CheckBox ID="DebugModeCheckBox" runat="server" />
                </td>
            </tr>
                        <tr>
                <td style="width: 160px;">
                    <asp:Label ID="TrackLinkAdorsLabel" runat="server" CssClass="form-prompt" Text="Track Link Adors:"></asp:Label>
                </td>
                <td>
                    <asp:CheckBox ID="TrackLinkAdorsCheckBox" runat="server" />
                </td>
            </tr>

            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="EnableExactTargetSoapMessageTracingLabel" runat="server" CssClass="form-prompt"
                        Text="Enable Soap Tracing:"></asp:Label>
                </td>
                <td>
                    <asp:CheckBox ID="EnableExactTargetSoapMessageTracingCheckBox" runat="server" />
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="ReportTechnicalErrorMessagesLabel" runat="server" CssClass="form-prompt"
                        Text="Report Technical Error Messages:"></asp:Label>
                </td>
                <td>
                    <asp:CheckBox ID="ReportTechnicalErrorMessagesCheckBox" runat="server" />
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <label id="CSVFileSizeLabel" class="form-prompt">
                        CSV file size:</label>
                </td>
                <td>
                    <asp:TextBox ID="CSVFileSizeTextBox" runat="server" CssClass="formtext" Width="240"
                        MaxLength="255"></asp:TextBox>
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="CSVBufferSizeLabel" runat="server" CssClass="form-prompt" Text="CSV buffer size:"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="CSVBufferSizeTextBox" runat="server" CssClass="formtext" Width="240"
                        MaxLength="255"></asp:TextBox>
                </td>
            </tr>

            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="LabelETAPINumTrialsTextBox" runat="server" CssClass="form-prompt" Text="ET API Trials Number:"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="ETAPINumTrialsTextBox" runat="server" CssClass="formtext" Width="240"
                        MaxLength="255"></asp:TextBox>
                </td>
            </tr>
                        <tr>
                <td style="width: 160px;">
                    <asp:Label ID="LabelETAPISleepBetweenTrialsTextBox" runat="server" CssClass="form-prompt" Text="ET API Sleep Between Trials (MilliSec):"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="ETAPISleepBetweenTrialsTextBox" runat="server" CssClass="formtext" Width="240"
                        MaxLength="255"></asp:TextBox>
                </td>
            </tr>
                        <tr>
                <td style="width: 160px;">
                    <asp:Label ID="LabelETAPISleepBetweenConnectionTrialsTextBox" runat="server" CssClass="form-prompt" Text="ET API Sleep Between Connection Trials (MilliSec):"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="ETAPISleepBetweenConnectionTrialsTextBox" runat="server" CssClass="formtext" Width="240"
                        MaxLength="255"></asp:TextBox>
                </td>
            </tr>






            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="FTPNumTrialsLabel" runat="server" CssClass="form-prompt" Text="FTP Trials Number:"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="FTPNumTrialsTextBox" runat="server" CssClass="formtext" Width="240"
                        MaxLength="255"></asp:TextBox>
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="FTPUsePassiveLabel" runat="server" CssClass="form-prompt" Text="FTP Use Passive:"></asp:Label>
                </td>
                <td>
                    <asp:CheckBox ID="FTPUsePassiveCheckBox" runat="server" />
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="FTPKeepAliveLabel" runat="server" CssClass="form-prompt" Text="FTP Keep Alive:"></asp:Label>
                </td>
                <td>
                    <asp:CheckBox ID="FTPKeepAliveCheckBox" runat="server" />
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="FTPTimeoutLabel" runat="server" CssClass="form-prompt" Text="FTP Timeout:"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="FTPTimeoutTextBox" runat="server" CssClass="formtext" Width="240"
                        MaxLength="25"></asp:TextBox>
                </td>
            </tr>
            <tr>
                <td style="width: 160px;">
                    <asp:Label ID="ExactTargetPrefixLabel" runat="server" CssClass="form-prompt" Text="Exact Target Prefix:"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="ExactTargetPrefixTextBox" runat="server" CssClass="formtext" Width="240"
                        MaxLength="25"></asp:TextBox>
                </td>
            </tr>
        </table>
    </div>
</asp:Panel>
<script type="text/javascript" language="javascript">
    $(function ()
    {
        $("#Support").hide();
        $("#SupportLink").click(function ()
        {
            $("#Support").toggle();
        });

        $('#CSVFileSizeDropDownList').change(function ()
        {
            if ($(this).attr('value') == 'CSVFileSize')
                $("#CSVChunkSizeLabel").text('CSV File Size:');
            else
                $("#CSVChunkSizeLabel").text('Recipients Number:');
        });
    });
</script>
