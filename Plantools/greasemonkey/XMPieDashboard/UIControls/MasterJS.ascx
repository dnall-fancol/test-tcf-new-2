<%@ control language="C#" autoeventwireup="true" inherits="MasterJS, App_Web_masterjs.ascx.ccb98de5" %>

<script language="JavaScript" type="text/javascript">
<!-- 

var gUploadStarted = 0;
var nav = window.Event ? true : false;
var isIE = navigator.userAgent.toLowerCase().indexOf("msie") > -1;

if (nav && !isIE) 
{ 
    window.captureEvents(Event.KEYDOWN);
    window.addEventListener('keydown', NetscapeEventHandler_KeyDown, false);
    window.addEventListener('resize', ResizeDiv, false);
} 
else 
{ 
    document.onkeydown = MicrosoftEventHandler_KeyDown; 
    window.onresize = ResizeDiv;
} 

function ResizeDiv()
{
    setDivHeight('mainarea', false);
    setDivHeight('LeftDiv', false);
    setDivHeight('GridDiv', true);
}

//-->
</script> 
