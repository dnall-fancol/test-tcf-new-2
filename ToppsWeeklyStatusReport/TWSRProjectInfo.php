<?php

require_once('../includes/class.ToppsDailyScheduleRows.php');

class TWSRProjectInfo
{
    public $projectId;
    public $projectCode;
    public $projectName;
    public $rexCoordInitials;
    public $abmInitials;
    public $editorInitials;
    public $earliestFilesPrintDateTime;
    public $projectNameBackgroundColor = 'FFFFFF';
    public $projectNameTextColor = '000000';

    /**
     * @var TWSRGroupInfo[]
     */
    public $subsetInfos = array();

    public function __construct($projectId, $projectCode,
                                $projectName, $rexCoordInitials,
                                $abmInitials, $editorInitials)
    {
        $this->projectId = $projectId;
        $this->projectCode = $projectCode;
        $this->projectName = $projectName;
        $this->rexCoordInitials = $rexCoordInitials;
        $this->abmInitials = $abmInitials;
        $this->editorInitials = $editorInitials;
    }

    public function fillProjectNameBackground()
    {
        $colsT = new ToppsDailyScheduleColumns();
        $col = $colsT->fetchByName('project_code');

        if ($col) {
            $tdsRowT = new ToppsDailyScheduleRows();
            $tdsRows = $tdsRowT->fetchByProjectId($this->projectId);
            $most_used_background_colors = array();
            $most_used_text_colors = array();

            foreach ($tdsRows as $tdsRow) {
                $tdsCell = $tdsRow->get_cell_by_column($col);

                if ($tdsCell) {
                    if ($tdsCell->background_color_user_assigned !== '') {
                        if (!isset($most_used_background_colors[$tdsCell->background_color_user_assigned])) {
                            $most_used_background_colors[$tdsCell->background_color_user_assigned] = 0;
                        }

                        $most_used_background_colors[$tdsCell->background_color_user_assigned]++;
                    }

                    if ($tdsCell->text_color_user_assigned !== '') {
                        if (!isset($most_used_text_colors[$tdsCell->text_color_user_assigned])) {
                            $most_used_text_colors[$tdsCell->text_color_user_assigned] = 0;
                        }

                        $most_used_text_colors[$tdsCell->text_color_user_assigned]++;
                    }
                }
            }

            if (count($most_used_background_colors)) {
                $this->projectNameBackgroundColor = array_search(max($most_used_background_colors), $most_used_background_colors, true);
            }

            if (count($most_used_text_colors)) {
                $this->projectNameTextColor = array_search(max($most_used_text_colors), $most_used_text_colors, true);
            }

            if ($this->projectNameBackgroundColor === '') {
                $this->projectNameBackgroundColor = '000000';
            }

            if ($this->projectNameTextColor === '') {
                $this->projectNameTextColor = 'FFFFFF';
            }
        }
    }
}
