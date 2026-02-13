<%@ page language="C#" autoeventwireup="true" inherits="Settings_DestinationEdit, App_Web_destinationedit.aspx.f634c32f" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Settings/SettingsComponents.ascx" TagName="SettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:SettingsComponents id="SettingsComponentList" runat="server">
    </xmpie:SettingsComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">    
    <xmpie:TopBlueDiv ID="DestinationTopBlueDiv" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" >    
        <asp:Image ID="ProgressBar" runat="server" Visible="false" ImageUrl="~/Images/proc.gif"></asp:Image>
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
        <asp:Panel runat="server" ID="DestinationTypePanel">
   		    <table border="0" cellspacing="4" cellpadding="0" width="100%" style="padding-left:10px">
   		        <tr>
                    <td style="width:160px;">
                        <asp:Label ID="TypeLabel" runat="server" CssClass="form-prompt" Text="Type:"></asp:Label>
                    </td>
   		            <td>
                        <asp:DropDownList ID="DestinationTypeDropDownList" runat="server" CssClass="formtext" AutoPostBack="True">
                        </asp:DropDownList>   		        
   		            </td>
   		        </tr>
   		        <tr>
				    <td class="formdivider" colspan="2">&nbsp;</td>
   		        </tr>
            </table>
         </asp:Panel>
        <asp:PlaceHolder ID="DestinationPlaceHolder" runat="server"></asp:PlaceHolder>
        <asp:CustomValidator ID="CustomValidator1" runat="server" Display="None" EnableClientScript="False"/>
    </div>
  
</asp:content>
