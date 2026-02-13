</div>
<?php
	if(isset($subsetId))
		$categoryToLinkMessage = "&subsetId={$subsetId}";
	else if(isset($_REQUEST['subsetId']))
		$categoryToLinkMessage = "&subsetId={$_REQUEST['subsetId']}";
	else if(isset($projectId))
		$categoryToLinkMessage = "&projectId={$projectId}";
	else if(isset($_REQUEST['projectId']))
		$categoryToLinkMessage = "&projectId={$_REQUEST['projectId']}";
	else
		$categoryToLinkMessage = "";

	$pageURL = base64_encode("http://{$_SERVER["SERVER_NAME"]}{$_SERVER["REQUEST_URI"]}");
    $create_message_url = "../Messaging/message_send.php?&show_as_popup=1{$categoryToLinkMessage}&pageURL={$pageURL}";
    $report_bug_url = "../Messaging/message_send.php?&show_as_popup=1&filterToBugMessageType=1{$categoryToLinkMessage}";
?>
<?php if(!isset($show_as_popup)) { ?>
    <div id="footer">
        <span id="report_bug_footer">
            <a onclick="open_issue()">
                Report an issue
            </a>
        </span>
        <span id="support_center_footer">
            <a onclick="window.open('<?php echo $create_message_url; ?>', 'Create a message', 'menubar=0,resizable=1,width=920,height=750')">
                Create Message
            </a>
        </span>
        <?php if(!isset($showCopyrightNotice) || $showCopyrightNotice == true) { ?>
            <p>Powered by <a href="http://www.rex3.com">Rex3</a></p>
        <?php } ?>
        <div id="header_search_input_wrap" style="display: none;">
            <input type="text" id="header_search_input"/>
            <ul id="header_search_results"></ul>
        </div>
    </div>
<?php } ?>
</body>
<script type="text/javascript">
    function open_issue() {
        var report_bug_url = '<?php echo $report_bug_url; ?>';

        if(typeof(link_to_url_msg) != "undefined" && link_to_url_msg) {
            var ltum = encodeURIComponent(link_to_url_msg);
            report_bug_url += '&referer_override=1&pageURL='+ltum;
        } else {
            report_bug_url += '<?php echo "&pageURL={$pageURL}" ?>';
        }

        window.open(report_bug_url, 'Report an issue', 'menubar=0,resizable=1,width=920,height=790');
    }
</script>
</html>