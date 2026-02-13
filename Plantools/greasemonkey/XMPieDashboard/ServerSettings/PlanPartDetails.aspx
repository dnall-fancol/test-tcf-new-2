<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="ServerSettings_PlanPartDetails, App_Web_planpartdetails.aspx.5677d613" stylesheettheme="Default" %>

 <%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>
 
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../ServerSettings/ServerSettingsComponents.ascx" TagName="ServerSettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/DetailButtons.ascx" TagName="DetailButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:ServerSettingsComponents id="ServerSettingsComponentsList" runat="server">
    </xmpie:ServerSettingsComponents>
</asp:Content>

<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server"/>
    <xmpie:DetailButtons ID="DetailButtons1" runat="server" />
    <div id="GridDiv" > 
        <xmpie:StatusBar ID="StatusBar1" runat="server" />   
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
        <asp:DetailsView ID="PlanPartDetailsView" runat="server" AutoGenerateRows="False" 
                     DataKeyNames="PlanPartID" DataSourceID="PlanPartObjectDataSource">
        <Fields>
            <asp:BoundField DataField="DllName" HeaderText="Dll Name:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="FuncName" HeaderText="Function Name:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="Cache" HeaderText="Cache:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="Sync" HeaderText="Sync:" HeaderStyle-Width="150px"/>
        </Fields>
    </asp:DetailsView>  
    <asp:ObjectDataSource ID="PlanPartObjectDataSource" runat="server" SelectMethod="Get"
                          TypeName="XMPieDashboard.PlanPart" DataObjectTypeName="PlanPartDetails">
        <SelectParameters>
            <asp:QueryStringParameter Name="inPlanPartID" QueryStringField="PlanPartID" Type="string" />
        </SelectParameters>
     </asp:ObjectDataSource>  
    </div>
</asp:Content>

