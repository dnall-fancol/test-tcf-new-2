<?php

require_once 'config.inc.php';

class PossiblePanelConfig
{
	public $document_page_id = null;
	public $composition_method_id = null;
	public $card_type_id = null;
	public $panel_code = null;
	public $number_images_front = null;
	public $number_images_back = null;
	public $text_stats_vitals_required_front = null;
	public $text_stats_vitals_required_back = null;
	public $slvars_required_front = null;
	public $slvars_required_back = null;

	protected $document_page_row = null;
	protected $cumulus_row = null;

	public function __construct($document_page_id)
	{
		$this->document_page_id = $document_page_id;
	}

	public function merge($to_save_arr)
	{
		self::merger($this, $to_save_arr);
	}

	public function save()
	{
		$this_json = json_encode($this);
		mysql_query("UPDATE document_pages
			SET possible_panel_config = '{$this_json}'
			WHERE id = {$this->document_page_id}");
	}

	public function fetch_cumulus_row()
	{
		try
		{
			$dbMirrorProductionDocuments = mysqli_connect('192.168.14.223', 'rexuser', 'rex3dogs', 'cumulus_mirror_topps_production_documents');
			mysqli_query($dbMirrorProductionDocuments, 'SET NAMES utf8');
			mysqli_query($dbMirrorProductionDocuments, 'SET CHARACTER SET utf8');
		}
		catch (Exception $e)
		{
			error_log($e);
			die('ERROR: Could not connect to Cumulus Production Documents Mirror database.');
		}
		$res = mysql_query("SELECT * FROM document_pages WHERE id={$this->document_page_id}");
		$this->document_page_row = mysql_fetch_assoc($res);
		// $db = "cumulus_mirror_topps_production_documents";
        $columns_map = array();
        $res_columns = mysqli_query($dbMirrorProductionDocuments, "SELECT DATA_TABLE_COL, NAME
                                    FROM cudbm_lay_assetrecords
                                    WHERE NAME IN ('Document Text')");
        while($map_row = mysqli_fetch_assoc($res_columns))
        {
            $columns_map[$map_row['NAME']] = $map_row['DATA_TABLE_COL'];
        }
        $res = mysqli_query($dbMirrorProductionDocuments, "SELECT
                                {$columns_map['Document Text']} AS `Document Text`
                            FROM cudbm_assetrecords
                            WHERE RECORD_ID={$this->document_page_row['cumulus_record_id']}");
        $this->cumulus_row = mysqli_fetch_assoc($res);
        mysqli_close($dbMirrorProductionDocuments);
	}

	public function merge_from_cumulus_row()
	{
		if(!$this->cumulus_row) return;
		$this->get_info_from_cumulus_row();
	}

	public function get_info_from_cumulus_row()
	{
		$code_label_to_find = '[Panel ID: ';
		$code_label_to_find_length = strlen($code_label_to_find);
		$code_label_position = stripos($this->cumulus_row['Document Text'], $code_label_to_find);
		if($code_label_position !== false)
		{
			$temp_panel_code = $this->cumulus_row['Document Text'][$code_label_position + $code_label_to_find_length];
			if(preg_match("/^[A-Z]$/", $temp_panel_code))
			{
				$this->panel_code = $temp_panel_code;
				$spined_types = array('L', 'R', 'O');
				$hinged_types_3 = array('B', 'C');
				if(in_array($this->panel_code, $spined_types))
				{
					$this->card_type_id = 7;// query for these by name instead of hard coding the id
					if($this->panel_code == 'A')
					{
						$this->number_images_front = 1;
						$this->number_images_back = 1;
					}
				}
				else if(in_array($this->panel_code, $hinged_types_3))
				{
					$this->card_type_id = 3;// query for these by name instead of hard coding the id
					if($this->panel_code == 'L')
					{
						$this->number_images_front = 1;
					}
				}
				else if($this->panel_code == 'A')
				{
					$this->number_images_front = 1;
					$this->number_images_back = 0;
					$this->text_stats_vitals_required_back = 1;
					$this->text_stats_vitals_required_front = 0;
					$this->slvars_required_front = 1;
					$this->slvars_required_back = 0;
				}
				$this->save();
			}
		}
	}

	public static function fetch($document_page_id)
	{
		$res = mysql_query("SELECT possible_panel_config
			FROM document_pages
			WHERE id = {$document_page_id}");
		$row = mysql_fetch_assoc($res);
		$new_this = new PossiblePanelConfig($document_page_id);
		if($row && !empty($row['possible_panel_config']))
		{
			$this_json = json_decode($row['possible_panel_config'], true);
			self::merger($new_this, $this_json);
		}
		if(empty($new_this->panel_code))
		{
			$new_this->fetch_cumulus_row();
			$new_this->merge_from_cumulus_row();
		}
		return $new_this;
	}

	protected static function merger($merge_into, $merge_from)
	{
		foreach($merge_from as $k => $v)
		{
			if(property_exists($merge_into, $k))
			{
				$merge_into->{$k} = $v;
			}
		}
	}
}

if(isset($_REQUEST) && isset($_REQUEST['api_req_possible_panel_config']))
{
	if(isset($_REQUEST['fetch']))
	{
		$_REQUEST['fetch'] = mysql_real_escape_string($_REQUEST['fetch']);
		echo json_encode(PossiblePanelConfig::fetch($_REQUEST['fetch']));
	}
	else if(isset($_REQUEST['save']))
	{
		$to_save_arr = json_decode($_REQUEST['save'], true);
		$config_to_merge = PossiblePanelConfig::fetch($to_save_arr['document_page_id']);
		$config_to_merge->merge($to_save_arr);
		$config_to_merge->save();
	}
}

?>