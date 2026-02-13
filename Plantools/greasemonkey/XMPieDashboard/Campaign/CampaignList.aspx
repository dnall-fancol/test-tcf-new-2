<%@ page language="C#" autoeventwireup="true" inherits="Campaign_CampaignList, App_Web_campaignlist.aspx.c1567390" masterpagefile="~/DashboardMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="~/UIControls/MessageBar.ascx" TagName="MessageBar" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="CampaignTopBlueDiv" runat="server" />
    <xmpie:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <xmpie:MessageBar ID="ucMessageBar" runat="server" />
    <div id="GridDiv" >
    <asp:GridView ID="CampaignGridView" runat="server" AutoGenerateColumns="False" 
                  DataSourceID="CampaignObjectDataSource" 
                  DataKeyNames="CampaignID" 
                  AllowSorting="True" OnSorted="CampaignGridView_Sorted" OnDataBound="CampaignGridView_DataBound" OnRowDataBound="CampaignGridView_RowDataBound">
        <Columns>
            <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                <HeaderTemplate>
					<asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                </HeaderTemplate>                    
                <ItemTemplate>
					<input type="checkbox" id="SelectBox" runat="server" class="cbCampaign" value='<%# Eval("CampaignID") %>' style="width:16px" />
                    <img id="Img1" src="/XmpieDashboard/images/listicons/list-campaign.png" width="18" alt="" runat="server" style="vertical-align:middle"/>
                    <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("CampaignID") %>' Text='<%# Server.HtmlEncode(XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Name")))) %>' ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Name"))) %>' OnClick="NameLinkButton_Click"></asp:LinkButton>                    
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="CampaignID" >
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("CampaignID") %>' Width='<%# GetSortWidth("CampaignID") %>' ImageUrl='<%# GetSortImage("CampaignID") %>' CommandName="sort" CommandArgument="CampaignID" meta:resourcekey="Imagebutton2Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="CampaignID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label2" runat="server" Text='<%# Eval("CampaignID") %>' meta:resourcekey="Label2Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="ModifiedDate">
                <HeaderTemplate>
					<asp:ImageButton id="Imagebutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" Height='<%# GetSortHeight("ModifiedDate") %>' Width='<%# GetSortWidth("ModifiedDate") %>' ImageUrl='<%# GetSortImage("ModifiedDate") %>' meta:resourcekey="Imagebutton4Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" meta:resourcekey="columnModifiedHeader">Modified</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label5" runat="server" Text='<%# Eval("ModifiedDate") %>' meta:resourcekey="Label5Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="ModifiedByName">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" Height='<%# GetSortHeight("ModifiedByName") %>' Width='<%# GetSortWidth("ModifiedByName") %>' ImageUrl='<%# GetSortImage("ModifiedByName") %>' CommandArgument="ModifiedByName" meta:resourcekey="Imagebutton5Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="ModifiedByName" meta:resourcekey="columnModifiedByHeader">Modified By</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label6" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("ModifiedByName"))) %>' meta:resourcekey="Label6Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Description">
                <HeaderTemplate>
					<asp:ImageButton id="Imagebutton6" runat="server" Height='<%# GetSortHeight("Description") %>' Width='<%# GetSortWidth("Description") %>' ImageUrl='<%# GetSortImage("Description") %>' CommandName="sort" CommandArgument="Description" meta:resourcekey="Imagebutton6Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton6" runat="server" CommandName="sort" CommandArgument="Description" meta:resourcekey="columnNameHeader">Description</asp:LinkButton>
                </HeaderTemplate>                    
                <ItemTemplate>
                    <asp:Label ID="Label7" runat="server" Text='<%# XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Description"))) %>' ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Description"))) %>' />
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField>
                <ItemTemplate>
                    <asp:LinkButton ID="DownloadLinkButton" runat="server" CommandName="Download" CommandArgument='<%# Eval("CampaignID") %>' Text="Download" OnClick="DownloadLinkButton_Click"></asp:LinkButton>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField>
                <ItemTemplate>
                    <asp:LinkButton ID="EditLinkButton" runat="server" CommandName="Edit" CommandArgument='<%# Eval("CampaignID") %>' Text="Edit" OnClick="EditLinkButton_Click"></asp:LinkButton>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField>
                <ItemTemplate>
                    <asp:HiddenField ID="DownloadJobsCount" runat="server" Value='<%# Eval("DownloadJobsCount") %>' />
                    <asp:LinkButton ID="LastJobLinkButton" runat="server" CommandName="LastJob" CommandArgument='<%# Eval("CampaignID") %>' Text="Last Job" OnClick="LastJobLinkButton_Click"></asp:LinkButton>
                </ItemTemplate>
            </asp:TemplateField>
            
        </Columns>
        <EmptyDataTemplate>
            <center><br />No campaigns have been defined.<br /><br />
            Click <i>New</i> or <i>Upload</i> to create a new campaign. 
            </center>
        </EmptyDataTemplate>
    </asp:GridView>
    </div>
    <asp:ObjectDataSource ID="CampaignObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.Campaign" SortParameterName="sortExpression">
        <SelectParameters>
            <asp:QueryStringParameter Name="inAccountID" QueryStringField="AccountID" Type="string" />        
        </SelectParameters>
    </asp:ObjectDataSource>
</asp:content>
