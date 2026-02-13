<?php
require_once('class.ParallelCards.php');
require_once('class.ParallelSubsetManager.php');
require_once('class.Subsets.php');

class ParallelSubset extends Zend_Db_Table_Row_Abstract
{
    public $parallel_type = null;

    /**
     * @var Subset
     */
    public $subset = null;

    public $project = null;
    public $notes = array();
    public $created_by_user = null;
    public $created_time_display = '';
    public $created_display = '';
    public $completed_by_user = '';
    public $completed_time_display = '';
    public $completed_display = 'Incomplete.';

    public $num_inspected = 0;
    public $num_approved = 0;
    public $num_rejected = 0;
    public $num_required = 0;
    public $num_required_live = 0;
    public $num_required_alternate = 0;
    public $num_missing = 0;
    public $num_missing_user_defined = 0;
    public $completion_stats_setup = false;

    /**
     * @var ParallelCard[]
     */
    public $parallel_cards = array();

    public $rejected_and_missing_parallel_cards = array();

    public static $parallelTypesClass = null;
    public static $parallelSubsetNotesClass = null;
    public static $usersClass = null;
    public static $parallelCardsClass = null;
    public static $subsetsClass = null;
    public static $projectsClass = null;

    public function init()
    {
        if(!self::$usersClass) self::$usersClass = new Users();
        $this->created_by_user = self::$usersClass->fetchById($this->created_by_user_id, true);
        $this->created_time_display = date(ParallelSubsetManager::DEFAULT_DATE_FORMAT, strtotime($this->created_time));
        $this->created_display = $this->created_by_user->username . ' ' . $this->created_time_display;
        $this->setup_completion_stats();
        if($this->is_complete && $this->completed_by_user_id)
        {
            $this->completed_by_user = self::$usersClass->fetchById($this->completed_by_user_id, true);
            $this->completed_time_display = date (
                ParallelSubsetManager::DEFAULT_DATE_FORMAT,
                strtotime($this->completed_time)
            );
            $this->completed_display =
                'Manual completion override: ' . $this->completed_by_user->username . ' ' . $this->completed_time_display . '.';
        }
    }

    public function setup_completion_stats()
    {
        if($this->completion_stats_setup) return;
        $this->fetchParallelCards();
        $num_total_parallel_cards = count($this->parallel_cards);
        $num_total_parallel_cards_complete = 0;
        foreach($this->parallel_cards as $parallel_card)
        {
            $parallel_card->setup_completion_stats($this);
            $this->num_inspected += $parallel_card->num_inspected;
            $this->num_approved += $parallel_card->num_approved;
            $this->num_rejected += $parallel_card->num_rejected;

            $is_alt = $parallel_card->fetchCard()->getIsAlternate($parallel_card->plate_number);

            if($is_alt) {
                $this->num_required_alternate += $parallel_card->num_required;
            } else {
                $this->num_required_live += $parallel_card->num_required;
            }

            $this->num_required += $parallel_card->num_required;

            $this->num_missing += $parallel_card->num_missing;
            $this->num_missing_user_defined += $parallel_card->num_missing_user_defined;
            if($parallel_card->is_complete)
            {
                $num_total_parallel_cards_complete++;
            }
        }
        if($num_total_parallel_cards > 0 && $num_total_parallel_cards_complete >= $num_total_parallel_cards)
        {
            $this->is_complete = true;
            $this->completed_display = 'Completed.';
        }
        $this->completion_stats_setup = true;
    }

    /**
     * @return ParallelType
     */
    public function fetchParallelType()
    {
        if($this->parallel_type) return $this->parallel_type;
        if(!self::$parallelTypesClass) self::$parallelTypesClass = new ParallelTypes();
        $this->parallel_type = self::$parallelTypesClass->fetchById($this->parallel_type_id);
        return $this->parallel_type;
    }

    /**
     * @param null $subset
     * @return Subset
     */
    public function fetchSubset($subset = null)
    {
        if($subset) $this->subset = $subset;
        if($this->subset) return $this->subset;
        if(!self::$subsetsClass) self::$subsetsClass = new Subsets();
        $this->subset = self::$subsetsClass->fetchById($this->subset_id);
        return $this->subset;
    }

    /**
     * @return ParallelCard[]
     */
    public function fetchParallelCards()
    {
        if(count($this->parallel_cards)) return $this->parallel_cards;
        if(!self::$parallelCardsClass) self::$parallelCardsClass = new ParallelCards();
        $this->parallel_cards = self::$parallelCardsClass->fetchByParallelSubsetId($this->id);
        return $this->parallel_cards;
    }

    public function fetchRejectedAndMissingParallelCards()
    {
        if(count($this->rejected_and_missing_parallel_cards)) return $this->rejected_and_missing_parallel_cards;
        if(!self::$parallelCardsClass) self::$parallelCardsClass = new ParallelCards();
        $this->rejected_and_missing_parallel_cards = self::$parallelCardsClass->fetchRejectedAndMissingByParallelSubsetId($this->id);
        return $this->rejected_and_missing_parallel_cards;
    }

    public function fetchNotes()
    {
        if(count($this->notes)) return $this->notes;
        if(!self::$parallelSubsetNotesClass) self::$parallelSubsetNotesClass = new ParallelSubsetNotes();
        $this->notes = self::$parallelSubsetNotesClass->fetchByParallelSubsetId($this->id);
        return $this->notes;
    }

    public function fetchProject()
    {
        if($this->project !== null) return $this->project;
        if(!self::$projectsClass) self::$projectsClass = new Projects();
        if($this->subset) {
            $this->project = self::$projectsClass->fetchByComponentId($this->subset->component_id);
        } else {
            $this->project = self::$projectsClass->fetchBySubsetId($this->subset_id);
        }
        return $this->project;
    }

    public function fetchCompleteDisplayImage()
    {
        $img_classes = '';
        if($this->is_complete)
        {
            $src = "../images/flag_green.png";
            $title = $this->completed_display;

            if($this->completed_by_user_id)
            {
                $title .= ' Click to remove manual completion.';
                $img_classes .= 'completed-display-img ';
            }
        }
        else
        {
            $src = "../images/flag_red.png";
            $title = "Incomplete: Click to override to complete.";
            $img_classes .= 'completed-display-img ';
        }
        return "<img title='{$title}' class='{$img_classes}' src='{$src}'/>";
    }

    public function fetchPriorityDisplayImage()
    {
        return ParallelSubsetPriority::fetchPriorityDisplayImage($this->priority);
    }

    public function build_outline_table()
    {
        $this->fetchParallelCards();
        $this->fetchProject();
        $html = "
            <table class='tableWithFloatingHeader' id='parallel_subset_card_level_table'>
                <thead>
                    <tr>
                        <th>Card ID</th>
                        <th>Plate</th>
                        <th>Die Cut</th>
                        <th>Card #</th>
                        <th>Subject</th>
                        <th>Assembly</th>
                        <th># Req</th>
                        <th># App</th>
                        <th># Rej</th>
                        <th># Uninspected</th>
                        <th># Inspected</th>
                        <th title='This card also appears in these parallel types'>Related</th>
                    </tr>
                </thead>
                <tbody id='parallel_subset_card_level_tbody'>";

        foreach($this->parallel_cards as $parallel_card)
        {
            $parallel_card->setParallelSubset($this);
            $html .= $parallel_card->build_outline_row($this->project->code);
        }

        $html .= "
                </tbody>
            </table>";

        return $html;
    }

    public function create_cards($subset = null)
    {
        if(!self::$parallelCardsClass) self::$parallelCardsClass = new ParallelCards();
        $this->fetchSubset($subset);
        $subset_cards = $this->subset->getCards(false, false);
        foreach($subset_cards as $subset_card)
        {
            foreach($subset_card->getActivePlates() as $plateNumber) {
                $parallel_card = self::$parallelCardsClass->fetchByParallelSubsetIdAndCardIdAndPlateNumber($this->id, $subset_card->id, $plateNumber);
                if(!$parallel_card)
                {
                    $pc_new = array (
                        'parallel_subset_id' => $this->id,
                        'card_id' => $subset_card->id,
                        'plate_number' => $plateNumber
                    );

                    $possible_card_id_matches = self::$parallelCardsClass->fetchByCardIdAndPlateNumber($subset_card->id, $plateNumber);
                    if($possible_card_id_matches && count($possible_card_id_matches))
                    {
                        foreach($possible_card_id_matches as $possible_card_id_match)
                        {
                            if(!empty($possible_card_id_match->assembly_panel_code))
                            {
                                $pc_new['assembly_panel_code'] = $possible_card_id_match->assembly_panel_code;
                                break;
                            }
                        }
                    }

                    self::$parallelCardsClass->insert($pc_new);
                }
            }
        }
    }

    public function toArray()
    {
        $arr = parent::toArray();
        $this->fetchParallelType();
        $this->fetchSubset();
        $arr['parallel_type'] = $this->parallel_type->toArray();
        $arr['completed_display'] = $this->completed_display;
        $arr['created_display'] = $this->created_display;
        $arr['subset'] = $this->subset->toArray();
        return $arr;
    }

	public function delete() {
		foreach($this->fetchParallelCards() as $parallel_card)
		{
			foreach($parallel_card->fetchInspections() as $inspection)
			{
				$inspection->delete();
			}

			$parallel_card->delete();
		}

		return parent::delete();
	}

	public function setAllNumRequiredFromCardSubjectCol($card_subject_column) {
		foreach($this->fetchParallelCards() as $parallel_card) {
			$card = $parallel_card->fetchCard();
			if($card->isPlateActive($parallel_card->plate_number)) {
				$quantity = $card->getQuantityCol($parallel_card->plate_number, $card_subject_column);
				if($quantity !== null) {
					$parallel_card->override_num_parallels = $quantity;
					$parallel_card->save();
				}
			}
		}
	}

	public function resetAllNumRequiredOverrides() {
		foreach($this->fetchParallelCards() as $parallel_card) {
			$parallel_card->override_num_parallels = new Zend_Db_Expr('NULL');
			$parallel_card->override_num_parallels_from_alt = 0;
			$parallel_card->save();
		}
	}
}

final class ParallelSubsetPriority
{
    const Red = 3;
    const Yellow = 2;
    const Green = 1;
    const White = 0;

    private function __construct() {} // enum

    public static function fetchPriorityDisplayImage($priority)
    {
        $priority = (int) $priority;

        if($priority === ParallelSubsetPriority::White)
            $src = '../images/priority-white.png';
        else if($priority === ParallelSubsetPriority::Red)
            $src = '../images/priority-red.png';
        else if($priority === ParallelSubsetPriority::Yellow)
            $src = '../images/priority-yellow.png';
        else if($priority === ParallelSubsetPriority::Green)
            $src = '../images/priority-green.png';
        else
            $src = '../images/priority-white.png';

        return "<img class='priority-display-img' src='{$src}'/>";
    }
}
