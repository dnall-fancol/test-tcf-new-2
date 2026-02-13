<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionEmailValidations, App_Web_productionemailvalidations.ascx.cbb1f105" %> 

<style type="text/css">    
    .ValidationCheckBox
    {
    	padding-top:15px;
    }
    
    .ValidationContent
    {
    	padding-left:25px; 
    	padding-top:10px;
    }
</style>

<asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
<div id="pnlEmailPreflightBeforeSendSection" runat="server" class="ProductionSectionPadding">
    <div id="EmailPreflightBeforeSendTitlePanel" runat="server" class="ProductionSectionTitle">
	    <img id="EmailPreflightBeforeSendImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle" />
	    <asp:Label ID="EmailPreflightBeforeSendTitleLabel" runat="server" Text="Preflight Validation before Send" CssClass="SectionTitle"></asp:Label>
    </div>
    <div id="EmailPreflightBeforeSendPanel" runat="server" class="ProductionSection">
        <div>
            <asp:CheckBox ID="cbExecutePreflightBeforeSend" runat="server" CssClass="form-prompt" Text="Execute Preflight before Send" />
        </div>
        <div style="padding-left:20px;">
            <div style="padding-top:2px;">
                <span class="formtext">
                    Preflight may be executed before sending to verify that emails will be sent properly.<br />
                    Preflight validates that the email document was generated, it has valid document<br />
                    structure and legal email addresses were set.
                </span>
            </div>
            <div style="padding-top:15px;">
                <span class="form-prompt">Start Send according to Preflight email failures</span>
            </div>
            <div style="padding-left:15px; padding-top:10px;">
                <div>
                    <asp:RadioButton ID="rbRecipientsPercentPolicy" runat="server" GroupName="rbPreflightPolicy" Checked="true" />
                    <span class="formtext">Don't Send if</span>
                    <asp:TextBox ID="txtRecipientsPercentPolicy" runat="server" Width="50px" CssClass="formtext"></asp:TextBox>
                    <span class="formtext">% <b>(percent)</b> of recipients emails failed the Preflight.</span>       
                </div>
                <div style="padding-top:5px;">
                    <asp:RadioButton ID="rbRecipientsCountPolicy" runat="server" GroupName="rbPreflightPolicy" />
                    <span class="formtext">Don't Send if</span>
                    <asp:TextBox ID="txtRecipientsCountPolicy" runat="server" Width="50px" CssClass="formtext"></asp:TextBox>
                    <span class="formtext">Recipient(s) emails failed the Preflight.</span>
                </div>
                <asp:CustomValidator ID="cvPreflightPolicy" runat="server" Display="None" ValidateEmptyText="true" 
                    ErrorMessage="CustomValidator" ClientValidationFunction="ValidatePreflightPolicy">
                </asp:CustomValidator> 
            </div>
        </div>
    </div>
</div>
    
<div class="ProductionSectionPadding">
    <div id="EmailValidationsTitlePanel" runat="server" class="ProductionSectionTitle">
	    <img id="EmailValidationsImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle" />
	    <asp:Label ID="EmailValidationsTitleLabel" runat="server" Text="Additional Validations" CssClass="SectionTitle"></asp:Label>
    </div>
    <div id="EmailValidationsPanel" runat="server" class="ProductionSection">
        <div id="pnlValidationNote" runat="server" style="padding-bottom:10px;">
            <span class="formtext">The validations below will be performed at Preflight & Send.</span>
        </div>
        <div id="pnlHtmlValidation" style="padding-bottom:10px;">
            <div class="ValidationCheckBox">
                <asp:CheckBox ID="cbHtmlValidation" runat="server" Text="HTML Validation" CssClass="form-prompt" />
            </div>
            <div class="ValidationContent">
                <div style="float:left;">
                    <span class="formtext">Report</span>
                    <asp:DropDownList ID="ddlHtmlValidation" CssClass="formtext" runat="server">
                        <asp:ListItem Text="Only errors" Value="ErrorsOnly" Selected="True"></asp:ListItem>
                        <asp:ListItem Text="Errors and warnings" Value="WarningsAndErrors"></asp:ListItem>
                    </asp:DropDownList>
                </div>
                <div style="clear:both; padding-top:5px;">
                    <span class="formtext">Check if email body contains valid HTML syntax. Set which mistakes to report.</span>
                </div>
            </div>
        </div>
        <div id="pnlLinksValidation" runat="server" visible="false">
            <div class="ValidationCheckBox">
                <asp:CheckBox ID="cbLinksValidation" runat="server" Text="Link Validation" CssClass="form-prompt" />
            </div>
            <div class="ValidationContent">
                <div style="float:left;">
                    <span class="formtext">Check</span>
                    <asp:DropDownList ID="ddlLinksValidation" CssClass="formtext" runat="server">
                        <asp:ListItem Text="Links Only" Value="Links"></asp:ListItem>
                        <asp:ListItem Text="Images Only" Value="Images"></asp:ListItem>
                        <asp:ListItem Text="All Links" Value="AllLinks" Selected="True"></asp:ListItem>
                    </asp:DropDownList>
                </div>
                <div style="clear:both; padding-top:5px;">
                    <span class="formtext" style="width:200px;">
                        Check if HTML email body does not contain broken links, anchors or referenced<br />
                        objects that cannot be found. Set which objects to check.
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function()
{
    var $cbExecutePreflightBeforeSend = $("#<%= cbExecutePreflightBeforeSend.ClientID %>");
    var $rbRecipientsPercentPolicy = $("#<%= rbRecipientsPercentPolicy.ClientID %>");
    var $rbRecipientsCountPolicy = $("#<%= rbRecipientsCountPolicy.ClientID %>");
    var $txtRecipientsPercentPolicy = $("#<%= txtRecipientsPercentPolicy.ClientID %>");
    var $txtRecipientsCountPolicy = $("#<%= txtRecipientsCountPolicy.ClientID %>");
    var $cbHtmlValidation = $("#<%= cbHtmlValidation.ClientID %>");
    var $cbLinksValidation = $("#<%= cbLinksValidation.ClientID %>");
    
    SetControlsEnablementByExecutePreflight($cbExecutePreflightBeforeSend, $rbRecipientsPercentPolicy, $rbRecipientsCountPolicy, $txtRecipientsPercentPolicy, $txtRecipientsCountPolicy);
    SetControlsEnablementByEmailValidations($cbHtmlValidation, $cbLinksValidation);
    
    $cbExecutePreflightBeforeSend.click(function()
    {
        SetControlsEnablementByExecutePreflight($cbExecutePreflightBeforeSend, $rbRecipientsPercentPolicy, $rbRecipientsCountPolicy, $txtRecipientsPercentPolicy, $txtRecipientsCountPolicy);
    });
    
    $rbRecipientsPercentPolicy.click(function()
    {
        $txtRecipientsPercentPolicy.removeAttr("disabled");
        $txtRecipientsCountPolicy.attr("disabled", "disabled");
    });
    
    $rbRecipientsCountPolicy.click(function()
    {
        $txtRecipientsPercentPolicy.attr("disabled", "disabled");
        $txtRecipientsCountPolicy.removeAttr("disabled");
    });
    
    $cbHtmlValidation.click(function()
    {
        SetControlsEnablementByHtmlValidation($cbHtmlValidation);
    });
    
    $cbLinksValidation.click(function()
    {
        SetControlsEnablementByLinksValidation($cbLinksValidation);
    });
});

function SetControlsEnablementByExecutePreflight($cbExecutePreflightBeforeSend, 
    $rbRecipientsPercentPolicy, 
    $rbRecipientsCountPolicy,
    $txtRecipientsPercentPolicy, 
    $txtRecipientsCountPolicy)
{
    if ($cbExecutePreflightBeforeSend.is(':checked'))
    {
        $rbRecipientsPercentPolicy.removeAttr("disabled");
        $rbRecipientsCountPolicy.removeAttr("disabled");
        SetControlsEnablementByPreflightPolicy($rbRecipientsPercentPolicy, $txtRecipientsPercentPolicy, $txtRecipientsCountPolicy);
    }
    else
    {
        $rbRecipientsPercentPolicy.attr("disabled", "disabled");
        $rbRecipientsCountPolicy.attr("disabled", "disabled"); 
        $txtRecipientsPercentPolicy.attr("disabled", "disabled");
        $txtRecipientsCountPolicy.attr("disabled", "disabled");
    } 
}

function SetControlsEnablementByPreflightPolicy($rbRecipientsPercentPolicy, 
    $txtRecipientsPercentPolicy, 
    $txtRecipientsCountPolicy)
{
    if ($rbRecipientsPercentPolicy.is(':checked'))
    {
        $txtRecipientsPercentPolicy.removeAttr("disabled");
        $txtRecipientsCountPolicy.attr("disabled", "disabled");
    }
    else
    {
        $txtRecipientsPercentPolicy.attr("disabled", "disabled");
        $txtRecipientsCountPolicy.removeAttr("disabled");
    }
}

function ValidatePreflightPolicy(source, arguments)
{
    if ($("#<%= cbExecutePreflightBeforeSend.ClientID %>").is(':checked') == false)
        return;
       
    if ($("#<%= rbRecipientsPercentPolicy.ClientID %>").is(':checked'))
    {
        var recipientsPercentNum = $.trim($("#<%= txtRecipientsPercentPolicy.ClientID %>").val());
        if (recipientsPercentNum == "")
        {
            arguments.IsValid = false;
            source['errormessage'] = "Recipients Percent number must be entered.";
            return;
        }
        
        if (!isPositiveFloat(recipientsPercentNum))
        {
            arguments.IsValid = false;
            source['errormessage'] = "Please enter a positive float in Recipients Percent Policy field.";
            return;
        }
    }
    else //recipients count
    {
        var recipientsCountNum = $.trim($("#<%= txtRecipientsCountPolicy.ClientID %>").val());
        if (recipientsCountNum == "")
        {
            arguments.IsValid = false;
            source['errormessage'] = "Recipients Count number must be entered.";
            return;
        }
        
        if (!isPositiveInteger(recipientsCountNum))
        {
            arguments.IsValid = false;
            source['errormessage'] = "Please enter a positive integer in Recipients Count Policy field.";
            return;
        }
    }
}

function SetControlsEnablementByEmailValidations($cbHtmlValidation, $cbLinksValidation)
{
    SetControlsEnablementByHtmlValidation($cbHtmlValidation);
    SetControlsEnablementByLinksValidation($cbLinksValidation);
}

function SetControlsEnablementByHtmlValidation($cbHtmlValidation)
{
    if ($cbHtmlValidation.is(':checked'))
        $("#<%= ddlHtmlValidation.ClientID %>").removeAttr("disabled");
    else
        $("#<%= ddlHtmlValidation.ClientID %>").attr("disabled", "disabled");
}

function SetControlsEnablementByLinksValidation($cbLinksValidation)
{
    if ($cbLinksValidation.is(':checked'))
        $("#<%= ddlLinksValidation.ClientID %>").removeAttr("disabled");
    else
        $("#<%= ddlLinksValidation.ClientID %>").attr("disabled", "disabled");
}
</script>
