// ==UserScript==
// @name        EPACE LOGIN
// @namespace   EPACE LOGIN
// @include     http://192.168.14.16/epace/login.html
// @require       http://ajax.googleapis.com/ajax/libs/jquery/1.8.2/jquery.min.js
// @version     1
// ==/UserScript==

$("input[name='j_username']").val('rex_mferrer');
$("input[name='j_password']").val('fufifufi');
$('#login').click();