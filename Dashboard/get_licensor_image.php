<?php

class GetLicensorImage {
    protected $project_code;
    protected $topps_card_id;
    protected $panel_code;
    protected $panel_side;
    protected $version = '';
    public $image = false;
    public $has_licensor = false;
    public $html_str = "";
    public $base_encode = true;

    public  function __construct($prc, $tci, $pac, $pas, $base_encode = true) {
        $this->project_code = $prc;
        $this->topps_card_id = $tci;
        $this->panel_code = $pac;
        $this->panel_side = $pas;
        $this->base_encode = $base_encode;
        $this->get_latest_version();
        if($this->has_licensor) {
            $this->format_html_str();
        }
    }

    protected function get_latest_version() {
        $versions = Array('_V3', '_V2', '');
        foreach($versions as $version) {
            $image = $this->format_loc_str($version);
            if(file_exists($image)) {
                $this->has_licensor = true;
                $this->version = $version;
                break;
            }
        }
    }

    protected function format_html_str() {
        $this->html_str = "get_licensor_image.php?project_code={$this->project_code}&topps_card_id={$this->topps_card_id}&panel_code={$this->panel_code}&panel_side={$this->panel_side}&version={$this->version}&display=1";
    }

    protected function format_loc_str($version) {
        if($this->panel_side == 'F') {
            $this->panel_side = "FR";
        } else if($this->panel_side == 'B') {
            $this->panel_side = "BK";
        }

        $this->panel_code = ($this->panel_code == 'A') ? '': $this->panel_code;
        return self::get_system_str($this->project_code, $this->topps_card_id, $this->panel_code, $this->panel_side, $version);
    }

    protected static function get_system_str($prc, $tci, $pac, $pas, $ver) {
        //    \\desktopserver\main\t\topps\CARDS\11TBB2\11TBB2_Forms\images\11TBB2_1001_FR_V3.jpg
        $file_loc = "\\\\desktopserver\\main\\t\\topps\\CARDS\\{$prc}\\{$prc}_Forms\\images\\";
        $image = $file_loc . "{$prc}_{$tci}{$pac}_{$pas}{$ver}.jpg";
        return $image;
    }

    protected static function display_image($image_url) {
        header('Pragma: no-cache');
        header('Content-type: image/png');
        if($image_url) {
            echo file_get_contents($image_url);
        }
    }

    public static function display_licensor_image($prc, $tci, $pac, $pas, $ver) {
        $image = self::get_system_str($prc, $tci, $pac, $pas, $ver);
        self::display_image($image);
    }
}

class GetLicensorImageCumulus extends GetLicensorImage {

	protected static $cumulus_columns = false;
	protected $cumulus_columns_ = array();
	
	protected function get_cumulus_columns() {
		if(!self::$cumulus_columns) {
			$res = mysql_query("SELECT DATA_TABLE_COL, NAME
                                FROM cumulus_mirror_licensor.cudbm_lay_assetrecords
								WHERE
								    NAME='Thumbnail'
								    OR NAME='Card ID'
								    OR NAME='Card Pannel'
								    OR NAME='Card Side'
								    OR NAME='Topps Project Name'
								    OR NAME='AssetName'");
			
			while($row = mysql_fetch_assoc($res)) {
				self::$cumulus_columns[$row['NAME']] = $row['DATA_TABLE_COL'];
			}
		}
		$this->cumulus_columns_ = self::$cumulus_columns;
	}
	
	protected function get_latest_version() {
		$side_disp = ($this->panel_side == 'F' || $this->panel_side == 'FR') ? 'F': 'B';
        $side_disp_dual = ($this->panel_side == 'F' || $this->panel_side == 'FR') ? 'FR': 'BK';
		$this->get_cumulus_columns();
		
		$res = mysql_query("SELECT {$this->cumulus_columns_['Thumbnail']}
							FROM cumulus_mirror_licensor.cudbm_assetrecords
							WHERE
							    {$this->cumulus_columns_['Topps Project Name']}='{$this->project_code}'
							    AND {$this->cumulus_columns_['Card ID']}='{$this->topps_card_id}'
							    AND {$this->cumulus_columns_['Card Pannel']}='{$this->panel_code}'
							    AND {$this->cumulus_columns_['Card Side']}='{$side_disp}'
							ORDER BY {$this->cumulus_columns_['AssetName']} DESC");

        $row = mysql_fetch_assoc($res);

		if($row) {
			$this->has_licensor = true;
			$this->version = '';
			$this->image = $row[$this->cumulus_columns_['Thumbnail']];
		} else {
            $res = mysql_query("SELECT {$this->cumulus_columns_['Thumbnail']}
							    FROM cumulus_mirror_licensor.cudbm_assetrecords
							    WHERE
                                    {$this->cumulus_columns_['AssetName']}='{$this->project_code}_{$this->topps_card_id}{$this->panel_code}_{$side_disp_dual}.jpg'
							    ORDER BY RECORD_ID DESC");

            $row = mysql_fetch_assoc($res);

            if($row) {
                $this->has_licensor = true;
			    $this->version = '';
			    $this->image = $row[$this->cumulus_columns_['Thumbnail']];
            }
        }
	}
	
	protected function format_html_str() {
    	$this->prepare_image();
    }

	protected function prepare_image() {
		$pos = strpos($this->image, 'TDatByte') + 8;
		$this->image = substr($this->image, $pos);

        if($this->base_encode)
		    $this->image = base64_encode($this->image);
    }

	public function display_image_() {
		if($this->has_licensor) {
			echo "<img src='data:image/png;base64,{$this->image}' />";
		}
	}

    public function display_image__() {
        Header('Content-type: image/jpeg');
        if($this->has_licensor)
            echo $this->image;
        else
            echo file_get_contents('../images/imageNotFound.jpg');
    }

	public function display_image_page_history() {
		if($this->has_licensor) {
			echo "<a class=\"grouped_elements\" rel=\"group1\" href='data:image/png;base64,{$this->image}'><img width=\"140\" src='data:image/png;base64,{$this->image}'/></a>";
		}
	}
}

class GetLicensorImageCumulusByImpoBulk extends GetLicensorImageCumulus {

    protected $imposition_id;

    public function __construct($imposition_id) {
        $this->imposition_id = $imposition_id;
        $this->base_encode = false;
        $this->get_latest_version();
        if($this->has_licensor) {
            $this->format_html_str();
        }
    }
}

if(isset($_REQUEST['display'])) {
    GetLicensorImage::display_licensor_image($_REQUEST['project_code'], $_REQUEST['topps_card_id'], $_REQUEST['panel_code'], $_REQUEST['panel_side'], $_REQUEST['version']);
} else if(isset($_REQUEST['get_mult_img_urls'])) {
    $pans = explode(',', $_REQUEST['panel_codes']);
    $panels = array_unique($pans);
    $imgs = Array();
    foreach($pans as $pan) {
        if(empty($pan)) { continue; }
        foreach(Array('F', 'B') as $sd) {
            $img = new GetLicensorImage($_REQUEST['project_code'], $_REQUEST['topps_card_id'], $pan, $sd);
            if(!empty($img->html_str) && !in_array($img->html_str, $imgs)) {
                $imgs[] = $img->html_str;
            }
        }
    }
    echo json_encode($imgs);
} else if(isset($_REQUEST['display_cumulus_img']) && isset($_REQUEST['from_ajax']) && isset($_REQUEST['get_from_psp_page'])) {
    require_once('../includes/config.inc.php');
    $pspPageId = (int)$_REQUEST['get_from_psp_page'];

    if ($pspPageId) {
        $res_psp = mysql_query("SELECT project_code, topps_card_id, card_panel_code, card_panel_side FROM proof_set_pages WHERE id={$pspPageId}");
        $psp = mysql_fetch_assoc($res_psp);
        $ci = new GetLicensorImageCumulus($psp['project_code'], $psp['topps_card_id'], $psp['card_panel_code'], $psp['card_panel_side'], false);
        $ci->display_image__();
    } else {
        die('Bad id provided.');
    }
} else if(isset($_REQUEST['display_cumulus_img']) && isset($_REQUEST['from_ajax'])) {

    $project_code = $_REQUEST['project_code'];
    $topps_card_id = $_REQUEST['topps_card_id'];
    $panel_code = $_REQUEST['panel_code'];

	require_once('../includes/config.inc.php');
	$ci = new GetLicensorImageCumulus($project_code, $topps_card_id, $panel_code, $_REQUEST['panel_side'], false);
    $ci->display_image__();
}  else if(isset($_REQUEST['display_cumulus_img'])) {

	require_once('../includes/config.inc.php');
	$ci = new GetLicensorImageCumulus($_REQUEST['project_code'], $_REQUEST['topps_card_id'], $_REQUEST['panel_code'], $_REQUEST['panel_side']);
}

?>