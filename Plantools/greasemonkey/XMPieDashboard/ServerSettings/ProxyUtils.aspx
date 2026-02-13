<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="ServerSettings_ProxyUtils, App_Web_proxyutils.aspx.5677d613" stylesheettheme="Default" %>
 
 <%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="ServerSettingsComponents.ascx" TagName="ServerSettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:ServerSettingsComponents id="ServerSettingsComponentsList" runat="server">
    </xmpie:ServerSettingsComponents>
</asp:Content>

<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server" />
    <xmpie:ListButtons ID="ListButtons1" runat="server" />
    <div id="GridDiv" style="height:100%;overflow:auto;">
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <div style="padding-top:10px; padding-left:15px; line-height:18px;" class="formtext">
            <div>The Web and Email functionality requires installing the Proxy Utility on the RURL Web Server.</div>
            <div style="padding-left:20px;">
                <ol>
                    <li>
                        Download and run the RURL Proxy Utility installer on the RURL Web Server. Based on your RURL Web Server Windows operating system, select the appropriate installer:<br />
                        <asp:LinkButton ID="lbDownloadHelicon32Bit" runat="server" 
                            CssClass="hyperlinkformtext" onclick="lbDownloadHelicon32Bit_Click">Download RURL Proxy Utility Installer for Windows Server 32 bit</asp:LinkButton><br />
                        <asp:LinkButton ID="lbDownloadHelicon64Bit" runat="server" 
                            CssClass="hyperlinkformtext" onclick="lbDownloadHelicon64Bit_Click">Download RURL Proxy Utility Installer for Windows Server 64 bit</asp:LinkButton>
                    </li>
                    <li>
                        From the RURL Web Server Start menu run All Programs > Helicon > ISAPI_Rewrite3 > ISAPI_Rewrite manager
                    </li>
                    <li>
                        Register the application (i.e., click the Register button)
                    </li>
                    <li>
                        Verify that the registration succeeded.  If the Registration Button disappears it implies that Registration succeeded.
                    </li>
                    <li>
                        <asp:LinkButton ID="lbDownloadHeliconDataInstaller" runat="server" 
                            CssClass="hyperlinkformtext" onclick="lbDownloadHeliconDataInstaller_Click">Download and run the RURL Proxy Data Installer </asp:LinkButton>
                        on the RURL Web Server. The RURL Wizard automatically manages the Proxy Data, however, if you manually create/modify an ICP Port, please repeat this step (i.e., re-download and run) to synchronize the Proxy Data.
                    </li>
                </ol>
            </div>
            <div style="margin-top:30px;">
                <b>Important Note:</b> After the installation (Step 1) is complete, make sure to register the application and verify that it was registered  successfully (Step 2 to 4).  
                <span class="RedFont">Failing to do so, will cause the system to malfunction once the trial period expires.</span>
            </div>
            <div style="margin-top:30px;" class="GrayText">
                Note: The RURL Proxy Utility consists of version 3.0 of Helicon Tech ISAPI_Rewrite.
            </div>
        </div>
    </div>
</asp:Content>

