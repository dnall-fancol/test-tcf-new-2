<%@ control language="C#" autoeventwireup="true" inherits="Settings_DeliveryProviderCSVTemplateEx, App_Web_deliveryprovidercsvtemplateex.ascx.f4add29a" %>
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
        <tr>
            <td colspan="2">
                <br />
                <asp:Label CssClass="form-prompt">uProduce generates all the files necessary for integration with third-party delivery providers.<br />
         The files will be available for download in the Job Center tab.</asp:Label>
            </td>
        </tr>
    </table>
    <br />
    <br />
    <hr />
    <div class="form-prompt">
        Split CSV Files using:<br />
        <div id="SplitCSVFilesDiv">
            <asp:RadioButtonList ID="RadioButtonChunkType" runat="server" ClientIDMode="Static">
            </asp:RadioButtonList>
            <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left: 10px">
                <tr>
                    <td style="width: 160px;">
                        <asp:Label ID="Label1" runat="server" CssClass="form-prompt" Text="Split by:"></asp:Label>
                    </td>
                    <td>
                        <asp:DropDownList ID="CSVChunkTypeDropDownList" runat="server" ClientIDMode="Static"
                            Width="150">
                            <asp:ListItem Value="CSVFileSize" Selected="True">File size</asp:ListItem>
                            <asp:ListItem Value="RecipientNum">Number of recipients</asp:ListItem>
                        </asp:DropDownList>
                    </td>
                </tr>
                <tr>
                    <td style="width: 160px;">
                        <label id="CSVSizeLabel" class="form-prompt">
                            CSV file size (MB):</label>
                    </td>
                    <td>
                        <asp:TextBox ID="CSVSizeTextBox" ClientIDMode="Static" runat="server" CssClass="formtext"
                            Width="142" MaxLength="255"></asp:TextBox>
                        <asp:RequiredFieldValidator ControlToValidate="CSVSizeTextBox" ErrorMessage="The custom settings text field can only contain whole positive numbers."
                            ID="CSVSizeRequiredFieldValidator" ClientIDMode="Static" Display="None" runat="server"
                            Enabled="False"></asp:RequiredFieldValidator>
                        <asp:CompareValidator ID="CSVSizeCompareValidator" ClientIDMode="Static" runat="server"
                            ControlToValidate="CSVSizeTextBox" ErrorMessage="The custom settings text field can only contain whole positive numbers."
                            Display="None" Operator="GreaterThan" Type="Integer" ValueToCompare="0" Enabled="false">
                        </asp:CompareValidator>
                    </td>
                </tr>
                <tr>
                    <td style="width: 160px;">
                        <asp:Label ID="CSVBufferSizeLabel" runat="server" CssClass="form-prompt" Text="CSV buffer size:"></asp:Label>
                    </td>
                    <td>
                        <asp:TextBox ID="CSVBufferSizeTextBox" ClientIDMode="Static" runat="server" CssClass="formtext"
                            Width="142" MaxLength="255"></asp:TextBox>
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
            </table>
        </div>
    </div>
    <hr />
</asp:Panel>
<script type="text/javascript" language="javascript">
    $(function () {
        var radioButtonChunkTypeVal = GetRadioChunkTypeVal();
        SetValidators();
        $("#<%=RadioButtonChunkType.ClientID%> input").change(function () {
            SetValidators();
        });
        $('#CSVChunkTypeDropDownList').change(function () {
            if ($(this).attr('value') == 'CSVFileSize') {
                $("#CSVSizeLabel").text('CSV file size (MB):');
            }
            else {
                $("#CSVSizeLabel").text('Number of recipients per file:');
            }
        });

        function SetValidators() {
            var chunkTypeVal = GetRadioChunkTypeVal();
            if (chunkTypeVal == "1") {
                myVal = document.getElementById('CSVSizeRequiredFieldValidator');
                ValidatorEnable(myVal, false);
                myVal = document.getElementById('CSVSizeCompareValidator');
                ValidatorEnable(myVal, false);
            }
            else { // not default
                myVal = document.getElementById('CSVSizeRequiredFieldValidator');
                ValidatorEnable(myVal, true);
                myVal = document.getElementById('CSVSizeCompareValidator');
                ValidatorEnable(myVal, true);
            }
        }

        function GetRadioChunkTypeVal() {
            var RLCompareParameter = document.getElementById("<%= RadioButtonChunkType.ClientID %>");
            var radioButtons = RLCompareParameter.getElementsByTagName('input');

            if (radioButtons[0].checked) {
                return "1";
            } else if (radioButtons[1].checked) {
                return "2";
            }
        }

    });
</script>
