<%@ page title="" language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="ServerSettings_ProxyServer, App_Web_proxyserver.aspx.5677d613" stylesheettheme="Default" %>

 <%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>
 
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../ServerSettings/ServerSettingsComponents.ascx" TagName="ServerSettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:ServerSettingsComponents id="ServerSettingsComponentsList" runat="server">
    </xmpie:ServerSettingsComponents>
</asp:Content>

<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" > 
        <xmpie:StatusBar ID="StatusBar1" runat="server" />   
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
        <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-top:2px;">
            <tr>
                <td style="width:220px;">
                    <span class="form-prompt">Proxy HTTP Server Address:</span>
                </td>
                <td>
                    <asp:TextBox ID="txtProxyHttpServer" runat="server" CssClass="formtext"></asp:TextBox>
                </td>
            </tr>
            <tr>
                <td style="width:220px;">
                    <span class="form-prompt">Proxy HTTP Port:</span>
                </td>
                <td>
                    <asp:TextBox ID="txtProxyHttpPort" runat="server" CssClass="formtext"></asp:TextBox>
                     <asp:CustomValidator ID="ProxyPortCustomValidator1" runat="server" ErrorMessage="Please specify a valid Port number (1-65535)."
                        ClientValidationFunction="ValidateProxyPort"
                        Display="None" OnServerValidate="ProxyPortCustomValidator1_ServerValidate">
                    </asp:CustomValidator>
                    <asp:CustomValidator ID="ProxyPortWithoutServerCustomValidator1" runat="server" ErrorMessage="Please specify a Port for the Proxy Server."
                        ClientValidationFunction="ValidateProxyPortWithoutServer"
                        Display="None" OnServerValidate="ProxyPortWithoutServerCustomValidator1_ServerValidate">
                    </asp:CustomValidator>
                </td>
            </tr>
            <tr>
                <td style="width:220px;">
                    <span class="form-prompt">Proxy HTTPS Server Address:</span>
                </td>
                <td>
                    <asp:TextBox ID="txtProxyHttpsServer" runat="server" CssClass="formtext"></asp:TextBox>
                </td>
            </tr>
            <tr>
                <td style="width:220px;">
                    <span class="form-prompt">Proxy HTTPS Port:</span>
                </td>
                <td>
                    <asp:TextBox ID="txtProxyHttpsPort" runat="server" CssClass="formtext"></asp:TextBox>
                </td>
            </tr>
        </table>
    </div>

<script language="javascript" type="text/javascript">
function ValidateProxyPort(source, arguments)
{
    var $txtProxyHttpPort = $("#<%= txtProxyHttpPort.ClientID %>");
    var proxyHttpPort = $.trim($txtProxyHttpPort.val());
    var $txtProxyHttpsPort = $("#<%= txtProxyHttpsPort.ClientID %>");
    var proxyHttpsPort = $.trim($txtProxyHttpsPort.val());
    
    if (proxyHttpPort == "" && proxyHttpsPort == "")
        return; //ok, port is not required
        
    if (!isPositiveInteger(proxyHttpPort) || !isPositiveInteger(proxyHttpsPort))
    {
        arguments.IsValid = false;
        return;
    }
    
    if (proxyHttpPort < 1 || proxyHttpPort > 65535 || 
        proxyHttpsPort < 1 || proxyHttpsPort > 65535)
    {
        arguments.IsValid = false;
        return;
    }
}

function ValidateProxyPortWithoutServer(source, arguments)
{
    var $txtProxyHttpServer = $("#<%= txtProxyHttpServer.ClientID %>");
    var proxyHttpServer = $.trim($txtProxyHttpServer.val());
    var $txtProxyHttpPort = $("#<%= txtProxyHttpPort.ClientID %>");
    var proxyHttpPort = $.trim($txtProxyHttpPort.val());
    var $txtProxyHttpsServer = $("#<%= txtProxyHttpsServer.ClientID %>");
    var proxyHttpsServer = $.trim($txtProxyHttpsServer.val());
    var $txtProxyHttpsPort = $("#<%= txtProxyHttpsPort.ClientID %>");
    var proxyHttpsPort = $.trim($txtProxyHttpsPort.val());
    
    if (proxyHttpServer == "" && proxyHttpPort != "" ||
        proxyHttpPort == "" && proxyHttpServer != "" ||
        proxyHttpsServer == "" && proxyHttpsPort != "" ||
        proxyHttpsPort == "" && proxyHttpsServer != "")
    {
        arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }
}
</script>
</asp:Content>

