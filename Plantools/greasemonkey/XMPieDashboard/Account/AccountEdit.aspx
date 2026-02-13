<%@ page language="C#" autoeventwireup="true" inherits="Account_AccountEdit, App_Web_accountedit.aspx.dae9cef9" masterpagefile="~/DashboardMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardMaster.master" %>

<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="AccountTopBlueDiv" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv"  >
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
    <asp:DetailsView ID="AccountDetailsView" runat="server" AutoGenerateRows="False" 
                     DataSourceID="AccountObjectDataSource" DataKeyNames="AccountID">
        <Fields>
            <asp:TemplateField HeaderText="Name:&lt;font color=&quot;red&quot;&gt;*&lt;/font&gt;" HeaderStyle-Width="130">
                <EditItemTemplate>
                    <asp:TextBox ID="Name" runat="server" Text='<%# Bind("Name") %>' Width="250" MaxLength="50" CssClass="formtext txtAccountName"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="Name" ErrorMessage="Account name must be entered."
                        ID="RequiredFieldValidator1" Display="None" runat="server" SetFocusOnError="true">
                    </asp:RequiredFieldValidator>
                </EditItemTemplate>
                <InsertItemTemplate>
                    <asp:TextBox ID="Name" runat="server" Text='<%# Bind("Name") %>'
                        Width="250" MaxLength="50" CssClass="formtext"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="Name" ErrorMessage="Account name must be entered."
                        ID="RequiredFieldValidator1" Display="None" runat="server" SetFocusOnError="true">
                    </asp:RequiredFieldValidator>
                </InsertItemTemplate>
                <ItemTemplate>
                    <asp:Label ID="Name" runat="server" Text='<%# Bind("Name") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:BoundField DataField="CreatedByName" HeaderText="Created By:" InsertVisible="false" ReadOnly="true"/>
            <asp:BoundField DataField="CreatedDate" HtmlEncode="false" HeaderText="Created:" InsertVisible="false" ReadOnly="True"/>
            <asp:BoundField DataField="ModifiedByName" HeaderText="Modified By:" InsertVisible="false" ReadOnly="true"/>
            <asp:BoundField DataField="ModifiedDate" HeaderText="Modified:" HtmlEncode="false" InsertVisible="false" ReadOnly="True"/>
            <asp:TemplateField HeaderText="Comments:" HeaderStyle-VerticalAlign="Top" HeaderStyle-Width="130">
                <EditItemTemplate>
                    <asp:TextBox ID="Comments" runat="server" TextMode="multiLine" rows="4" Width="250" Text='<%# Bind("Description") %>' CssClass="formtext"></asp:TextBox>
                </EditItemTemplate>
                <InsertItemTemplate>
                    <asp:TextBox ID="Comments" runat="server" TextMode="multiLine" rows="4" Width="250" Text='<%# Bind("Description") %>' CssClass="formtext"></asp:TextBox>
                </InsertItemTemplate>
                <ItemTemplate>
                    <asp:Label ID="Comments" runat="server" Text='<%# Bind("Description") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
        </Fields>
    </asp:DetailsView>
    <asp:ObjectDataSource ID="AccountObjectDataSource" runat="server" SelectMethod="Get"
                          TypeName="XMPieDashboard.Account" InsertMethod="Create" UpdateMethod="Update"
                          OnInserted="AccountObjectDataSource_Inserted">
        <SelectParameters>
            <asp:QueryStringParameter Name="inAccountID" QueryStringField="AccountID" Type="string" />
        </SelectParameters>
    </asp:ObjectDataSource>
    <div id="ShareAccountDiv" runat="server" style="padding-top:10px;">
        <asp:HiddenField ID="ShareAccountSectionOpen" runat="server" Value="0"/>
        <asp:Panel ID="ShareAccountTitlePanel" runat="server" CssClass="ProductionSectionTitle">
	        <img id="ShareAccountImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle"/>
	        <asp:Label ID="ShareAccountLabel" runat="server" Text="Share Account" CssClass="SectionTitle"></asp:Label>
        </asp:Panel>
        <asp:Panel ID="ShareAccountPanel" runat="server" CssClass="ProductionSection">
            <table border="0" cellspacing="4">
		        <tr>
		            <td valign="top" style="width:130px">
		  	            <asp:Label ID="ShareUsersLabel" runat="server" CssClass="form-prompt" Text="Share with:"></asp:Label>
		  	        </td>
		  	        <td align="left" style="padding-right:5px">
                        <asp:CheckBoxList ID="UsersCheckBoxList" runat="server"></asp:CheckBoxList>
                        <asp:Label id="NoUserLabel" runat="server" CssClass="formtext" visible="false"
                           Text="<i>No other users are defined for this customer.</i>"></asp:Label>
			        </td>
                </tr>
            </table>
        </asp:Panel>
    </div>
    <div id="pnlEmailSettings" runat="server" style="padding-top:10px; padding-bottom:10px; width:900px;">
        <asp:HiddenField ID="EmailSettingsSectionOpen" runat="server" Value="0"/>
        <asp:Panel ID="EmailSettingsTitlePanel" runat="server" CssClass="ProductionSectionTitle">
	        <img id="EmailSettingsImage" src="/XMPieDashboard/images/plus.gif" alt="" runat="server" style="vertical-align:middle"/>
	        <asp:Label ID="EmailSettingsLabel" runat="server" Text="Email Settings" CssClass="SectionTitle"></asp:Label>
	        <%--<a class="HelpItemLink HelpButton" rel=""></a>--%>
        </asp:Panel>
        <asp:Panel ID="EmailSettingsPanel" runat="server" CssClass="ProductionSectionClosed" style="padding-top:0; display:none;">
            <div class="EmailSettingsFrame">
                <span class="form-prompt" style="padding-right:10px;">Default Delivery Provider</span>
                <asp:DropDownList ID="ddlDefaultDeliveryProvider" runat="server" CssClass="formtext" >
                </asp:DropDownList>
                <asp:Label ID="lblNoDeliveryProviders" runat="server" Text="No Email Provider was defined." Visible="false"></asp:Label>
            </div>
            <div class="EmailSettingsFrame">
                <div>
                    <span class="form-prompt">Placeholders Settings</span>
                </div>
                <div style="padding-top:5px;">
                    <span class="smallformtext">The values set below will be used to verify that commercial emails contain data required by the U.S. Federal CAN-SPAM Act and similar anti-spam laws<br />in other countries. Check your country’s regulations.</span>
                </div>
                <div style="padding-left:15px;">
                    <div id=PhysicalAddressDiv" style="padding-top:10px;">
                        <span class="form-prompt">Physical address</span>
                        <div class="PlaceholderRadioButtonDiv">
                            <asp:RadioButton ID="rbCustomPlaceholders" runat="server" Text="Custom" GroupName="rbPhysicalAddress" />
                            <span class="formtext" style="padding-left:30px;">(Supported by all delivery providers)</span>
                        </div>
                        <div class="PlaceholderDiv">
                            <div class="PlaceholderSubDiv">
                                <div class="CustomPlaceholderLabelDiv">
                                    <span class="form-prompt">Business Name:</span>
                                    <span class='RedFont'>*</span>
                                </div>
                                <div style="float:left;">
                                    <asp:TextBox ID="txtBusinessNamePlaceholder" CssClass="formtext CustomPlaceholderTextBox" runat="server" style="margin-left:20px;"></asp:TextBox>
                                    <span class="fromtext OptOutADORLabel">(Set to ADOR XMPie.Email.Sender.BusinessName)</span>
                                    <asp:CustomValidator ID="BusinessNameCustomValidator" runat="server" Display="None"
                                        ErrorMessage="Please specify a valid Business Name for the Custom option in the Email Settings section." ValidateEmptyText="true"
                                        ControlToValidate="txtBusinessNamePlaceholder" ClientValidationFunction="ValidateBusinessName"
                                        OnServerValidate="txtBusinessNamePlaceholder_ServerValidate">
                                    </asp:CustomValidator>
                                </div>    
                            </div>
                            <div class="PlaceholderSubDiv">
                                <div class="CustomPlaceholderLabelDiv">
                                    <span class="form-prompt">Address:</span>
                                    <span class='RedFont'>*</span>
                                </div>
                                <div style="float:left;">
                                    <asp:TextBox ID="txtAddressPlaceholder" runat="server" CssClass="formtext CustomPlaceholderTextBox"></asp:TextBox>
                                    <span class="fromtext OptOutADORLabel">(Set to ADOR XMPie.Email.Sender.Address)</span>
                                    <asp:CustomValidator ID="AddressCustomValidator" runat="server" Display="None"
                                        ErrorMessage="Please specify a valid Address for the Custom option in the Email Settings section." ValidateEmptyText="true"
                                        ControlToValidate="txtAddressPlaceholder" ClientValidationFunction="ValidateAddress"
                                        OnServerValidate="txtAddressPlaceholder_ServerValidate">
                                    </asp:CustomValidator>
                                </div> 
                            </div>
                            <div class="PlaceholderSubDiv">
                                <div class="CustomPlaceholderLabelDiv">
                                    <span class="form-prompt">City:</span>
                                    <span class='RedFont'>*</span>
                                </div>
                                <div style="float:left;">
                                    <asp:TextBox ID="txtCityPlaceholder" runat="server" CssClass="formtext CustomPlaceholderTextBox"></asp:TextBox>
                                    <span class="fromtext OptOutADORLabel">(Set to ADOR XMPie.Email.Sender.City)</span>
                                    <asp:CustomValidator ID="CityCustomValidator" runat="server" Display="None"
                                        ErrorMessage="Please specify a valid City for the Custom option in the Email Settings section." ValidateEmptyText="true"
                                        ControlToValidate="txtCityPlaceholder" ClientValidationFunction="ValidateCity"
                                        OnServerValidate="txtCityPlaceholder_ServerValidate">
                                    </asp:CustomValidator>
                                </div>
                            </div>
                            <div class="PlaceholderSubDiv">
                                <div class="CustomPlaceholderLabelDiv"><span class="form-prompt">State:</span></div>
                                <div style="float:left;">
                                    <asp:TextBox ID="txtStatePlaceholder" Width="200px" runat="server" CssClass="formtext CustomPlaceholderTextBox"></asp:TextBox>
                                    <span class="fromtext OptOutADORLabel">(Set to ADOR XMPie.Email.Sender.State)</span>
                                </div>
                            </div>
                            <div class="PlaceholderSubDiv">
                                <div class="CustomPlaceholderLabelDiv"><span class="form-prompt">ZIP Code:</span></div>
                                <div style="float:left;">
                                    <asp:TextBox ID="txtZipCodePlaceholder" runat="server" CssClass="formtext CustomPlaceholderTextBox"></asp:TextBox>
                                    <span class="fromtext OptOutADORLabel">(Set to ADOR XMPie.Email.Sender.ZIPCode)</span>
                                </div>
                            </div>
                            <div class="PlaceholderSubDiv">
                                <div class="CustomPlaceholderLabelDiv">
                                    <span class="form-prompt">Country:</span>
                                    <span class='RedFont'>*</span>
                                </div>
                                <div style="float:left;">
                                    <asp:TextBox ID="txtCountryPlaceholder" runat="server" CssClass="formtext CustomPlaceholderTextBox"></asp:TextBox>
                                    <span class="fromtext OptOutADORLabel">(Set to ADOR XMPie.Email.Sender.Country)</span>
                                    <asp:CustomValidator ID="CountryCustomValidator" runat="server" Display="None"
                                        ErrorMessage="Please specify a valid Country for the Custom option in the Email Settings section." ValidateEmptyText="true"
                                        ControlToValidate="txtCountryPlaceholder" ClientValidationFunction="ValidateCountry"
                                        OnServerValidate="txtCountryPlaceholder_ServerValidate">
                                    </asp:CustomValidator>
                                </div>
                            </div>
                        </div>
                        <div class="PlaceholderRadioButtonDiv">
                            <asp:RadioButton ID="rbDefaultPlaceholders" runat="server" Text="Use Delivery Provider defaults" GroupName="rbPhysicalAddress" />
                            <%--<a class="HelpItemLink HelpButton" rel=""></a>--%>
                        </div>
                        <div class="PlaceholderDiv">
                            <div class="PlaceholderSubDiv" style="padding-top:0;">
                                <span class="formtext">
                                    Obtain the data from email delivery provider account settings.<br />
                                    <b>Supported Email Service Providers:</b> Exact Target.<br />
                                    Note: The following Delivery Providers are not supported - SMTP, ExactTarget Enhanced and XMPie Email Service Enhanced.
                                </span>
                            </div>
                        </div>
                    </div>
                    <div id="UnsubscribeDiv" style="padding-top:15px;">
                        <span class="form-prompt">Unsubscribe Web address</span>
                        <span style="padding-left:20px;" class="formtext OptOutADORLabel">(Set to ADOR XMPie.Email.Commercial.UnsubscribeURL)</span>
                        <div style="padding-top:5px; padding-left:20px;"><span class="smallformtext"><b>Note:</b> these settings can be overwritten by campaigns of this account.</span></div>
                        <div class="PlaceholderRadioButtonDiv">
                            <asp:RadioButton ID="rbGenericUnsubscribe" runat="server" Text="Use the generic Unsubscribe page" GroupName="rbUnsubscribe" />
                        </div>
                        <div class="PlaceholderRadioButtonDiv">
                            <asp:RadioButton ID="rbCustomUnsubscribe" runat="server" Text="Custom" GroupName="rbUnsubscribe" />
                            <span class='RedFont'>*</span>
                            <asp:TextBox ID="txtCustomUnsubscribe" runat="server" CssClass="formtext" Width="500px" style="margin-left:30px;"></asp:TextBox>
                            <asp:CustomValidator ID="UnsubscribeCustomValidator" runat="server" Display="None"
                                ErrorMessage="Please specify a valid Web Address in the Custom field for the Unsubscribe Web Address option in the Email Settings section." ValidateEmptyText="true"
                                ControlToValidate="txtCustomUnsubscribe" ClientValidationFunction="ValidateUnsubscribe"
                                OnServerValidate="txtCustomUnsubscribe_ServerValidate">
                            </asp:CustomValidator>
                        </div>
                        <div class="PlaceholderRadioButtonDiv">
                            <div>
                                <asp:RadioButton ID="rbDefaultUnsubscribe" runat="server" Text="Use defaults of delivery provider’s" GroupName="rbUnsubscribe" />
                                <%--<a class="HelpItemLink HelpButton" rel=""></a>--%>
                            </div>
                        </div>
                        <div class="PlaceholderDiv">
                            <div class="PlaceholderSubDiv" style="padding-top:0;">
                                <span class="formtext">
                                    <b>Supported Email Service Providers:</b> Exact Target.<br />
                                    Note: The following Delivery Providers are not supported - SMTP, ExactTarget Enhanced and XMPie Email Service Enhanced.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="EmailSettingsFrame">
                <div>
                    <span class="form-prompt">Email Footers</span>
                </div>
                <div style="padding-left:15px;">
                    <div id="HtmlFooterDiv" style="padding-top:10px;">
                        <div>
                            <div style="float:left;"><span class="form-prompt">Email HTML Footer:</span></div>
                            <div class="EmailFooterMiddleDiv" style="padding-left:5px;">
                                <span class="formtext">
                                    An Email HTML footer can be appended to all email documents. The values set according to<br />Email Service Providers
                                    in the fields below will appear as ADOR records while editing the email.<br />The ADOR will be replaced before email is sent.
                                </span>
                             </div>
                        </div>
                        <div class="EmailFooterBottomDiv">
                            <div class="EmailFooterMiddleDiv">
                                <span class="form-prompt">Preview:</span>
                            </div>
                            <div class="EmailFooterDiv">
                                <input type="hidden" id="hfEmailHtmlFooter" class="hfEmailHtmlFooter" runat="server" />
                                <div id="pnlEmailHtmlFooter" runat="server" class="EmailFooterTextDiv pnlEmailHtmlFooter"></div>
                                <div class="EmailFooterRightDiv">
                                    <a id="aRestoreHtmlFooter" href="javascript:void(0);" class="hyperlinkformtext EmailFooterRestoreLink">Restore defaults</a>
                                    <div class="EmailFooterEditButtonDiv">
                                        <input id="btnEditEmailHtmlFooter" type="button" value="Edit Email HTML Footer" class="ButtonLarge180" onmouseover="changeButton(this, 'ButtonLarge180Over')" onmouseout="changeButton(this, 'ButtonLarge180')" />
                                    </div>
                                </div>    
                            </div>
                        </div>
                    </div>
                    <div id="TextFooterDiv" style="padding-top:20px; clear:both; padding-bottom:10px;">
                        <div>
                            <div style="float:left;"><span class="form-prompt">Email Text Footer:</span></div>
                            <div class="EmailFooterMiddleDiv" style="padding-left:10px;">
                                <span class="formtext">
                                    An Email text footer can be appended to all email documents. The values set in the fields below<br />will appear as ADOR
                                    records while editing the email.<br />The ADOR will be replaced before email is sent.
                                </span>
                             </div>
                        </div>
                        <div class="EmailFooterBottomDiv">
                            <div class="EmailFooterMiddleDiv">
                                <span class="form-prompt">Preview:</span>
                            </div>
                            <div class="EmailFooterDiv">
                                <input type="hidden" id="hfEmailTextFooter" class="hfEmailTextFooter" runat="server" />
                                <div id="pnlEmailTextFooter" runat="server" class="EmailFooterTextDiv pnlEmailTextFooter"></div>
                                <div class="EmailFooterRightDiv">
                                    <a id="aRestoreTextFooter" href="javascript:void(0);" class="hyperlinkformtext EmailFooterRestoreLink">Restore defaults</a>
                                    <div class="EmailFooterEditButtonDiv">
                                        <input id="btnEditEmailTextFooter" type="button" value="Edit Email Text Footer" class="ButtonLarge180" onmouseover="changeButton(this, 'ButtonLarge180Over')" onmouseout="changeButton(this, 'ButtonLarge180')" />
                                    </div>
                                </div>    
                            </div>
                        </div>
                    </div>
                    <div style="clear:both; padding-bottom:10px;"></div>
                </div>
            </div>
        </asp:Panel>
    </div>
    </div>

<div id="EmailEditorDiv" class="DestroyDialogPanel">
    <iframe id="iframeEmailFooterEditor" frameborder='0' width="100%" height="100%" scrolling="auto" style="display:none;"></iframe>
</div>
  
<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    $("#<%= rbCustomPlaceholders.ClientID %>").click(function()
    {
        $(".CustomPlaceholderTextBox").removeAttr("disabled");
    });
    
    $("#<%= rbDefaultPlaceholders.ClientID %>").click(function()
    {
        $(".CustomPlaceholderTextBox").attr("disabled", "disabled");
    });
    
    $("#<%= rbCustomUnsubscribe.ClientID %>").click(function()
    {
        $("#<%= txtCustomUnsubscribe.ClientID %>").removeAttr("disabled");
    });
    
    $("#<%= rbDefaultUnsubscribe.ClientID %>").click(function()
    {
        $("#<%= txtCustomUnsubscribe.ClientID %>").attr("disabled", "disabled");
    });
    
    $("#btnEditEmailHtmlFooter").click(function()
    {   
        OpenEmailFooterEditor("HTML");      
        return false; 
    });
    
    $("#btnEditEmailTextFooter").click(function()
    {   
        OpenEmailFooterEditor("Text");      
        return false; 
    });
        
    $("#aRestoreHtmlFooter").click(function()
    {
        var defaultHtmlFooter = '<%= DefaultEmailHtmlFooter %>';
        $(".hfEmailHtmlFooter").val(EncodeXmlSpecialCharacters(defaultHtmlFooter));
        $(".pnlEmailHtmlFooter").html(defaultHtmlFooter);
        return false;
    });
    
    $("#aRestoreTextFooter").click(function()
    {
        var defaultTextFooter = '<%= DefaultEmailTextFooter %>';
        $(".hfEmailTextFooter").val(EncodeXmlSpecialCharacters(defaultTextFooter));
        $(".pnlEmailTextFooter").html(defaultTextFooter);
        return false;
    });
});

function OpenEmailFooterEditor(inEditorType)
{ 
    var $iframe = $('#iframeEmailFooterEditor');
    $iframe.attr('src', '/XMPieDashboard/Dialogs/EmailFooterEditor.aspx?EditorType=' + inEditorType + "&AccountID=<%= AccountID %>");
    $iframe.attr('style', 'display:block;');
    
    var editorTitle = "Edit Email HTML Footer";
    if (inEditorType.toLowerCase() != "html")
        editorTitle = "Edit Email Text Footer";

    $("#EmailEditorDiv").dialog(
    {
        autoOpen: true,
        modal: true,
        title: editorTitle,
        height: 650,
        width: $(document).width() * 0.7,
        position: 'center',
        close : function()
        { 
            $iframe.attr('style', 'display:none;');
        }
    });
}

function ValidateBusinessName(source, arguments)
{
    if (!$("#<%= rbCustomPlaceholders.ClientID %>").is(':checked'))
        return;
        
    if ($.trim($("#<%= txtBusinessNamePlaceholder.ClientID %>").val()) == "")
        arguments.IsValid = false;
}

function ValidateAddress(source, arguments)
{
    if (!$("#<%= rbCustomPlaceholders.ClientID %>").is(':checked'))
        return;
        
    if ($.trim($("#<%= txtAddressPlaceholder.ClientID %>").val()) == "")
        arguments.IsValid = false;
}

function ValidateCity(source, arguments)
{
    if (!$("#<%= rbCustomPlaceholders.ClientID %>").is(':checked'))
        return;
        
    if ($.trim($("#<%= txtCityPlaceholder.ClientID %>").val()) == "")
        arguments.IsValid = false;
}

function ValidateCountry(source, arguments)
{
    if (!$("#<%= rbCustomPlaceholders.ClientID %>").is(':checked'))
        return;
        
    if ($.trim($("#<%= txtCountryPlaceholder.ClientID %>").val()) == "")
        arguments.IsValid = false;
}

function ValidateUnsubscribe(source, arguments)
{
    if (!$("#<%= rbCustomUnsubscribe.ClientID %>").is(':checked'))
        return;
        
    if ($.trim($("#<%= txtCustomUnsubscribe.ClientID %>").val()) == "")
        arguments.IsValid = false;
}

function IsAccountHasPorts()
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'IsAccountHasPorts',  
                    'AccountID': '<%= AccountID %>'};
    var jsonResult = GetSynchJSON(url, postData);
        
    if (typeof(jsonResult.result) != "undefined" && jsonResult.result.toLowerCase() == "true")
    {
        return true;
    }
    
    return false;
}
</script>
</asp:content>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      