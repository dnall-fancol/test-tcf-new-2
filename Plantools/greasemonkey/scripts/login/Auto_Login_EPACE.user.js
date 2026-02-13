// ==UserScript==
// @name        Auto_Login_EPACE
// @namespace   Auto_Login_EPACE
// @include     http://epace.rex3.com/epace/login.html
// @require     http://ajax.googleapis.com/ajax/libs/jquery/1.8.2/jquery.min.js
// @version     1
// ==/UserScript==

var username = 'add your username here';
var password = 'add your password here';

$("input[name='j_username']").val(username);
$("input[name='j_password']").val(password);
$('#login').click();