<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionEmailProvider, App_Web_productionemailprovider.ascx.cbb1f105" %>
<%@ Register Assembly="XMPWebCustomControls" Namespace="XMPWebCustomControls" TagPrefix="xmp" %>
<div class="ProductionSectionPadding">
    <asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
    <div id="EmailTitlePanel" runat="server" class="ProductionSectionTitle">
	    <img id="EmailImage" src="/XmpieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle"/>
	    <asp:Label ID="EmailTitleLabel" runat="server" Text="Delivery" CssClass="SectionTitle"></asp:Label>
    </div>
    <div id="EmailPanel" runat="server" class="ProductionSection">
    <input type="hidden" id="hfSelectedEmailProviderTypeID" />
        <table border="0" cellspacing="4" cellpadding="0">
            <tr valign="middle"> 
                <td>
                    <asp:Label id="EmailProviderLabel" Text="Email Provider:" runat="server" CssClass="form-prompt"></asp:Label>
                </td>
                <td style="padding-left:10px;">
                    <asp:DropDownList id="EmailProviderDropDownList" runat="server" CssClass="formtext" CausesValidation="false"></asp:DropDownList> 
                    <input type="hidden" id="hfEmailProvidersTypes" runat="server" value="" />
                    <i><asp:Label id="NoEmailProviderLabel" runat="server" Text="No Email Provider was defined." Visible="false"></asp:Label></i>                
                    <br /><asp:LinkButton ID="DefineEmailProviderLinkButton" runat="server" Text="Define a new Email Provider"
                      Visible="false" style="text-decoration:underline;"
                      CausesValidation="False" OnClick="DefineEmailProviderLinkButton_Click"></asp:LinkButton>
                    <asp:customvalidator runat="server" id="RecipientTableCustomValidator" display="None" 
                                             clientvalidationfunction="ValidateSelectedEmailProvider" 
                                             ErrorMessage="You must select an Email Provider in order to send email." 
                                             OnServerValidate="RecipientTableCustomValidator_ServerValidate">
                    </asp:customvalidator>                 
                </td> 
            </tr>
            <tr valign="top">
                <td>
                    <span class="form-prompt">Legal Classification:</span>
                    <xmp:InfoPopup id="LegalClassificationToolTip" runat="server" ButtonImageUrl="../Images/ProductionStatus/question_mark_icon.gif"></xmp:InfoPopup>
                </td>
                <td valign="top">
                    <asp:RadioButton ID="rblLegalClassificationCommercial" runat="server" Text="Commercial" Checked="true" GroupName="rblLegalClassification" />
                    <asp:HyperLink ID="hlAccountEmailSettings" runat="server" Text="Account Email Settings" CssClass="hyperlinkformtext" style="padding-left:5px;"></asp:HyperLink>
                </td>
            </tr>
            <tr>
                <td>&nbsp;</td>
                <td>
                    <asp:RadioButton ID="rblLegalClassificationTransactional" runat="server" Text="Transactional (disable Unsubscribe and Physical Address validation)" GroupName="rblLegalClassification" />
                </td>
            </tr>
         </table>
    </div>
    <div style="margin-top:10px; margin-left:40px; width:90%; display:none;" id="CommercialWarningDiv">
         <div class="WarningContent">
            <span>To set <b>Commercial</b> Legal Classification with the selected <b>Email Provider</b>, please click </span>
            <asp:HyperLink ID="hlAccountEmailSettings2" runat="server" Text="Email Settings" CssClass="hyperlinkformtext"></asp:HyperLink>
            <span>, select Custom and then set values for the Email Sender ADORs.</span>
         </div>
    </div>
</div>
<input type="hidden" runat="server" id="hfIsTransactionalChecked" />
<input type="hidden" id="hfDefaultPysicalAddressSelected" runat="server" value="" />

<script language="javascript" type="text/javascript">
$(document).ready(function()
{
    var $rblLegalClassificationTransactional = $("#<%= rblLegalClassificationTransactional.ClientID %>");
    var $rblLegalClassificationCommercial = $("#<%= rblLegalClassificationCommercial.ClientID %>");
    
    $rblLegalClassificationCommercial.click(function()
    {
        $("#<%= hfIsTransactionalChecked.ClientID %>").val("0");
    });
    
    $rblLegalClassificationTransactional.click(function()
    {
        var $hfIsTransactionalChecked = $("#<%= hfIsTransactionalChecked.ClientID %>");
        if ($hfIsTransactionalChecked.val() == "1")
            return true;
            
        if (!confirm("\"Commercial\" and \"Transactional\" have legal meanings under the U.S. Federal CAN-SPAM Act . Check your country’s regulations.\n\nA Commercial email message, is \"any electronic mail message the primary purpose of which is the commercial advertisement or promotion of a commercial product or service.\" Commercial messages must include a mechanism to unsubscribe, the physical mailing address of the sender, and (if unsolicited) a notice of advertisement. For commercial messages, we check for the presence of physical address and unsubscribe link placeholders.\n\nTransactional messages, are primarily emails that \"facilitate, complete, or confirm a commercial transaction that the recipient has previously agreed to enter into with the sender.\" For example, to be considered \"transactional\" per the CAN-SPAM Act, the subject line must be transactional in nature and non-promotional. Also, the email body must present the \"transactional content\" prior to the commercial content. For transactional messages, we do not check for the presence of physical address and unsubscribe link placeholders. If you are unsure of the classification, we recommend you select the \"Commercial\" option and provide an unsubscribe link. This is not legal advice. Please see your legal counsel for the proper application for your organization.\n\nSwitch to Transactional?"))
        {
            $rblLegalClassificationCommercial.attr("checked", "checked");
            $rblLegalClassificationTransactional.removeAttr("checked");
            $hfIsTransactionalChecked.val("0");
            return false;
        }
        
        $hfIsTransactionalChecked.val("1");
    });
    
    SetControlsEnablementByDeliveryProvider();
    $("#<%= EmailProviderDropDownList.ClientID %>").change(function()
    {
        SetControlsEnablementByDeliveryProvider();
    });
});

function SetControlsEnablementByDeliveryProvider()
{
    var emailProvidersTypes = $("#<%= hfEmailProvidersTypes.ClientID %>").val();
    if (!$("#<%= EmailProviderDropDownList.ClientID %>").is(":visible") || emailProvidersTypes == "")
    {
        SetEmailHeaderEnablementByDeliveryProvider(0);
        SetTrackLinkClicksVisibilityByDeliveryProvider(0);
        return;
    }
        
    var emailProviderID = $("#<%= EmailProviderDropDownList.ClientID %> option:selected").val();
    var typeIndex = emailProvidersTypes.indexOf(emailProviderID + ":");
    var providerTypeIndex = emailProvidersTypes.indexOf(":", typeIndex);
    var emailProviderTypeID = emailProvidersTypes.substring(providerTypeIndex + 1);
    emailProviderTypeID = emailProviderTypeID.substring(0, emailProviderTypeID.indexOf(","));
    $("#hfSelectedEmailProviderTypeID").val(emailProviderTypeID);
    SetEmailHeaderEnablementByDeliveryProvider(emailProviderTypeID);
    SetCommercialWarningVisibilityByDeliveryProvider(emailProviderTypeID);
    SetTrackLinkClicksVisibilityByDeliveryProvider(emailProviderTypeID);
    SetTrackLinkClicksCheckboxByDeliveryProvider(emailProviderTypeID);
}

function SetCommercialWarningVisibilityByDeliveryProvider(inDeliveryProviderTypeID)
{
    if (inDeliveryProviderTypeID != 2 && 
        inDeliveryProviderTypeID != 3 &&
        $("#<%= hfDefaultPysicalAddressSelected.ClientID %>").val() == "1")
    {
        $("#CommercialWarningDiv").show();
    }
    else
    {
        $("#CommercialWarningDiv").hide();
    }
}

function ValidateSelectedEmailProvider(source, arguments)
{
    var emailProviderDropDownList = document.getElementById('<%= EmailProviderDropDownList.ClientID %>');
    if (emailProviderDropDownList == null)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}
</script>