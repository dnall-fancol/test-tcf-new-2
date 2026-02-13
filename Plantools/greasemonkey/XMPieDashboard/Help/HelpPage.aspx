<%@ page language="C#" autoeventwireup="true" inherits="Help_HelpPage, App_Web_helppage.aspx.87a0902e" %>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">

<html xmlns="http://www.w3.org/1999/xhtml" >
<head>
    <title></title>
</head>
<body>
    <form id="form1" runat="server">
        <div style="width:700px">
            <img src="onlinehelptitle.gif" alt="" />
            <iframe id="iframeHelp" src="<%= HelpItemID %>.htm" width="595px" height="3000" scrolling="no" frameborder="0" />
        </div>
    </form>
</body>
</html>


