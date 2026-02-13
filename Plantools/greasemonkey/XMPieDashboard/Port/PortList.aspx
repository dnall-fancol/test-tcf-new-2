<%@ page language="C#" autoeventwireup="true" inherits="Port_PortList, App_Web_portlist.aspx.b6beeb70" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <uc1:CampaignComponents id="CampaignComponentsList" runat="server">
    </uc1:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="TopBlueDiv1" runat="server" TitleText="Ports" />
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv" >
        <asp:GridView ID="PortGridView" runat="server" AutoGenerateColumns="False" 
                          DataKeyNames="Name" DataSourceID="PortObjectDataSource"
                          AllowSorting="True" OnRowDataBound="PortGridView_RowDataBound" 
                          OnSorted="PortGridView_Sorted" OnDataBound="PortGridView_DataBound">
            <Columns>
                <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
				        <asp:ImageButton id="Imagebutton1" runat="server" CommandName="sort" CommandArgument="Name" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageUrl='<%# GetSortImage("Name") %>'>
				        </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
				        <asp:CheckBox id="SelectBox" runat="server"></asp:CheckBox>
				        <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("PortID") %>' Text='<%# Server.HtmlEncode(XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Name")))) %>' ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Name"))) %>' OnClick="NameLinkButton_Click"></asp:LinkButton>                       
                    </ItemTemplate>
                    <HeaderStyle CssClass="NameHeader" />
                </asp:TemplateField>
                <asp:TemplateField>
                    <HeaderTemplate>
                    </HeaderTemplate> 
                    <ItemTemplate>
                        <asp:ImageButton id="MessagesImageButton" runat="server" width="16" height="16" style="vertical-align:middle"></asp:ImageButton>
                        <asp:Label ID="MaxMessageSeverityLabel" runat="server" Text='<%# Eval("maxMessageSeverity") %>' Visible="false"></asp:Label>	
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="PortID">
                   <HeaderTemplate>
			            <asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("PortID") %>' Width='<%# GetSortWidth("PortID") %>' ImageUrl='<%# GetSortImage("PortID") %>' CommandName="sort" CommandArgument="PortID">
			            </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="PortID" Text="ID"></asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="PortIDLabel" runat="server" Text='<%# Eval("PortID") %>'></asp:Label>
                    </ItemTemplate>
                    <ItemStyle Width="35px" />
                </asp:TemplateField>
                <asp:TemplateField SortExpression="JobID">
                   <HeaderTemplate>
			            <asp:ImageButton id="Imagebutton3" runat="server" Height='<%# GetSortHeight("JobID") %>' Width='<%# GetSortWidth("JobID") %>' ImageUrl='<%# GetSortImage("JobID") %>' CommandName="sort" CommandArgument="JobID">
			            </asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="JobID" Text="Job ID"></asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="JobIDLabel" runat="server" Text='<%# Eval("JobID") %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
               <asp:TemplateField SortExpression="Status">
                    <HeaderTemplate>
				        <asp:ImageButton id="Imagebutton4" runat="server" CommandName="sort" CommandArgument="Status" Height='<%# GetSortHeight("Status") %>' Width='<%# GetSortWidth("Status") %>' ImageUrl='<%# GetSortImage("Status") %>'>
				        </asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="Status">Status</asp:LinkButton>
                    </HeaderTemplate>
                    <ItemTemplate>
                        <asp:Label ID="StatusIDLabel" runat="server" Text='<%# Eval("StatusID") %>' Visible="false"></asp:Label>                                        	
                        <asp:Image ID="StatusImage" runat="server" width="24" height="22" ImageUrl='<%# Eval("StatusGif") %>' style="vertical-align:middle" ToolTip='<%# Eval("Status") %>'/>                        
                        <asp:Label ID="StatusLabel" runat="server" Text='<%# Eval("Status") %>' Visible="false"></asp:Label>
                    </ItemTemplate>
                    <HeaderStyle />
                </asp:TemplateField>                
                <asp:TemplateField SortExpression="productionStartTime">
                    <HeaderTemplate>
				        <asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" CommandArgument="productionStartTime" Height='<%# GetSortHeight("productionStartTime") %>' Width='<%# GetSortWidth("productionStartTime") %>' ImageUrl='<%# GetSortImage("productionStartTime") %>'>
				        </asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="productionStartTime">Started</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="ProductionStartTimeLabel" runat="server" Text='<%# Eval("productionStartTime") %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="ModifiedDate">
                    <HeaderTemplate>
    					<asp:ImageButton id="Imagebutton6" runat="server" CommandName="sort" CommandArgument="ModifiedDate" Height='<%# GetSortHeight("ModifiedDate") %>' Width='<%# GetSortWidth("ModifiedDate") %>' ImageUrl='<%# GetSortImage("ModifiedDate") %>'>
	    				</asp:ImageButton><asp:LinkButton id="Linkbutton6" runat="server" CommandName="sort" CommandArgument="ModifiedDate">Modified</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="ModifiedDateLabel" runat="server" Text='<%# Eval("ModifiedDate") %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="ModifiedByName">
                <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton7" runat="server" CommandName="sort" Height='<%# GetSortHeight("ModifiedByName") %>' Width='<%# GetSortWidth("ModifiedByName") %>' ImageUrl='<%# GetSortImage("ModifiedByName") %>' CommandArgument="ModifiedByName">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton7" runat="server" CommandName="sort" CommandArgument="ModifiedByName">Modified By</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="ModifiedByNameLabel" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("ModifiedByName"))) %>'></asp:Label>
                    </ItemTemplate>
                    <ItemStyle Width="100px" />
                </asp:TemplateField>
                <asp:TemplateField  SortExpression="CheckedoutUserName">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton8" runat="server" CommandName="sort" CommandArgument="CheckedoutUserName" Height='<%# GetSortHeight("CheckedoutUserName") %>' Width='<%# GetSortWidth("CheckedoutUserName") %>' ImageUrl='<%# GetSortImage("CheckedoutUserName") %>'>
						</asp:ImageButton><asp:LinkButton id="Linkbutton8" runat="server" CommandName="sort" CommandArgument="CheckedoutUserName">Checked Out To</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <img id="LockImage" src='<%# XMPieDashboard.Utils.GetLockImage(Convert.ToBoolean(Eval("Checkedout"))) %>' width="16" height="16" alt="" runat="server" style="vertical-align:middle"/>                    
                        <asp:Label ID="Label8" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("CheckedoutUserName"))) %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField>
                    <ItemTemplate>
                        <asp:LinkButton ID="ShowJobLinkButton" runat="server" CommandName="ShowJob" CommandArgument='<%# Eval("JobID") %>' Text="Show Job" OnClick="ShowJobLinkButton_Click"></asp:LinkButton>
                    </ItemTemplate>
                </asp:TemplateField>
            </Columns>
            <EmptyDataTemplate>
                <center><br />No ports have been defined.<br /><br />
                    Click <i>New</i> to create a new port. 
                </center>
            </EmptyDataTemplate>
         </asp:GridView>
      </div>
    <asp:ObjectDataSource ID="PortObjectDataSource" runat="server" SelectMethod="GetList"
                          TypeName="XMPieDashboard.Port" SortParameterName="SortExpression">
        <SelectParameters>
            <asp:QueryStringParameter Name="inCampaignID" QueryStringField="CampaignID" Type="string" />
        </SelectParameters>
    </asp:ObjectDataSource>
    
</asp:content>



