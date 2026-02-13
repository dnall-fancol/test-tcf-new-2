<%@ page title="" language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="General_LoadingDivPage, App_Web_loadingdivpage.aspx.2ec53b15" stylesheettheme="Default" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div class="LoadingDivWithMargin">
    Loading...
</div>

<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    setTimeout(function(){window.location.href='<%= RedirectUrl %>'}, 100);
});
</script>
</asp:Content>


