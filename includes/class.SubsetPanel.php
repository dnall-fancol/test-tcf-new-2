<?php
require_once('class.CardPanels.php');
require_once('class.Subsets.php');

/**
 * @property string $panel_code
 */
class SubsetPanel extends Zend_Db_Table_Row_Abstract
{
    protected static $subsetsClass = null;
    protected $subset = null;

    public function getSubset() {
        if($this->subset !== null) return $this->subset;
        if(self::$subsetsClass === null) self::$subsetsClass = new Subsets();
        $this->subset = self::$subsetsClass->fetchById($this->subset_id);
        return $this->subset;
    }

	public function getCardPanels()
	{
		$cardPanelsTable = new CardPanels();
		$selectCardPanels = $cardPanelsTable->select()->where("subset_panel_id = ?", $this->id);
		return $cardPanelsTable->fetchAll($selectCardPanels);
	}

    /**
     * @return SubsetVariable[]
     */
	public function getVariables()
	{
		$subsetVariablesTable = new SubsetVariables();
		$selectSubsetVariables = $subsetVariablesTable->select()->where("subset_panel_id = ?", $this->id);
		return $subsetVariablesTable->fetchAll($selectSubsetVariables);
	}

    /**
     * @param string $role
     * @return User|null
     */
    public function getRoleUser($role)
    {
        $user = null;
        $role = 'role_'.$role;
        if(isset($this->$role)) {
            $usersT = new Users();
            if(!empty($this->$role)) {
                $user = $usersT->fetchById($this->$role);
            }

            if(!$user) {
                if($role === 'role_designer') {
                    $project_lead_designer = $this->getSubset()->getComponent()->getProject()->lead_designer;
                    if($project_lead_designer) {
                        $user = $usersT->fetchById($project_lead_designer);
                    }
                }
            }
        }
        return $user;
    }

    public function hasBeenComposed() {
        $q = "
            SELECT psp.id
            FROM card_panels cp
            INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id
            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
            WHERE
                cp.subset_panel_id = {$this->id}
                AND psp.is_blank = 0
                AND ps.robot_round_letter=''
                AND ps.date_published != '0000-00-00 00:00:00'";

        return (mysql_num_rows(mysql_query($q)) > 0) ? true : false;
    }

    public function numSidesPerPanel() {
        if($this->isSpined()) {
            return 1;
        }

        return 2;
    }

    public function isSpined() {
        $res_ct = mysql_query("SELECT ct.back_required
                                   FROM subsets su
                                   INNER JOIN card_types ct ON su.card_type = ct.id
                                   WHERE su.id = {$this->subset_id}");

        $row_ct = mysql_fetch_assoc($res_ct);
        return !$row_ct['back_required'];
    }

    public function getVariablesRequired($side, $return = 'bool') {
        $propName = 'variables_not_required_'.$side;
        $varsReq = $this->$propName;
        if(!$varsReq) {
            if($return === 'string') {
                return 'yes';
            } else {
                return true;
            }
        } else {
            if($return === 'string') {
                return 'no';
            } else {
                return false;
            }
        }
    }
}
