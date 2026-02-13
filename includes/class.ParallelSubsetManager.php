<?php
require_once('class.ParallelSubsets.php');
require_once('class.Subsets.php');
require_once('class.Users.php');
require_once('class.ParallelsInactiveDeletions.php');

class ParallelSubsetManager
{
    public $subset;

    /**
     * @var ParallelSubset[]
     */
    public $parallel_subsets;

    public $completed_display = 'Incomplete';

    public $num_inspected = 0;
    public $is_complete = false;
    public $num_approved = 0;
    public $num_rejected = 0;
    public $num_required = 0;
    public $num_required_live = 0;
    public $num_required_alternate = 0;
    public $num_missing = 0;
    public $num_missing_user_defined = 0;
    public $completion_stats_setup = false;

    public static $parallelSubsetsClass = null;
    const DEFAULT_DATE_FORMAT = 'm/d/Y';

    public function __construct($subset)
    {
        if(!self::$parallelSubsetsClass) self::$parallelSubsetsClass = new ParallelSubsets();
        $this->subset = $subset;
        $this->parallel_subsets = self::$parallelSubsetsClass->fetchBySubsetId($this->subset->id);
    }

    public function get_parallel_subset_outline_row()
    {
        $num_parallel_subsets = count($this->parallel_subsets);
        $row_html = '';
        if($num_parallel_subsets)
        {
            $parallel_subset_i = 0;
            foreach($this->parallel_subsets as $parallel_subset)
            {
                $parallel_subset->fetchParallelType();
                $parallel_subset->fetchNotes();
                $row_html .= "<tr class='parallel-subset-row subsetid_{$this->subset->id}' id='parallelsubsetid_{$this->subset->id}_{$parallel_subset->id}'>";
                if($parallel_subset_i === 0)
                    $row_html .= "<td class='subset-name-td' rowspan='{$num_parallel_subsets}'>{$this->subset->name}</td>";
                $row_html .= "<td>{$parallel_subset->fetchPriorityDisplayImage()}</td>";
                $row_html .= "<td>{$parallel_subset->parallel_type->name}</td>";
                $row_html .= "<td>{$parallel_subset->cc_number}</td>";
                $row_html .= "<td class='parallel_subset_card_number_prefix'>{$parallel_subset->card_number_prefix}</td>";
                $row_html .= "<td>{$parallel_subset->num_parallels}</td>";

                $row_html .= "<td>{$parallel_subset->num_required_live}</td>";
                $row_html .= "<td>{$parallel_subset->num_required_alternate}</td>";
                $row_html .= "<td>{$parallel_subset->num_required}</td>";

                $row_html .= "<td>{$parallel_subset->num_approved}</td>";
                $row_html .= "<td>{$parallel_subset->num_rejected}</td>";
                $row_html .= "<td>{$parallel_subset->num_missing}</td>";
                $row_html .= "<td>{$parallel_subset->num_inspected}</td>";

                $row_html .= "<td>{$parallel_subset->fetchCompleteDisplayImage()}</td>";
                $row_html .= "<td>";
                $notes = $parallel_subset->fetchNotes();
                foreach($notes as $note)
                {
                    $row_html .= "<div title='{$note->created_display}' id='parallelsubsetnoteid_{$note->id}' class='parallel-subset-note-wrap'>";
                    $row_html .= $note->note;
                    $row_html .= "</div>";
                }
                $row_html .= "</td>";
                $row_html .= "</tr>";
                $parallel_subset_i++;
            }
        }
        else
        {
            $row_html .= "<tr class='subset-row subsetid_{$this->subset->id}' id='subsetid_{$this->subset->id}'>";
                $row_html .= "<td>{$this->subset->name}</td>";
                $row_html .= "<td></td>";
                $row_html .= "<td></td>";
                $row_html .= "<td></td>";
                $row_html .= "<td class='parallel_subset_card_number_prefix'></td>";
                $row_html .= "<td></td>";
                $row_html .= "<td></td>";
                $row_html .= "<td></td>";
                $row_html .= "<td></td>";
                $row_html .= "<td></td>";
                $row_html .= "<td></td>";
                $row_html .= "<td></td>";
                $row_html .= "<td></td>";
            $row_html .= "</tr>";
        }
        return $row_html;
    }

    public function get_parallel_types($withStats = false, $sort_num_parallels_desc = false)
    {
        $types = array();
        $parallel_subsets = $this->parallel_subsets;
        foreach($parallel_subsets as $parallel_subset)
        {
            $parallel_subset->fetchParallelType();
            if($sort_num_parallels_desc === true) {
                $types_k = $parallel_subset->num_parallels.'_'.$parallel_subset->parallel_type->name;
            } else {
                $types_k = $parallel_subset->parallel_type->name;
            }
            if($withStats === true)
            {
                $types[$types_k] = array(
                    'parallel_type' => $parallel_subset->parallel_type,
                    'num_parallels' => intval($parallel_subset->num_parallels)
                );
            }
            else
            {
                $types[$types_k] = $parallel_subset->parallel_type;
            }
        }
        if($sort_num_parallels_desc === true) {
            krsort($types, SORT_NATURAL);
        } else {
            ksort($types, SORT_NATURAL);
        }
        return $types;
    }

    public static function replace_subset_and_card_level_rows_update($parallel_card_id)
    {
        $parallelSubsetsClass = new ParallelSubsets();
        $subsetsClass = new Subsets();
        $parallelCardsClass = new ParallelCards();
        if(!is_scalar($parallel_card_id) && $parallel_card_id instanceof ParallelCard)
        {
            $parallel_card = $parallel_card_id;
        }
        else
        {
            $parallel_card = $parallelCardsClass->fetchById($parallel_card_id);
        }
        $subsetId = $parallelSubsetsClass->fetchParallelSubsetSubsetId($parallel_card['parallel_subset_id']);
        $subset = $subsetsClass->fetchById($subsetId);
        $parallel_subset_manager = new ParallelSubsetManager($subset);

        $result = array();
        $result['card_level_row'] = $parallel_card->build_outline_row($subset->getComponent()->getProject()->code);
        $result['parallel_subset_level_rows'] = $parallel_subset_manager->get_parallel_subset_outline_row();
        $result['subset_id'] = $subsetId;
        return $result;
    }

    public function setup_completion_stats()
    {
        if($this->completion_stats_setup) return;
        foreach($this->parallel_subsets as $parallel_subset)
        {
            $parallel_subset->setup_completion_stats();
            $this->num_inspected += $parallel_subset->num_inspected;
            $this->num_approved += $parallel_subset->num_approved;
            $this->num_rejected += $parallel_subset->num_rejected;
            $this->num_required += $parallel_subset->num_required;
            $this->num_required_live += $parallel_subset->num_required_live;
            $this->num_required_alternate += $parallel_subset->num_required_alternate;
            $this->num_missing += $parallel_subset->num_missing;
            $this->num_missing_user_defined += $parallel_subset->num_missing_user_defined;
        }
        if((int)$this->num_required && (int)$this->num_approved >= (int)$this->num_required)
        {
            $this->is_complete = true;
            $this->completed_display = 'Completed';
        }
        $this->completion_stats_setup = true;
    }

    public function get_subset_overview_report()
    {
        $json = array('cli_table' => '', 'parallel_subset_card_level_table' => '');
        $html = '';
        $html .= "
            <table id='cli-table'>
                <thead>
                    <tr>
                        <th>Report</th>
                        <th>Subset</th>
                        <th>Status</th>
                        <th class='card_level_col_num_required'># Required</th>
                        <th># App</th>
                        <th># Rej</th>
                        <th># Uninspected</th>
                        <th># Inspected</th>
                        <th>All Columns Search</th>
                        <th>Card Number Column Search</th>
                    </tr>
                </thead>
                <tbody>";
        $this->setup_completion_stats();
        $html .= "
            <tr>
                <td>Subset Report</td>
                <td>{$this->subset->name}</td>
                <td>{$this->completed_display}</td>
                <td>{$this->num_required}</td>
                <td>{$this->num_approved}</td>
                <td>{$this->num_rejected}</td>
                <td>{$this->num_missing}</td>
                <td>{$this->num_inspected}</td>
                <td id='card_level_table_searcher_wrap'></td>
                <td id='card_level_card_number_searcher_wrap'></td>
            </tr>";

        $html .= "
                </tbody>
            </table>";
        $json['cli_table'] = $html;
        $html = "
            <table class='tableWithFloatingHeader' id='parallel_subset_card_level_table'>
                <thead>
                    <tr>
                        <th>Card ID</th>
                        <th>Card #</th>
                        <th>Parallel</th>
                        <th>Subject</th>
                        <th>Assembly</th>
                        <th>Status</th>
                        <th># Req</th>
                        <th># App</th>
                        <th># Rej</th>
                        <th># Uninspected</th>
                        <th># Inspected</th>
                        <th>Rejection Reasons</th>
                    </tr>
                </thead>
                <tbody id='parallel_subset_card_level_tbody'>";

        foreach($this->parallel_subsets as $parallel_subset)
        {
            $parallel_subset->fetchParallelCards();
            foreach($parallel_subset->parallel_cards as $parallel_card)
            {
                $parallel_card->setParallelSubset($parallel_subset);
                $html .= $parallel_card->build_subset_overview_report_row();
            }
        }

        $html .= "
                </tbody>
            </table>";
        $json['parallel_subset_card_level_table'] = $html;
        return json_encode($json);
    }

    public function get_subset_rejection_report()
    {
        $json = array('cli_table' => '', 'parallel_subset_card_level_table' => '');
        $html = '';
        $html .= "
            <table id='cli-table'>
                <thead>
                    <tr>
                        <th>Report</th>
                        <th>Subset</th>
                        <th>All Columns Search</th>
                        <th>Card Number Column Search</th>
                    </tr>
                </thead>
                <tbody>";

        $html .= "
            <tr>
                <td>Rejection Report</td>
                <td>{$this->subset->name}</td>
                <td id='card_level_table_searcher_wrap'></td>
                <td id='card_level_card_number_searcher_wrap'></td>
            </tr>";

        $html .= "
                </tbody>
            </table>";
        $json['cli_table'] = $html;
        $html = "
            <table class='tableWithFloatingHeader' id='parallel_subset_card_level_table'>
                <thead>
                    <tr>
                        <th>Card ID</th>
                        <th>Card #</th>
                        <th>Parallel</th>
                        <th>Subject</th>
                        <th>Assembly</th>
                        <th># Req</th>
                        <th># App</th>
                        <th># Rej</th>
                        <th># Uninspected</th>
                        <th># Inspected</th>
                        <th>Rejection Reasons</th>
                    </tr>
                </thead>
                <tbody id='parallel_subset_card_level_tbody'>";

        foreach($this->parallel_subsets as $parallel_subset)
        {
            $parallel_subset->fetchParallelCards();
            foreach($parallel_subset->parallel_cards as $parallel_card)
            {
                $parallel_card->setParallelSubset($parallel_subset);
                $html .= $parallel_card->build_rejection_report_row();
            }
        }

        $html .= "
                </tbody>
            </table>";
        $json['parallel_subset_card_level_table'] = $html;
        return json_encode($json);
    }

    public function deleteInactiveCardsAndSetAltRequirementTo0()
    {
        $piDelT = new ParallelsInactiveDeletions();

        foreach($this->parallel_subsets as $parallel_subset)
        {
            foreach($parallel_subset->fetchParallelCards() as $parallel_card)
            {
                if(!$parallel_card->fetchCard()->isPlateActive($parallel_card->plate_number))
                {
                    foreach($parallel_card->fetchInspections() as $inspection)
                    {
                        foreach($inspection->fetchRejectionReasons() as $rejectionReason) {
                            $piDelT->insert(array(
                                'table' => 'parallel_card_inspection_rejection_reason_notes',
                                'record' => json_encode($rejectionReason->toArray())
                            ));
                        }

                        $piDelT->insert(array(
                            'table' => 'parallel_card_inspections',
                            'record' => json_encode($inspection->toArray())
                        ));

                        $inspection->delete();
                    }

                    $piDelT->insert(array(
                        'table' => 'parallel_cards',
                        'record' => json_encode($parallel_card->toArray())
                    ));

                    $parallel_card->delete();
                }
                else if($parallel_card->override_num_parallels_from_alt)
                {
	                $parallel_card->override_num_parallels = new Zend_Db_Expr('NULL');
	                $parallel_card->override_num_parallels_from_alt = 0;
	                $parallel_card->save();
                }
            }
        }
    }

    public function toArray()
    {
        $arr = array();
        $arr['subset'] = $this->subset->toArray();
        $arr['parallel_subsets'] = $this->parallel_subsets->toArray();
        return $arr;
    }

    public function get_subset_ship_report()
    {
        $json = array('cli_table' => '', 'parallel_subset_card_level_table' => '');
        $html = '';
        $html .= "
            <table id='cli-table'>
                <thead>
                    <tr>
                        <th>Report</th>
                        <th>Subset</th>
                        <th>Status</th>
                        <th class='card_level_col_num_required'># Required</th>
                        <th># App</th>
                        <th># Rej</th>
                        <th># Uninspected</th>
                        <th># Inspected</th>
                    </tr>
                </thead>
                <tbody>";
        $this->setup_completion_stats();
        $html .= "
            <tr>
                <td>Ship Report</td>
                <td>{$this->subset->name}</td>
                <td>{$this->completed_display}</td>
                <td>{$this->num_required}</td>
                <td>{$this->num_approved}</td>
                <td>{$this->num_rejected}</td>
                <td>{$this->num_missing}</td>
                <td>{$this->num_inspected}</td>
            </tr>";

        $parallel_types_in_subset = $this->get_parallel_types();

        $html .= "
                </tbody>
            </table>";
        $json['cli_table'] = $html;
        $html = "
            <table class='tableWithFloatingHeader' id='parallel_subset_card_level_table'>
                <thead>
                    <tr>
                        <th>Card #</th>
                        <th>Status</th>";
        foreach($parallel_types_in_subset as $parallel_type)
        {
            $html .= "<th>{$parallel_type->name}</th>";
        }
        $html .= "
                    </tr>
                </thead>
                <tbody id='parallel_subset_card_level_tbody'>";

        $listed_cards = array();
        foreach($this->parallel_subsets as $parallel_subset)
        {
            $parallel_subset->fetchParallelType();
            $parallel_subset->fetchParallelCards();
            foreach($parallel_subset->parallel_cards as $parallel_card)
            {
                $parallel_card->setup_completion_stats();
                $parallel_card->fetchCard();
                $parallel_card->card->getCardNumber($parallel_card->plate_number);
                $listed_cards[$parallel_card->card->card_number]['parallel_types'][$parallel_subset->parallel_type->name] = $parallel_card;
                $listed_cards[$parallel_card->card->card_number]['card'] = $parallel_card->card;
            }
        }
        ksort($listed_cards);
        foreach($listed_cards as $parallels_wrap)
        {
            ksort($parallels_wrap['parallel_types']);
            $html .= "<tr class='parallel-card-row' id='cardrow_{$parallels_wrap['card']->id}'>";
            $html .= "<td>{$parallels_wrap['card']->card_number}</td>";
            $stats_tds = '';
            $all_cards_complete = false;
            $completed_card_parallels = 0;
            $not_complete_card_parallels = 0;
            foreach($parallels_wrap['parallel_types'] as $parallel_card)
            {
                if($parallel_card->is_complete)
                {
                    $stats_tds .= "<td>{$parallel_card->num_approved}</td>";
                    $completed_card_parallels++;
                }
                else
                {
                    $stats_tds .= "<td><b>-{$parallel_card->num_missing}</b></td>";
                    $not_complete_card_parallels++;
                }
            }
            if($completed_card_parallels > 0 && $not_complete_card_parallels === 0)
            {
                $all_cards_complete = true;
            }
            if($parallels_wrap['card']->parallels_shipped === CardParallelsShippedStatus::Shipped)
            {
                $html .= "<td class='ship_report_status_td'>{$parallels_wrap['card']->getParallelsShippedStatusStr()}</td>";
            }
            else
            {
                if($all_cards_complete)
                {
                    $html .= "<td class='ship_report_status_td'>Complete</td>";
                }
                else
                {
                    $html .= "<td class='ship_report_status_td'>Incomplete</td>";
                }
            }
            $html .= $stats_tds;
            $html .= "</tr>";
        }

        $html .= "
                </tbody>
            </table>";
        $json['parallel_subset_card_level_table'] = $html;
        return json_encode($json);
    }
}