<%@ page language="C#" autoeventwireup="true" inherits="Document_DocumentDetails, App_Web_documentdetails.aspx.49b3123a" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>
<%@ Reference Control="~/UIControls/Header.ascx" %>

<%@ Register Src="../UIControls/DetailButtons.ascx" TagName="DetailButtons" TagPrefix="xmpie" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/RecentJob.ascx" TagName="RecentJob" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server">
    </xmpie:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="DocTopBlueDiv" runat="server" TitleText="Document" />
    <xmpie:DetailButtons ID="DetailButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv">
    <asp:DetailsView ID="DocumentDetailsView" runat="server" AutoGenerateRows="False" 
                     DataKeyNames="documentID" DataSourceID="DocumentObjectDataSource" 
                     OnDataBound="DocumentDetailsView_DataBound">
        <Fields>
            <asp:BoundField DataField="DisplayName" HeaderText="Name:" HeaderStyle-Width="150px" HtmlEncode="true"/>
            <asp:BoundField DataField="Type" HeaderText="Type:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="Storage" HeaderText="Storage Location:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="CreatedByName" HeaderText="Created By:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="CreatedDate" HeaderText="Created:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="ModifiedByName" HeaderText="Modified By:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="ModifiedDate" HeaderText="Modified:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="CheckedoutUserName" HeaderText="Checked Out By:" HeaderStyle-Width="150px"/>
        </Fields>
    </asp:DetailsView>
    <asp:PlaceHolder ID="DocumentPlaceHolder" runat="server"></asp:PlaceHolder>
    <table width="100%" border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td class="formdivider" colspan="2">&nbsp;</td>
        </tr>
    </table>        
    <xmpie:RecentJob ID="RecentJob1" runat="server" />
    </div>
    
    <asp:ObjectDataSource ID="DocumentObjectDataSource" runat="server" SelectMethod="Get"
        TypeName="XMPieDashboard.Document" DataObjectTypeName="XMPieDashboard.Document" 
        OnSelected="DocumentObjectDataSource_Selected">
        <SelectParameters>
            <asp:QueryStringParameter Name="inDocumentID" QueryStringField="DocumentID" Type="string" />
            <asp:Parameter Direction="Output" Name="outDocumentTypeID" Type="Int32" />  
            <asp:Parameter Direction="Output" Name="outStorageTypeID" Type="Int32" />  
            <asp:Parameter Direction="Output" Name="outControlPath" Type="String" />  
            <asp:Parameter Direction="Output" Name="outCheckedoutUserID" Type="Int32" />
            <asp:Parameter Direction="Output" Name="outIsDeployed" Type="Boolean" />
            <asp:Parameter Direction="Output" Name="outOnlineJobID" Type="Int32" />
        </SelectParameters>
     </asp:ObjectDataSource>  
     <script language="javascript">
        addOnloadEvent(OnLoadDocumentDetails);
     </script>  
</asp:content>
