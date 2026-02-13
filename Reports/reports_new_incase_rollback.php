<?php

class filters 
{    
    public $componentId;
    public $subsetId;
    public $imageStatus;
    public $cropsterStatus;
    public $toppsCardId;
    
    public function __construct()
    {
        $this->componentId = (isset($_GET['component'])) ? $_GET['component'] : '';	
        $this->subsetId = (isset($_GET['subset'])) ? $_GET['subset'] : '';
        $this->toppsCardId = (isset($_GET['topps_card_id'])) ? $_GET['topps_card_id'] : '';
        $this->cropsterStatus = (isset($_GET['cropsterStatus'])) ? $_GET['cropsterStatus'] : '';
        $this->imageStatus = (isset($_GET['imageStatus'])) ? $_GET['imageStatus'] : '';
    }
}

class jsonOBJ 
{    
    public $projectId;
    public $reportId;
    public $filters;
    
    public function __construct()
    {
        $this->projectId = (isset($_GET['project'])) ? $_GET['project'] : '';
        $this->reportId = (isset($_GET['report'])) ? $_GET['report'] : '';
        $this->filters = new filters();
    }
}

$jsonOBJ = new jsonOBJ();
$jsonString = urlencode(json_encode($jsonOBJ));

?>
<!-- saved from url=(0014)about:internet -->
<html lang="en">

<!-- 
Smart developers always View Source. 

This application was built using Adobe Flex, an open source framework
for building rich Internet applications that get delivered via the
Flash Player or to desktops via Adobe AIR. 

Learn more about Flex at http://flex.org 
// -->

<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

<!--  BEGIN Browser History required section -->
<link rel="stylesheet" type="text/css" href="history/history.css" />
<!--  END Browser History required section -->

<title></title>
<script src="AC_OETags.js" language="javascript"></script>

<!--  BEGIN Browser History required section -->
<script src="history/history.js" language="javascript"></script>
<!--  END Browser History required section -->

<style>
body { margin: 0px; overflow:hidden }
</style>
<script language="JavaScript" type="text/javascript">
<!--
// -----------------------------------------------------------------------------
// Globals
// Major version of Flash required
var requiredMajorVersion = 10;
// Minor version of Flash required
var requiredMinorVersion = 0;
// Minor version of Flash required
var requiredRevision = 0;
// -----------------------------------------------------------------------------
// -->
</script>
</head>

<body scroll="no">
<script language="JavaScript" type="text/javascript">
<!--
// Version check for the Flash Player that has the ability to start Player Product Install (6.0r65)
var hasProductInstall = DetectFlashVer(6, 0, 65);

// Version check based upon the values defined in globals
var hasRequestedVersion = DetectFlashVer(requiredMajorVersion, requiredMinorVersion, requiredRevision);

if ( hasProductInstall && !hasRequestedVersion ) {
	// DO NOT MODIFY THE FOLLOWING FOUR LINES
	// Location visited after installation is complete if installation is required
	var MMPlayerType = (isIE == true) ? "ActiveX" : "PlugIn";
	var MMredirectURL = window.location;
    document.title = document.title.slice(0, 47) + " - Flash Player Installation";
    var MMdoctitle = document.title;

	AC_FL_RunContent(
		"src", "playerProductInstall",
		"FlashVars", "filterSTR=<?php echo $jsonString; ?>",
		"width", "100%",
		"height", "100%",
		"align", "middle",
		"id", "reports",
		"quality", "high",
		"bgcolor", "#ffffff",
		"name", "reports",
		"allowScriptAccess","sameDomain",
		"type", "application/x-shockwave-flash",
		"pluginspage", "http://www.adobe.com/go/getflashplayer"
	);
} else if (hasRequestedVersion) {
	// if we've detected an acceptable version
	// embed the Flash Content SWF when all tests are passed
	AC_FL_RunContent(
			"src", "reports",
            "FlashVars", "filterSTR=<?php echo $jsonString; ?>",
			"width", "100%",
			"height", "100%",
			"align", "middle",
			"id", "reports",
			"quality", "high",
			"bgcolor", "#ffffff",
			"name", "reports",
			"allowScriptAccess","sameDomain",
			"type", "application/x-shockwave-flash",
			"pluginspage", "http://www.adobe.com/go/getflashplayer"
	);
  } else {  // flash is too old or we can't detect the plugin
    var alternateContent = 'Alternate HTML content should be placed here. '
  	+ 'This content requires the Adobe Flash Player. '
   	+ '<a href=http://www.adobe.com/go/getflash/>Get Flash</a>';
    document.write(alternateContent);  // insert non-flash content
  }
// -->
</script>
<noscript>
  	<object classid="clsid:D27CDB6E-AE6D-11cf-96B8-444553540000"
			id="reports" width="100%" height="100%"
			codebase="http://fpdownload.macromedia.com/get/flashplayer/current/swflash.cab">
			<param name="movie" value="reports.swf?filterSTR=<?php echo $jsonString; ?>" />
			<param name="quality" value="high" />
			<param name="bgcolor" value="#ffffff" />
			<param name="allowScriptAccess" value="sameDomain" />
            <param name='flashVars' value="filterSTR=<?php echo $jsonString; ?>" />
			<embed src="reports.swf?filterSTR=<?php echo $jsonString; ?>" quality="high" bgcolor="#ffffff"
				width="100%" height="100%" name="reports" align="middle"
				play="true"
				loop="false"
				quality="high"
				allowScriptAccess="sameDomain"
				type="application/x-shockwave-flash"
				pluginspage="http://www.adobe.com/go/getflashplayer">
			</embed>
	</object>
</noscript>
</body>
</html>
