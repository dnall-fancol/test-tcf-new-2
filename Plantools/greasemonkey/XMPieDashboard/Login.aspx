<%@ page language="C#" autoeventwireup="true" inherits="Login, App_Web_login.aspx.cdcab7d2" stylesheettheme="Default" uiculture="auto:en-US" culture="auto:en-US" %>

<%@ Register Src="/XMPieDashboard/UIControls/XMPieTitle.ascx" TagName="XMPieTitle" TagPrefix="xmpie" %>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <link rel="stylesheet" href="/XMPieDashboard/App_Themes/Default/MainStyle.css" type="text/css"/>
    <script src="/XMPieDashboard/Scripts/jQuery/jQuery-Latest.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->" type="text/javascript"></script>
    <script src="/XMPieDashboard/Scripts/XMPiEScripts.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->" type="text/javascript"></script>
    <link rel="shortcut icon" href="/XMPieDashboard/images/favicon.ico" type="image/x-icon" />
    <xmpie:XMPieTitle ID="XMPieTitle1" runat="server" />
</head>
<body id="LoginPageBody" onload="OnLoginLoad('<% = ActionHiddenField.ClientID %>')">
    <form id="form1" runat="server">
    <asp:HiddenField ID="ActionHiddenField" runat="server" />
    
    <div id="divLoginForm" >
        <div id="header">
            <div id="header_left">&nbsp;</div>
            <div id="header_middle">
                <img id="uStoreIcon" alt="" src="Images/Login/logo.png" />
                <asp:label ID="lblTitle" runat="server" 
                    CssClass="sectionHead" Text="uProduce Dashboard">
                </asp:label>            
            </div>
            <div id="header_right">&nbsp;</div>
        </div>
        <div id="inputArea" class="clear">
            <div id="main" style="padding-top:35px">
                <div id="divCustomerInput" style="display:none;">
                    <asp:label id="lblCustomer" align="left" runat="server" 
                        CssClass="formprompt" tabIndex="-1">Customer:
                    </asp:label>
			        <asp:textbox id="txtCustomer" runat="server" 
			            CssClass="formfield" tabIndex="1">
			            </asp:textbox>
			        <asp:RequiredFieldValidator id="CustomerRequiredValidator" CssClass="requiredField"
			            runat="server" Text="*" ErrorMessage="" ControlToValidate="txtCustomer" 
			            tabIndex="-1">
				    </asp:RequiredFieldValidator>                 
                </div>
                <div id="divUsernameInput">
                    <asp:label id="lblUser" align="left" runat="server" 
                        CssClass="formprompt" tabIndex="-1">User Name:
                    </asp:label>

			        <asp:textbox id="UserName" runat="server" 
			            CssClass="formfield" tabIndex="1">
			            </asp:textbox>
			        <asp:RequiredFieldValidator id="UserNameRequired" CssClass="requiredField"
			            runat="server"  Text="*" ErrorMessage=""  ControlToValidate="UserName" 
			            tabIndex="-1">
				    </asp:RequiredFieldValidator>                 
                </div>
                <div id="divPasswordInput">
                    <asp:label align="left" id="lblPassword" runat="server" 
                        CssClass="formprompt" tabIndex="-1">Password:
                    </asp:label>
                    <asp:textbox id="PasswordTextBox" runat="server" 
                        CssClass="formfield" TextMode="Password" tabIndex="2">
                    </asp:textbox>
                    <asp:RequiredFieldValidator id="PasswordRequired" CssClass="requiredField" 
                        runat="server" ErrorMessage="" Text=" *" ControlToValidate="PasswordTextBox" 
                        tabIndex="-1">
				    </asp:RequiredFieldValidator>
		        </div>
                <div id="divErrorLabel">
                    <asp:Label class="formprompt" id="lblError" runat="server" tabIndex="-1">
                    </asp:Label>
                </div>
                    	        
                <div id="divButtonArea">
                    <a href="http://www.xmpie.com/" >
				        <img src="images/Login/xmpie_for_Login.jpg"alt="xmpie" 
				            width="22" height="22" border="0"  id="logo" />
			        </a>
			                     
                    <div id="loginButtonContainer">
		                <asp:Button ID="LoginButton" runat="server" CommandName="Login" Text="Log In" 
                                OnClick="LoginButton_Click" CssClass="defaultButton"/>			    
			        </div>
                </div>   
                <div id="validationSummaryContainer">
                    <asp:ValidationSummary ID="validationSum" runat="server" CssClass="ErrorText" DisplayMode="List" />
                </div>  
                <div style="height:1px;"></div>
            </div>
        </div>
    </div>
    <asp:CustomValidator ID="CustomValidator1" runat="server" Display="None" EnableClientScript="False"/>
    
<script language="javascript" type="text/javascript">
$(document).ready(function()
{
    var isIE7 = navigator.userAgent.toLowerCase().indexOf("msie 7") > -1;
    if (isIE7)
    {
        $("#main").css("padding-top", "20px");
    }

    var supportMultipleCustomers = "<%= SupportMultipleCustomers %>";
    $("#divCustomerInput").showIf(supportMultipleCustomers && supportMultipleCustomers.toLowerCase() == "true");
});
</script>
    </form>
</body>
</html>
