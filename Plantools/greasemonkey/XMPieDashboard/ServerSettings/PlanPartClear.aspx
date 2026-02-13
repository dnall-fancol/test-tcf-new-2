<%@ page language="C#" autoeventwireup="true" inherits="ServerSettings_PlanPartClear, App_Web_planpartclear.aspx.5677d613" stylesheettheme="Default" %>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/XMPieTitle.ascx" TagName="XMPieTitle" TagPrefix="xmpie" %>

<html xmlns="http://www.w3.org/1999/xhtml" >
<head id="Head1" runat="server">
    <xmpie:XMPieTitle ID="XMPieTitle1" runat="server" />
    <script src="/XMPieDashboard/Handlers/LoadScripts.ashx?Scripts=jQuery/jQuery-Latest.min%2cXMPiEScripts.min&BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->" language="javascript" type="text/javascript"></script>
</head>
<body onload="setDivHeight('GridDiv', true);" style="height:100%;">
    <form id="form1" runat="server" style="height:100%;">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" > 
        <xmpie:StatusBar ID="StatusBar1" runat="server" />   
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
        <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-top:2px;">
            <tr>
                <td style="width:160px;">
                    <asp:Label ID="ExpirationDaysLabel" runat="server" CssClass="form-prompt" Text="Expiration Days:"></asp:Label>
                </td>
                <td>
                    <asp:TextBox ID="ExpirationDaysTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="formtext"><br /><b>Note:&nbsp;</b>Enter expiration days or leave this field empty <br />to clear cache for all days.</span> 
                </td>
            </tr>
        </table>
    </div>
    </form>
</body>
</html>


