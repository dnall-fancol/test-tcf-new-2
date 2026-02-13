<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionRecipient, App_Web_productionrecipient.ascx.cbb1f105" %>

<%@ Register Src="~/UIControls/RecipientTable.ascx" TagName="RecipientTable" TagPrefix="xmpie" %> 

<div class="ProductionSectionPadding">
<asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
<asp:Panel ID="RecipientInfoTitlePanel" runat="server" CssClass="FirstProductionSectionTitle">
	<img id="RecipientInfoImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle"/>
	<asp:Label ID="RecipientsTitleLabel" runat="server" Text="Recipients" CssClass="SectionTitle"></asp:Label>
</asp:Panel>
<asp:Panel ID="RecipientInfoPanel" runat="server" CssClass="ProductionSection">
    <table border="0" cellspacing="4" cellpadding="0">
        <tr runat="server" id="PortTR">
            <td valign="top">
                <asp:RadioButton ID="rbPort" runat="server" GroupName="Recipients" CssClass="formtext" />
                <span class="form-prompt">Copy from Port: </span>
            </td>
            <td style="padding-bottom:5px;">
                <asp:DropDownList id="ddlPort" runat="server" CssClass="formtext Port"></asp:DropDownList>
                <asp:Label ID="lblNoPorts" runat="server" Text="<i>No Port was defined.</i>"></asp:Label><br />
                <asp:LinkButton ID="lbDefinePort" runat="server" Text="Define a new Port" Visible="false" 
                    OnClick="lbDefinePort_Click" CausesValidation="False" CssClass="hyperlinkformtext" style="cursor:hand;">
                </asp:LinkButton>
                <asp:CustomValidator ID="cvPortExist" runat="server" Display="None" ClientValidationFunction="ValidatePortExist" 
                    ErrorMessage="No Port is defined. Please define a new Port or select Recipients Data Source.">
                </asp:CustomValidator>
            </td> 
        </tr>
        <tr>           
            <td>
                <asp:RadioButton ID="rbRecipients" runat="server" GroupName="Recipients" CssClass="formtext" />
                <span class="form-prompt">Recipients Data Source:</span>
            </td>
            <td>
                <asp:DropDownList id="ddlRecipientDataSource" runat="server" CssClass="formtext Recipients"></asp:DropDownList> 
            </td> 
        </tr>
        <tr valign="middle">
            <td style="padding-left:15px">
                 <asp:RadioButton ID="rbFilterTypeTable" runat="server" CssClass="formtext Recipients" Text="Table (No. Recipients)" GroupName="FilterType" />
                 <input type="hidden" id="hfTableRadioButtonClientID" value="<%= rbFilterTypeTable.ClientID %>" class="hfTableRadioButton" />
                 <asp:Label ID="lblFilterTypeTable" runat="server" Text="Table (No. Recipients)" CssClass="TableText" Visible="false"></asp:Label>
            </td>  
            <td>
                <xmpie:RecipientTable ID="ucRecipientTable" runat="server" /> 
                <asp:customvalidator runat="server" id="RecipientTableCustomValidator" display="None" 
                    clientvalidationfunction="ValidateTableName" 
                    ErrorMessage="A Recipient Table must be selected.<br />Either- add a table by clicking the <b>Add tables...</b> link, or use one of the other options (<b>Plan filter</b> or <b>Query</b>).">
                </asp:customvalidator>                
		    </td>        
        </tr>
        <tr id="FilterTypeFilterTR" runat="server">
            <td style="padding-left:15px">
                 <asp:RadioButton ID="rbFilterTypeFilter" runat="server" CssClass="formtext Recipients rbFilter" Text="Plan Filter" GroupName="FilterType" />
            </td>   
            <td>
                <asp:DropDownList ID="ddlRecipientFilter" runat="server" CssClass="formtext Recipients Filter"></asp:DropDownList>
                <asp:Label id="lblNoFilter" runat="server" CssClass="formtext" Visible="false" Text="No filter is defined in the plan file."></asp:Label>
		    </td>        
        </tr>            
        <tr id="FilterTypeQueryTR" runat="server">
            <td style="padding-left:15px" valign="top">
                 <asp:RadioButton ID="rbFilterTypeQuery" runat="server" CssClass="formtext Recipients" Text="Query" GroupName="FilterType" />
            </td> 
            <td>
                <asp:TextBox ID="txtRecipientQuery" runat="server" TextMode="MultiLine" rows="2" Width="350px" CssClass="Recipients Query"></asp:TextBox>
                <asp:customvalidator runat="server" id="RecipientQueryCustomValidator" display="None" 
                    clientvalidationfunction="ValidateQueryIsNotEmpty" ErrorMessage="Please enter a query. Otherwise select either 'Plan Filter' or 'Table Name'.">
                </asp:customvalidator>                 
		    </td>        
        </tr>
     </table>
     <asp:Panel id="DataSourceVisibilityPanel" runat="server">
     <table border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td style="padding-left:24px" id="AdditionalDataSourcesTD">
                <span id="lblAdditionalDataSources" class="form-prompt">Additional Data Sources</span>
            </td>
        </tr>
        <tr>
            <td style="padding-left:32px">
                <asp:datalist id="SchemaDataList" runat="server">
		            <ItemTemplate>
		                <table border="0" cellspacing="1" cellpadding="0">
		                    <tr>
		                        <td id="SchemaNameTD" runat="Server">
                                    <asp:Label id="lblSchemaName" runat="server" CssClass="formtext"></asp:Label>
                                </td>
                                <td>
                                    <asp:DropDownList id="ddlDataSource" runat="server" 
                                        CssClass="formtext Recipients" style="margin-right:20px;"></asp:DropDownList>
                                </td>
                            </tr>
                        </table>
		            </ItemTemplate>
	            </asp:datalist>
	        </td>
        </tr>
     </table> 
     </asp:Panel>     
    <input type="hidden" id="hfConnectionError" value="" />  
    <input type="hidden" id="hfCustomerValidator1ClientID" value="<%= CustomValidator1.ClientID %>" />
    <asp:CustomValidator ID="CustomValidator1"  runat="server" Display="None" Enabled="false" ClientValidationFunction="ValidateGetCompatibleTables"  />
    </asp:Panel>
</div>

<script type="text/javascript" language="javascript" src="../Scripts/UserControlsJS/ProductionRecipient.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script language="javascript" type="text/javascript">
$(document).ready(function()
{
    var $rbPort = $("#<%= rbPort.ClientID %>");
    var $rbRecipients = $("#<%= rbRecipients.ClientID %>");
    var $rbTable = $("#<%= rbFilterTypeTable.ClientID %>");
    var $rbFilter = $("#<%= rbFilterTypeFilter.ClientID %>");
    var $rbQuery = $("#<%= rbFilterTypeQuery.ClientID %>");
    var $ddlPort = $("#<%= ddlPort.ClientID %>");
    var $ddlRecipientDataSource = $("#<%= ddlRecipientDataSource.ClientID %>");
    var $lblFilterTypeTable = $("#<%= lblFilterTypeTable.ClientID %>");
    var $ddlFilter = $("#<%= ddlRecipientFilter.ClientID %>");
    var $lbDefinePort = $("#<%= lbDefinePort.ClientID %>");
    
    ProductionRecipient_InitControls($rbPort, $ddlPort, $rbRecipients, $rbTable, $rbFilter, $rbQuery, 
        $ddlRecipientDataSource, $lbDefinePort, "<%= PlanID %>", $lblFilterTypeTable, 
        "<%= SelectedRecipientTable %>", "<%= IsPostBack %>", $ddlFilter);
                                     
    ProductionRecipient_InitEvents($rbPort, $ddlPort, $rbRecipients, $rbTable, $rbFilter, $rbQuery, 
        $ddlRecipientDataSource, $lbDefinePort, "<%= PlanID %>", $ddlFilter);
});

function ValidateTableName(source, arguments)
{
    var $rbPort = $('#<%= rbPort.ClientID %>');
    var $rbFilter = $('#<%= rbFilterTypeFilter.ClientID %>');
    var $rbQuery = $('#<%= rbFilterTypeQuery.ClientID %>');

    if ($rbPort && $rbPort.is(':checked') ||
        $rbFilter && $rbFilter.is(':checked') || 
        $rbQuery && $rbQuery.is(':checked'))
    {
        arguments.IsValid = true;
        return;
    }

    if (!RecipientTable_ValidateSelectedTableName())
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateQueryIsNotEmpty(source, arguments)
{
    var $rbPort = $('#<%= rbPort.ClientID %>');
    var $rbQuery = $('#<%= rbFilterTypeQuery.ClientID %>');
    
    if ($rbPort && $rbPort.is(':checked'))
    {
        arguments.IsValid = true;
        return;
    }
    else
    {
        //If query radio button is selected and txtRecipientQuery is empty
        var $txtRecipientQuery = $('#<%= txtRecipientQuery.ClientID %>');
        if ($rbQuery && $rbQuery.is(':checked') && $txtRecipientQuery.val() == "")
        {
           arguments.IsValid = false; 
           return;
        }
    }
    
    arguments.IsValid = true;
}

function ValidatePortExist(source, arguments)
{
    var portRadioButton = $('#<%= rbPort.ClientID %>');
    var portDropDownList = $('#<%= ddlPort.ClientID %>');
    
    if (!portRadioButton || !portDropDownList)
        return;
        
    if (portRadioButton.checked && !portDropDownList)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}
</script>
