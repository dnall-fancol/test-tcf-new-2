<?php

require_once("../includes/config.inc.php");
require_once('../includes/class.Projects.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Board.php');
require_once('../includes/class.Impositions.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.ProofSetTypes.php');
require_once('../includes/class.ProofSetPages.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class ScatterCreator
{
	public $new_ps_id;
	public $new_ps_o;
	public $name;
	public $new_scatter_num;
	public $original_name;
	public $panel_code;
	public $side;
	public $unq_str;
	public $selected_cps;
	public $project;
	public $user_creating;

	public static $proofSetsTable = null;
	public static $usersTable = null;
	public static $proofSetPagesTable = null;
	public static $proofSetTypesTable = null;
	public static $scatter_type_row = null;

	public function __construct($scatter_arr)
	{
		foreach($scatter_arr as $k=>$v)
		{
			if(property_exists($this, $k))
				$this->{$k} = $v;
		}

		if(self::$proofSetsTable === null)
			self::$proofSetsTable = new ProofSets();

		if(self::$proofSetPagesTable === null)
			self::$proofSetPagesTable = new ProofSetPages();

		if(self::$usersTable === null)
			self::$usersTable = new Users();

		if(self::$proofSetTypesTable === null)
			self::$proofSetTypesTable = new ProofSetTypes();

		if(self::$scatter_type_row === null)
			self::$scatter_type_row = self::$proofSetTypesTable->fetchByName('scatter');

		$new_proof_arr = array();
		$new_proof_arr['dt_updated'] = new Zend_Db_Expr('NOW()');
		$new_proof_arr['file_name'] = $this->name;
		$new_proof_arr['file_path'] = '';

		if(isset($this->project['production_coordinator_topps'])
			&& !empty($this->project['production_coordinator_topps']))
			$new_proof_arr['assigned_to'] = $this->project['production_coordinator_topps'];
		else
			$new_proof_arr['assigned_to'] = 24;

		$new_proof_arr['date_published'] = new Zend_Db_Expr('NOW()');
		/*$new_proof_arr['date_checked_out'] = new Zend_Db_Expr('NOW()');
		$new_proof_arr['checked_out_by'] = $this->user_creating['id'];*/
		$new_proof_arr['updated_by'] = $this->user_creating['id'];
		$new_proof_arr['created_by'] = $this->user_creating['id'];
		$new_proof_arr['version'] = $this->new_scatter_num;
		$new_proof_arr['proof_set_type'] = self::$scatter_type_row['id'];

		$this->new_ps_id = self::$proofSetsTable->insert($new_proof_arr);

		foreach($this->selected_cps as $sel_cps)
		{
			$new_psp_arr = array();
			$new_psp_arr['dt_updated'] = new Zend_Db_Expr('NOW()');
			$new_psp_arr['proof_set_id'] = $this->new_ps_id;
			$new_psp_arr['page_number'] = $sel_cps['page_number'];
			$new_psp_arr['project_code'] = $this->project['code'];
			$new_psp_arr['topps_card_id'] = $sel_cps['topps_card_id'];
			$new_psp_arr['card_panel_id'] = $sel_cps['card_panel_id'];
			$new_psp_arr['card_panel_code'] = $sel_cps['panel_code'];
			$new_psp_arr['card_panel_side'] = $sel_cps['side'];

			if(isset($sel_cps['status']) && $sel_cps['status'] == 'A')
				$new_psp_arr['status'] = $sel_cps['status'];

			$new_psp_arr['version'] = self::$proofSetsTable->get_latest_cps_version($new_psp_arr) + 1;

			self::$proofSetPagesTable->insert($new_psp_arr);
		}

		$this->new_ps_o = self::$proofSetsTable->fetchById($this->new_ps_id);

		$transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");

        if(TCF_APP_ENV == 'PROD')
        {
        	$user_assigned_to = self::$usersTable->fetchById($new_proof_arr['assigned_to']);
        	if($user_assigned_to)
        	{
        		$mail->addTo($user_assigned_to['email'], "{$user_assigned_to['first_name']} {$user_assigned_to['last_name']}");
        	}
        }

        $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        $mail->setSubject("New Scatter Published - {$new_proof_arr['file_name']}");
        $emailBody = "A new scatter proof has been published: {$new_proof_arr['file_name']} <br/><br/>";
        $emailBody .= "<a href='http://toppscardfactory.rex3.com/ProofReviewCenter/proofReviewCenter.php?id={$this->new_ps_id}'>Click here</a> to view the proof.";

        $mail->setBodyHtml($emailBody);
        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
	}

	public static function get_cps_info($project_id, $topps_card_id,
		$panel_code, $side, $board_num = null, $subset_id = null)
	{
		$by_tcid = false;
		$by_board = false;
		$by_subset = false;
		$error_array = array('error' => true);
		$proofsetsTable = new ProofSets();
		$projectsTable = new Projects();
		$project_o = $projectsTable->fetchById($project_id);

		if($board_num && !$topps_card_id && !$subset_id)
		{
			$by_board = true;
		}
		else if($topps_card_id && !$board_num && !$subset_id)
		{
			$by_tcid = true;
			$where = " AND ca.topps_card_id = '{$topps_card_id}' ";
			$limit = " ORDER BY ca.active DESC LIMIT 1 ";
		}
		else if($subset_id && !$topps_card_id && !$board_num)
		{
			$by_subset = true;
			$where = " AND su.id = '{$subset_id}' AND ca.active = 1 ";
			$limit = '';
		}
		else
		{
			return $error_array;
		}

		if($by_board)
		{
			$board = new Board($project_id, $board_num);
			$rows = $board->get_card_panels($panel_code, $side);
			if(count($rows)) return $rows;
			else return $error_array;
		}
		else
		{
			$q = "SELECT
				su.id subset_id,
				su.name subset_name,
				cp.id card_panel_id,
				ca.topps_card_id
			FROM
				projects pr
				INNER JOIN components co ON pr.id = co.project_id
				INNER JOIN subsets su ON co.id = su.component_id
				INNER JOIN cards ca ON su.id = ca.subset_id
				INNER JOIN card_panels cp ON ca.id = cp.card_id
				INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
			WHERE
				pr.id = {$project_id}
				{$where}
				AND sp.panel_code = '{$panel_code}'
			{$limit}
		";

			$res = mysql_query($q);

			if(mysql_num_rows($res))
			{
				if($by_tcid)
				{
					$row = mysql_fetch_assoc($res);
					if($row)
					{
						$row['has_been_imposed'] = Imposition::has_been_on_impo($row['card_panel_id'], $side);
						$card_panel_side_o = CardPanelSide::get_card_panel_side($row['card_panel_id'], $side);
						$row['production_status'] = $card_panel_side_o->status_str;
						$row['status'] = $card_panel_side_o->status;
						$row['cps_out_for_proof'] = CardPanelSide::cps_out_for_proof($row['card_panel_id'], $side);
						$row['ripped'] = ScatterCreator::get_ripped_val_from_rdm($card_panel_side_o);
						$row['proofed_by'] = $card_panel_side_o->group_type;
            			$row['proofed_by_ident'] = $card_panel_side_o->group_type_unique;
						return $row;
					}
					else
					{
						return $error_array;
					}
				}
				else if($by_subset)
				{
					$rows = array();
					while($row = mysql_fetch_assoc($res))
					{
						$row['has_been_imposed'] = Imposition::has_been_on_impo($row['card_panel_id'], $side);
						$card_panel_side_o = CardPanelSide::get_card_panel_side($row['card_panel_id'], $side);
						$row['production_status'] = $card_panel_side_o->status_str;
						$row['status'] = $card_panel_side_o->status;
						$row['cps_out_for_proof'] = CardPanelSide::cps_out_for_proof($row['card_panel_id'], $side);
						$row['ripped'] = ScatterCreator::get_ripped_val_from_rdm($card_panel_side_o);
						$row['proofed_by'] = $card_panel_side_o->group_type;
            			$row['proofed_by_ident'] = $card_panel_side_o->group_type_unique;
						$rows[] = $row;
					}
					return $rows;
				}
			}
		}

		return $error_array;
	}

	public static function get_ripped_val_from_rdm($card_panel_side_o = null, $subset_panel_id = null, $topps_card_id = null)
	{
		if($card_panel_side_o) {
			$subset_panel_id = $card_panel_side_o->subset_panel_id;
			$topps_card_id = $card_panel_side_o->topps_card_id;
		} else if(!$subset_panel_id || !$topps_card_id) {
			return 0;
		}

		$res = mysql_query("SELECT ripped
							FROM rdm_file_status rfs
							WHERE
								subset_panel_id = {$subset_panel_id}
								AND topps_card_id = '{$topps_card_id}'");
		$row = mysql_fetch_assoc($res);
		if($row)
		{
			return $row['ripped'];
		}
		else
		{
			return 0;
		}
	}

	public function get_pages_in_proof_not_ripped($proof_set_id)
	{
		$res = mysql_query("SELECT psp.id, psp.project_code, psp.topps_card_id, psp.card_panel_code, psp.card_panel_side
							FROM proof_set_pages psp
							INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
							LEFT JOIN rdm_file_status rfs
								ON cp.subset_panel_id = rfs.subset_panel_id
								AND psp.topps_card_id = rfs.topps_card_id
							WHERE
								psp.proof_set_id = {$proof_set_id}
								AND psp.is_blank = 0
								AND (rfs.ripped IS NULL OR rfs.ripped = 0)");
		$pages_not_ripped = array();
		while($row = mysql_fetch_assoc($res))
		{
			$pages_not_ripped[] = $row;
		}
		return $pages_not_ripped;
	}

	public static function get_num_scatters_project($project_id, $side = null,
		$panel_code = null, $group_ident = null)
	{
		if($side)
			$side_where = " AND psp.card_panel_side = '{$side}' ";
		else
			$side_where = '';

		if($panel_code)
			$panel_code_where = " AND psp.card_panel_code = '{$panel_code}' ";
		else
			$panel_code_where = '';

		if($group_ident)
		{
			$group_ident_split = explode("_", $group_ident);
			if($group_ident_split[0] == 'board')
			{
				$group_ident_where = " AND cp.board = {$group_ident_split[1]} ";
			}
			else
			{
				$group_ident_where = " AND su.id = {$group_ident_split[1]} ";
			}
		}
		else
			$group_ident_where = '';

		$q = "SELECT
				ps.id
			FROM
				projects pr
				INNER JOIN components co ON pr.id = co.project_id
				INNER JOIN subsets su ON co.id = su.component_id
				INNER JOIN cards ca ON su.id = ca.subset_id
				INNER JOIN card_panels cp ON ca.id = cp.card_id
				INNER JOIN proof_set_pages psp ON cp.id = psp.card_panel_id
				INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
				INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
			WHERE
				pr.id = {$project_id}
				AND pst.name = 'scatter'
				{$group_ident_where}
				{$panel_code_where}
				{$side_where}
			GROUP BY ps.id
		";

		$res = mysql_query($q);
		return mysql_num_rows($res);
	}

	public static function get_groups_in_project($project_id)
	{
		$projectsTable = new Projects();
		$subsetsTable = new Subsets();
		$subsets = $subsetsTable->fetchByProject($project_id, 'name');
		$boards = $projectsTable->fetchBoards($project_id);
		$groups = array();

		while($board_row = mysql_fetch_assoc($boards))
		{
			$groups["board_{$board_row['id']}"] = 'Board: ' . $board_row['id'];
		}

		foreach ($subsets as $subset)
		{
			$groups["subset_{$subset['id']}"] = $subset->name;
		}

		return $groups;
	}
}

if(isset($_REQUEST) && isset($_REQUEST['api_scatter_req']))
{
	if(isset($_REQUEST['get_cps_info']))
	{
		$info = ScatterCreator::get_cps_info($_REQUEST['project_id'],
			$_REQUEST['topps_card_id'], $_REQUEST['panel_code'],
			$_REQUEST['side']);

		echo json_encode($info);
	}
	else if(isset($_REQUEST['get_num_scatters_project']))
	{
		$project_id = $_REQUEST['get_num_scatters_project'];

		if(isset($_REQUEST['side']) && !empty($_REQUEST['side']))
			$side = $_REQUEST['side'];
		else
			$side = null;

		if(isset($_REQUEST['panel_code']) && !empty($_REQUEST['panel_code']))
			$panel_code = $_REQUEST['panel_code'];
		else
			$panel_code = null;

		if(isset($_REQUEST['group_ident']) && !empty($_REQUEST['group_ident']))
			$group_ident = $_REQUEST['group_ident'];
		else
			$group_ident = null;

		echo json_encode(ScatterCreator::get_num_scatters_project($project_id, $side, $panel_code, $group_ident));
	}
	else if(isset($_REQUEST['get_groups_in_project']))
	{
		$info = ScatterCreator::get_groups_in_project($_REQUEST['get_groups_in_project']);
		echo json_encode($info);
	}
	else if(isset($_REQUEST['get_group_cps_info']))
	{
		$info = array('error' => true);

		if($_REQUEST['group_type'] == 'subset')
		{
			$info = ScatterCreator::get_cps_info($_REQUEST['project_id'],
				null, $_REQUEST['panel_code'], $_REQUEST['side'],
				null, $_REQUEST['group_ident']);
		}
		else if ($_REQUEST['group_type'] == 'board')
		{
			$info = ScatterCreator::get_cps_info($_REQUEST['project_id'],
				null, $_REQUEST['panel_code'], $_REQUEST['side'],
				$_REQUEST['group_ident'], null);
		}

		echo json_encode($info);
	}
	else if(isset($_REQUEST['create_scatters']))
	{
		$scatters_arr = json_decode($_REQUEST['scatter_proofs'], true);
		$new_ids = array();
		foreach($scatters_arr as $scatter_arr)
		{
			$scatter_creator = new ScatterCreator($scatter_arr);
			if($scatter_creator->new_ps_id)
				$new_ids[$scatter_creator->new_ps_id] = $scatter_creator->new_ps_o['file_name'];
		}
		echo json_encode($new_ids);
	}
}
