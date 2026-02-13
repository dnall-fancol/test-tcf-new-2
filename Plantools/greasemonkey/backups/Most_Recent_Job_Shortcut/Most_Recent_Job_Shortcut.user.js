// ==UserScript==
// @name        Most_Recent_Job Shortcut
// @namespace   Most_Recent_Job Shortcut
// @include     http://192.168.14.194/XMPieDashboard/JobCenter/JobList.aspx?*
// @require     http://ajax.googleapis.com/ajax/libs/jquery/1.8.2/jquery.min.js
// @grant       GM_getValue
// @grant       GM_setValue
// @version     1
// ==/UserScript==


$('#nav > div').css('width','575px');
$('.Campaign').clone().addClass('RecentJob').appendTo('#nav > div');
$('.RecentJob > a').attr('id','recentjob_link');
$('.RecentJob > a > span').attr('id','recentjob_label');
$('.RecentJob > a > span').text('Recent Job');

var recentjob = GM_getValue('most_recent_job');
alert(recentjob);



$('#recentjob_link').attr('href','#');

//$('#CustomHeaderCell').removeClass('Custom');
