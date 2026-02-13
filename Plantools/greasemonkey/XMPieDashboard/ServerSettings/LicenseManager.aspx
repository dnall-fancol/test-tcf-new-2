<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="ServerSettings_LicenseManager, App_Web_licensemanager.aspx.5677d613" stylesheettheme="Default" %>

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
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" > 
        <xmpie:StatusBar ID="StatusBar1" runat="server" />   
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
        <div style="padding-left:5px; margin-top:10px; margin-bottom:20px;">
            <span class="formtext">Please type in your License Key and Activation Key.</span><br />
            <span class="formtext">To get the Activation Key, access the XMPie activation site at </span>
            <a id="aActivationSite" href="javascript:void(0);" class="hyperlinkformtext">http://il.xmpie.com/activation/</a>
        </div>
        <table border="0" cellspacing="4" cellpadding="0" style="padding-top:2px;">
            <tr>
                <td style="width:160px;">
                    <span class="form-prompt">uProduce License Key:</span>
                </td>
                <td>
                    <asp:Label ID="lblUProduceLicenseKey" runat="server" CssClass="formtext"></asp:Label>
                </td>
            </tr>
            <tr>
                <td style="width:160px;">
                    <span class="form-prompt">Machine ID:</span>
                </td>
                <td>
                    <asp:Label ID="lblMachineID" runat="server" CssClass="formtext" Width="500px"></asp:Label>
                </td>
            </tr>
            <tr>
                <td style="width:160px;">
                    <span class="form-prompt">License Key:</span>
                    <span class='RedFont'>*</span>
                </td>
                <td>
                    <asp:TextBox ID="txtLicenseKey" runat="server" CssClass="formtext" Width="500px"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="txtLicenseKey"
                        ErrorMessage="Please enter a License Key."
                        ID="rfValidatorLicenseKey" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                </td>
            </tr>
            <tr>
                <td style="width:160px;">
                    <span class="form-prompt">Activation Key:</span>
                    <span class='RedFont'>*</span>
                </td>
                <td>
                    <asp:TextBox ID="txtActivationKey" runat="server" CssClass="formtext" Width="500px"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="txtActivationKey"
                        ErrorMessage="Please enter an Activation Key."
                        ID="RequiredFieldValidator1" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                </td>
            </tr>
        </table>
    </div>
    
<script language="javascript" type="text/javascript"> 
$(document).ready(function()
{
    $("#aActivationSite").click(function()
        {
            var machineID = $.trim($("#<%= lblMachineID.ClientID %>").html());
            var licenseKey = $.trim($("#<%= txtLicenseKey.ClientID %>").val());
            var url = "http://il.xmpie.com/activation/?MachineID=" + machineID + "&LicenseKey=" + licenseKey;
            window.open(url, "InstallKey");
        });
});
</script>
</asp:Content>

