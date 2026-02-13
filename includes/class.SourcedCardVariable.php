<?php

require_once 'config.inc.php';
require_once 'class.SubsetPanels.php';
require_once 'class.CardPanels.php';
require_once 'class.SubsetVariables.php';
require_once 'class.CardVariables.php';

class SourcedCardVariable
{
	public $card_variable;
	public $subset_variable;
	public $subset_panel;
	public $card_panel;
	public $missing = false;
	public $source_field_formatted;

	protected static $subset_panels_table = null;
	protected static $card_panels_table = null;
	protected static $subset_variables_table = null;
	protected static $card_variables_table = null;
	protected static $tables_setup = false;

	public function __construct($card_variable, $subset_variable, $card_panel, $subset_panel)
	{
		$this->card_variable = $card_variable;
		$this->subset_variable = $subset_variable;
		$this->card_panel = $card_panel;
		$this->subset_panel = $subset_panel;
		$res_card_subject = mysql_query("SELECT *
			FROM card_subjects
			WHERE
				card_panel_id = {$this->card_panel->id}
				AND subject_number = {$this->subset_variable->source_position}
			LIMIT 1");
		$row_card_subject = mysql_fetch_assoc($res_card_subject);
		if(!isset($row_card_subject[$subset_variable->source_field]) || trim($row_card_subject[$subset_variable->source_field]) == '')
		{
			$this->missing = true;
		}
		else
		{
			$this->missing = false;
		}
		$this->source_field_formatted = $this->subset_variable->formatSourceFieldForUser();
	}

	public static function fetch_by_cps($card_panel_id, $side = null, $card_panel = null, $subset_panel = null, $subset_variables = null, $convert_to_array = false)
	{
		self::__setup_tables();
		$vars = array();
		if(!$card_panel)
			$card_panel = self::$card_panels_table->fetchById($card_panel_id);
		if($card_panel)
		{
			if(!$subset_panel)
				$subset_panel = self::$subset_panels_table->fetchById($this->card_panel->subset_panel_id);
			if($subset_panel)
			{
				if(!$subset_variables)
					$subset_variables = self::$subset_variables_table->fetchBySubsetPanelIdAndSourceNotNull($subset_panel->id, 'card_subjects', $side);
				if($subset_variables)
				{
					foreach($subset_variables as $subset_variable)
					{
						$card_variable = self::$card_variables_table->fetchByPanelId($card_panel_id, $subset_variable->id);
						if($card_variable)
						{
							$svar = new SourcedCardVariable($card_variable, $subset_variable, $card_panel, $subset_panel);
							$vars[] = ($convert_to_array) ? $svar->toArray() : $svar;
						}
					}
				}
			}
		}
		return $vars;
	}

	public static function __setup_tables()
	{
		if(self::$tables_setup === true) return;
		self::$subset_panels_table = new SubsetPanels();
		self::$card_panels_table = new CardPanels();
		self::$subset_variables_table = new SubsetVariables();
		self::$card_variables_table = new CardVariables();
		self::$tables_setup = true;
	}

	public function toArray()
	{
		$arr = array();
		$arr['card_variable'] = $this->card_variable->toArray();
		$arr['subset_variable'] = $this->subset_variable->toArray();
		$arr['missing'] = $this->missing;
		$arr['source_field_formatted'] = $this->source_field_formatted;
		return $arr;
	}
}

?>