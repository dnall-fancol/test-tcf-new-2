<?php

class DashboardView
{
	public $id;
	public $name = 'My View';
	public $user_id;

	public $dash_main_total_cards = 1;
	public $dash_main_total_card_panel_sides = 1;
	public $dash_main_total_approved = 1;
	public $dash_main_total_composed = 1;
	public $dash_main_total_CPS_composed_gross = 0;
	public $dash_main_out_for_proof = 1;
	public $dash_main_total_images = 1;
	public $dash_main_images_received = 1;
	public $dash_main_images_missing = 0;
	public $dash_main_subject_lists = 1;
	public $dash_main_rex_contact = 1;
	public $dash_main_topps_contact = 1;
	public $dash_main_images_level1 = 0;
	public $dash_main_images_level2 = 0;
	public $dash_main_images_level3 = 0;
	public $dash_main_images_level4 = 0;
	public $dash_main_images_total_pickups = 0;
	public $dash_main_images_total_including_replacement = 0;
	public $dash_main_images_retouched = 0;
	public $dash_main_images_replacements = 0;
	public $dash_main_incoming_files = 0;
	public $dash_main_pickup_cards = 0;
	public $dash_main_pickup_cards_f = 0;
	public $dash_main_pickup_cards_b = 0;
    public $dash_main_num_subsets = 1;
    public $dash_main_earliest_r1 = 1;

	public $dash_main_images_received_rex = 0;
	public $dash_main_images_missing_rex = 0;
	public $dash_project_total_images_received_rex = 0;
	public $dash_project_total_images_missing_rex = 0;
	public $dash_project_pickup_sources_received = 0;

	public $dash_main_abm = 0;
	public $dash_main_ad = 0;
	public $dash_main_ld = 0;
	public $dash_main_sle = 0;
    public $dash_main_mastered_by = 0;

	public $dash_project_card_type = 1;
    public $dash_project_component_name = 0;
	public $dash_project_total_cards = 1;
	public $dash_project_total_card_panel_sides = 1;
	public $dash_project_total_approved = 1;
	public $dash_project_total_composed = 1;
	public $dash_project_out_for_proof = 1;
	public $dash_project_total_images = 1;
	public $dash_project_total_images_received = 1;
	public $dash_project_total_images_missing = 0;
	public $dash_project_text_content = 1;
    public $dash_project_frame_status = 1;
	public $dash_project_cropster_pending = 1;
    public $dash_licensor_schedule_fr = 0;
    public $dash_licensor_schedule_bk = 0;
    public $dash_project_cropster_pending_total = 0;
	public $dash_project_cropster_pending_f = 0;
	public $dash_project_cropster_pending_b = 0;
	public $dash_project_pickups_expected = 0;
	public $dash_project_pickups_received = 0;
	public $dash_project_billing_composed = 0;
	public $new_images = 0;

    public $dash_project_design_master_status = 0;

	public $dash_project_schedule_getProofStatusR1 = 0;
	public $dash_project_schedule_getReturnedStatusR1 = 0;
	public $dash_project_schedule_getProofStatusR2 = 0;
	public $dash_project_schedule_getReturnedStatusR2 = 0;
	public $dash_project_schedule_getFilesToPrinter = 0;

	public $dash_project_front_images_expected = 0;
	public $dash_project_back_images_expected = 0;
	public $dash_project_front_pickups = 0;
	public $dash_project_back_pickups = 0;
	public $dash_project_front_images_received = 0;
	public $dash_project_back_images_received = 0;
	public $dash_project_front_images_missing = 0;
	public $dash_project_back_images_missing = 0;

	public $dash_project_pickup_cards = 0;
	public $dash_project_pickup_cards_f = 0;
	public $dash_project_pickup_cards_b = 0;

	public $dash_project_variables_expected = 0;
	public $dash_project_variables_received = 0;
	public $dash_project_variables_missing = 0;

    public $dash_project_subset_name_green_when_approved = 0;
    public $dash_project_subset_on_imposition = 0;
    public $dash_project_subset_shipped = 0;

    public $dash_project_sticker_status = 1;

    public $dash_project_hi_low_topps_card_id = 0;

	public $hasPrefsInDb;

	public function __construct($viewId = null, $quickCreate = false)
	{
		if($quickCreate)
		{
			$this->getVarsFromRow($viewId);
			$this->hasPrefsInDb = true;
		}
		else if($viewId)
		{
			$this->id = $viewId;
			$res = mysql_query("SELECT * FROM dashboard_views WHERE id='{$viewId}' LIMIT 1");

			if(mysql_num_rows($res) > 0)
			{
				$this->getVarsFromRow(mysql_fetch_assoc($res));
				$this->hasPrefsInDb = true;
			}
		}
		else
		{
			$this->hasPrefsInDb = false;
		}
	}

	public function getVarsFromRow($row)
	{
		$this->dash_main_total_cards = $row['dash_main_total_cards'];
		$this->dash_main_total_card_panel_sides = $row['dash_main_total_card_panel_sides'];
		$this->dash_main_total_approved = $row['dash_main_total_approved'];
		$this->dash_main_total_composed = $row['dash_main_total_composed'];
		$this->dash_main_total_CPS_composed_gross = $row['dash_main_total_CPS_composed_gross'];
		$this->dash_main_out_for_proof = $row['dash_main_out_for_proof'];
		$this->dash_main_total_images = $row['dash_main_total_images'];
		$this->dash_main_images_received = $row['dash_main_images_received'];
		$this->dash_main_images_missing = $row['dash_main_images_missing'];
		$this->dash_main_subject_lists = $row['dash_main_subject_lists'];
		$this->dash_main_rex_contact = $row['dash_main_rex_contact'];
		$this->dash_main_topps_contact = $row['dash_main_topps_contact'];
		$this->dash_main_images_level1 = $row['dash_main_images_level1'];
		$this->dash_main_images_level2 = $row['dash_main_images_level2'];
		$this->dash_main_images_level3 = $row['dash_main_images_level3'];
		$this->dash_main_images_level4 = $row['dash_main_images_level4'];
		$this->dash_main_images_total_pickups = $row['dash_main_images_total_pickups'];
		$this->dash_main_images_total_including_replacement = $row['dash_main_images_total_including_replacement'];
		$this->dash_main_images_retouched = $row['dash_main_images_retouched'];
		$this->dash_main_images_replacements = $row['dash_main_images_replacements'];
        $this->dash_main_incoming_files = $row['dash_main_incoming_files'];
        $this->dash_main_num_subsets = $row['dash_main_num_subsets'];
        $this->dash_main_earliest_r1 = $row['dash_main_earliest_r1'];

        $this->dash_project_design_master_status = $row['dash_project_design_master_status'];

        $this->dash_project_hi_low_topps_card_id = $row['dash_project_hi_low_topps_card_id'];

		$this->dash_main_images_received_rex = $row['dash_main_images_received_rex'];
		$this->dash_main_images_missing_rex = $row['dash_main_images_missing_rex'];
		$this->dash_project_total_images_received_rex = $row['dash_project_total_images_received_rex'];
		$this->dash_project_total_images_missing_rex = $row['dash_project_total_images_missing_rex'];
		$this->dash_project_pickup_sources_received = $row['dash_project_pickup_sources_received'];

		$this->dash_main_abm = $row['dash_main_abm'];
		$this->dash_main_ad = $row['dash_main_ad'];
		$this->dash_main_ld = $row['dash_main_ld'];
		$this->dash_main_sle = $row['dash_main_sle'];
        $this->dash_main_mastered_by = $row['dash_main_mastered_by'];

		$this->dash_project_card_type = $row['dash_project_card_type'];
        $this->dash_project_component_name = $row['dash_project_component_name'];

		$this->dash_project_total_cards = $row['dash_project_total_cards'];
		$this->dash_project_total_card_panel_sides = $row['dash_project_total_card_panel_sides'];
		$this->dash_project_total_approved = $row['dash_project_total_approved'];
		$this->dash_project_total_composed = $row['dash_project_total_composed'];
		$this->dash_project_out_for_proof = $row['dash_project_out_for_proof'];
		$this->dash_project_total_images = $row['dash_project_total_images'];
		$this->dash_project_total_images_received = $row['dash_project_total_images_received'];
		$this->dash_project_total_images_missing = $row['dash_project_total_images_missing'];
		$this->dash_project_text_content = $row['dash_project_text_content'];
        $this->dash_project_frame_status = $row['dash_project_frame_status'];
        $this->new_images = $row['new_images'];
		$this->dash_project_pickups_expected = $row['dash_project_pickups_expected'];
		$this->dash_project_pickups_received = $row['dash_project_pickups_received'];
		$this->dash_project_billing_composed = $row['dash_project_billing_composed'];
		$this->dash_project_cropster_pending = $row['dash_project_cropster_pending'];
        $this->dash_project_cropster_pending_total = $row['dash_project_cropster_pending_total'];
		$this->dash_project_cropster_pending_f = $row['dash_project_cropster_pending_f'];
		$this->dash_project_cropster_pending_b = $row['dash_project_cropster_pending_b'];
		$this->dash_project_front_images_expected = $row['dash_project_front_images_expected'];
		$this->dash_project_back_images_expected = $row['dash_project_back_images_expected'];
		$this->dash_project_front_pickups = $row['dash_project_front_pickups'];
		$this->dash_project_back_pickups = $row['dash_project_back_pickups'];
		$this->dash_project_front_images_received = $row['dash_project_front_images_received'];
		$this->dash_project_back_images_received = $row['dash_project_back_images_received'];
		$this->dash_project_front_images_missing = $row['dash_project_front_images_missing'];
		$this->dash_project_back_images_missing = $row['dash_project_back_images_missing'];

        $this->dash_project_subset_name_green_when_approved = $row['dash_project_subset_name_green_when_approved'];
        $this->dash_project_subset_on_imposition = $row['dash_project_subset_on_imposition'];
        $this->dash_project_subset_shipped = $row['dash_project_subset_shipped'];

        $this->dash_project_sticker_status = $row['dash_project_sticker_status'];

		$this->dash_project_schedule_getProofStatusR1 = $row['dash_project_schedule_getProofStatusR1'];
		$this->dash_project_schedule_getReturnedStatusR1 = $row['dash_project_schedule_getReturnedStatusR1'];
		$this->dash_project_schedule_getProofStatusR2 = $row['dash_project_schedule_getProofStatusR2'];
		$this->dash_project_schedule_getReturnedStatusR2 = $row['dash_project_schedule_getReturnedStatusR2'];
		$this->dash_project_schedule_getFilesToPrinter = $row['dash_project_schedule_getFilesToPrinter'];

		$this->dash_main_pickup_cards = $row['dash_main_pickup_cards'];
		$this->dash_main_pickup_cards_f = $row['dash_main_pickup_cards_f'];
		$this->dash_main_pickup_cards_b = $row['dash_main_pickup_cards_b'];
		$this->dash_project_pickup_cards = $row['dash_project_pickup_cards'];
		$this->dash_project_pickup_cards_f = $row['dash_project_pickup_cards_f'];
		$this->dash_project_pickup_cards_b = $row['dash_project_pickup_cards_b'];

		$this->dash_project_variables_expected = $row['dash_project_variables_expected'];
		$this->dash_project_variables_received = $row['dash_project_variables_received'];
		$this->dash_project_variables_missing = $row['dash_project_variables_missing'];

        $this->dash_licensor_schedule_fr = $row['dash_licensor_schedule_fr'];
        $this->dash_licensor_schedule_bk = $row['dash_licensor_schedule_bk'];

		$this->user_id = $row['user_id'];
		$this->name = $row['name'];
		$this->id = $row['id'];
	}

	public function updateUserPrefs()
	{
		if($this->hasPrefsInDb)
		{
			mysql_query("UPDATE dashboard_views SET dash_main_total_cards='$this->dash_main_total_cards',
						 dash_main_total_card_panel_sides='$this->dash_main_total_card_panel_sides',
						 dash_main_total_approved='$this->dash_main_total_approved', dash_main_total_composed='$this->dash_main_total_composed',
						 dash_main_out_for_proof='$this->dash_main_out_for_proof', dash_main_total_images='$this->dash_main_total_images',
						 dash_main_images_received='$this->dash_main_images_received', dash_main_subject_lists='$this->dash_main_subject_lists',
						 dash_main_rex_contact='$this->dash_main_rex_contact', dash_main_topps_contact='$this->dash_main_topps_contact',
						 dash_project_card_type='$this->dash_project_card_type', dash_project_total_cards='$this->dash_project_total_cards',
						 dash_project_component_name='$this->dash_project_component_name',
						 dash_project_sticker_status='$this->dash_project_sticker_status',
						 dash_project_total_card_panel_sides='$this->dash_project_total_card_panel_sides', dash_project_total_approved='$this->dash_project_total_approved',
						 dash_project_total_composed='$this->dash_project_total_composed', dash_project_out_for_proof='$this->dash_project_out_for_proof',
						 dash_project_total_images='$this->dash_project_total_images', dash_project_total_images_received='$this->dash_project_total_images_received',
						 dash_project_total_images_missing='$this->dash_project_total_images_missing', dash_main_images_missing='$this->dash_main_images_missing',
						 dash_project_text_content='$this->dash_project_text_content', dash_project_frame_status='$this->dash_project_frame_status',
						 dash_main_total_CPS_composed_gross='$this->dash_main_total_CPS_composed_gross',
						 dash_main_images_level1='$this->dash_main_images_level1', dash_main_images_level2='$this->dash_main_images_level2',
						 dash_main_images_level3='$this->dash_main_images_level3', dash_main_images_level4='$this->dash_main_images_level4',
						 dash_main_images_total_pickups='$this->dash_main_images_total_pickups', dash_main_images_replacements='$this->dash_main_images_replacements',
						 dash_main_images_total_including_replacement='$this->dash_main_images_total_including_replacement',
						 dash_main_images_retouched='$this->dash_main_images_retouched', name='$this->name', dash_project_cropster_pending='$this->dash_project_cropster_pending',
						 dash_project_cropster_pending_total='$this->dash_project_cropster_pending_total',
						 dash_project_subset_name_green_when_approved='$this->dash_project_subset_name_green_when_approved',
						 dash_project_subset_on_imposition='$this->dash_project_subset_on_imposition',
						 dash_project_subset_shipped='$this->dash_project_subset_shipped',
						 dash_main_mastered_by='$this->dash_main_mastered_by',
						 dash_main_num_subsets='$this->dash_main_num_subsets',
						 dash_main_earliest_r1='$this->dash_main_earliest_r1',
						 dash_project_design_master_status='$this->dash_project_design_master_status',
						 dash_project_cropster_pending_f='$this->dash_project_cropster_pending_f', dash_project_cropster_pending_b='$this->dash_project_cropster_pending_b',
						 dash_main_incoming_files='$this->dash_main_incoming_files', dash_project_pickups_expected='$this->dash_project_pickups_expected',
						dash_project_front_images_expected='$this->dash_project_front_images_expected', dash_project_back_images_expected='$this->dash_project_back_images_expected',
						dash_project_front_pickups='$this->dash_project_front_pickups', dash_project_back_pickups='$this->dash_project_back_pickups',
						dash_project_front_images_received='$this->dash_project_front_images_received', dash_project_back_images_received='$this->dash_project_back_images_received',
						dash_project_front_images_missing='$this->dash_project_front_images_missing', dash_project_back_images_missing='$this->dash_project_back_images_missing',
						 dash_project_pickups_received='$this->dash_project_pickups_received', dash_project_billing_composed='$this->dash_project_billing_composed',
						dash_main_pickup_cards='$this->dash_main_pickup_cards', dash_project_pickup_cards='$this->dash_project_pickup_cards',
						dash_main_pickup_cards_f='$this->dash_main_pickup_cards_f', dash_project_pickup_cards_f='$this->dash_project_pickup_cards_f',
						dash_main_pickup_cards_b='$this->dash_main_pickup_cards_b', dash_project_pickup_cards_b='$this->dash_project_pickup_cards_b',
						dash_project_variables_expected='$this->dash_project_variables_expected', dash_project_variables_received='$this->dash_project_variables_received',
						dash_project_variables_missing='$this->dash_project_variables_missing',
						dash_main_abm='$this->dash_main_abm', dash_main_ad='$this->dash_main_ad',
						dash_main_ld='$this->dash_main_ld', dash_main_sle='$this->dash_main_sle',
						dash_licensor_schedule_fr='$this->dash_licensor_schedule_fr', dash_licensor_schedule_bk='$this->dash_licensor_schedule_bk',
						dash_main_images_received_rex='$this->dash_main_images_received_rex',
						dash_main_images_missing_rex='$this->dash_main_images_missing_rex',
						dash_project_total_images_received_rex='$this->dash_project_total_images_received_rex',
						dash_project_total_images_missing_rex='$this->dash_project_total_images_missing_rex',
						dash_project_hi_low_topps_card_id='$this->dash_project_hi_low_topps_card_id',
						new_images='$this->new_images',
						dash_project_pickup_sources_received='$this->dash_project_pickup_sources_received',
						dash_project_schedule_getProofStatusR1='$this->dash_project_schedule_getProofStatusR1',
						dash_project_schedule_getReturnedStatusR1='$this->dash_project_schedule_getReturnedStatusR1',
						dash_project_schedule_getProofStatusR2='$this->dash_project_schedule_getProofStatusR2',
						dash_project_schedule_getReturnedStatusR2='$this->dash_project_schedule_getReturnedStatusR2',
						dash_project_schedule_getFilesToPrinter='$this->dash_project_schedule_getFilesToPrinter'
				 	   	 WHERE id='{$this->id}'");
		}
		else
		{
			if(!isset($this->userId) || $this->userId == 0 || $this->userId == '')
				$this->userId = $_SESSION['Login']['UserID'];

			mysql_query("INSERT INTO dashboard_views SET user_id='{$this->userId}', dash_main_total_cards='$this->dash_main_total_cards',
						 dash_main_total_card_panel_sides='$this->dash_main_total_card_panel_sides',
						 dash_main_total_approved='$this->dash_main_total_approved', dash_main_total_composed='$this->dash_main_total_composed',
						 dash_main_out_for_proof='$this->dash_main_out_for_proof', dash_main_total_images='$this->dash_main_total_images',
						 dash_main_images_received='$this->dash_main_images_received', dash_main_subject_lists='$this->dash_main_subject_lists',
						 dash_main_rex_contact='$this->dash_main_rex_contact', dash_main_topps_contact='$this->dash_main_topps_contact',
						 dash_project_card_type='$this->dash_project_card_type', dash_project_total_cards='$this->dash_project_total_cards',
						 dash_project_component_name='$this->dash_project_component_name',
						 dash_project_sticker_status='$this->dash_project_sticker_status',
						 dash_project_total_card_panel_sides='$this->dash_project_total_card_panel_sides', dash_project_total_approved='$this->dash_project_total_approved',
						 dash_project_total_composed='$this->dash_project_total_composed', dash_project_out_for_proof='$this->dash_project_out_for_proof',
						 dash_project_total_images='$this->dash_project_total_images', dash_project_total_images_received='$this->dash_project_total_images_received',
						 dash_project_total_images_missing='$this->dash_project_total_images_missing', dash_main_images_missing='$this->dash_main_images_missing',
						 dash_project_text_content='$this->dash_project_text_content', dash_project_frame_status='$this->dash_project_frame_status',
						 dash_main_total_CPS_composed_gross='$this->dash_main_total_CPS_composed_gross',
						 dash_main_images_level1='$this->dash_main_images_level1', dash_main_images_level2='$this->dash_main_images_level2',
						 dash_main_images_level3='$this->dash_main_images_level3', dash_main_images_level4='$this->dash_main_images_level4',
						 dash_main_images_total_pickups='$this->dash_main_images_total_pickups', dash_main_images_replacements='$this->dash_main_images_replacements',
						 dash_main_images_total_including_replacement='$this->dash_main_images_total_including_replacement',
						 dash_main_images_retouched='$this->dash_main_images_retouched', name='$this->name', dash_project_cropster_pending='$this->dash_project_cropster_pending',
						 dash_project_cropster_pending_total='$this->dash_project_cropster_pending_total',
						 dash_project_subset_name_green_when_approved='$this->dash_project_subset_name_green_when_approved',
						 dash_project_subset_on_imposition='$this->dash_project_subset_on_imposition',
						 dash_project_subset_shipped='$this->dash_project_subset_shipped',
						 dash_main_mastered_by='$this->dash_main_mastered_by',
						 dash_main_num_subsets='$this->dash_main_num_subsets',
						 dash_main_earliest_r1='$this->dash_main_earliest_r1',
						 dash_project_design_master_status='$this->dash_project_design_master_status',
						 dash_project_cropster_pending_f='$this->dash_project_cropster_pending_f', dash_project_cropster_pending_b='$this->dash_project_cropster_pending_b',
						 dash_main_incoming_files='$this->dash_main_incoming_files', dash_project_pickups_expected='$this->dash_project_pickups_expected',
						dash_project_front_images_expected='$this->dash_project_front_images_expected', dash_project_back_images_expected='$this->dash_project_back_images_expected',
						dash_project_front_pickups='$this->dash_project_front_pickups', dash_project_back_pickups='$this->dash_project_back_pickups',
						dash_project_front_images_received='$this->dash_project_front_images_received', dash_project_back_images_received='$this->dash_project_back_images_received',
						dash_project_front_images_missing='$this->dash_project_front_images_missing', dash_project_back_images_missing='$this->dash_project_back_images_missing',
						 dash_project_pickups_received='$this->dash_project_pickups_received', dash_project_billing_composed='$this->dash_project_billing_composed',
						dash_main_pickup_cards='$this->dash_main_pickup_cards', dash_project_pickup_cards='$this->dash_project_pickup_cards',
						dash_main_pickup_cards_f='$this->dash_main_pickup_cards_f', dash_project_pickup_cards_f='$this->dash_project_pickup_cards_f',
						dash_main_pickup_cards_b='$this->dash_main_pickup_cards_b', dash_project_pickup_cards_b='$this->dash_project_pickup_cards_b',
						dash_project_variables_expected='$this->dash_project_variables_expected', dash_project_variables_received='$this->dash_project_variables_received',
						dash_project_variables_missing='$this->dash_project_variables_missing',
						dash_main_abm='$this->dash_main_abm', dash_main_ad='$this->dash_main_ad',
						dash_main_ld='$this->dash_main_ld', dash_main_sle='$this->dash_main_sle',
						dash_licensor_schedule_fr='$this->dash_licensor_schedule_fr', dash_licensor_schedule_bk='$this->dash_licensor_schedule_bk',
						dash_main_images_received_rex='$this->dash_main_images_received_rex',
						dash_main_images_missing_rex='$this->dash_main_images_missing_rex',
						dash_project_total_images_received_rex='$this->dash_project_total_images_received_rex',
						dash_project_total_images_missing_rex='$this->dash_project_total_images_missing_rex',
						dash_project_hi_low_topps_card_id='$this->dash_project_hi_low_topps_card_id',
						new_images='$this->new_images',
						dash_project_pickup_sources_received='$this->dash_project_pickup_sources_received',
						dash_project_schedule_getProofStatusR1='$this->dash_project_schedule_getProofStatusR1',
						dash_project_schedule_getReturnedStatusR1='$this->dash_project_schedule_getReturnedStatusR1',
						dash_project_schedule_getProofStatusR2='$this->dash_project_schedule_getProofStatusR2',
						dash_project_schedule_getReturnedStatusR2='$this->dash_project_schedule_getReturnedStatusR2',
						dash_project_schedule_getFilesToPrinter='$this->dash_project_schedule_getFilesToPrinter'");

			$this->id = mysql_insert_id();

			header("Location: userPreferences_view.php?id={$this->id}&added_new=1");
		}

		$this->hasPrefsInDb = true;
	}

	public function resetUserPrefs()
	{
		mysql_query("DELETE FROM dashboard_views WHERE id='{$this->id}'");
	}

	public static function getUserViews($user_id, $getSiteWideViews = false)
	{
		if($getSiteWideViews)
		{
			$res = mysql_query("SELECT * FROM dashboard_views WHERE user_id='{$user_id}' OR user_id='0' ORDER BY user_id ASC");
		}
		else
		{
			$res = mysql_query("SELECT * FROM dashboard_views WHERE user_id='{$user_id}' ORDER BY id DESC");
		}

		$arrayOfUserViews = array();

		while($row = mysql_fetch_assoc($res))
		{
			$arrayOfUserViews[] = new DashboardView($row['id']);
		}

		return $arrayOfUserViews;
	}

	public static function getAvailableViews($user_id)
	{
		$res = mysql_query("SELECT dashboard_views.id, dashboard_views.name FROM dashboard_views WHERE user_id='{$user_id}' OR user_id='0'");
		$arrayOfUserViews = array();
		while($row = mysql_fetch_assoc($res))
		{
            $arrayOfUserViews[] = $row;
		}
		return $arrayOfUserViews;
	}

    public static function getAvailableViewsInputs($user_id, $selectedViewId) {
        $inputs = '';
        $res = mysql_query("SELECT dashboard_views.id, dashboard_views.name
        FROM dashboard_views
        WHERE user_id='{$user_id}' OR user_id='0'");
        while($viewInfo = mysql_fetch_assoc($res)) {
            if($viewInfo['id'] != 20 && $viewInfo['id'] != 29 && $viewInfo['id'] != 19 && $viewInfo['id'] != 37) {
                $sel = ($selectedViewId == $viewInfo['id']) ? "selected='selected'" : "";
                $inputs .= "<option {$sel} value='{$viewInfo['id']}'>{$viewInfo['name']}</option>";
            }
        }
        return $inputs;
    }
}

if(isset($_REQUEST['getDashboardViews']))
{
	require_once('../includes/config.inc.php');
	echo json_encode(DashboardView::getAvailableViews($_REQUEST['getDashboardViews']));
}
