<?php

	require_once('class.CardImages.php');

class CropsterData  {

	public $image_record_id;	//$image_record_id //10TMFB_4001AF1
	public $build;	// v3 = +300 // v2 = -300
	public $cardID;				//$cardID //11790
	public $degreeRotated;		//$degreeRotated // 0
	public $pecrentScaled;		//$pecrentScaled // 0.5345
	public $notes;				//$notes 
	public $leftX;				//$leftX // 35.425
	public $leftY;				//$leftY // -5.85
	public $rightX;				//$rightX // 189
	public $rightY;				//$rightY // 261
	public $wrkSpcImageWidth;	//$wrkSpcImageWidth // 352
	public $wrkSpcImageHeight;	//$wrkSpcImageHeight // 512
	public $image;				//$image
	public $resizeCanvas;		
	public $userName;
	public $userId;
	public $cropsterFrame;		//$cropsterFrame // 11THBB_BASE_COMBO_F_V.png
	public $panel_orentation;
	public $card_panel_id;
	public $cardPanelOptions;
	
	
	public function __construct( ){
		
	}
	
	
	
	public function setDataByJson( $objJSON ) {
		//print 'test 2';
		//var_dump( $objJSON );
		
		
		
			//$this->log( var_dump( $objJSON )  );
//		if( $objJSON['image'] ){
//			$this->log( 'V3 data/image' );
//			//var_dump( 'image ' . $input["usercommand"]['image'] );
//		}else{
//			$this->log( 'V2 data only' );
//		}
		
		
		
		$this->image_record_id 	= $objJSON['data']['image_record_id']; // card image id
		$this->image = $objJSON['data']['image'];
		
		
		$this->cardID 			= $objJSON['data']['cardID']; // @TODO: need to revisit this
		
		$this->build		= (double)$objJSON['data']['buildNumber'];
		
		$this->degreeRotated 	= $objJSON['data']['degreeRotated'];
		$this->pecrentScaled 	= $objJSON['data']['pecrentScaled'];
		$this->notes 			= $objJSON['data']['notes'];
		
		
	//	$msg = "[" . date('Y-m-d H:i:s') . "] " . 'notes ' . $this->notes;
	//	print($msg."\r\n");
	//	flush();
		
		
		
		$this->leftX 			= $objJSON['data']['leftX'];
		$this->leftY 			= $objJSON['data']['leftY'];
		$this->rightX 			= $objJSON['data']['rightX'];
		$this->rightY 			= $objJSON['data']['rightY'];
		$this->wrkSpcImageWidth = $objJSON['data']['wrkSpcImageWidth'];
		$this->wrkSpcImageHeight= $objJSON['data']['wrkSpcImageHeight'];
		$this->resizeCanvas		= $objJSON['data']['resizeCanvas'];
		$this->userName			= $objJSON['data']['userName'];
		$this->userId			= $objJSON['data']['userId'];
		$this->cropsterFrame	= $objJSON['data']['cropsterFrame'];
		$this->alphaTop			= $objJSON['data']['transparentBounds']['top'];
		$this->alphaBottom		= $objJSON['data']['transparentBounds']['bottom'];
		$this->alphaLeft		= $objJSON['data']['transparentBounds']['left'];
		$this->alphaRight		= $objJSON['data']['transparentBounds']['right'];
		//file_put_contents('aaaaaa2.jpg', base64_decode( $this->image ) );
		
		//$this->panel_orientation = $objJSON['data']['panel_orientation'];
		$this->cardPanelOptions = $objJSON['data']['cardPanelOptions'];
		
		$this->card_panel_id     = $objJSON['data']['card_panel_id']; //	"24189"	
		
		
		
		
		
		//var_dump( $this->panel_orientation );
		return true;
	}
	
	public function validate( ){
		// TODO:validate the cropster data
			return true;
	}
//		<cropster>
//			<id>6702</id>
//			<image_record_id>10TPFB_3301AF1</image_record_id>
//			<cropsterFrame>11THBB_BASE_COMBO_F_V.png</cropsterFrame>
//			<zoom>0.50943396226415</zoom>
//			<rotate>0</rotate>
//			<build>1.4</build>
//			<crop>
//				<left_x>-0.025000000000034</left_x>
//				<left_y>0</left_y>
//				<right_x>261</right_x>
//				<right_y>189</right_y>
//			</crop>
//			<cropsterImage>
//				<width>512</width>
//				<height>371</height>
//			</cropsterImage>
//			<notes></notes>
//			<annotations>
//				<annotation>
//					<coordinate_x>20</coordinate_x>
//					<coordinate_y>50</coordinate_y>
//					<note>Some note</note>
//				</annotation>
//			</annotations>
//		</cropster>

	public function toString( ){
				$xml = "<cropster>\r"
				 . "\t<id>" . $this->cardID . "</id>\r" // id reference to the card_image table id
				 . "\t<image_record_id>" . $this->image_record_id . "</image_record_id>\r"
				 . "\t<cropsterFrame>" . $this->cropsterFrame. "</cropsterFrame>\r"
				 . "\t<zoom>" . $this->pecrentScaled . "</zoom>\r"
				 . "\t<rotate>" . $this->degreeRotated . "</rotate>\r"
				 . "\t<build>" . $this->build . "</build>\r"
				 . "\t<crop>\r"
				 . "\t\t<left_x>" . $this->leftX . "</left_x>\r"
				 . "\t\t<left_y>" . $this->leftY . "</left_y>\r"
				 . "\t\t<right_x>" . $this->rightX . "</right_x>\r"
				 . "\t\t<right_y>" . $this->rightY . "</right_y>\r"
				 . "\t</crop>\r"
				 . "\t<alphaArea>\r"
				 . "\t\t<alphaTop>" . $this->alphaTop . "</alphaTop>\r"
				 . "\t\t<alphaBottom>" . $this->alphaBottom . "</alphaBottom>\r"
				 . "\t\t<alphaLeft>" . $this->alphaLeft . "</alphaLeft>\r"
				 . "\t\t<alphaRight>" . $this->alphaRight . "</alphaRight>\r"
				 . "\t</alphaArea>\r"
				 . "\t<resizeCanvas>" . $this->resizeCanvas . "</resizeCanvas>\r"
				 . "\t<cropsterImage>\r"
				 . "\t<width>" . $this->wrkSpcImageWidth . "</width>\r"
				 . "\t<height>" . $this->wrkSpcImageHeight . "</height>\r"
				 . "\t</cropsterImage>\r";
				 if( !empty($this->notes) ){
				 	$xml .= "\t<notes>" . $this->notes . "</notes>\r";
				 }else{
				 	$xml .= "\t<notes/>\r";
				 }
				 $xml .= "\t<annotations>\r"
					 . "\t\t<annotation>\r"
					 . "\t\t<coordinate_x>20</coordinate_x>\r"
					 . "\t\t<coordinate_y>50</coordinate_y>\r"
					 . "\t\t<note>Some note</note>\r"
					 . "\t\t</annotation>\r"
					 . "\t</annotations>\r"
					 . "</cropster>\r";
			return $xml;
	}
}


?>