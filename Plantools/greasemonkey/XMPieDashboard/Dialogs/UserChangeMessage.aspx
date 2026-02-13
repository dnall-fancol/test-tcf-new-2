<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="Dialogs_UserChangeMessage, App_Web_userchangemessage.aspx.c5a128b7" stylesheettheme="Default" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div class="UserChangeDialogDiv" style="width:100%;height:100%;overflow:hidden;">
    <div id="UserDeleteDiv" runat="server" visible="false" style="padding-left:10px; padding-top:10px;">
        <div style="vertical-align:middle;">
            <img alt="" src="../Images/ProductionStatus/warning_40_40.png" width="40" height="40" class="Image" style="float:left;" />
            <div style="float:left; padding-left:5px; padding-top:10px;">
                Deleting this user may cause connectivity problems with applications<br />using this user’s credentials.<br /><br />
                <b>RURL Wizard, uStore, Circle</b> and any other custom applications using<br />
                uProduce API will lose their connectivity with the uProduce Server.<br />
                As a result, RURL sites, uStore stores and Circle flows might become<br />non-functional.<br /><br />
                <a href="/XMPieDashboard/Help/WebHelp/uProduceOnlineHelp/IndicationConnectivityProblems/Avoiding_Connectivity_Problems_When_Deleting_a_uProduce_User.htm" target="_blank" class="WebWizardLink">Learn more</a>
            </div>
        </div>
        <div id="pnlDeleteUserButtons" class="WebWizardButtonsDiv">
            <input type="button" id="btnDeleteUser" value="Delete User" style="height:21px;" class="CreditWideButton" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
            <input type="button" id="btnDontDelete" value="Don't Delete User" style="height:21px; margin-left:10px;" class="CreditWideButton CloseButton" onmouseover="changeButton(this, 'CreditWideButtonOver CloseButton')" onmouseout="changeButton(this, 'CreditWideButton CloseButton')"/>
        </div>
    </div>
    <div id="UserChangeDiv" runat="server" visible="false" style="padding-left:10px; padding-top:10px;">
        <div style="vertical-align:middle;">
            <img alt="" src="../Images/ProductionStatus/warning_40_40.png" width="40" height="40" class="Image" style="float:left;" />
            <div style="float:left; padding-left:5px; padding-top:10px;">
                Changing login name and password may cause connectivity problems<br />
                with applications using these credentials.<br /><br />
                <b>RURL Wizard, uStore, Circle</b> and any other custom applications<br />
                using uProduce API will lose their connectivity with the uProduce Server.<br />
                As a result, RURL sites, uStore stores and Circle flows might become<br />non-functional.<br /><br />
                <a href="/XMPieDashboard/Help/WebHelp/uProduceOnlineHelp/IndicationConnectivityProblems/Solving_Connectivity_Problems_After_Changing_User_Credentials.htm" target="_blank" class="WebWizardLink">Learn more</a>
            </div>
        </div>
        <div id="pnlChangeUserButtons" class="WebWizardButtonsDiv">
            <input type="button" id="btnChangeCredentials" value="Save Changes" style="height:21px;" class="CreditWideButton" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
            <input type="button" id="btnDontChange" value="Don't Save Changes" style="height:21px; margin-left:10px;" class="CreditWideButton CloseButton" onmouseover="changeButton(this, 'CreditWideButtonOver CloseButton')" onmouseout="changeButton(this, 'CreditWideButton CloseButton')"/>
        </div>
    </div>
</div>

<script type="text/javascript" language="javascript">
$(document).ready(function () 
{
    $("#btnChangeCredentials").click(function () 
    {
        window.parent.ChangeUser();
        DestroyJQueryDialogEx("UserChangeMessage", true);
        return false;
    });

    $("#btnDeleteUser").click(function () {
        window.parent.DeleteUser();
        DestroyJQueryDialogEx("UserChangeMessage", true);
        return false;
    });

    $(".CloseButton").click(function () 
    {
        DestroyJQueryDialogEx("UserChangeMessage", true);
        return false;
    });
});

</script>
</asp:Content>
