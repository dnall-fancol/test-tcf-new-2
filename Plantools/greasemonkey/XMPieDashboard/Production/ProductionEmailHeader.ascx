<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionEmailHeader, App_Web_productionemailheader.ascx.cbb1f105" %>
<%@ Register Src="~/UIControls/InsertFields.ascx" TagName="InsertAdors" TagPrefix="xmpie" %>
<div class="ProductionSectionPadding">
    <asp:HiddenField ID="SectionOpen" runat="server" Value="0" />
    <div id="MessageHeaderTitlePanel" runat="server" class="ProductionSectionTitle">
        <img id="MessageHeaderImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server"
            style="vertical-align: middle" />
        <asp:Label ID="MessageHeaderTitleLabel" runat="server" Text="Message Header" CssClass="SectionTitle"></asp:Label>
    </div>
    <div id="MessageHeaderPanel" runat="server" class="ProductionSection">
        <table border="0" cellspacing="4" cellpadding="0">
            <tr valign="top">
                <td style="width: 380px;" id="InsertFieldsFirstTD">
                    <table border="0" cellspacing="4" cellpadding="0">
                        <tr>
                            <td>
                                <asp:Label ID="FromTitleLabel" runat="server" CssClass="form-prompt" Text="From"></asp:Label>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-left: 20px;">
                                <asp:Label ID="FromNameLabel" runat="server" CssClass="formtext" Text="Name:"></asp:Label>
                            </td>
                            <td>
                                <asp:TextBox ID="FromNameTextBox" runat="server" CssClass="formtext" Width="350px"></asp:TextBox>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-left: 20px">
                                <asp:Label ID="FromEmailLabel" runat="server" CssClass="formtext" Text="Email:"></asp:Label>
                                <span class='RedFont'>*</span>
                            </td>
                            <td>
                                <asp:TextBox ID="FromEmailTextBox" runat="server" CssClass="formtext" Width="350px"></asp:TextBox>
                                <asp:RequiredFieldValidator ControlToValidate="FromEmailTextBox" ErrorMessage="Please enter a value in From Email."
                                    ID="FromEmailRequiredFieldValidator" Display="None" runat="server">
                                </asp:RequiredFieldValidator>
                            </td>
                        </tr>
                        <tr class="ExactTargetNotSupported">
                            <td>
                                <asp:Label ID="ReplyToLabel" runat="server" CssClass="form-prompt" Text="Reply To"></asp:Label>
                            </td>
                        </tr>
                        <tr class="ExactTargetNotSupported">
                            <td style="padding-left: 20px">
                                <asp:Label ID="ReplyToEmailLabel" runat="server" CssClass="formtext" Text="Email:"></asp:Label>
                            </td>
                            <td>
                                <asp:TextBox ID="ReplyToEmailTextBox" runat="server" CssClass="formtext" Width="350px"></asp:TextBox>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <asp:Label ID="ToTitleLabel" runat="server" CssClass="form-prompt" Text="To"></asp:Label>
                            </td>
                        </tr>
                        <tr class="ExactTargetNotSupported">
                            <td style="padding-left: 20px">
                                <asp:Label ID="ToNameLabel" runat="server" CssClass="formtext" Text="Name:"></asp:Label>
                            </td>
                            <td>
                                <asp:TextBox ID="ToNameTextBox" runat="server" CssClass="formtext" Width="350px"></asp:TextBox>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-left: 20px">
                                <asp:Label ID="ToEmailLabel" runat="server" CssClass="formtext" Text="Email:"></asp:Label>
                                <span class='RedFont'>*</span>
                            </td>
                            <td>
                                <asp:TextBox ID="ToEmailTextBox" runat="server" CssClass="formtext" Width="350px"></asp:TextBox>
                                <asp:RequiredFieldValidator ControlToValidate="ToEmailTextBox" ErrorMessage="Please enter a value in To Email."
                                    ID="ToEmailRequiredFieldValidator" Display="None" runat="server">
                                </asp:RequiredFieldValidator>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <asp:Label ID="SubjectLabel" runat="server" CssClass="form-prompt" Text="Subject:"></asp:Label>
                                <span id="SubjectMandatorySign" class='RedFont'>*</span>
                            </td>
                            <td>
                                <asp:TextBox ID="SubjectTextBox" runat="server" CssClass="formtext SubjectTextBox"
                                    Width="350px"></asp:TextBox>
                                <asp:CustomValidator runat="server" ID="SubjectCustomValidator" Display="None" ClientValidationFunction="ValidateSubject"
                                    ControlToValidate="SubjectTextBox" ErrorMessage="Please enter a value in Subject."
                                    ValidateEmptyText="true">
                                </asp:CustomValidator>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <asp:Label ID="CharacterSetLabel" runat="server" Text="Character Set:" CssClass="form-prompt"></asp:Label>
                            </td>
                            <td>
                                <asp:HiddenField ID="CharacterSetHidden" ClientIDMode="static" runat="server" Value="" />
                                <select name="CharacterSetDropDownList" class="formtext" id="CharacterSetDropDownList">
                                </select>
                        
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="padding-left: 30px;">
                    <xmpie:InsertAdors ID="InsertAdors" runat="server" />
                </td>
            </tr>
        </table>
    </div>
</div>
<script language="javascript" type="text/javascript">
    $(function ()
    {
        $("#CharacterSetDropDownList").change(function () { $("#CharacterSetHidden").val($("#CharacterSetDropDownList").val()) });
    });

function SetEmailHeaderEnablementByDeliveryProvider(inDeliveryProviderTypeID)
{
    UpdateCharSetList(inDeliveryProviderTypeID);
    if (inDeliveryProviderTypeID == 2 || inDeliveryProviderTypeID == 3 || inDeliveryProviderTypeID == 4 || inDeliveryProviderTypeID == 5 || inDeliveryProviderTypeID == 6)
    {
        $(".ExactTargetNotSupported").hide();
        $("#SubjectMandatorySign").show();       
    }
    else
    {
        $(".ExactTargetNotSupported").show();
        $("#SubjectMandatorySign").hide();
    }
}

function UpdateCharSetList(inDeliveryProviderTypeID)
{
    $.ajax({
        type: "POST",
        url: "/xmpiedashboard/EmailMarketing/WebMethods.aspx/GetCharsetList",
        data: "{'deliveryProviderTypeID':'" + inDeliveryProviderTypeID + "'}",
        contentType: "application/json; charset=utf-8",
        dataType: "json",
        error: function (xhr, status, error)
        {
            alert("Error - Can't update the provider characterset list.");
        },
        success: function (msg)
        {
            $("#CharacterSetDropDownList").empty();
            for (var key in msg.d)
            {
                $("#CharacterSetDropDownList").append("<option value='" + key + "'>" + msg.d[key] + "</option>");
            }
            if ($("#CharacterSetHidden").val() == '')
                $("#CharacterSetHidden").val('utf-8');
            $("#CharacterSetDropDownList").val($("#CharacterSetHidden").val().toLowerCase());
        }
    });


}

function ValidateSubject(source, arguments)
{
    var selectedEmailProviderTypeID = $("#hfSelectedEmailProviderTypeID").val();
    var subject = $.trim($("#<%= SubjectTextBox.ClientID %>").val());

    if (subject == "" && (selectedEmailProviderTypeID == "2" || selectedEmailProviderTypeID == "3" || selectedEmailProviderTypeID == "4" || selectedEmailProviderTypeID == "5"))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}
</script>
