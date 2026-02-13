<%@ page language="C#" autoeventwireup="true" inherits="AssetSource_AssetSourceEdit, App_Web_assetsourceedit.aspx.b7550bbe" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>


<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server">
    </xmpie:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="AssetSourceTopBlueDiv" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
        <xmpie:StatusBar ID="StatusBar1" runat="server" /> 
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />   
        <asp:Panel runat="server" ID="AssetSourceTypePanel">
   		    <table border="0" cellspacing="4" cellpadding="0" width="100%" style="padding-left:10px">
   		        <tr>
                    <td style="width:120px">
                        <asp:Label ID="TypeLabel" runat="server" CssClass="form-prompt" Text="Type:"></asp:Label>
                    </td>
   		            <td>
                        <asp:DropDownList ID="AssetSourceTypeDropDownList" runat="server" CssClass="formtext" OnSelectedIndexChanged="AssetSourceTypeDropDownList_SelectedIndexChanged" AutoPostBack="True">
                        </asp:DropDownList>   		        
   		            </td>
   		        </tr>
   		        <tr>
				    <td class="formdivider" colSpan="2">&nbsp;</td>
   		        </tr>
            </table>
         </asp:Panel>
        <asp:PlaceHolder ID="AssetSourcePlaceHolder" runat="server"></asp:PlaceHolder>
    </div>
  
</asp:content>


