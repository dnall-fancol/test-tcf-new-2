// ==UserScript==
// @name        PICKUP
// @namespace   PICKUP
// @include     http://toppscardfactory.rex3.com/DataTools/dupevar.php
// @require     http://ajax.googleapis.com/ajax/libs/jquery/1.8.2/jquery.min.js
// @version     1
// ==/UserScript==

$("#SRCproject option[value=198]").attr("selected", "selected");
$("#DESproject option[value=198]").attr("selected", "selected");
$("#SRCproject option[value=194]").attr("selected", "selected");
$("#DESproject option[value=194]").attr("selected", "selected");

//var subset = prompt("subset id: ","2807");



$("#SRCsubset option[value='2807']").attr("selected");
//$("#DESsubset option[value='"+subset+"']").attr("selected", "selected");


//alert("selected?");
//$('#submitDuplicateVariables').click();