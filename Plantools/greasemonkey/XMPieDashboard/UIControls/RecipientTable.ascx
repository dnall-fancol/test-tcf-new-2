<%@ control language="C#" autoeventwireup="true" inherits="UIControls_RecipientTable, App_Web_recipienttable.ascx.ccb98de5" %>

<div>
    <input type="hidden" id="hfState" runat="server" class="hfState" />
    <input type="hidden" id="hfCompatibleTables" runat="server" class="hfCompatibleTables"  />
    <input type="hidden" id="hfAccountID" runat="server" class="hfAccountID" />
    <input type="hidden" id="hfCampaignID" runat="server" class="hfCampaignID" />
    <input type="hidden" id="hfPlanID" runat="server" class="hfPlanID" />
    <input type="hidden" id="hfDataSourceID" runat="server" class="hfDataSourceID" />
    <input type="hidden" id="hfGetCompatibleTablesFunctionName" value="<%= GetCompatibleTablesFunctionName %>" />
    <input type="hidden" id="hfGetCompatibleTablesInProcess" value="0" />
    <input type="hidden" id="hfSelectedRecipientTable" runat="server" class="hfSelectedRecipientTable" />
    <input type="hidden" id="hfAdaptForWebPage" value="<%= IsAdaptForWebPage %>" />
    <input type="hidden" id="hfShowRecipientsCount" value="<%= ShowRecipientsCount %>" />
    <input type="hidden" id="hfPortPage" value="<%= IsPortPage %>" />
    <input type="hidden" id="hfNoRecipientTables" value="0" runat="server" class="hfNoRecipientTables" />
    <input type="hidden" id="hfFileBasesDataSource" value="0" runat="server" />
    <input type="hidden" id="hfErrorConnectingDB" value="0" runat="server" />
    <select id="ddlRecipientTables">
        <% if (!IsAdaptForWebPage){%>
        <option>--Select--</option>
        <%}%>
        <% if (ViewBag.RecipientTables != null){ %>
            <% foreach (string recipientTable in ViewBag.RecipientTables)
               { %>
			    <option <%=(recipientTable==ViewBag.SelectedRecipientTable ? "selected=\"selected\"" : "")%> 
                    value="<%=recipientTable%>"><%=recipientTable%></option>
		    <% } %>
		<%} %>
        <% if (!IsAdaptForWebPage){%>
        <option>--------------------</option>
        <option>Add Table...</option>
        <%} %>
    </select>
    <span id="divRecipientsCount" style="display:none;">
        <span>(</span><span id="lblRecipientsCount" class="lblRecipientsCount" runat="server"></span><span> records)</span>
    </span>
    <div id="lblDetectingTablesFailedMessage" class="ErrorMessage" style="display:none;color:Red;">
        Error detecting Recipient Tables.
    </div>
    <div id="lblNoTablesMessage" runat="server" class="ErrorMessage" style="display:none;color:Red;">
        This Recipients Data Source doesn’t contain any Recipient Tables.
        <% if (!IsAdaptForWebPage)
           { %>
        <a id="aAddTables"  href="javascript:void(0);" style="padding-left:10px;" class="hyperlinkformtext">Add Table...</a>  
        <% } %>
    </div>
    <div id="lblFileBasedDataSourceMessage" class="ErrorMessage" style="display:none;color:Red;">
        This Recipients Data Source is a file-based Data Source and cannot be used.
    </div>
    <div id="lblConnectionErrorMessage" class="ErrorMessage" style="display:none;color:Red;">
        Failed to connect to the database.
    </div>
    <div id="RecipientTableLoadingDiv" class="LoadingDiv" style="display:none;">
        <span>Detecting Recipient Tables, please wait...</span>
    </div>         
    <a id="aDataAdvancedSettings" href="javascript:void(0);" class="WebWizardLink" style="padding-left:5px; display:none;">Advanced Settings</a>    
</div>

<script type="text/javascript" language="javascript" src="../Scripts/UserControlsJS/RecipientTable.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    RecipientTable_InitControls("<%= LinkCssClass %>", "<%= RecipientTablesDropDownCssClass %>", "", "<%= NoTablesErrorMessageCssClass %>", "<%= IsPostBack %>");
    RecipientTable_InitEvents();
});
</script>
