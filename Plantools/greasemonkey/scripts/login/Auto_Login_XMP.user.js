// ==UserScript==
// @name        Auto_Login_XMP
// @namespace   Auto_Login_XMP
// @include     http://192.168.14.194/XMPieDashboard/login.aspx*
// @require     http://ajax.googleapis.com/ajax/libs/jquery/1.8.2/jquery.min.js
// @version     1
// ==/UserScript==


//add your XMP username below
var username = 'your xmp username';


$('#UserName').val(username);
$('#PasswordTextBox').val(username);
$('#LoginButton').click();