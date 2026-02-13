<?php
class MessagingUserPreferences
{
	public $assigned_me_on_create = 1;
	public $assigned_me_on_reassignment_me = 1;
	public $assigned_me_on_edit = 0;
	public $assigned_me_on_reassignment = 0;
	public $assigned_me_on_close = 0;
	public $my_project_on_create = 1;
	public $my_project_on_update = 1;
	public $my_project_on_close = 0;
	public $my_subscriptions_on_create = 1;
	public $my_subscriptions_on_update = 0;
	public $my_subscriptions_on_close = 0;
	public $show_not_in_proof = 1;
	public $system_messages = 1;
	public $overview_prefs = '';
	public $dash_prefs = '';
	public $project_list_prefs = '';
	public $login_default_page = 'Dashboard';
    public $prc_show_templates = 1;

    public $sl_conf_email_new_subjects = 1;
    public $sl_conf_email_active_status_changes = 1;
    public $sl_conf_email_pickup_image_changes = 1;
    public $sl_conf_email_image_errors = 1;
    public $sl_conf_email_board_errors = 1;
    public $sl_conf_email_subject_locked_errors = 1;

    public $sl_conf_email_non_image_pickup_changes = 0;
    public $sl_conf_email_legal_changes = 0;
    public $sl_conf_email_card_number_changes = 0;
    public $sl_conf_email_rex_var_changes = 0;

    public $sl_conf_email_list_pu_images_pipes = 0;
    public $sl_conf_email_surpress_email_if_body_empty = 0;
    public $sl_conf_email_pickup_image_changes_only_already_picked_up = 0;

    public $stretch_project_details_to_window_size = 1;

    public $dm_review_redirect_to_list_after_approve_selected = 0;
    public $schedule_show_by_date = 'actual';

	public $overview_project_expanded = Array();

	public $userId;
	public $hasPrefsInDb;
    
	public $assigned_me_jobjacket = 1;
	public $check_card = 1;

	public function __construct($userId)
	{
		$this->userId = $userId;

		$res = mysql_query("SELECT * FROM message_preferences WHERE user_id='{$userId}' LIMIT 1");

		if(mysql_num_rows($res) > 0)
		{
			$row = mysql_fetch_assoc($res);
			foreach($row as $k => $v) {
                if(property_exists($this, $k))
                    $this->{$k} = $v;
            }

			$this->overview_project_expanded = explode(",", $row['overview_project_expanded']);
			$this->hasPrefsInDb = true;
		}
		else
		{
			$this->hasPrefsInDb = false;
		}
	}

	public function updateUserPrefs()
	{ 
		if($this->hasPrefsInDb)
		{
			mysql_query("UPDATE message_preferences SET assigned_me_on_create='$this->assigned_me_on_create',
				         assigned_me_on_reassignment_me='$this->assigned_me_on_reassignment_me',
				 		 assigned_me_on_edit='$this->assigned_me_on_edit', assigned_me_on_reassignment='$this->assigned_me_on_reassignment',
						 assigned_me_on_close='$this->assigned_me_on_close',
				 		 my_project_on_create='$this->my_project_on_create', my_project_on_update='$this->my_project_on_update', my_project_on_close='$this->my_project_on_close',
				 		 my_subscriptions_on_create='$this->my_subscriptions_on_create', my_subscriptions_on_update='$this->my_subscriptions_on_update',
						 my_subscriptions_on_close='$this->my_subscriptions_on_close', overview_prefs='$this->overview_prefs', dash_prefs='$this->dash_prefs',
						 project_list_prefs='$this->project_list_prefs', system_messages='$this->system_messages', login_default_page='$this->login_default_page',
						 show_not_in_proof='$this->show_not_in_proof', prc_show_templates='$this->prc_show_templates',
						 sl_conf_email_new_subjects='$this->sl_conf_email_new_subjects',
                         sl_conf_email_active_status_changes='$this->sl_conf_email_active_status_changes',
                         sl_conf_email_pickup_image_changes='$this->sl_conf_email_pickup_image_changes',
                         sl_conf_email_image_errors='$this->sl_conf_email_image_errors',
                         sl_conf_email_board_errors='$this->sl_conf_email_board_errors',
                         sl_conf_email_non_image_pickup_changes='$this->sl_conf_email_non_image_pickup_changes',
                         sl_conf_email_legal_changes='$this->sl_conf_email_legal_changes',
                         sl_conf_email_card_number_changes='$this->sl_conf_email_card_number_changes',
                         sl_conf_email_rex_var_changes='$this->sl_conf_email_rex_var_changes',
                         sl_conf_email_subject_locked_errors='$this->sl_conf_email_subject_locked_errors',
                         sl_conf_email_list_pu_images_pipes='$this->sl_conf_email_list_pu_images_pipes',
                         sl_conf_email_surpress_email_if_body_empty='$this->sl_conf_email_surpress_email_if_body_empty',
                         sl_conf_email_pickup_image_changes_only_already_picked_up='$this->sl_conf_email_pickup_image_changes_only_already_picked_up',
                         stretch_project_details_to_window_size='$this->stretch_project_details_to_window_size',
                         dm_review_redirect_to_list_after_approve_selected='$this->dm_review_redirect_to_list_after_approve_selected',
                         schedule_show_by_date='$this->schedule_show_by_date',
                         assigned_me_jobjacket='$this->assigned_me_jobjacket',
                         check_card='$this->check_card'                         
				 	   	 WHERE user_id='{$this->userId}'");
		}
		else
		{
			mysql_query("INSERT INTO message_preferences SET user_id='{$this->userId}', assigned_me_on_create='$this->assigned_me_on_create',
				         assigned_me_on_reassignment_me='$this->assigned_me_on_reassignment_me',
				 		 assigned_me_on_edit='$this->assigned_me_on_edit', assigned_me_on_reassignment='$this->assigned_me_on_reassignment',
						 assigned_me_on_close='$this->assigned_me_on_close',
				 		 my_project_on_create='$this->my_project_on_create', my_project_on_update='$this->my_project_on_update', my_project_on_close='$this->my_project_on_close',
				 		 my_subscriptions_on_create='$this->my_subscriptions_on_create', my_subscriptions_on_update='$this->my_subscriptions_on_update',
						 my_subscriptions_on_close='$this->my_subscriptions_on_close', overview_prefs='$this->overview_prefs', dash_prefs='$this->dash_prefs',
						 project_list_prefs='$this->project_list_prefs', system_messages='$this->system_messages', login_default_page='$this->login_default_page',
						 show_not_in_proof='$this->show_not_in_proof', prc_show_templates='$this->prc_show_templates',
						 sl_conf_email_new_subjects='$this->sl_conf_email_new_subjects',
                         sl_conf_email_active_status_changes='$this->sl_conf_email_active_status_changes',
                         sl_conf_email_pickup_image_changes='$this->sl_conf_email_pickup_image_changes',
                         sl_conf_email_image_errors='$this->sl_conf_email_image_errors',
                         sl_conf_email_board_errors='$this->sl_conf_email_board_errors',
                         sl_conf_email_non_image_pickup_changes='$this->sl_conf_email_non_image_pickup_changes',
                         sl_conf_email_legal_changes='$this->sl_conf_email_legal_changes',
                         sl_conf_email_card_number_changes='$this->sl_conf_email_card_number_changes',
                         sl_conf_email_rex_var_changes='$this->sl_conf_email_rex_var_changes',
                         sl_conf_email_subject_locked_errors='$this->sl_conf_email_subject_locked_errors',
                         sl_conf_email_list_pu_images_pipes='$this->sl_conf_email_list_pu_images_pipes',
                         sl_conf_email_surpress_email_if_body_empty='$this->sl_conf_email_surpress_email_if_body_empty',
                         sl_conf_email_pickup_image_changes_only_already_picked_up='$this->sl_conf_email_pickup_image_changes_only_already_picked_up',
                         stretch_project_details_to_window_size='$this->stretch_project_details_to_window_size',
                         dm_review_redirect_to_list_after_approve_selected='$this->dm_review_redirect_to_list_after_approve_selected',
                         schedule_show_by_date='$this->schedule_show_by_date',
                         assigned_me_jobjacket='$this->assigned_me_jobjacket',
                         check_card='$this->check_card'");
		}

		$this->hasPrefsInDb = true;
	}

    public function sendToDefaultLoginURL() {
        if($this->login_default_page == "Dashboard")
            $default_url = "Dashboard/DashMain.php";
        else if($this->login_default_page == "Project Admin")
            $default_url = "ObjectManagementTools/ProjectList.php";
        else if($this->login_default_page == "Proof Review Center")
            $default_url = "ProofReviewCenter/selectProofSet.php";
        else if($this->login_default_page == "Proof Archive")
            $default_url = "ProofReviewCenter/proofSetList.php";
        else if($this->login_default_page == "Cropster")
            $default_url = "Cropster/";
        else if($this->login_default_page == "Upload Subject List")
            $default_url = "Excel_V2/index.php";
        else if($this->login_default_page == "Messaging")
            $default_url = "Messaging/messages.php";
        else if($this->login_default_page == "Prepress Task List")
            $default_url = "Scheduling/milestoneReport.php?user={$this->userId}&btnSubmit=Show+Tasks&rows=";
        else if($this->login_default_page == "PCR View")
	        $default_url = "ProductChangeRequest/index.php";
        else
            $default_url = "ProofReviewCenter/selectProofSet.php";

        header("Location: ".URL_APPLICATION_BASE.$default_url);
        exit();
    }

	public function resetUserPrefs()
	{
		mysql_query("DELETE FROM message_preferences WHERE user_id='{$this->userId}'");
	}
}
