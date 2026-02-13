<%@ page language="C#" autoeventwireup="true" inherits="Campaign_CampaignDownload, App_Web_campaigndownload.aspx.c1567390" masterpagefile="~/DashboardMaster.master" stylesheettheme="Default" %>
<%@ MasterType VirtualPath="~/DashboardMaster.master" %>

<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="TopBlueDiv1" runat="server" />
    <uc1:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >    
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
	    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
  	        <tr>
		        <td colspan="2">
                    <asp:Label ID="DownloadTitleLabel" runat="server" CssClass="form-prompt" Text="Choose the campaign components you wish to download:"></asp:Label>
                </td>
	        </tr>
	        <tr>
		        <td style="width:150px">
		            <asp:Label ID="PackageNameLabel" runat="server" CssClass="form-prompt" Text="Package Name:"></asp:Label>
		            <span class='RedFont'>*</span>
		        </td>
			    <td>
                    <asp:TextBox ID="PackageNameTextBox" runat="server" CssClass="formtext" MaxLength="50"></asp:TextBox>
                   <asp:RequiredFieldValidator ControlToValidate="PackageNameTextBox" ErrorMessage="Package name must be entered."
                        ID="PackageNameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                    </asp:RequiredFieldValidator>
                </td>
	        </tr>
		    <tr> 
		        <td style="width:150px">
			        <asp:Label ID="PlanLabel" runat="server" CssClass="form-prompt" Text="Plan:"></asp:Label>
			    </td>
			    <td>
			        <asp:Label ID="PlanNameLabel" runat="server" CssClass="formtext"></asp:Label>
			    </td>
		    </tr>
		    <tr>
		        <td valign="top" style="width:150px">
		  	        <asp:Label ID="DataSourceLabel" runat="server" CssClass="form-prompt" Text="Data Sources:"></asp:Label>
		  	    </td>
		  	    <td >
                      <asp:CheckBoxList ID="DataSourceCheckBoxList" runat="server" CssClass="formtext"
                            BorderStyle="Solid" BorderColor="#003366" BorderWidth="1px">
                      </asp:CheckBoxList>
                     <asp:Label id="NoDataSourceLabel" runat="server" CssClass="formtext" Visible="false" Text="<i>No data sources are defined for this campaign.</i>"></asp:Label>                      
			    </td>
            </tr>
		    <tr>
		        <td valign="top" style="width:150px">
		  	        <asp:Label ID="AssetSourceLabel" runat="server" CssClass="form-prompt" Text="Asset Sources:"></asp:Label>
		  	    </td>
		  	    <td >
                      <asp:CheckBoxList ID="AssetSourceCheckBoxList" runat="server" CssClass="formtext"
                            BorderStyle="Solid" BorderColor="#003366" BorderWidth="1px">
                      </asp:CheckBoxList>
                     <asp:Label id="NoAssetSourceLabel" runat="server" CssClass="formtext" Visible="false" Text="<i>No asset sources are defined for this campaign.</i>"></asp:Label>                                            
			    </td>
            </tr>
		    <tr>
		        <td style="width:150px">
		  	        <asp:Label ID="FontLabel" runat="server" CssClass="form-prompt" Text="Fonts:"></asp:Label>
		  	    </td>
		  	    <td>
                    <asp:DropDownList ID="FontDropDownList" runat="server" CssClass="formtext">
                        <asp:ListItem Value="false" Selected="True" Text="None"></asp:ListItem>
                        <asp:ListItem Value="true" Text="All"></asp:ListItem>
                    </asp:DropDownList>
			    </td>
            </tr>
		    <tr>
		        <td valign="top" style="width:150px">
		  	        <asp:Label ID="DocumentLabel" runat="server" CssClass="form-prompt" Text="Documents:"></asp:Label>
		  	    </td>
		  	    <td>
                      <asp:CheckBoxList ID="DocumentCheckBoxList" runat="server" CssClass="formtext"
                            BorderStyle="Solid" BorderColor="#003366" BorderWidth="1px">
                      </asp:CheckBoxList>
                      <asp:Label id="NoDocumentLabel" runat="server" CssClass="formtext" Visible="false" Text="<i>No documents are defined for this campaign.</i>"></asp:Label>                                                                  
			    </td>
            </tr>
            <tr>
            <td colspan="2">
				<div class="contWarning">Restrictions apply to copying font software for use by another user.</br>You are required to comply with applicable copyright laws and the terms of your license agreement.</div>
            </td>
            </tr>
	      </table>
	  </div>
</asp:content>