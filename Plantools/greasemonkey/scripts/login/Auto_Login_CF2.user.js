// ==UserScript==
// @name        Auto_Login_CF
// @namespace   Auto_Login_CF
// @include     http://toppscardfactory.rex3.com/login/Login.php?*
// @include     http://toppscardfactory.rex3.com/DataTools/compositionDataSetDriver.php*
// @require     http://ajax.googleapis.com/ajax/libs/jquery/1.8.2/jquery.min.js
// @version     1
// ==/UserScript==

var username = 'add your username here';
var password = 'add your password here';

$('#username').val(username);
$('#password').val(password);
$('#submit').click();




var datasetID = $('#dataLink').text();
var btn = '<input id="btnCopy" class="button" type="button" name="btnCopy" value="Copy" style="padding: 1px 0px 1px 0px;margin-left:5px;margin-bottom:-3px;margin-top:0px">';


$('#dataLink').after(btn);

$('#btnCopy').bind('click',function(){
	GM_setClipboard(datasetID);
});