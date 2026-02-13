<%@ control language="C#" autoeventwireup="true" inherits="Dialogs_DialogHeader, App_Web_dialogheader.ascx.c5a128b7" %>

<div class="<%= HeaderCssClass %>">
    <div style="float:left;">
        <span id="lblTopBlueTitle" runat="server" class="sectionHead" style="padding-left:5px;"></span>
    </div>
    <div style="float:right; padding-top:2px; padding-right:2px;">
        <a id="aCloseButton" href="javascript:void(0);" class="<%= CloseButtonCssClass %>">
            <img src="/XMPieDashboard/Images/close-button.png" alt="" style="border:0 none;" />
        </a>
    </div>
</div>

<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    $(".DestroyDialog").click(function() 
    { 
        DestroyJQueryDialog();
        return false;
    });
    
    $(".CloseDialog").click(function() 
    { 
        CloseJQueryDialog();
        return false;
    });
    
    $(".<%= this.ClientID %>DestroyDialogEx").click(function()
    {
        var dialogDivClass = "<%= DialogDivCssClass %>";
        var iframeDialog = true;
        
        if ("<%= IsIframeDialog %>".toLowerCase() == "false")
            iframeDialog = false;
            
        DestroyJQueryDialogEx(dialogDivClass, iframeDialog);
        return false;
    });
});
</script>