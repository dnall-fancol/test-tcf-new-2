<?php


	require_once('../login/loginChecker.php');
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Users.php');
		
$users = new Users( );

//if(!isset($_SESSION["Login"]["UserID"]) ){
//	header( 'Location: http://toppscardfactory.rex3.com' ) ;
//}


$userRow = $users->fetchById($_SESSION["Login"]["UserID"]);

$cardPanelID = '';
if (!empty($_REQUEST['cardPanelID'])){
	$cardPanelID = $_REQUEST['cardPanelID'];
}
 
$projectCode = '';
if (!empty($_REQUEST['projectcode'])){
	$projectCode = $_REQUEST['projectcode'];
}

$cardId = '';
if (!empty($_REQUEST['cardid'])){
$cardId = $_REQUEST['cardid'];
}

$panelCode = '';
if (!empty($_REQUEST['panelcode'])){
	$panelCode = $_REQUEST['panelcode'];
}

$panelSide = '';
if (!empty($_REQUEST['panelside'])){
	$panelSide = $_REQUEST['panelside'];
}

$channel = '';
if (!empty($_REQUEST['channel'])){
	$channel = $_REQUEST['channel'];
}

$uName = '';
if (!empty($_REQUEST['userName'])){
	$uName = $_REQUEST['userName'];
}

$Uid = '';
if (!empty($_REQUEST['userId'])){
	$Uid = $_REQUEST['userId'];
}



//			$projectId = '';
//			$componentId = '';
//			$subsetId = '';



//			if (!empty($_REQUEST['projectId'])){
//				$projectId = $_REQUEST['projectId'];
//			}
//			if (!empty($_REQUEST['componentId'])){
//				$componentId = $_REQUEST['componentId'];
//			}
//			if (!empty($_REQUEST['subsetId'])){
//				$subsetId = $_REQUEST['subsetId'];
//			}





















 
?>
<html>
	<head>
    <title>Cropster</title>
    <meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
    <style>
		html, body{
			height:100%;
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
					
						flashvars.cardPanelID   = "<?php echo $cardPanelID; ?>";
						flashvars.projectcode   = "<?php echo $projectCode; ?>";
						flashvars.cardid        = "<?php echo $cardId; ?>";
						flashvars.panelcode     = "<?php echo $panelCode; ?>";
						flashvars.panelside     = "<?php echo $panelSide; ?>";
						flashvars.channel       = "<?php echo $channel; ?>";
						flashvars.userName		= "<?php echo $uName; ?>";
						flashvars.userId		= "<?php echo $Uid; ?>";
						
					var params = {};
						params.menu = "true";
						params.quality = "high";
						params.bgcolor = "#869ca7";
						params.allowscriptaccess = "all";
						params.allownetworking = "all";
					var attributes = {};
						attributes.id = "testLocalConnectionChild";
						attributes.name = "testLocalConnectionChild";
						attributes.align = "middle";
						attributes.allowscriptaccess = "all";
						attributes.allownetworking = "all";
					var tmp = "expressInstall.swf";
					var version = "9.0.0";
					var width = "100%";
					var height = "100%";
					var container = "replaceMe"
					var flashObj = "testLocalConnectionChild.swf?t=" + new Date().getTime();
					swfobject.embedSWF(flashObj, container, width, height, version, tmp, flashvars, params, attributes);
	//		}else{
	//			document.getElementById('replaceMe').innerHTML = 'Safari is not supported';
	//		}
		}

		
		function getFlexApp(appName){
			if (navigator.appName.indexOf ("Microsoft") !=-1){
				return window[appName];
			}else{ 
				return document[appName];
			}
		} 


var isReadyToClose = false;

		function setClose( ){
			isReadyToClose = true;
		}
  		function doUnload( ){ 
  			var swf = "testLocalConnectionChild";
			//	alert( swf );
			//	alert( getFlexApp(swf) );



			// disable to test window closing

			// disablinbg on prod
			// saving code might want to go back to this
		//	var result = getFlexApp(swf).onClose();

		//	while( !isReadyToClose ){}
			
			return 'true';

  		}
  
  		
    </script>
       
     
      
  </head>
  <body onLoad="loaded()" onBeforeUnload="doUnload( );">


  <div id="replaceMe">Alternative content</div>

  </body>
</html>
    
    
    