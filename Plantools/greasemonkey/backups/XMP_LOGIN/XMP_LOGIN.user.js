// ==UserScript==
// @name        XMP_LOGIN
// @namespace   XMP_LOGIN
// @include     http://192.168.14.194/XMPieDashboard/login.aspx*
// @require       http://ajax.googleapis.com/ajax/libs/jquery/1.8.2/jquery.min.js
// @version     1
// ==/UserScript==

$('#UserName').val('mferrer');
$('#PasswordTextBox').val('mferrer');
$('#LoginButton').click();