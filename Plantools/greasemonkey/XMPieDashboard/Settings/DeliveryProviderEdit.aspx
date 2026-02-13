<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="Settings_DeliveryProviderEdit, App_Web_deliveryprovideredit.aspx.f634c32f" stylesheettheme="Default" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="xmpie" %>
<%@ Register Src="../ServerSettings/ServerSettingsComponents.ascx" TagName="ServerSettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../Settings/SettingsComponents.ascx" TagName="SettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:SettingsComponents id="SettingsComponentList" runat="server" Visible="false">
    </xmpie:SettingsComponents>
    <xmpie:ServerSettingsComponents id="ServerSettingsComponentsList" runat="server" Visible="false">
    </xmpie:ServerSettingsComponents>
</asp:Content>

<asp:Content ID="ListContent" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="DeliveryProviderTopBlueDiv" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" >    
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        
        <asp:Panel runat="server" ID="DeliveryProviderTypePanel">
   		    <table border="0" cellspacing="4" cellpadding="0" width="100%" style="padding-left:10px">
   		        <tr>
                    <td style="width:160px;">
                        <asp:Label ID="TypeLabel" runat="server" CssClass="form-prompt" Text="Type:"></asp:Label>
                    </td>
   		            <td>
                        <asp:DropDownList ID="DeliveryProviderTypeDropDownList" runat="server" CssClass="formtext" 
                                         AutoPostBack="True">
                        </asp:DropDownList>   		        
   		            </td>
   		        </tr>
   		        <tr>
				    <td class="formdivider" colspan="2">&nbsp;</td>
   		        </tr>
            </table>
         </asp:Panel>
        <asp:PlaceHolder ID="DeliveryProviderPlaceHolder" runat="server"></asp:PlaceHolder>
        <asp:CustomValidator ID="CustomValidator1" runat="server" Display="None" EnableClientScript="False"/>
    </div>
    
    <div id="CreditMessageDiv" class="DestroyDialogPanel CreditMessage">
        <iframe id="iframeCreditMessage" frameborder='0' width="100%" height="100%" scrolling="auto" style="display:none;"></iframe>
    </div>
    <div id="ProviderMessageDiv" class="DestroyDialogPanel ProviderMessage">
        <iframe id="iframeProviderMessage" frameborder='0' width="100%" height="100%" scrolling="auto" style="display:none;"></iframe>
    </div>
    
	<xmpie:RadWindow id="DeliveryProviderRadWindow" Runat="server"
	    Width="500px" Height="350px" Skin="XMPie" EnableEmbeddedSkins="false"
		VisibleStatusbar="false" VisibleTitlebar="false" Modal="true">
	</xmpie:RadWindow>

    <input type="hidden" id="hfIsNewEmbeddedDeliveryProvider" class="hfIsNewEmbeddedDeliveryProvider" value="0" runat="server" />
    
<script type="text/javascript">
$(document).ready(function () 
{
    $(".TestButton").click(function () 
    {
        var isNewEmbeddedDeliveryProvider = $(".hfIsNewEmbeddedDeliveryProvider").val();
        if (isNewEmbeddedDeliveryProvider == "1") 
        {
            return confirm("You must save your settings before you test the Delivery Provider. \n\nDo you want to save now?");
        }

        return true;
    });
});

var testDeliveryProvider_ChangeCreditFunction = null;

//Open DeliveryProviderTest page
function OpenTestPage(inNavigateUrl)
{
    var oWnd = $find("<%=DeliveryProviderRadWindow.ClientID%>"); 
    if (!oWnd) return false;
    oWnd.setUrl(inNavigateUrl);
    oWnd.show();
    return false;
}
        
function HideTestPage()
{
    var oWnd = $find("<%=DeliveryProviderRadWindow.ClientID%>"); 
    if (!oWnd) return false;
    oWnd.hide();
}
        
function ShowTestPage()
{
    var oWnd = $find("<%=DeliveryProviderRadWindow.ClientID%>"); 
    if (!oWnd) return false;
    oWnd.show();
}
</script>
</asp:Content>

