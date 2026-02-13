<%@ control language="C#" autoeventwireup="true" inherits="Settings_DeliveryProviderPreflight, App_Web_deliveryproviderpreflight.ascx.f634c32f" %>
<style type="text/css">
    #preflight
    {
        padding : 10px;
    }
    .Label
    {
	    float: left;
	    clear: both;
	    width: 160px;
    }
    .Content
    {
        display:inline;
    }
    #preflight ul
    {
        margin: 0px;
	    padding: 0px;
	    list-style-type: none;
    }
    #preflight li
    {
        list-style-type: none;
	    margin: 3px;
	    padding: 0px;
	    display: block;
    }
    
	.EmailNoteLabel
	{
	    float:left;
	    text-align : left;
	    border : 3px solid gray;
	    margin : 15px;
	    padding : 10px;
	    width : 470px;
	    display:block;
	    clear:both;
	    white-space: nowrap !important;
    }
    </style>
<asp:Panel ID="EditPanel" runat="server">
    <div id="preflight">
        <ul>
            <li>
                <div class="Label">
                    <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                    <span class='RedFont'>*</span>
                </div>
                <div class="Content">
                    <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="240" MaxLength="255"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Please specify a valid Name."
                        ID="NameRequiredFieldValidator" Display="None" runat="server"></asp:RequiredFieldValidator>
                </div>
            </li>
            <li>
                <div>
                    &nbsp;</div>
            </li>
            <li>
                <div class="Label">
                    <label class="form-prompt">
                        HTML Validation
                    </label>
                </div>
                <div class="Content">
                    <asp:DropDownList ID="DropDownValidateHTML" onchange="ValidateDropDown(this, 'NoValidation', 'DropDownValidateHTMLError', false);"
                        CssClass="formtext" rel="preflight" Width="240" runat="server">
                        <asp:ListItem Text="No Validaton" Value="NoValidation" Selected="True"></asp:ListItem>
                        <asp:ListItem Text="Only On Errors" Value="ErrorsOnly"></asp:ListItem>
                        <asp:ListItem Text="Warnings and Errors" Value="WarningsAndErrors"></asp:ListItem>
                    </asp:DropDownList>
                </div>
            </li>
            <li>
                <div>
                    This option checks whether email body uses valid HTML syntax.</div>
            </li>
            <li>
                <div>
                    <div class="ErrorText" id="DropDownValidateHTMLError" style="display: none">
                        <!-- Validate HTML Comment here -->
                    </div>
                </div>
            </li>
            <li>
                <div>
                    &nbsp;</div>
            </li>
            <li>
                <div class="Label">
                    <label class="form-prompt">
                        Links Validation
                    </label>
                </div>
                <div class="Content">
                    <asp:DropDownList rel="preflight" ID="DropDownListValidateLinks" onchange="ValidateDropDown(this, 'NoLinks', 'DropDownListValidateLinksError', false);"
                        CssClass="formtext" Width="240" runat="server">
                        <asp:ListItem Text="No Validaton" Value="NoLinks" Selected="True"></asp:ListItem>
                        <asp:ListItem Text="Images Only" Value="Images"></asp:ListItem>
                        <asp:ListItem Text="Links Only" Value="Links"></asp:ListItem>
                        <asp:ListItem Text="All Links" Value="AllLinks"></asp:ListItem>
                    </asp:DropDownList></div>
            </li>
            <li>
                <div>
                    This option checks HTML email body for broken links, anchors or referenced objects
                    that cannot be found.</div>
            </li>
            <li>
                <div>
                    <div class="ErrorText" id="DropDownListValidateLinksError" style="display: none">
                        <!-- Validate Links Comment here -->
                    </div>
                </div>
            </li>
            <li>
                <div>
                    &nbsp;</div>
            </li>
            <li>
                <div>
                    <asp:Label ID="ProxyServerLabel" runat="server" CssClass="form-prompt" Text="Proxy Server:"></asp:Label>
                </div>
            </li>
            <li>
                <div class="Label">
                    <asp:Label ID="ProxyAddressLabel" Style="padding-left: 25px;" runat="server" CssClass="formtext"
                        Text="Address:"></asp:Label>
                </div>
                <div class="Content">
                    <asp:TextBox ID="ProxyAddressTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                    <asp:CustomValidator ID="ProxyAddressCustomValidator" runat="server" ErrorMessage="Please specify a valid Proxy Server Address, or delete the Port number."
                        ClientValidationFunction="ValidateProxyAddress" ControlToValidate="ProxyAddressTextBox"
                        Display="None" OnServerValidate="ProxyAddressCustomValidator_ServerValidate"
                        ValidateEmptyText="True">
                    </asp:CustomValidator>
                </div>
            </li>
            <li>
                <div class="Label">
                    <asp:Label ID="ProxyPortLabel" runat="server" Style="padding-left: 25px;" CssClass="formtext"
                        Text="Port:"></asp:Label>
                </div>
                <div class="Content">
                    <asp:TextBox ID="ProxyPortTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                    <asp:RangeValidator ID="ProxyPortRangeValidator" runat="server" ErrorMessage="Please specify a valid Port number (1-65535)."
                        ControlToValidate="ProxyPortTextBox" Display="None" MaximumValue="65535" MinimumValue="1"
                        Type="Integer"></asp:RangeValidator>
                    <asp:CustomValidator ID="ProxyPortCustomValidator1" runat="server" ErrorMessage="Please specify a valid Port number (1-65535)."
                        ClientValidationFunction="ValidateProxyPort1" ControlToValidate="ProxyPortTextBox"
                        Display="None" OnServerValidate="ProxyPortCustomValidator1_ServerValidate" ValidateEmptyText="True">
                    </asp:CustomValidator>
                    <asp:CustomValidator ID="ProxyPortCustomValidator2" runat="server" ErrorMessage="Please specify a Port for the Proxy Server."
                        ClientValidationFunction="ValidateProxyPort2" ControlToValidate="ProxyPortTextBox"
                        Display="None" OnServerValidate="ProxyPortCustomValidator2_ServerValidate" ValidateEmptyText="True">
                    </asp:CustomValidator>
                </div>
            </li>
            <li>
                <div class="EmailNoteLabel">
                        <b>Note:</b>
                        <br />
                        Running Preflight on HTML emails may affect tracking information. 
                        <br />
                        If your email uses tracking of links or images,
                        <br />
                        you should consider purging these events from the tracking database.
                        <br />
                        <!--<div>&nbsp;</div><div>A parameters called <em><b>XMPiePreflight</b></em> will be added to each requested link.</div>-->
                        &nbsp;
                        <br />
                        For more information, refer to your documentation.
                </div>
            </li>
        </ul>
    </div>
</asp:Panel>

<script language="javascript" type="text/javascript">
//port validation - if port contains only spaces, return error message.
function ValidateProxyPort1(source, arguments)
{
    var proxyPortTextBox = document.getElementById('<%= ProxyPortTextBox.ClientID %>');
    
    if (proxyPortTextBox.value.replace(/\s*/g,"") == "" && proxyPortTextBox.value.length > 0)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateProxyPort2(source, arguments)
{
    var proxyAddressTextBox = document.getElementById('<%= ProxyAddressTextBox.ClientID %>');
    var proxyPortTextBox = document.getElementById('<%= ProxyPortTextBox.ClientID %>');
    
    if (proxyPortTextBox.value.replace(/\s*/g,"") == "" && proxyAddressTextBox.value.replace(/\s*/g,"").length > 0)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateProxyAddress(source, arguments)
{
    var proxyAddressTextBox = document.getElementById('<%= ProxyAddressTextBox.ClientID %>');
    var proxyPortTextBox = document.getElementById('<%= ProxyPortTextBox.ClientID %>');
    
    if (proxyAddressTextBox.value.replace(/\s*/g,"") == "" && proxyPortTextBox.value.replace(/\s*/g,"").length > 0)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}
function ValidateDropDown(dropdown, toCompare, toShowIf, equal)
{
    var display = equal ? (dropdown.value == toCompare ? "" : "none") : (dropdown.value == toCompare ? "none" : "")
    document.getElementById(toShowIf).style.display = display;
}
var selects = document.getElementsByTagName('select'); for(x=0;x<selects.length;x++){ if (selects[x].getAttribute('rel') == 'preflight'){selects[x].onchange();}}
</script>

