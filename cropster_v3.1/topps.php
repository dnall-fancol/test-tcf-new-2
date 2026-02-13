<?php
require_once('../login/loginChecker.php');
require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
	
$users = new Users( );

//if(!isset($_SESSION["Login"]["UserID"]) ){
//	header( 'Location: http://toppscardfactory.rex3.com' ) ;
//}


$userRow = $users->fetchById($_SESSION["Login"]["UserID"]);

// declare flashVars empty string 
$projectId = '';
$componentId = '';
$subsetId = '';
if (!empty($_REQUEST['projectId'])){
	$projectId = $_REQUEST['projectId'];
}
if (!empty($_REQUEST['componentId'])){
	$componentId = $_REQUEST['componentId'];
}
if (!empty($_REQUEST['subsetId'])){
	$subsetId = $_REQUEST['subsetId'];
}
//		http://dev.rex3.com/jmuccione/Cropster_v2/topps.php?projectId=47&componentId=142&subsetId=540


?>
<html>
	<head>
    <title>Cropster</title>
    <meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
    <style>
		html, body{
			height:100%;			
			width:100%;			
		}
		body {
			margin:0;
			padding:0;
			overflow:hidden;
		}
    </style>
    
    
    <script type="text/javascript" src="swfobject.js"></script>
    <script type="text/javascript">
		function loaded( ){
	//		if( navigator.appVersion.indexOf( 'afari')<0 ){
					var flashvars = { };
						flashvars.userName   = "<?php echo $userRow['username']; ?>";
						flashvars.userId     = "<?php echo $_SESSION["Login"]["UserID"] ?>";
						flashvars.projectId  = "<?php echo $projectId;           ?>";
						flashvars.componentId= "<?php echo $componentId;         ?>";
						flashvars.subsetId   = "<?php echo $subsetId;            ?>";
					var params = {};
						params.menu = "true";
						params.quality = "high";
						params.bgcolor = "#869ca7";
						params.allowscriptaccess = "sameDomain";
						params.allownetworking = "all";
					var attributes = {};
						attributes.id = "cropster";
						attributes.name = "cropster";
						attributes.align = "middle";
						attributes.allowscriptaccess = "sameDomain";
						attributes.allownetworking = "all";
					var tmp = "expressInstall.swf";
					var version = "10.0.0";
					var width = "100%";
					var height = "100%";
					var container = "replaceMe"
					var flashObj = "cropster.swf?t=" + new Date().getTime();
					swfobject.embedSWF(flashObj, container, width, height, version, tmp, flashvars, params, attributes);
	//		}else{
	//			document.getElementById('replaceMe').innerHTML = 'Safari is not supported';
	//		}
		}

		// usage
		// spawnWindow( 'www.google.com', 'googllle' )
		function spawnWindow(URL,Name) {
			//var features = 'toolbar=0,location=0,status=0,menubar=0,scrollbars=0,resizable=0,width=900,height=700'
			//return window.open(URL,Name,features);
			
			
			
		
			var features = 'toolbar=0,location=0,status=0,menubar=0,scrollbars=0,resizable=0,width=1200,height=700';
			try{
				var popup = window.open(URL, Name, features);
				if ( popup == null )
					return false;
				if ( window.opera )
					if (!popup.opera)
						return false;
			}catch(err){
				return false;
			}
			return true;
			popup.focus()
			
		}
    </script>
    
    
    
  </head>
  <body onLoad="loaded()">
  <div id="replaceMe">Cropster is Loading. If this message does not go away please install the Flash player plug-in</div>

  </body>
</html>
    
    
    