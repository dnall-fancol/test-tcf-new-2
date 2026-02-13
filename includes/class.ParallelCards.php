<?php
require_once('class.ParallelCard.php');

class ParallelCards extends TableBaseAbstract
{
    protected $_name = 'parallel_cards';
    protected $_rowClass = 'ParallelCard';

    public static $cardIdCache = array();

    /**
     * @param $id
     * @return ParallelCard
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $parallel_subset_id
     * @return ParallelCard[]
     */
    public function fetchByParallelSubsetId($parallel_subset_id)
    {
        return $this->fetchAll(
            $this->select()
                ->from('parallel_cards')
                ->join('cards', 'parallel_cards.card_id = cards.id', array())
                ->where('parallel_cards.parallel_subset_id = ?', $parallel_subset_id)
                ->order(array('cards.topps_card_id', 'parallel_cards.plate_number'))
        );
    }

    public function fetchRejectedAndMissingByParallelSubsetId($parallel_subset_id)
    {
        $parallel_cards = $this->fetchAll($this->select()->where('parallel_subset_id = ?', $parallel_subset_id));
        $parallel_cards_filtered = array();
        foreach($parallel_cards as $parallel_card)
        {
            $parallel_card->fetchInspections();
            $parallel_card->setup_completion_stats();
            if($parallel_card->num_rejected > 0)
            {
                $parallel_cards_filtered[] = $parallel_card;
            }
        }
        return $parallel_cards_filtered;
    }

    public function fetchByParallelSubsetIdAndCardId($parallel_subset_id, $card_id)
    {
        return $this->fetchRow (
            $this->select()
                ->where('parallel_subset_id = ?', $parallel_subset_id)
                ->where('card_id = ?', $card_id)
        );
    }

    /**
     * @param $parallel_subset_id
     * @param $card_id
     * @param $plate_number
     * @return ParallelCard
     */
    public function fetchByParallelSubsetIdAndCardIdAndPlateNumber($parallel_subset_id, $card_id, $plate_number)
    {
        return $this->fetchRow (
            $this->select()
                ->where('parallel_subset_id = ?', $parallel_subset_id)
                ->where('card_id = ?', $card_id)
                ->where('plate_number = ?', $plate_number)
        );
    }

    public function buildFetchByCardIdSelect($card_id, $exclude_parallel_card_id, $plate_number)
    {
        $sel = $this->select()->where('card_id = ?', $card_id);
        if($exclude_parallel_card_id)
        {
            $sel->where('id != ?', $exclude_parallel_card_id);
        }
        if($plate_number)
        {
            $sel->where('plate_number = ?', $plate_number);
        }
        return $sel;
    }

    public function fetchByCardId($card_id, $use_cache = false, $exclude_parallel_card_id = null)
    {
        if($use_cache === true)
        {
            if(isset(self::$cardIdCache[$card_id]))
            {
                return self::$cardIdCache[$card_id];
            }
            self::$cardIdCache[$card_id] = $this->fetchAll($this->buildFetchByCardIdSelect($card_id, $exclude_parallel_card_id, null));
            return self::$cardIdCache[$card_id];
        }
        return $this->fetchAll($this->buildFetchByCardIdSelect($card_id, $exclude_parallel_card_id, null));
    }

    /**
     * @param int $subset_id
     * @param int $plate_number
     * @param string $assembly_panel_code
     * @param string $parallel_type_name
     * @return ParallelCard[]
     */
    public function fetchForRelatedAssemblies($subset_id, $plate_number, $assembly_panel_code, $parallel_type_name)
    {
        $resProj = mysql_query("SELECT co.project_id
        FROM subsets su
        INNER JOIN components co ON su.component_id = co.id
        WHERE su.id = {$subset_id}");

        $projRow = mysql_fetch_assoc($resProj);

        $resSubs = mysql_query("SELECT su.id
        FROM subsets su
        INNER JOIN components co ON su.component_id = co.id
        WHERE co.project_id = {$projRow['project_id']}");

        $subsetsToInclude = array();

        while($subRow = mysql_fetch_assoc($resSubs)) {
            $subsetsToInclude[] = $subRow['id'];
        }

        return $this->fetchAll(
            $this->select()
                ->from('parallel_cards')
                ->join('cards', 'parallel_cards.card_id = cards.id', array())
                ->join('parallel_subsets', 'parallel_cards.parallel_subset_id = parallel_subsets.id', array())
                ->join('parallel_types', 'parallel_subsets.parallel_type_id = parallel_types.id', array())
                ->where('cards.subset_id <> ?', $subset_id)
                ->where('cards.subset_id IN (?)', $subsetsToInclude)
                ->where('parallel_cards.plate_number = ?', $plate_number)
                ->where('parallel_cards.assembly_panel_code = ?', $assembly_panel_code)
                ->where('parallel_types.name = ?', $parallel_type_name)
                ->order(array('cards.topps_card_id', 'parallel_cards.plate_number'))
        );
    }

    /**
     * @param $card_id
     * @param $plate_number
     * @return ParallelCard[]
     */
    public function fetchByCardIdAndPlateNumber($card_id, $plate_number)
    {
        return $this->fetchAll($this->buildFetchByCardIdSelect($card_id, null, $plate_number));
    }
}
