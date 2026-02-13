<?php
require_once('class.ParallelCardInspections.php');
require_once('class.Cards.php');
require_once('class.Users.php');
require_once('class.ParallelSubsets.php');

class ParallelCard extends Zend_Db_Table_Row_Abstract
{
    public $inspections = array();
    public $parallel_subset = null;
    public $related_card_panels = null;
    public $related_assemblies = null;

    /**
     * @var Card
     */
    public $card = null;

    public $is_complete = false;
    public $completed_display = '';
    public $num_inspected = 0;
    public $num_approved = 0;
    public $num_rejected = 0;
    public $num_required = 0;
    public $num_missing = 0;
    public $num_missing_user_defined = 0;
    public $completion_stats_setup = false;
    public $last_inspection = null;

    public static $parallelCardInspectionsClass = null;
    public static $parallelSubsetsClass = null;
    public static $cardsClass = null;
    public static $parallelCardsClass = null;
    public static $quick_parallel_type_name_cache = array();

    /**
     * @param bool $use_cards_cache
     * @return Card
     */
    public function fetchCard($use_cards_cache = true)
    {
        if($this->card !== null) return $this->card;
        if(!self::$cardsClass) self::$cardsClass = new Cards();
        $this->card = self::$cardsClass->fetchById($this->card_id, $use_cards_cache);
        return $this->card;
    }

    /**
     * @param bool $use_cache
     * @return ParallelSubset
     */
    public function fetchParallelSubset($use_cache = false)
    {
        if($this->parallel_subset) return $this->parallel_subset;
        if(!self::$parallelSubsetsClass) self::$parallelSubsetsClass = new ParallelSubsets();
        $this->parallel_subset = self::$parallelSubsetsClass->fetchById($this->parallel_subset_id, $use_cache);
        return $this->parallel_subset;
    }

    public function setParallelSubset($parallel_subset)
    {
        $this->parallel_subset = $parallel_subset;
    }

    /**
     * @param null|string $order
     * @return ParallelCardInspection[]
     */
    public function fetchInspections($order = null)
    {
        if($order === null && count($this->inspections)) return $this->inspections;
        if(!self::$parallelCardInspectionsClass) self::$parallelCardInspectionsClass = new ParallelCardInspections();
        $this->inspections = self::$parallelCardInspectionsClass->fetchByParallelCardId($this->id, $order);
        return $this->inspections;
    }

    /**
     * @return ParallelCard[]
     */
    public function fetchRelatedCardPanels()
    {
        if($this->related_card_panels !== null) return $this->related_card_panels;
        if(!self::$parallelCardsClass) self::$parallelCardsClass = new ParallelCards();
        $this->related_card_panels = self::$parallelCardsClass->fetchByCardId($this->card_id, true, $this->id);
        return $this->related_card_panels;
    }

    /**
     * @return ParallelCard[]
     */
    public function fetchRelatedAssemblies()
    {
        if($this->related_assemblies !== null) return $this->related_assemblies;
        if(!self::$parallelCardsClass) self::$parallelCardsClass = new ParallelCards();
        $parallel_type = $this->fetchParallelSubset(true)->fetchParallelType();
        $this->related_assemblies = self::$parallelCardsClass->fetchForRelatedAssemblies($this->fetchCard()->subset_id, $this->plate_number, $this->assembly_panel_code, $parallel_type->name);
        return $this->related_assemblies;
    }

    public function fetchLastInspection()
    {
        if($this->last_inspection !== null) return $this->last_inspection;
        $this->fetchInspections();
        foreach($this->inspections as $inspection)
        {
            $this->last_inspection = $inspection;
        }
        return $this->last_inspection;
    }

    public function getNumRequired($parallel_subset = null)
    {
        if($this->num_required > 0) return $this->num_required;

        if($this->override_num_parallels !== null)
        {
            $this->num_required = $this->override_num_parallels;
        }
        else
        {
            if(!$parallel_subset) $parallel_subset = $this->fetchParallelSubset(true);
            $this->num_required = $parallel_subset->num_parallels;
        }
        return $this->num_required;
    }

    public function setNumRequired0AndDeleteInspections() {
        $this->override_num_parallels = 0;
        $this->save();

        foreach($this->fetchInspections() as $inspection)
        {
            $inspection->delete();
        }
    }

    public function setup_completion_stats($parallel_subset = null)
    {
        if($this->completion_stats_setup) return;

        $this->getNumRequired($parallel_subset);

        $last_inspection = null;

        if($this->num_required > 0)
        {
            $this->fetchInspections('id DESC');
            $parallelCardNumbersExamined = array();
            foreach($this->inspections as $inspection)
            {
                if(isset($parallelCardNumbersExamined[$inspection->parallel_card_number])) continue;
                $parallelCardNumbersExamined[$inspection->parallel_card_number] = true;
                $this->num_inspected++;
                if($inspection->is_approved)
                {
                    $this->num_approved++;
                }
                else
                {
                    $this->num_rejected++;
                }
                $last_inspection = $inspection;
            }
            $this->num_missing = $this->num_required - $this->num_inspected;
        }

        if($this->num_approved >= $this->num_required)
        {
            $this->is_complete = true;
            if($last_inspection)
            {
                $this->completed_display =
                    "Complete: {$last_inspection->user->username} {$last_inspection->created_time_display}";
            }
            else
            {
                $this->completed_display = 'Complete';
            }
        }
        else
        {
            $this->completed_display = 'Incomplete';
        }

        $this->completion_stats_setup = true;
    }

    public function quickFetchParallelTypeName()
    {
        if(isset(self::$quick_parallel_type_name_cache[$this->parallel_subset_id]))
        {
            return self::$quick_parallel_type_name_cache[$this->parallel_subset_id];
        }
        $res = mysql_query("
            SELECT pt.name
            FROM parallel_subsets ps
            INNER JOIN parallel_types pt ON ps.parallel_type_id = pt.id
            WHERE ps.id = {$this->parallel_subset_id}");
        $row = mysql_fetch_assoc($res);
        if($row)
        {
            self::$quick_parallel_type_name_cache[$this->parallel_subset_id] = $row['name'];
            return self::$quick_parallel_type_name_cache[$this->parallel_subset_id];
        }
        else
        {
            return '';
        }
    }

    public function getDieCutText($use_var_caches = true, $subset = null)
    {
        $this->fetchCard($use_var_caches);
        if(!$subset) {
            $subset = $this->fetchParallelSubset($use_var_caches)->fetchSubset();
        }
        return $this->card->getDieCutText($this->plate_number, $this->card->getDieCutColumn($subset));
    }

    private static $related_card_string_links_cache = array();

    public function get_related_card_string_links()
    {
        $unq = $this->card_id.'_'.$this->id;
        if(isset(self::$related_card_string_links_cache[$unq])) return self::$related_card_string_links_cache[$unq];
        $related = $this->fetchRelatedCardPanels();
        $related_display = '';
        $related_by_type_key = array();
        foreach($related as $related_parallel_card_)
        {
            $related_by_type_key[$related_parallel_card_->quickFetchParallelTypeName()] = $related_parallel_card_;
        }
        ksort($related_by_type_key);
        foreach($related_by_type_key as $type_name => $related_parallel_card)
        {
            $related_display .= "
                <span class='related-link-wrap related_parallel-wrap'>
                    <span
                        id='relatedcardsubparlink_{$this->card->topps_card_id}_{$this->card->subset_id}_{$related_parallel_card->parallel_subset_id}'
                        class='related-link related-parallel-link'>
                        {$type_name}
                    </span>
                </span>";
        }
        self::$related_card_string_links_cache[$unq] = $related_display;
        return $related_display;
    }

    public function get_licensor_string_links()
    { // only call this after ->fetchCard() and card->fetchLicensors()
        $licensors_display = '';
        if($this->card->licensors)
        {
            foreach($this->card->licensors as $licensor_key => $licensor)
            {
                $licensors_display .= "
                    <span class='related-link-wrap licensor-link-wrap'>
                        <a target='_blank' href='{$licensor}' class='related-link licensor-image-link' rel='group1'>{$licensor_key}</a>
                    </span>";
            }
        }
        return $licensors_display;
    }

    protected $projectCode = null;

    public function setProjectCode($projectCode) {
        $this->projectCode = $projectCode;
    }

    public function getProjectCode() {
        if($this->projectCode) {
            return $this->projectCode;
        } else {
            $this->projectCode = $this->fetchParallelSubset(true)->fetchSubset()->getComponent()->getProject()->code;
        }
    }

    public function build_outline_row($project_code, $make_interface_editable = true)
    {
        $this->fetchCard();
        $this->setup_completion_stats();
        $this->card->fetchLicensors($project_code);
        $this->setProjectCode($project_code);
        $sub_name = $this->card->getSubjectNameSummary();
        $is_alt = $this->card->getIsAlternate($this->plate_number);
        $row_classes = array('parallel-card-row');
        if($is_alt) {
            $sub_name = '['.$sub_name.']';
            $row_classes[] = 'pcr-alt';
        }
        $html = "<tr class='".implode(' ', $row_classes)."' id='parallelcardid_{$this->parallel_subset_id}_{$this->id}'>
                    <td>{$this->card->topps_card_id}</td>
                    <td class='card_level_col_plate_number'>{$this->plate_number}</td>
                    <td>".$this->getDieCutText()."</td>
                    <td class='card_level_col_card_number'>{$this->card->getCardNumber($this->plate_number)}</td>
                    <td>{$sub_name}</td>";
            if($make_interface_editable)
            {
                $html.= "
                    <td class='card_level_col_assembly_panel_code'>
                        <input type='text' class='single-letter-input editable-interface editable-assembly-pc-input' value='{$this->assembly_panel_code}'/>
                        <span class='hd_ele'>{$this->assembly_panel_code}</span>
                    </td>";
            }
            else
            {
                $html.= "<td class='card_level_col_assembly_panel_code'>{$this->assembly_panel_code}</td>";
            }
            $html.= "<td>{$this->num_required}</td>
            <td>{$this->num_approved}</td>
            <td>{$this->num_rejected}</td>
            <td>{$this->num_missing}</td>
            <td>{$this->num_inspected}</td>
            <td>{$this->get_related_card_string_links()}</td>
        </tr>";
        return $html;
    }

    public function build_rejection_report_row()
    {
        $this->fetchCard();
        $this->fetchInspections('id DESC');
        $this->setup_completion_stats();
        if($this->num_rejected < 1 && $this->num_missing_user_defined < 1) return '';
        $html = "<tr class='parallel-card-row' id='parallelcardid_{$this->parallel_subset_id}_{$this->id}'>";
        $html.= "<td>{$this->card->topps_card_id}</td>";
        $html.= "<td class='card_level_col_card_number'>{$this->card->getCardNumber($this->plate_number)}</td>";
        $html.= "<td>{$this->quickFetchParallelTypeName()}</td>";
        $html.= "<td>{$this->card->getSubjectNameSummary()}</td>";
        $html.= "<td class='card_level_col_assembly_panel_code'>{$this->assembly_panel_code}</td>";
        $html.= "<td>{$this->num_required}</td>";
        $html.= "<td>{$this->num_approved}</td>";
        $html.= "<td>{$this->num_rejected}</td>";
        $html.= "<td>{$this->num_missing}</td>";
        $html.= "<td>{$this->num_inspected}</td>";
        $html.= "<td>";
        $total_rejection_reasons_shown = 0;
            foreach($this->inspections as $inspection)
            {
                $inspection->fetchRejectionReasons();
                foreach($inspection->rejection_reason_notes as $rrn)
                {
                    if($total_rejection_reasons_shown + $rrn->num_rejections_applied_to > $this->num_rejected)
                    {
                        $applied_to = $this->num_rejected - ($total_rejection_reasons_shown + $rrn->num_rejections_applied_to);
                        $html .= $rrn->getDisplayReason($applied_to);
                        break(2);
                    }
                    $html .= $rrn->getDisplayReason();
                    $total_rejection_reasons_shown += $rrn->num_rejections_applied_to;
                    if($total_rejection_reasons_shown === $this->num_rejected)
                    {
                        break(2);
                    }
                }
            }
        $html.= "</td>";
        $html .= "</tr>";
        return $html;
    }

    public function build_subset_overview_report_row()
    {
        $this->fetchCard();
        $this->fetchInspections();
        $this->setup_completion_stats();
        $html = "<tr class='parallel-card-row' id='parallelcardid_{$this->parallel_subset_id}_{$this->id}'>";
        $html.= "<td>{$this->card->topps_card_id}</td>";
        $html.= "<td class='card_level_col_card_number'>{$this->card->getCardNumber($this->plate_number)}</td>";
        $html.= "<td>{$this->quickFetchParallelTypeName()}</td>";
        $html.= "<td>{$this->card->getSubjectNameSummary()}</td>";
        $html.= "<td class='card_level_col_assembly_panel_code'>{$this->assembly_panel_code}</td>";
        $html.= "<td>{$this->completed_display}</td>";
        $html.= "<td>{$this->num_required}</td>";
        $html.= "<td>{$this->num_approved}</td>";
        $html.= "<td>{$this->num_rejected}</td>";
        $html.= "<td>{$this->num_missing}</td>";
        $html.= "<td>{$this->num_inspected}</td>";
        $html.= "<td>";
        foreach($this->inspections as $inspection)
        {
            $inspection->fetchRejectionReasons();
            foreach($inspection->rejection_reason_notes as $rrn)
            {
                $html .= $rrn->getDisplayReason();
            }
        }
        $html.= "</td>";
        $html .= "</tr>";
        return $html;
    }

    public function build_inspection_history()
    {
        $this->fetchInspections(array('parallel_card_number ASC', 'id DESC'));

        $html = "
            <h6>Inspection History</h6>
            <button id='delete_selected_inspections'>Delete</button>
            <button id='approved_selected_inspections'>Approve</button>
            <table id='parallel_card_history_table'>
                <thead>
                    <tr>
                        <th></th>
                        <th>Parallel Serial Number</th>
                        <th>Inspection Status</th>
                        <th>User</th>
                        <th>Date</th>
                        <th>Note</th>
                        <th>Rejection Reasons</th>
                        <th>Inspection By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>";

        $parallelCardNumbersExamined = array();
        foreach($this->inspections as $inspection)
        {
            if(isset($parallelCardNumbersExamined[$inspection->parallel_card_number])) continue;
            $parallelCardNumbersExamined[$inspection->parallel_card_number] = true;

            $html .= $inspection->build_outline_history_row();
        }

        $html .= "
                </tbody>
            </table>";

        $html .= "<span id='select_all_inspections'>All</span><br/>";

        $html .="<h6>Missing Cards</h6><br/>";
        $statuses = $this->getSerialNumberStatuses();
        foreach($statuses as $status)
        {
            if($status['status'] === 'Missing')
            {
                $html .= "<span class='missing-card-list'>{$status['parallel_card_number']}</span>";
            }
        }

        return $html;
    }

    public function getSerialNumberStatuses()
    {
        $this->fetchInspections(array('parallel_card_number ASC', 'id DESC'));

        $parallelCardNumbersExamined = array();
        $lastInspections = array();
        foreach($this->inspections as $inspection)
        {
            if(isset($parallelCardNumbersExamined[$inspection->parallel_card_number])) continue;
            $parallelCardNumbersExamined[$inspection->parallel_card_number] = true;
            $inspection->fetchRejectionReasons();
            $lastInspections[$inspection->parallel_card_number]['inspection'] = $inspection;
        }

        $this->getNumRequired();
        $serialStatuses = array();
        for($i=1;$i<=$this->num_required;$i++)
        {
            $status = null;
            $inspection = null;
            if(isset($lastInspections[$i]))
            {
                if($lastInspections[$i]['inspection']->is_approved)
                {
                    $status = 'Approved';
                }
                else
                {
                    $status = 'Rejected';
                    $inspection = $lastInspections[$i]['inspection']->toArray();
                }
            }
            else
            {
                $status = 'Missing';
            }
            $serialStatuses[$i] = array(
                'parallel_card_number' => $i,
                'status' => $status,
                'inspection' => $inspection
            );
        }

        ksort($serialStatuses);
        return $serialStatuses;
    }

    public function organizeSerialNumberStatuses() {
        $statuses = array('missing' => array(), 'rejected' => array(), 'approved' => array());
        foreach($this->getSerialNumberStatuses() as $status) {
            if($status['status'] === 'Approved') {
                $statuses['approved'][$status['parallel_card_number']] = $status;
            } else if($status['status'] === 'Rejected') {
                $statuses['rejected'][$status['parallel_card_number']] = $status;
            } else if($status['status'] === 'Missing') {
                $statuses['missing'][$status['parallel_card_number']] = $status;
            }
        }
        ksort($statuses['missing']);
        ksort($statuses['rejected']);
        ksort($statuses['approved']);
        return $statuses;
    }

    public function getUnapprovedCardNumberInspections($inspection_to_array = true)
    {
        $this->fetchInspections(array('parallel_card_number ASC', 'id DESC'));

        $parallelCardNumbersExamined = array();
        $lastInspections = array();
        foreach($this->inspections as $inspection)
        {
            if(isset($parallelCardNumbersExamined[$inspection->parallel_card_number])) continue;
            $parallelCardNumbersExamined[$inspection->parallel_card_number] = true;
            $inspection->fetchRejectionReasons();
            $lastInspections[$inspection->parallel_card_number]['inspection'] = $inspection;
        }

        $this->getNumRequired();
        $rejectedOrMissing = array();
        for($i=1;$i<=$this->num_required;$i++)
        {
            $status = null;
            $inspection = null;
            if(isset($lastInspections[$i]))
            {
                if(!$lastInspections[$i]['inspection']->is_approved)
                {
                    $status = 'Rejected';
                    if ($inspection_to_array) {
                        $inspection = $lastInspections[$i]['inspection']->toArray();
                    }
                    else {
                        $inspection = $lastInspections[$i]['inspection'];
                    }
                }
            }
            else
            {
                $status = 'Missing';
            }
            if($status)
            {
                $rejectedOrMissing[] = array(
                    'parallel_card_number' => $i,
                    'status' => $status,
                    'inspection' => $inspection
                );
            }
        }
        return $rejectedOrMissing;
    }

    public function toArray()
    {
        $arr = parent::toArray();
        $this->fetchCard();
        $cardNum = $this->card->getCardNumber($this->plate_number);
        $this->card->getSubjectNameSummary();
        $this->card->getNextCardInSubset();
        if($this->card->next_card_in_subset)
        {
            $this->card->next_card_in_subset->getCardNumber($this->plate_number);
        }
        $this->setup_completion_stats();
        $arr['card'] = $this->card->toArray();
        $arr['card']['card_number'] = $cardNum;
        $this->fetchParallelSubset();
        $arr['parallel_subset'] = $this->parallel_subset->toArray();
        $arr['last_inspection'] = $this->fetchLastInspection();
        if($arr['last_inspection'])
        {
            $arr['last_inspection'] = $arr['last_inspection']->toArray();
        }
        foreach(get_object_vars($this) as $var_k => $var_val)
        {
            if(is_scalar($var_val) && !isset($arr[$var_k]))
            {
                $arr[$var_k] = $var_val;
            }
        }
        return $arr;
    }
}
