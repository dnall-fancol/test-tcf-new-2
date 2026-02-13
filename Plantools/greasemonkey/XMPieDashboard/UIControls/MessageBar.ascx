<%@ control language="C#" autoeventwireup="true" inherits="UIControls_MessageBar, App_Web_messagebar.ascx.ccb98de5" %>
<asp:label id="lblMessageBar" runat="server" style="display:none;"></asp:label>
<input type="hidden" id="MessaeBarLabelClientID" value="<%= lblMessageBar.ClientID %>" />

<script type="text/javascript" language="javascript" src="../Scripts/UserControlsJS/MessageBar.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    HideSuccessMessage();
});
</script>

