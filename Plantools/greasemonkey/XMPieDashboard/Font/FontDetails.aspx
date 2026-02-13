<%@ page language="C#" autoeventwireup="true" inherits="Font_FontDetails, App_Web_fontdetails.aspx.b122f0a6" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/DetailButtons.ascx" TagName="DetailButtons" TagPrefix="uc3" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <uc1:CampaignComponents id="CampaignComponentsList" runat="server">
    </uc1:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="FontTopBlueDiv" runat="server" />
    <uc3:DetailButtons ID="DetailButtons1" runat="server" />
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <asp:DetailsView ID="FontDetailsView" runat="server" AutoGenerateRows="False" 
                     DataKeyNames="fontID" DataSourceID="FontObjectDataSource" 
                     width="50%">
        <Fields>
            <asp:BoundField DataField="Name" HeaderText="Name:" />
            <asp:BoundField DataField="FileName" HeaderText="File Name:" />
            <asp:BoundField DataField="CreatedByName" HeaderText="Created By:" />
            <asp:BoundField DataField="CreatedDate" HeaderText="Created:" />
            <asp:BoundField DataField="ModifiedByName" HeaderText="Modified By:" />
            <asp:BoundField DataField="ModifiedDate" HeaderText="Modified:" />
        </Fields>
    </asp:DetailsView>
    <asp:ObjectDataSource ID="FontObjectDataSource" runat="server" SelectMethod="Get"
        TypeName="XMPieDashboard.Font" DataObjectTypeName="XMPieDashboard.Font">
        <SelectParameters>
            <asp:QueryStringParameter Name="inFontID" QueryStringField="FontID" Type="string" />
        </SelectParameters>
     </asp:ObjectDataSource>    
</asp:content>    

