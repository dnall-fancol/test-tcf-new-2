<%@ page language="C#" autoeventwireup="true" inherits="Asset_AssetDetails, App_Web_assetdetails.aspx.d0db31c4" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/DetailButtons.ascx" TagName="DetailButtons" TagPrefix="xmpie" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server" />
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="AssetTopBlueDiv" runat="server" />
    <xmpie:DetailButtons ID="DetailButtons1" runat="server" />
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <asp:DetailsView ID="AssetDetailsView" runat="server" AutoGenerateRows="False" 
                     DataKeyNames="assetID" DataSourceID="AssetObjectDataSource" 
                     OnDataBound="AssetDetailsView_DataBound">
        <Fields>
            <asp:BoundField DataField="Name" HeaderText="Name:"  HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="Type" HeaderText="Type:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="FileName" HeaderText="File Name:" HeaderStyle-Width="150px"/>
            <asp:TemplateField HeaderText="Created By:" HeaderStyle-Width="150px">
                <ItemTemplate>
                    <asp:Label ID="CreatedByLabel" runat="server" Text='<%# Bind("CreatedByName") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:BoundField DataField="CreatedDate" HeaderText="Created:" HeaderStyle-Width="150px"/>
            <asp:TemplateField HeaderText="Modified By:" HeaderStyle-Width="150px">
                <ItemTemplate>
                    <asp:Label ID="ModifiedByLabel" runat="server" Text='<%# Bind("ModifiedByName") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:BoundField DataField="ModifiedDate" HeaderText="Modified:" HeaderStyle-Width="150px"/>
            <asp:BoundField DataField="CheckedoutUserName" HeaderText="Checked Out By:" HeaderStyle-Width="150px"/>
        </Fields>
    </asp:DetailsView>
    
    <table cellspacing="4" cellpadding="0" border="0">
    <tr>
        <td valign="top" style="width:150px;">
            <span class="form-prompt">Contents:</span>
        </td>
        <td>
	        <asp:Literal ID="AssetFlash" Visible="false" runat="server"></asp:Literal>	    	   
            <iframe runat="server" id="AssetIframeImage" visible="false"></iframe>
            <img runat="server" id="AssetImage" visible="false" />
        </td>
    </tr>
    </table>
    
    <asp:ObjectDataSource ID="AssetObjectDataSource" runat="server" SelectMethod="Get"
                          TypeName="XMPieDashboard.Asset" 
                          DataObjectTypeName="XMPieDashboard.Asset"
                          OnSelected="AssetObjectDataSource_Selected">
        <SelectParameters>
            <asp:QueryStringParameter Name="inAssetID" QueryStringField="AssetID" Type="string" />
            <asp:Parameter Direction="Output" Name="outAssetType" Type="Int32" />
            <asp:Parameter Direction="Output" Name="outCheckedoutUserID" Type="string" />
        </SelectParameters>
     </asp:ObjectDataSource>    
</asp:content>    

