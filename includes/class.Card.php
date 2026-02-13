<?php

require_once('class.CardVariables.php');
require_once('class.CardImages.php');
require_once('class.Subsets.php');
require_once('class.Components.php');
require_once('class.Forms.php');
require_once('class.CardPanels.php');
require_once('class.Users.php');
require_once('function.GetLicensorImageHTTP.php');

class Card extends Zend_Db_Table_Row_Abstract
{
    public $subject_name_summary = null;
    public $subject_team_summary = null;
    public $licensors = null;
    public $card_number = null;
    public $next_card_in_subset = null;
    public $previous_card_in_subset = null;

    public static $cardsClass = null;

    public function init()
    {
        $this->parallels_shipped = (int) $this->parallels_shipped;
    }

	public function getVariables($type = NULL, $cardPosition = NULL)
	{
		$cardVariables = new CardVariables();

		return $cardVariables->fetchByCard($this->id, $type, $cardPosition);
	}

	public function getVariablesByType($type)
	{
		$cardVariables = new CardVariables();

		return $cardVariables->fetchByCard($this->id, $type);
	}

	public function getSubset()
	{
		$subsets = new Subsets();

		return $subsets->fetchById($this->subset_id);
	}

	public function getComponent()
	{
		$components = new Components();

		return $components->fetchById($this->getSubset()->component_id);
	}

	public function getImages($cardSide = NULL, $cardPosition = NULL)
	{
		$cardImages = new CardImages();

		return $cardImages->fetchByCard($this->id, $cardSide, $cardPosition);
	}

    public function getIsAlternate($plateSpecific = null) {
        $plateSpecific = ($plateSpecific) ? "AND cs.plate_number = {$plateSpecific}" : '';

        $res = mysql_query("SELECT cs.id
                            FROM card_panels cp
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                cp.card_id = {$this->id}
                                AND cs.alternate <> ''
                                AND cs.alternate IS NOT NULL
                                {$plateSpecific}
                            LIMIT 1");

        return (mysql_num_rows($res) > 0) ? true : false;
    }

	public function getQuantityCol($plateSpecific, $col) {
		$res = mysql_query("SELECT cs.{$col}
                            FROM card_panels cp
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                cp.card_id = {$this->id}
                                AND cs.plate_number = {$plateSpecific}
                            ORDER BY cs.{$col} DESC
                            LIMIT 1");

		if($row = mysql_fetch_assoc($res)) {
			return intval($row[$col]);
		}
		return null;
	}

    /**
     * @param bool|null $active
     * @return int[]
     */
    public function getPlates($active = true)
    {
        if($active !== null) {
            if($active) {
                return $this->getActivePlates();
            } else {
                return $this->getInactivePlates();
            }
        }
        return $this->getAllPlates();
    }

    public function isPlateActive($plate) {
        if(in_array(intval($plate), $this->getActivePlates())) {
            return true;
        }
        return false;
    }

    public function getInactivePlates()
    {
        return array_diff($this->getAllPlates(), $this->getActivePlates());
    }

    public function getActivePlates()
    {
        $plates_with_inactive_sub = array();
        $all_plates = array();
        $active_only_plates = array();

        foreach($this->getAllCardSubjects() as $card_subject)
        {
            $plate_num = intval($card_subject['plate_number']);

            if(!in_array($plate_num, $all_plates)) {
                $all_plates[] = $plate_num;
            }

            if(!empty($card_subject['inactive'])) {
                if(!in_array($plate_num, $plates_with_inactive_sub)) {
                    $plates_with_inactive_sub[] = $plate_num;
                }
            }
        }

        foreach($all_plates as $plate_num) {
            if(!in_array($plate_num, $plates_with_inactive_sub)) {
                $active_only_plates[] = $plate_num;
            }
        }

        $active_only_plates = array_unique($active_only_plates);
        sort($active_only_plates);
        return $active_only_plates;
    }

    public function getAllPlates()
    {
        $plates = array();
        foreach($this->getAllCardSubjects() as $card_subject)
        {
            $plates[] = intval($card_subject['plate_number']);
        }
        $plates = array_unique($plates);
        sort($plates);
        return $plates;
    }

    public function getAllCardSubjects()
    {
        $res = mysql_query("SELECT cs.*
            FROM card_panels cp
            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
            WHERE cp.card_id = {$this->id}");
        $subs = array();
        while($row = mysql_fetch_assoc($res))
        {
            $subs[] = $row;
        }
        return $subs;
    }

	public function getProject()
	{
		return $this->getComponent()->getProject();
	}

    /**
     * @return CardPanel[]
     */
    public function getCardPanels() {
        $cardPanelsClass = new CardPanels();
        return $cardPanelsClass->fetchByCardId($this->id);
    }

    /**
     * @param int|null $plateSpecific
     * @return string[]
     */
    public function getAssemblyPanelCodes($plateSpecific = null) {
        $plateSpecific = ($plateSpecific) ? 'AND pc.plate_number = '.$plateSpecific : '';
        $res = mysql_query("SELECT DISTINCT pc.assembly_panel_code
                            FROM parallel_cards pc
                            WHERE
                                pc.card_id = {$this->id}
                                AND pc.assembly_panel_code <> ''
                                {$plateSpecific}
                            ORDER BY pc.assembly_panel_code");
        $codes = array();
        while($row = mysql_fetch_assoc($res)) $codes[] = $row['assembly_panel_code'];
        return $codes;
    }

    public function getSubjectNameSummary($display_each_additional_name = false)
    {
        if($this->subject_name_summary !== null) return $this->subject_name_summary;
        $res = mysql_query("SELECT DISTINCT cs.first_name, cs.last_name
                            FROM card_panels cp
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                cp.card_id = {$this->id}
                                AND TRIM(CONCAT(cs.first_name, cs.last_name)) != ''
                            ORDER BY cs.subject_number ASC, CONCAT(cs.first_name, cs.last_name) ASC, cs.id ASC");
        $num_rows = mysql_num_rows($res);
        $row = mysql_fetch_assoc($res);
        if($row)
        {
            $this->subject_name_summary = trim("{$row['first_name']} {$row['last_name']}");
            if($num_rows > 1)
            {
                if($display_each_additional_name) {
                    while($add_rows = mysql_fetch_assoc($res)) {
                        if(strlen($add_rows['first_name'])) {
                            $add_first_initial = $add_rows['first_name'][0];
                        } else {
                            $add_first_initial = '';
                        }
                        $this->subject_name_summary .= " | ".trim("{$add_first_initial}. {$add_rows['last_name']}");
                    }
                } else {
                    $num_more = $num_rows - 1;
                    $this->subject_name_summary .= " + {$num_more}";
                }
            }
        }
        else
        {
            $this->subject_name_summary = '';
        }
        return $this->subject_name_summary;
    }

    public function getSubjectTeamSummary()
    {
        if($this->subject_team_summary !== null) return $this->subject_team_summary;
        $res = mysql_query("SELECT DISTINCT cs.team
                            FROM card_panels cp
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                cp.card_id = {$this->id}
                                AND TRIM(cs.team) != ''
                            ORDER BY cs.team DESC, cs.subject_number ASC, cs.id ASC");
        $num_rows = mysql_num_rows($res);
        $row = mysql_fetch_assoc($res);
        if($row)
        {
            $this->subject_team_summary = trim($row['team']);
            if($num_rows > 1)
            {
                $num_more = $num_rows - 1;
                $this->subject_team_summary .= " +{$num_more} more";
            }
        }
        else
        {
            $this->subject_team_summary = '';
        }
        return $this->subject_team_summary;
    }

    public function getParallelsShippedStatusStr()
    {
        if($this->parallels_shipped === CardParallelsShippedStatus::Shipped)
        {
            $str = "Shipped";
            if(empty($this->parallels_shipped_by_user_id)) return $str;
            $usersClass = new Users();
            $shipped_by = $usersClass->fetchById($this->parallels_shipped_by_user_id);
            if($shipped_by)
            {
                $str .= ' by '.$shipped_by->getFirstInitialLastName().' on '.date('m/d/y', strtotime($this->parallels_shipped_dt));
            }
            return $str;
        }
        else
        {
            return 'Not Shipped';
        }
    }

    public function getDieCutColumn($subsetQuick = null) {
        $col = 'rex_var_10';

        if(!$subsetQuick) {
            $subsetQuick = $this->getSubset();
        }

        if($subsetQuick && !empty($subsetQuick->card_cut_column)) {
            $col = $subsetQuick->card_cut_column;
        }

        return $col;
    }

    public function getDieCutText($plateSpecific, $column)
    {
        $res = mysql_query("SELECT TRIM(cs.{$column}) die_cut
                            FROM card_panels cp
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                cp.card_id = {$this->id}
                                AND cs.plate_number = {$plateSpecific}
                                AND TRIM(cs.{$column}) <> ''
                            LIMIT 1");
        $row = mysql_fetch_assoc($res);
        return ($row) ? $row['die_cut'] : '';
    }

    public static function getCardNumberPrefix($cardNumber) {
        if(strpos($cardNumber, '-') !== false) {
            return array_shift(explode('-', $cardNumber));
        }
        return '';
    }

    public static function getCardNumberSuffix($cardNumber) {
        if(strpos($cardNumber, '-') !== false) {
            return array_pop(explode('-', $cardNumber));
        }
        return '';
    }

    public function getCardNumber($plateSpecific = 1, $getOnlyPrefix = false)
    {
        $res = mysql_query("SELECT TRIM(cs.card_number) card_number
                            FROM card_panels cp
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                cp.card_id = {$this->id}
                                AND cs.plate_number = {$plateSpecific}
                                AND TRIM(cs.card_number) != ''
                            LIMIT 1");
        $row = mysql_fetch_assoc($res);
        $this->card_number = ($row) ? $row['card_number'] : '';
        if($getOnlyPrefix === true && !empty($this->card_number)) {
            return self::getCardNumberPrefix($this->card_number);
        }
        return $this->card_number;
    }

    // This method can now also be used to get the previous card. Set $prev_instead = true.
    public function getNextCardInSubset($next_by = 'card_number', $prev_instead = false, $use_cache = true)
    {
        if($prev_instead) {
            $card_desig = &$this->previous_card_in_subset;
        } else {
            $card_desig = &$this->next_card_in_subset;
        }
        if($card_desig !== null && $use_cache) return $card_desig;
        if(!self::$cardsClass) self::$cardsClass = new Cards();
        if($prev_instead) {
            $order_ = 'DESC';
            $sign_cutoff = '<';
        } else {
            $order_ = 'ASC';
            $sign_cutoff = '>';
        }
        if($next_by === 'card_number')
        {
            $this->getCardNumber();
            $res = mysql_query("
                SELECT ca.id
                FROM cards ca
                INNER JOIN card_panels cp ON ca.id = cp.card_id
                INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                WHERE
                    ca.subset_id = {$this->subset_id}
                    AND ca.active = 1
                    AND cs.plate_number = 1
                    AND TRIM(cs.card_number) != ''
                    AND cs.card_number {$sign_cutoff} '{$this->card_number}'
                GROUP BY ca.id
                ORDER BY cs.card_number {$order_}
                LIMIT 1");
            $row = mysql_fetch_assoc($res);
            if($row)
            {
                $card_desig = self::$cardsClass->fetchById($row['id'], true);
            }
        }
        else if($next_by === 'topps_card_id')
        {
            $res = mysql_query("
                SELECT ca.id
                FROM cards ca
                WHERE
                    ca.subset_id = {$this->subset_id}
                    AND ca.active = 1
                    AND CONVERT(ca.topps_card_id, UNSIGNED INTEGER) {$sign_cutoff} {$this->topps_card_id}
                ORDER BY CONVERT(ca.topps_card_id, UNSIGNED INTEGER) {$order_}
                LIMIT 1");
            $row = mysql_fetch_assoc($res);
            if($row)
            {
                $card_desig = self::$cardsClass->fetchById($row['id'], true);
            }
        }
        return $card_desig;
    }

    private static $licensorsCache = array();

    public function fetchLicensors($project_code)
    {
        if($this->licensors !== null) return $this->licensors;
        if(isset(self::$licensorsCache[$this->id]))
        {
            $this->licensors = self::$licensorsCache[$this->id];
            return $this->licensors;
        }
        $this->licensors = array();
        $res = mysql_query("
            SELECT sp.id subset_panel_id, sp.panel_code
            FROM card_panels cp
            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
            WHERE cp.card_id = {$this->id}");
        while($row = mysql_fetch_assoc($res))
        {
            foreach(array('FR', 'BK') as $side)
            {
                $this->licensors["{$row['panel_code']}-{$side}"] = GetLicensorImageHTTP(
                    $project_code, $this->topps_card_id, $row['panel_code'], $side, $row['subset_panel_id']);
            }
        }
        self::$licensorsCache[$this->id] = $this->licensors;
        return $this->licensors;
    }

    public function get_dnc_source() {
        $dnc_a = explode("_", $this->do_not_compose);
        $dnc_a_count = count($dnc_a);

        if($dnc_a_count == 2) {
            $project_code = $dnc_a[0];
            $topps_card_id = $dnc_a[1];
            $card_panel_code = 'A';
            $topps_card_id_len = strlen($topps_card_id);

            if($topps_card_id_len != 4) {
                if($topps_card_id_len < 4)
                    return false; // not a valid card id

                if($topps_card_id_len > 4)
                    $card_panel_code = substr($topps_card_id, 4, 1);

                $topps_card_id = substr($topps_card_id, 0, 4);
            }

            $res = mysql_query("SELECT ca.*
                                FROM cards ca
                                INNER JOIN subsets su ON ca.subset_id = su.id
                                INNER JOIN components co ON su.component_id = co.id
                                INNER JOIN projects pr ON co.project_id = pr.id
                                WHERE
                                    pr.code='{$project_code}'
                                    AND ca.topps_card_id='{$topps_card_id}'
                                ORDER BY ca.active DESC
                                LIMIT 1");

            $found_row = mysql_fetch_assoc($res);

            if($found_row) {
                return $found_row;
            } else {
                // if we cant find in CF we need to check if it is common
                return $this->get_common_info_for_dnc($project_code, $topps_card_id, $card_panel_code);
            }
        } else if($dnc_a_count == 1 && !empty($dnc_a[0])) {
            $topps_card_id = $dnc_a[0];
            $card_panel_code = 'A';
            $topps_card_id_len = strlen($topps_card_id);

            if($topps_card_id_len != 4) {
                if($topps_card_id_len < 4)
                    return false; // not a valid card id

                if($topps_card_id_len > 4)
                    $card_panel_code = substr($topps_card_id, 4, 1);

                $topps_card_id = substr($topps_card_id, 0, 4);
            }

            $res_project = mysql_query("SELECT pr.id AS project_id, pr.code AS project_code
                                        FROM subsets su
                                        INNER JOIN components co ON su.component_id = co.id
                                        INNER JOIN projects pr ON co.project_id = pr.id
                                        WHERE su.id={$this->subset_id}");

            $row_proj_id = mysql_fetch_assoc($res_project);

            $res = mysql_query("SELECT ca.*
                                FROM cards ca
                                INNER JOIN subsets su ON ca.subset_id = su.id
                                INNER JOIN components co ON su.component_id = co.id
                                INNER JOIN projects pr ON co.project_id = pr.id
                                WHERE
                                    pr.id={$row_proj_id['project_id']}
                                    AND ca.topps_card_id='{$topps_card_id}'
                                ORDER BY ca.active DESC
                                LIMIT 1");

            $found_row = mysql_fetch_assoc($res);
            if($found_row) {
                return $found_row;
            } else {
                // if we cant find in CF we need to check if it is common
                return $this->get_common_info_for_dnc($row_proj_id['project_code'], $topps_card_id, $card_panel_code);
            }
        }

        return false;
    }

    protected function get_common_info_for_dnc($project_code, $topps_card_id, $card_panel_code = 'A', $card_panel_side = null) {
        $projectsClass = new Projects();
        $project_object = $projectsClass->fetchByCode($project_code);
        if($project_object) {
            $common_found = null;

            if($card_panel_side) {
                $common = new Common($project_object->id, $topps_card_id, $card_panel_code, $card_panel_side);
                if($common->rdm_file_status)
                    $common_found = $card_panel_side;
            } else {
                // search both sides if none provided
                $common = new Common($project_object->id, $topps_card_id, $card_panel_code, 'F');
                if($common->rdm_file_status) {
                    $common_found = 'F';
                } else {
                    $common = new Common($project_object->id, $topps_card_id, $card_panel_code, 'B');
                    if($common->rdm_file_status)
                        $common_found = 'B';
                }
            }

            if($common_found) {
                return array(
                    'common' => true,
                    'project_id' => $project_object->id,
                    'topps_card_id' => $topps_card_id,
                    'card_panel_code' => $card_panel_code,
                    'card_panel_side' => $common_found
                );
            }
        }

        return false;
    }

    public function toArray()
    {
        $arr = parent::toArray();
        $arr['card_number'] = $this->card_number;
        $arr['subject_name_summary'] = $this->subject_name_summary;
        if($this->next_card_in_subset)
        {
            $arr['next_card_in_subset'] = $this->next_card_in_subset->toArray();
        }
        else
        {
            $this->next_card_in_subset = null;
        }
        return $arr;
    }
}

final class CardParallelsShippedStatus
{
    const Shipped = 1;
    const NotShipped = 0;

    private function __construct() {} // enum
}

?>