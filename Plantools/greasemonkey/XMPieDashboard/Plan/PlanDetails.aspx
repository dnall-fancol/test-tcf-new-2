<%@ page language="C#" autoeventwireup="true" inherits="Plan_PlanDetails, App_Web_plandetails.aspx.58f3eb61" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
         
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>
<%@ Reference Control="~/UIControls/Header.ascx" %>

<%@ Register Src="../UIControls/DetailButtons.ascx" TagName="DetailButtons" TagPrefix="uc3" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../UIControls/RecentJob.ascx" TagName="RecentJob" TagPrefix="uc4" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <uc1:CampaignComponents id="CampaignComponentsList" runat="server">
    </uc1:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="PlanTopBlueDiv" runat="server" />
    <uc3:DetailButtons ID="DetailButtons1" runat="server" />
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <asp:DetailsView ID="PlanDetailsView" runat="server" AutoGenerateRows="False" 
                     DataKeyNames="planID" DataSourceID="PlanObjectDataSource" 
                     OnDataBound="PlanDetailsView_DataBound">
        <Fields>
            <asp:BoundField DataField="Name" HeaderText="Name:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="CreatedByName" HeaderText="Created By:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="CreatedDate" HeaderText="Created:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="ModifiedByName" HeaderText="Modified By:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="ModifiedDate" HeaderText="Modified:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="CheckedoutUserName" HeaderText="Checked Out By:" HeaderStyle-Width="150px"/>
        </Fields>
    </asp:DetailsView>
    <uc4:RecentJob ID="RecentJob1" runat="server" />
    <asp:ObjectDataSource ID="PlanObjectDataSource" runat="server" SelectMethod="Get"
                          TypeName="XMPieDashboard.Plan" DataObjectTypeName="XMPieDashboard.Plan" 
                          OnSelected="PlanObjectDataSource_Selected">
        <SelectParameters>
            <asp:QueryStringParameter Name="inPlanID" QueryStringField="PlanID" Type="string" />
            <asp:Parameter Direction="Output" Name="outCheckedoutUserID" Type="Int32" />
            <asp:Parameter Direction="Output" Name="outIsDeployed" Type="Boolean" />
        </SelectParameters>
     </asp:ObjectDataSource>    
</asp:content>    
