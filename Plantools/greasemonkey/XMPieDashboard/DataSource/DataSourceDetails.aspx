<%@ page language="C#" autoeventwireup="true" inherits="DataSource_DataSourceDetails, App_Web_datasourcedetails.aspx.82cb3b16" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/DetailButtons.ascx" TagName="DetailButtons" TagPrefix="uc3" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="RecipientTables.ascx" TagName="RecipientTables" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <uc1:CampaignComponents id="CampaignComponentsList" runat="server">
    </uc1:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="DataSourceTopBlueDiv" runat="server" TitleText="DataSource" />
    <uc3:DetailButtons ID="DetailButtons1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
		<xmpie:StatusBar ID="StatusBar1" runat="server" />
		<asp:Label id="lblDataSourceUsedByPortMessage" runat="server" CssClass="ErrorText" width="100%" style="display:none;"></asp:Label>
		<asp:DetailsView ID="DataSourceDetailsView" runat="server" AutoGenerateRows="False" 
						 DataKeyNames="dataSourceID" DataSourceID="DataSourceObjectDataSource" 
						 OnDataBound="DataSourceDetailsView_DataBound">
			<Fields>
				<asp:BoundField DataField="Name" HeaderText="Name:" HeaderStyle-Width="150px"/>
				<asp:BoundField DataField="Type" HeaderText="Type:" HeaderStyle-Width="150px"/>
				<asp:BoundField DataField="CreatedByName" HeaderText="Created By:" HeaderStyle-Width="150px"/>
				<asp:BoundField DataField="CreatedDate" HeaderText="Created:" HeaderStyle-Width="150px"/>
				<asp:BoundField DataField="ModifiedByName" HeaderText="Modified By:" HeaderStyle-Width="150px"/>
				<asp:BoundField DataField="ModifiedDate" HeaderText="Modified:" HeaderStyle-Width="150px"/>
				<asp:BoundField DataField="CheckedoutUserName" HeaderText="Checked Out By:" HeaderStyle-Width="150px"/>
		   </Fields>
		</asp:DetailsView>
		<asp:ObjectDataSource ID="DataSourceObjectDataSource" runat="server" 
							  SelectMethod="Get" TypeName="XMPieDashboard.DataSource"
							  DataObjectTypeName="XMPieDashboard.DataSource" 
							  OnSelected="DataSourceObjectDataSource_Selected">
			<SelectParameters>
				<asp:QueryStringParameter Name="inDataSourceID" QueryStringField="DataSourceID" Type="string" />
				<asp:Parameter Direction="Output" Name="outDataSourceType" Type="string" />
				<asp:Parameter Direction="Output" Name="outCheckedoutUserID" Type="Int32" />
			</SelectParameters>
		 </asp:ObjectDataSource> 
		 <asp:PlaceHolder ID="DataSourcePlaceHolder" runat="server"></asp:PlaceHolder>

		<xmpie:RecipientTables ID="ucRecipientTables" runat="server" />

     </div>


<input type="hidden" id="hfCheckInUrl" runat="server" />
<input type="hidden" id="hfCheckInWindowName" runat="server" />  
<input type="hidden" id="hfCheckInWindowWidth" runat="server" />  
<input type="hidden" id="hfCheckInWindowHeight" runat="server" /> 
  
<script type="text/javascript" language="javascript">

	//For RecipientTables
	var DataSourceID = '<%= DataSourceID %>'; 
	var CampaignID = '<%= CampaignID %>';
	var AccountID = '<%= AccountID %>';

function OpenCheckInWindow(inValidateDataSourceUsedByPort)
{
    var checkInUrl = $("#<%= hfCheckInUrl.ClientID %>").val();
    var checkInWindowName = $("#<%= hfCheckInWindowName.ClientID %>").val();
    var checkInWindowWidth = $("#<%= hfCheckInWindowWidth.ClientID %>").val();
    var checkInWindowHeight = $("#<%= hfCheckInWindowHeight.ClientID %>").val();

    if (inValidateDataSourceUsedByPort.toLowerCase() == "false")
    {
        OpenWindow(checkInUrl, checkInWindowName, checkInWindowWidth, checkInWindowHeight);
        return;
    }
    
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'IsHostedDataSourceUsedByPort', 
                    'DataSourceID': '<%= DataSourceID %>', 
                    'CampaignID': '<%= CampaignID %>'};
    var jsonResult = GetSynchJSON(url, postData);
        
    if (typeof(jsonResult.result) == "undefined" || jsonResult.result.toLowerCase() == "false")
    {
        OpenWindow(checkInUrl, checkInWindowName, checkInWindowWidth, checkInWindowHeight);
        return;
    }
    
    var $lblDataSourceUsedByPortMessage = $("#<%= lblDataSourceUsedByPortMessage.ClientID %>");
    $lblDataSourceUsedByPortMessage.html("Check-in failed since data source is used by a port. To replace existing data source, add a new data source and select it.");
    $lblDataSourceUsedByPortMessage.show();
    return;
   }


   var UrlAdaptDSForWeb = '<%=ViewBag.UrlAdaptDSForWeb !=null ? ViewBag.UrlAdaptDSForWeb : ""  %>';

function OnAdaptDSForWebClick() {
   	OpenWindow(UrlAdaptDSForWeb, "AdaptCampaignForWeb", 700, 630);
	return false;
}
</script>
</asp:content>

