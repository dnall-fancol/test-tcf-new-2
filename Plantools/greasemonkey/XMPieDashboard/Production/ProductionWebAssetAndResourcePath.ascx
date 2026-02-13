<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionWebAssetAndResourcePath, App_Web_productionwebassetandresourcepath.ascx.cbb1f105" %>
<div class="ProductionSectionPadding">
<asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
<div id="AssetsAndResourceTitlePanel" runat="server" class="ProductionSectionTitle">
	<img id="AssetsAndResourceImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle" />
	<asp:Label ID="AssetsAndResourceTitleLabel" runat="server" Text="Assets" CssClass="SectionTitle"></asp:Label>
</div>
<div id="AssetsAndResourcePanel" runat="server" class="ProductionSection">
    <div id="HtmlAssetsAndResourcePathPanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0">
        <tr id="EmbedTR" runat="server" visible="false">
            <td>
                <asp:CheckBox ID="EmbedCheckBox" runat="server" CssClass="form-prompt"/>
                 <asp:customvalidator runat="server" id="EmbedCustomValidator" display="None" 
                                             clientvalidationfunction="ValidateEmbed" Enabled="false"
                                             ErrorMessage="An undeployed document can only be processed with 'Embed HTML'.">
                 </asp:customvalidator>
                 <asp:HiddenField ID="DocumentDeployed" runat="server" />
            </td>
        </tr>
        <tr valign="middle" > 
            <td style="padding-left:10px">
                <asp:Label id="AssetsPathLabel" Text="Assets Web Path:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>        
            <td>
                <asp:RadioButton ID="AssetsPathDefaultRadioButton" runat="server" CssClass="formtext" 
                                 Text="Default" GroupName="AssetsPath"/>
            </td>
         </tr>
         <tr>
            <td style="padding-left:10px"></td>
            <td>
                 <asp:RadioButton ID="AssetsPathRadioButton" runat="server" CssClass="formtext" 
                                 GroupName="AssetsPath"/>
            
                <asp:TextBox ID="AssetsPathTextBox" runat="server" CssClass="formtext" Width="350px"></asp:TextBox>
                <asp:customvalidator runat="server" id="AssetsPathTextBoxCustomValidator" display="None" 
                                             clientvalidationfunction="ValidateAssetsPath"
                                             ErrorMessage="You must specify a Web path if you do not choose 'Default' for 'Assets'." 
                                             OnServerValidate="AssetsPathTextBoxCustomValidator_ServerValidate">
                </asp:customvalidator>                   
            </td> 
        </tr>
        <tr>
            <td colspan="3">&nbsp;</td>
        </tr>
        <tr valign="middle" > 
            <td style="padding-left:10px">
                <asp:Label id="ResourcesPathLabel" Text="Resources Web Path:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>        
            <td>
                <asp:RadioButton ID="ResourcesPathDefaultRadioButton" runat="server" CssClass="formtext" 
                                 Text="Default" GroupName="ResourcesPath"/>
            </td>
         </tr>
         <tr >
            <td style="padding-left:10px"></td>
            <td>
                 <asp:RadioButton ID="ResourcesPathRadioButton" runat="server" CssClass="formtext" 
                                 GroupName="ResourcesPath"/>
            
                <asp:TextBox ID="ResourcesPathTextBox" runat="server" CssClass="formtext" Width="350px"></asp:TextBox>
                <asp:customvalidator runat="server" id="ResourcesPathTextBoxCustomValidator" display="None" 
                                             clientvalidationfunction="ValidateResourcesPath"
                                             ErrorMessage="You must specify a Web path if you do not choose 'Default' for 'Resources'." 
                                             OnServerValidate="ResourcesPathTextBoxCustomValidator_ServerValidate">
                </asp:customvalidator>                   
            </td> 
        </tr> 
        <tr>
            <td colspan="3">&nbsp;</td>
        </tr>
        <tr >
            <td style="padding-left:10px">
                 <asp:CheckBox ID="cbAssetsAndResourcesUseHTTPS" runat="server" CssClass="form-prompt" 
                    Text="Use HTTPS URL Prefix" />
            </td>        
        </tr> 
     </table>
     </div>
    <asp:Panel ID="InteractiveAssetsPathPanel" runat="server" Visible="false">
    <table border="0" cellspacing="4" cellpadding="0">
        <tr valign="middle"> 
            <td colspan="3">
                <asp:RadioButton ID="AssetsPathNoResolveRadioButton" runat="server" CssClass="formtext" 
                                 Text="Do Not Resolve Assets" GroupName="ResolveAssetsPath"/>
            </td>
         </tr>
         <tr>
            <td colspan="3">
                 <asp:RadioButton ID="AssetsPathResolveRadioButton" runat="server" CssClass="formtext" 
                                 Text="Resolve Assets" GroupName="ResolveAssetsPath"/>
           </td> 
        </tr>
        <tr >
            <td colspan="3" style="padding-left:25px">
                <asp:Label id="ResolvedPathPrefixLabel" Text="Add Resolved Path Prefix:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>        
        </tr>
        <tr >
            <td style="padding-left:25px">
                 <asp:RadioButton ID="NoPrefixRadioButton" runat="server" CssClass="formtext" 
                                 Text="No Prefix" GroupName="ResolvedPathPrefix"/>
            </td>        
        </tr>
        <tr >
            <td style="padding-left: 25px;">
                 <asp:RadioButton ID="FixedPrefixRadioButton" runat="server" CssClass="formtext" 
                                 Text="Fixed Prefix" GroupName="ResolvedPathPrefix"/>
            </td>   
            <td>
                 <asp:TextBox ID="FixedPrefixTextBox" runat="server" CssClass="formtext" Width="300"></asp:TextBox>
                 <asp:customvalidator runat="server" id="FixedPrefixCustomValidator" display="None" 
                                clientvalidationfunction="ValidateFixedPrefix"
                                ErrorMessage="Fixed Prefix must be entered." 
                                OnServerValidate="FixedPrefixCustomValidator_ServerValidate">
                 </asp:customvalidator>
            </td>     
        </tr>            
        <tr >
            <td style="padding-left:25px">
                 <asp:RadioButton ID="FileSystemPrefixRadioButton" runat="server" CssClass="formtext" 
                    Text="Absolute URL" GroupName="ResolvedPathPrefix"/>
            </td>        
        </tr>  
        <tr >
            <td style="padding-left:45px">
                 <asp:CheckBox ID="cbResolveAssetsUseHTTPS" runat="server" CssClass="formtext" 
                    Text="Use HTTPS URL Prefix" />
            </td>        
        </tr> 
     </table>    
    </asp:Panel>
</div>
<div style="height:10px;" runat="server" id="EndSectionSpaceDiv"></div>
<div id="FriendlyURLVisibilityDiv" runat="server">
    <div id="Panel1" runat="server" class="ProductionSectionTitle">
	    <img id="FriendlyURLImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle"/>
	    <asp:Label ID="ResponseURLLabel" runat="server" Text="Response URL" CssClass="SectionTitle"></asp:Label>
    </div>
    <div id="FriendlyURLPanel" runat="server" class="ProductionSection">
        <table border="0" cellspacing="4" cellpadding="0" style="table-layout:fixed">
        <col width="220px" /><col width="490px" /><col width="*" />
            <tr>
               <td colspan="3">
                    <asp:CheckBox ID="FriendlyURLCheckBox" runat="server" CssClass="form-prompt" text="Enable Custom Response URL ('Friendly URL') "/>
                </td>            
            </tr> 
            <tr id="FriendlyRIDPrefixTR1" runat="server" visible="false">
                <td style="padding-left:15px; padding-top:5px;">    
                    <span class="form-prompt">Recipient Key Placement:</span>
                </td>
                <td>
                    <asp:RadioButton ID="rbFriendlyRIDSuffix" runat="server" Text="After the site domain" GroupName="FriendlyRIDPrefix" /><br />
                    <span class="GrayText">http://www.myDomain.com/<b>{{XMPieRecipientKey}}</b></span>
                </td>
            </tr>
            <tr id="FriendlyRIDPrefixTR2" runat="server" visible="false">
                <td>&nbsp;</td>
				<td colspan="2" style="padding-top:5px;">
                    <asp:RadioButton ID="rbFriendlyRIDPrefix" runat="server" Text="Before the site domain" GroupName="FriendlyRIDPrefix" Checked="true" /><br />
                    <span class="GrayText">http://<b>{{XMPieRecipientKey}}</b>.myDomain.com</span>
                </td>
              
            </tr> 
            <tr>
                <td colspan="3">&nbsp;</td>
            </tr>      
            <tr> 
                <td style="padding-left:15px">
                    <asp:Label id="FriendlyDomainLabel" Text="Site domain:" runat="server" CssClass="form-prompt"></asp:Label>
                    <span class='RedFont'>*</span>
                </td>        
                <td>
                    <asp:Label ID="lblRURLBaseAddressPrefix" runat="server" Text="http://" CssClass="formtext"></asp:Label>
                    <asp:TextBox ID="RURLBaseAddressTextBox" runat="server" CssClass="formtext" Width="200px" Text="www.domain-name.com"></asp:TextBox>  
                    <asp:Label ID="lblRURLBaseAddressSuffix" runat="server" Text="" CssClass="formtext"></asp:Label>      
                    <asp:RequiredFieldValidator ControlToValidate="RURLBaseAddressTextBox"
                         ErrorMessage="Site domain must be entered." Enabled="false"
                        ID="RURLBaseAddressRequiredFieldValidator" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                     <asp:customvalidator runat="server" id="RURLBaseAddressCustomValidator"
                                          clientvalidationfunction="ValidateRURLBaseAddress" display="None" 
                                          ErrorMessage="Please change domain name from the default example.">
                    </asp:customvalidator>  
                </td>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>&nbsp;</td>
                <td colspan="2">
                </td>
            </tr> 
            <tr>
                <td colspan="3">&nbsp;</td>
            </tr>
            <tr id="TargetURLTR" runat="server" visible="false"> 
                <td style="padding-left:15px;">
                    <asp:Label id="TargetURLLabel" Text="Landing Page:" runat="server" CssClass="form-prompt"></asp:Label>
                    <span class='RedFont'>*</span>
                </td>        
                <td colspan="2">
                    <asp:TextBox ID="TargetURLTextBox" runat="server" CssClass="formtext" Width="450px" Text="VirtualDirectory/PageName?ParameterName={{XMPieRecipientKey}}"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="TargetURLTextBox"
                         ErrorMessage="Landing Page must be entered." Enabled="false"
                        ID="LandingPageRequiredFieldValidator" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                     <asp:customvalidator runat="server" id="LandingPageCustomValidator"
                                          clientvalidationfunction="ValidateLandingPage" display="None" 
                                          ErrorMessage="The Landing Page must include {{XMPieRecipientKey}} or $1. This token will be replaced by the recipient name.">
                    </asp:customvalidator>  
                     <asp:customvalidator runat="server" id="LandingPageCustomValidator1" 
                                          clientvalidationfunction="ValidateLandingPage1" display="None" 
                                          ErrorMessage="Please change Landing Page from the default example.">
                    </asp:customvalidator>  
                </td>
            </tr>
            <tr>
                <td colspan="3" style="padding-left:30px">
                    <asp:Label id="LandingPageHelp" Text="Use {{XMPieRecipientKey}} or $1 for Recipient ID" runat="server" CssClass="formtext"></asp:Label>
                </td>
            </tr>  
            <tr id="FriendlyRedirectTR1" runat="server" visible="false">
                <td style="padding-left:15px; padding-top:5px;">    
                    <span class="form-prompt">Redirect Browser To:</span>
                </td>
                <td colspan="2" style="padding-top:5px;">
                    <asp:RadioButton ID="rbFriendlyUrl" runat="server" Text="Friendly URL" GroupName="FriendlyRedirect" />
                </td>
            </tr>
            <tr id="FriendlyRedirectTR2" runat="server" visible="false">
                <td>&nbsp;</td>
                <td>
                    <asp:RadioButton ID="rbActualUrl" runat="server" Text="Landing Page URL" GroupName="FriendlyRedirect" />
                </td>
            </tr>
            <tr>
                <td colspan="3">&nbsp;</td>
            </tr>
            <tr id="Tr1" runat="server">
                <td style="padding-left:15px;" colspan="2">    
                    <span class="black-form-prompt">Custom Response URL Summary</span>
                </td>
            </tr>
	        <tr style="padding-top:5px;">
	            <td style="padding-left:30px;" valign="top">
	                <asp:Label id="FriendlyURLTitleLabel" Text="Friendly URL:" runat="server" CssClass="form-prompt"></asp:Label>	    
	            </td>
	            <td colspan="2">
                     <asp:Label id="FriendlyURLLabel1" Text="" runat="server" CssClass="formtext"></asp:Label><br />
                     <asp:Label id="FriendlyURLLabel2" runat="server" CssClass="formtext" Visible="false"></asp:Label>
                </td>
            </tr>
            <tr id="LandingPageMappingTR" runat="server" visible="false">
                <td style="padding-left:30px;">
                    <asp:Label id="MappedToTitleLabel" Text="Will be mapped to:" runat="server" CssClass="form-prompt"></asp:Label>
                </td>
                <td colspan="2">
                     <asp:Label id="MappedToLabel" Text="" runat="server" CssClass="formtext"></asp:Label>	    
                </td>
 	        </tr> 
 	        <tr id="AddressBarTR" runat="server" visible="false">
                <td style="padding-left:30px;">
                    <span class="form-prompt">Address Bar will show:</span>
                </td>
                <td colspan="2">
                     <asp:Label id="lblAddressBar" Text="" runat="server" CssClass="formtext"></asp:Label>	    
                </td>
 	        </tr>                  
        </table>
    </div>
</div>
</div>
<script language="javascript" type="text/javascript">
$(document).ready(function()
{
    $("input:radio[name$='FriendlyRIDPrefix']").click(function()
    {
        if (IsFriendlyRIDPrefix())
        {
            $("input:radio[name$='FriendlyRedirect']").attr("disabled", "disabled");
            $("#<%= rbFriendlyUrl.ClientID %>").attr("checked", "checked");
            $("#<%= rbActualUrl.ClientID %>").removeAttr("checked");
        }
        else //Suffix
        {
            $("input:radio[name$='FriendlyRedirect']").removeAttr("disabled");
        }
        
        UpdateFriendlyURLLabel();
        UpdateFriendlyRedirectLabel();
    });
});
   
function ChangeHTTPSEnablement()
{
    var rbNoPrefix = document.getElementById('<%=NoPrefixRadioButton.ClientID%>');
    var rbFixedPrefix = document.getElementById('<%=FixedPrefixRadioButton.ClientID%>');
    var rbFileSystemPrefix = document.getElementById('<%=FileSystemPrefixRadioButton.ClientID%>');
	var cbResolveAssetsUseHTTPS = document.getElementById('<%=cbResolveAssetsUseHTTPS.ClientID%>');
	
	if (!rbNoPrefix || !rbFixedPrefix || !rbFileSystemPrefix || !cbResolveAssetsUseHTTPS)
	    return;
	    
	var isUProducePrintOnly = "<%= IsUProducePrintOnly %>".toLowerCase();
	
    if (isUProducePrintOnly == "true") //print
	{
	    cbResolveAssetsUseHTTPS.disabled = true;
	    cbResolveAssetsUseHTTPS.checked = false;
	}
	else //web
	{
	    if (rbNoPrefix.checked || rbFixedPrefix.checked)
	    {
	        cbResolveAssetsUseHTTPS.disabled = true;
	        cbResolveAssetsUseHTTPS.checked = false;
	    }
	    else
	    {
	        cbResolveAssetsUseHTTPS.disabled = false;
	    }
	}
}

function ChangeHTTPSEnablementForDocument()
{
    var rbFixedPrefix = document.getElementById('<%=AssetsPathRadioButton.ClientID%>');
	var cbResolveAssetsUseHTTPS = document.getElementById('<%=cbAssetsAndResourcesUseHTTPS.ClientID%>');
	
	if (!rbFixedPrefix || !cbResolveAssetsUseHTTPS)
	    return;

    if (rbFixedPrefix.checked)
    {
        cbResolveAssetsUseHTTPS.disabled = true;
        cbResolveAssetsUseHTTPS.checked = false;
    }
    else
    {
        cbResolveAssetsUseHTTPS.disabled = false;
    }
}

function ChangePathEnablement(inPathRadioButton, inControlArray)
{
    if (document.getElementById(inPathRadioButton) != null)
    {
        disabled = !document.getElementById(inPathRadioButton).checked;
        ChangeEnablement(disabled, inControlArray);
    }
}

function ChangeFriendlyEnablement(inFriendlyURLCheckBox, inControlArray, inValidatorArray)
{
    if (document.getElementById(inFriendlyURLCheckBox) != null)
    {
        disabled = !document.getElementById(inFriendlyURLCheckBox).checked;
        ChangeEnablement(disabled, inControlArray);
        ChangeValidatorEnablement(!disabled, inValidatorArray);
    }
    
    if (IsFriendlyRIDPrefix())
        $("input:radio[name$='FriendlyRedirect']").attr("disabled", "disabled");
}

function ChangeResolveAssetsEnablement(inResolveAssetsRadioButton, inControlArray)
{
    if (document.getElementById(inResolveAssetsRadioButton) != null)
    {
        disabled = document.getElementById(inResolveAssetsRadioButton).checked;
        ChangeEnablement(disabled, inControlArray);
    }
    
    ChangeHTTPSEnablement();
}

function ChangeAssetsAndResourcesEnablement(inEmbedOutputCheckBox, inControlArray, 
                                            inResourcePathRadioButton, inResourceControlArray, 
                                            inAssetPathRadioButton, inAssetControlArray)
{
    if (document.getElementById(inEmbedOutputCheckBox) != null)
    {
        disabled = !document.getElementById(inEmbedOutputCheckBox).checked;
        ChangeEnablement(disabled, inControlArray);
        if (!disabled)
        {
            ChangePathEnablement(inResourcePathRadioButton, inResourceControlArray);
            ChangePathEnablement(inAssetPathRadioButton, inAssetControlArray);
        }
    }
    else
    {
        ChangePathEnablement(inResourcePathRadioButton, inResourceControlArray);
        ChangePathEnablement(inAssetPathRadioButton, inAssetControlArray);
    }
    
    ChangeHTTPSEnablementForDocument();
}

function UpdateFriendlyURLLabel()
{
    var $rurlBaseAddressTextBox = $("#<%= RURLBaseAddressTextBox.ClientID %>");
    var $friendlyURLLabel = $("#<%= FriendlyURLLabel1.ClientID %>");
    
    var newURL = "http://";
    if (IsFriendlyRIDPrefix())
        newURL = "{{XMPieRecipientKey}}." + $rurlBaseAddressTextBox.val();
    else //suffix
        newURL = $rurlBaseAddressTextBox.val() + "/{{XMPieRecipientKey}}";

    $friendlyURLLabel.html(newURL);  
}

function IsFriendlyRIDPrefix()
{
    var friendlyRIDPrefix = false;
    var $rbFriendlyRIDPrefix = $("#<%= rbFriendlyRIDPrefix.ClientID %>");
    if ($rbFriendlyRIDPrefix.is(':checked'))
        friendlyRIDPrefix = true;
        
    return friendlyRIDPrefix;
}

function UpdateMappedToLabel() 
{
    var baseAddress = GetRURLBaseAddressInfo();
    var $targetURLTextBox = $("#<%= TargetURLTextBox.ClientID %>");
    var $mappedToLabel = $("#<%= MappedToLabel.ClientID %>");
    var newURL = "http://" + baseAddress.friendlyDomain + "/" + $targetURLTextBox.val();
    $mappedToLabel.html(newURL);
}

function UpdateFriendlyRedirectLabel()
{
    var $cbFriendlyUrl = $("#<%= rbFriendlyUrl.ClientID %>");
    var $friendlyURLLabel1 = $("#<%= FriendlyURLLabel1.ClientID %>");
    var $mappedToLabel = $("#<%= MappedToLabel.ClientID %>");
    var $lblfriendlyRedirectUrl = $("#<%= lblAddressBar.ClientID %>");

    if ($cbFriendlyUrl.is(':checked')) //Proxy
    {
        $lblfriendlyRedirectUrl.html($friendlyURLLabel1.html());
    }
    else //Redirect
    {
        $lblfriendlyRedirectUrl.html($mappedToLabel.html());
    }
}

function ValidateEmbed(source, arguments)
{
    if ((document.getElementById('<%= DocumentDeployed.ClientID %>').value == "0") && 
        (!document.getElementById('<%= EmbedCheckBox.ClientID %>').checked))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateLandingPage(source, arguments)
{
    var landingPage = document.getElementById('<%= TargetURLTextBox.ClientID %>');
    
    if (landingPage.value.indexOf('{{XMPieRecipientKey}}') < 0 && 
        landingPage.value.indexOf('$1') < 0)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateLandingPage1(source, arguments)
{
    var landingPage = document.getElementById('<%= TargetURLTextBox.ClientID %>');
    
    if (landingPage.value.indexOf('VirtualDirectory/PageName?ParameterName={{XMPieRecipientKey}}') >= 0)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function GetRURLBaseAddressInfo() 
{
    var $rurlBaseAddress = $('#<%= RURLBaseAddressTextBox.ClientID %>');
    var baseAddress = $.trim($rurlBaseAddress.val());

    //split domain with friendly folder 
    var index = baseAddress.indexOf("/");
    var friendlyDomain = "";
    var friendlyFolder = "";

    //split domain with friendly folder 
    var index = baseAddress.indexOf("/");
    var friendlyDomain = "";
    var friendlyFolder = "";

    if (index >= 0) 
    {
        friendlyDomain = baseAddress.substring(0, index);
        friendlyFolder = baseAddress.substring(index + 1);
    }
    else 
    {
        friendlyDomain = baseAddress;
        friendlyFolder = "";
    }

    return { 'friendlyDomain': friendlyDomain, 'friendlyFolder': friendlyFolder };
}

function ValidateRURLBaseAddress(source, arguments)
{
    var baseAddress = GetRURLBaseAddressInfo();
    
    if (baseAddress.friendlyDomain.indexOf('www.domain-name.com') >= 0) 
    {
        arguments.IsValid = false;
        return;
    }
    
    if (!ValidateValidURLCharacters(baseAddress.friendlyDomain) ||
        !ValidateValidURLCharacters(baseAddress.friendlyFolder))
    {
    	source['errormessage'] = "Some of the Site domain characters are invalid for a URL. Please enter a valid Site Domain.";
        arguments.IsValid = false;
        return;
    }

    arguments.IsValid = true;
}

function ValidateAssetsPath(source, arguments)
{
    var assetsPathRadioButton = document.getElementById('<%= AssetsPathRadioButton.ClientID %>');
    var assetsPathTextBox = document.getElementById('<%= AssetsPathTextBox.ClientID %>');    
    
    if ((assetsPathRadioButton != null) &&
        (assetsPathRadioButton.checked) &&
        (assetsPathTextBox.value.replace(/\s*/g,"").length == 0))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateResourcesPath(source, arguments)
{
    var resourcesPathRadioButton = document.getElementById('<%= ResourcesPathRadioButton.ClientID %>');
    var resourcesPathTextBox = document.getElementById('<%= ResourcesPathTextBox.ClientID %>');    
    
    if ((resourcesPathRadioButton != null) &&
        (resourcesPathRadioButton.checked) &&
        (resourcesPathTextBox.value.replace(/\s*/g,"").length == 0))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateFixedPrefix(source, arguments)
{
    var FixedPrefixRadioButton = document.getElementById('<%= FixedPrefixRadioButton.ClientID %>');
    var FixedPrefixTextBox = document.getElementById('<%= FixedPrefixTextBox.ClientID %>');    
    
    if ((FixedPrefixRadioButton != null) &&
        (FixedPrefixRadioButton.checked) &&
        (FixedPrefixTextBox.value.replace(/\s*/g,"").length == 0))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

</script>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      