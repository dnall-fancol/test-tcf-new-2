<%@ page language="C#" autoeventwireup="true" inherits="EmailMarketing_EmailMarketingDetails, App_Web_emailmarketingdetails.aspx.9a67a2de" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>
<%@ Reference Control="~/UIControls/Header.ascx" %>

<%@ Register Src="../UIControls/DetailButtons.ascx" TagName="DetailButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="xmpie" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register TagPrefix="telerik" Namespace="Telerik.Web.UI" Assembly="Telerik.Web.UI" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server">
    </xmpie:CampaignComponents>
</asp:Content>

<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="EmailMarketingTopBlueDiv" runat="server" />
    <xmpie:DetailButtons ID="DetailButtons1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
    <xmpie:StatusBar ID="StatusBar1" runat="server" /> 
    <table border="0" cellspacing="0" cellpadding="0">
        <tr>
            <td valign="top" style="width:200px;">
                <asp:Label ID="NameTitleLabel" runat="server" Text="Name:" CssClass="DetailsViewHeader"></asp:Label>
            </td>
            <td valign="top">
                <asp:Label ID="NameLabel" runat="server"  CssClass="formtext"></asp:Label>
            </td>
            <td style="padding-left:28px;">
                <asp:Label ID="IDTitleLabel" runat="server" Text="ID:" CssClass="DetailsViewHeader"></asp:Label>
            </td>
            <td valign="top">
                <asp:Label ID="IDLabel" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr>
            <td valign="top">                  
                <asp:Label ID="SubjectTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Subject:"></asp:Label>   
            </td>  
            <td valign="top">                           
                <asp:Label ID="SubjectLabel" runat="server" CssClass="formtext"></asp:Label>                
	        </td>
	        <td style="padding-left:28px;">
                <asp:Label ID="FromNameTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="From Name:"></asp:Label> 
            </td>
            <td valign="top">
                <asp:Label ID="FromNameLabel" runat="server" CssClass="formtext"></asp:Label>       
            </td>
        </tr>
        <tr>
            <td valign="top">
                <asp:Label ID="CreatedByTitleLabel" runat="server" Text="Created By:" CssClass="DetailsViewHeader"></asp:Label>
            </td>
            <td valign="top">
                <asp:Label ID="CreatedByLabel" runat="server" CssClass="formtext"></asp:Label>
            </td>
            <td style="padding-left:28px;">
                <asp:Label ID="FromEmailTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="From Email:"></asp:Label> 
            </td>
            <td valign="top">
                <asp:Label ID="FromEmailLabel" runat="server" CssClass="formtext"></asp:Label>       
            </td>
        </tr>
        <tr>
            <td valign="top">
                <asp:Label ID="ModifiedByTitleLabel" runat="server" Text="Modified By:" CssClass="DetailsViewHeader"></asp:Label>
            </td>
            <td valign="top">
                <asp:Label ID="ModifiedByLabel" runat="server" CssClass="formtext"></asp:Label>
            </td>
            <td style="padding-left:28px;">
                <asp:Label ID="ReplyToTitleLable" runat="server" CssClass="DetailsViewHeader" Text="Reply To:"></asp:Label> 
            </td>
            <td valign="top">
                <asp:Label ID="ReplyToLable" runat="server" CssClass="formtext"></asp:Label>       
            </td>
        </tr>
        <tr>
	        <td valign="top">
                <asp:Label ID="RecipientInformationTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Recipient Info:"></asp:Label>   
            </td>
            <td valign="top">                             
                <asp:Label ID="RecipientInformationLabel" runat="server" CssClass="formtext"></asp:Label>                
            </td>  
            <td style="padding-left:28px;">
                <asp:Label ID="ToNameTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="To Name:"></asp:Label> 
            </td>
            <td valign="top">
                <asp:Label ID="ToNameLabel" runat="server" CssClass="formtext"></asp:Label>       
            </td>
        </tr>
        <tr>
	        <td valign="top" style="vertical-align:top">
                <asp:Label ID="DataSourcesTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Data Sources:"></asp:Label>   
            </td>
            <td valign="top" style="vertical-align:top">                             
                <asp:Label ID="DataSourcesLabel" runat="server" CssClass="formtext"></asp:Label>                
            </td>  
            <td valign="top" style="padding-left:28px; width:180px;">                  
                <asp:Label ID="ToEmailTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="To Email:" Width="150px"></asp:Label>   
            </td>  
            <td valign="top">                           
                <asp:Label ID="ToEmailLabel" runat="server" CssClass="formtext"></asp:Label>                
	        </td>
	     </tr>
	     <tr>
	        <td valign="top">
                <asp:Label ID="DeliveryTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Delivery:"></asp:Label>   
            </td>
            <td valign="top">  
                <asp:Label ID="DeliveryLabel" runat="server" CssClass="formtext" Visible="false"></asp:Label>                           
                <asp:LinkButton ID="DeliveryLinkButton" runat="server" OnClick="DeliveryLabel_Click" style="text-decoration:underline;"></asp:LinkButton>                
            </td>  
            <td valign="top" style="padding-left:28px;">                  
                <asp:Label ID="HeaderCharSetTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Character Set:"></asp:Label>   
            </td>  
            <td valign="top">                           
                <asp:Label ID="HeaderCharSetLabel" runat="server" CssClass="formtext"></asp:Label>   
	        </td>
	    </tr>
	    <tr>
	        <td valign="top">
                <asp:Label ID="RecipientsNumTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="No. of Recipients:"></asp:Label>   
            </td>
            <td valign="top">                             
                <asp:Label ID="RecipientsNumLabel" runat="server" CssClass="formtext"></asp:Label>                
            </td>  
            <td valign="top" style="padding-left:28px;">                  
                <asp:Label ID="MainDocumentTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Main Document:"></asp:Label>   
            </td>  
            <td valign="top">                           
                <asp:LinkButton ID="Document1Label" runat="server" OnClick="Document1Label_Click" style="text-decoration:underline;"></asp:LinkButton> 
                <asp:Label ID="ContentType1Label" runat="server" CssClass="formtext"></asp:Label>
	        </td>
	    </tr>
	    <tr>
	        <td valign="top">
                <asp:Label ID="TrackingTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Tracking:"></asp:Label>   
            </td>
            <td valign="top">                             
                <asp:Label ID="TrackingLabel" runat="server" CssClass="formtext"></asp:Label>                
            </td> 
	        <td valign="top" style="padding-left:28px;">                  
                <asp:Label ID="MultiPartDocumentTitleLabel" runat="server" CssClass="DetailsViewHeader" Text="Multi-Part Document:"></asp:Label>   
            </td>  
            <td valign="top">                           
                <asp:LinkButton ID="Document2Label" runat="server" OnClick="Document2Label_Click" style="text-decoration:underline;"></asp:LinkButton> 
                <asp:Label ID="ContentType2Label" runat="server" CssClass="formtext"></asp:Label>
	        </td>
	    </tr>
    </table>
     
    <br />
    <br />

    <telerik:RadAjaxPanel ID="EmailMarketingDetailsAjaxPanel" runat="server" EnableAJAX="true" LoadingPanelID="AjaxLoadingPanel1" EnableOutsideScripts="true" >
    <xmpie:TopBlueDiv ID="RelatedJobsBlueDiv" runat="server" />
    <xmpie:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar2" runat="server" />
    
    <div >    </div>      
 
    
    <asp:GridView ID="JobGridView" runat="server" AutoGenerateColumns="False" 
         DataKeyNames="JobID" PageSize="20"
         AllowSorting="True" AllowPaging="True" 
         OnRowDataBound="JobGridView_RowDataBound" OnDataBound="JobGridView_DataBound" OnSorted="JobGridView_Sorted" OnSorting="JobGridView_Sorting">
        <Columns>
            <asp:TemplateField>
               <HeaderTemplate>
               </HeaderTemplate> 
               <ItemTemplate>
                    <asp:ImageButton id="MessagesImageButton" runat="server" width="16" height="16" style="vertical-align:middle"></asp:ImageButton>
                    <asp:Label ID="MaxMessageSeverityLabel" runat="server" Text='<%# Eval("maxMessageSeverity") %>' Visible="false"></asp:Label>	
               </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="JobID">
                <HeaderTemplate>
		            <asp:ImageButton id="Imagebutton3" runat="server" Height='<%# GetSortHeight("JobID") %>' Width='<%# GetSortWidth("JobID") %>' ImageUrl='<%# GetSortImage("JobID") %>' CommandName="sort" CommandArgument="JobID" meta:resourcekey="Imagebutton3Resource3">
		            </asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="JobID" meta:resourcekey="columnIDHeader" Text="Job ID"></asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:LinkButton ID="JobIDLinkButton" runat="server" CommandName="JobID" CommandArgument='<%# Eval("JobID") %>' Text='<%# Eval("JobID") %>' OnClick="JobIDLinkButton_Click" style="text-decoration:underline;"></asp:LinkButton>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Status" meta:resourcekey="TemplateFieldResource7">
                <HeaderTemplate>
			        <asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" CommandArgument="Status" Height='<%# GetSortHeight("Status") %>' Width='<%# GetSortWidth("Status") %>' ImageUrl='<%# GetSortImage("Status") %>' meta:resourcekey="Imagebutton7Resource4">
			        </asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" Text="Status" CommandName="sort" CommandArgument="Status" meta:resourcekey="Linkbutton4Resource4"></asp:LinkButton>
                </HeaderTemplate>
                <ItemTemplate>
                    <asp:Image ID="StatusImage" runat="server" width="24" height="22" ImageUrl='<%# Eval("StatusGif") %>' style="vertical-align:middle" ToolTip='<%# Eval("Status") %>'/>
                    <asp:Label ID="StatusIDLabel" runat="server" Text='<%# Eval("StatusID") %>' Visible="false"></asp:Label>                
                    <asp:Label ID="StatusLabel" runat="server" Text='<%# Eval("Status") %>' meta:resourcekey="Label1Resource1" Visible="false"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField> 
            <asp:TemplateField>
                <HeaderTemplate>
                    <asp:Label id="ProcessedRecordsTitleLabel" runat="server" Text="Processed"></asp:Label>
                </HeaderTemplate>
                <ItemTemplate>
                    <asp:Label ID="ProcessedRecordsLabel" runat="server"></asp:Label>                
                </ItemTemplate>
            </asp:TemplateField> 
            <asp:TemplateField>
                <HeaderTemplate>
                    <asp:Label id="SentRecordsTitleLabel" runat="server" Text="Sent"></asp:Label>
                </HeaderTemplate>
                <ItemTemplate>
                    <asp:Label ID="SentRecordsLabel" runat="server"></asp:Label>                
                </ItemTemplate>
            </asp:TemplateField>    
            <asp:TemplateField>
                <HeaderTemplate>
                    <asp:Label id="FailedRecordsTitleLabel" runat="server" Text="Failed"></asp:Label>
                </HeaderTemplate>
                <ItemTemplate>
                    <asp:Label ID="FailedRecordsLabel" runat="server"></asp:Label>                
                </ItemTemplate>
            </asp:TemplateField>                     
            <asp:TemplateField SortExpression="JobAndOutputType" meta:resourcekey="TemplateFieldResource4">
                <HeaderTemplate>
			        <asp:ImageButton id="Imagebutton6" runat="server" CommandName="sort" CommandArgument="JobAndOutputType" Height='<%# GetSortHeight("JobAndOutputType") %>' Width='<%# GetSortWidth("JobAndOutputType") %>' ImageUrl='<%# GetSortImage("JobAndOutputType") %>' meta:resourcekey="Imagebutton6Resource6">
			        </asp:ImageButton><asp:LinkButton id="Linkbutton6" runat="server" CommandName="sort" CommandArgument="JobAndOutputType" meta:resourcekey="Linkbutton6Resource6">Type</asp:LinkButton>
                </HeaderTemplate>
                <ItemTemplate>
                    <asp:Label ID="TypeIDLabel" runat="server" Text='<%# Eval("TypeID") %>' Visible="false"></asp:Label>                
                    <asp:Label ID="Label6" runat="server" Text='<%# Eval("JobAndOutputType") %>' meta:resourcekey="Label1Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="ProductionStartTime" meta:resourcekey="TemplateFieldResource5">
                <HeaderTemplate>
			        <asp:ImageButton id="Imagebutton7" runat="server" CommandName="sort" CommandArgument="ProductionStartTime" Height='<%# GetSortHeight("ProductionStartTime") %>' Width='<%# GetSortWidth("ProductionStartTime") %>' ImageUrl='<%# GetSortImage("ProductionStartTime") %>' meta:resourcekey="Imagebutton7Resource7">
			        </asp:ImageButton><asp:LinkButton id="Linkbutton7" runat="server" CommandName="sort" CommandArgument="ProductionStartTime" meta:resourcekey="Linkbutton7Resource7">Started</asp:LinkButton>
                </HeaderTemplate>                    
                <ItemTemplate>
                    <asp:Label ID="Label7" runat="server" Text='<%# Eval("ProductionStartTime") %>' meta:resourcekey="Label7Resource7"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
        </Columns>
        <EmptyDataTemplate>
            <center><br />No Jobs have been submitted yet for this Email Activity.<br /><br />
            </center> 
        </EmptyDataTemplate>
        <PagerTemplate></PagerTemplate>
    </asp:GridView>
    <asp:Timer ID="Timer1" runat="server" Enabled="false" OnTick="Timer1_Tick" />
    </telerik:RadAjaxPanel>
    <telerik:RadAjaxLoadingPanel id="AjaxLoadingPanel1" runat="server">
        <div style="height:50px;"></div>
        <div style="TEXT-ALIGN: center;">
        <asp:Image id="Image1" Runat="server" BorderWidth="0px"
            ImageUrl="~/RadControls/Ajax/Skins/Default/Loading.gif" AlternateText="loading...">
        </asp:Image>
        </div>
    </telerik:RadAjaxLoadingPanel>
    </div>    
 </asp:Content>
 
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      