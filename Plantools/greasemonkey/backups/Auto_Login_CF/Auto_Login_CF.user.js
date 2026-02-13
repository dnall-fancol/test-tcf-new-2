// ==UserScript==
// @name        Auto Login CF
// @namespace   Auto Login CF
// @description Logs into Card Factory upon reaching the login page.
// @include     http://toppscardfactory.rex3.com/login/Login.php?*
// @require       http://ajax.googleapis.com/ajax/libs/jquery/1.8.2/jquery.min.js
// @version     1
// ==/UserScript==

$('#username').val('mferrer');
$('#password').val('mferrer');
$('#submit').click();