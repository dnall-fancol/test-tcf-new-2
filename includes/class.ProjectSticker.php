<?php
require_once('class.ToppsDailyScheduleRows.php');
require_once('class.ToppsDailyScheduleColumns.php');

abstract class ProjectSticker {
    /**
     * @var Project
     */
    protected $project = null;

    protected $TDS_project_background_color = '';
    protected $TDS_project_text_color = '';
    protected $fixedWithFontName;

    /**
     * @var ToppsDailyScheduleRows
     */
    protected static $tdsRowsClass = null;

    /**
     * @var ToppsDailyScheduleColumns
     */
    protected static $tdsColumnsClass = null;

    public static $job_bag_sticker_background_choice_map = array(
        'Default'                       => array( 'text'=>'666666', 'background'=>'FFFFFF' ),
        'Pink'                          => array( 'text'=>'000000', 'background'=>'FA8AED' ),
        'Berry'                         => array( 'text'=>'FFFFFF', 'background'=>'B42A96' ),
        'Red'                           => array( 'text'=>'FFFFFF', 'background'=>'E6320A' ),
        'Orange'                        => array( 'text'=>'000000', 'background'=>'FF7819' ),
        'Light Orange'                  => array( 'text'=>'000000', 'background'=>'ffb47f' ),
        'Purple'                        => array( 'text'=>'FFFFFF', 'background'=>'AA46FF' ),
        'Lilac'                         => array( 'text'=>'000000', 'background'=>'B99BFF' ),
        'Dark Blue'                     => array( 'text'=>'FFFFFF', 'background'=>'1D81FF' ),
        'Light Blue'                    => array( 'text'=>'000000', 'background'=>'87E1FF' ),
        'Green'                         => array( 'text'=>'000000', 'background'=>'00C31E' ),
        'Teal'                          => array( 'text'=>'000000', 'background'=>'1DCDB8' ),
        'Lime'                          => array( 'text'=>'000000', 'background'=>'7DF05F' ),
        'Black'                         => array( 'text'=>'FFFFFF', 'background'=>'000000' ),
        'Brown'                         => array( 'text'=>'FFFFFF', 'background'=>'785A0A' ),
        'Light Brown'                   => array( 'text'=>'000000', 'background'=>'efbe3d' ),
        'Gray'                          => array( 'text'=>'000000', 'background'=>'969696' ),
        'Gold'                          => array( 'text'=>'000000', 'background'=>'D2B900' ),
        'Fuchsia'                       => array( 'text'=>'FFFFFF', 'background'=>'FA1EE1' ),
        'Combo Pink'                    => array( 'text'=>'FCB2F3', 'background'=>'000000' ),
        'Combo Green'                   => array( 'text'=>'008000', 'background'=>'000000' ),
        'Combo Blue'                    => array( 'text'=>'A7D7FF', 'background'=>'000000' ),
        'Combo Orange'                  => array( 'text'=>'FF6600', 'background'=>'000000' ),
        'Combo Yellow'                  => array( 'text'=>'ebe85f', 'background'=>'000000' ),
        'Fuchsia Yellow'                => array( 'text'=>'f3f379', 'background'=>'FA1EE1' ),
        'Dark Blue Lime'                => array( 'text'=>'7DF05F', 'background'=>'1D81FF' ),
        'Dark Blue Pink'                => array( 'text'=>'FA8AED', 'background'=>'1D81FF' ),
        'Brown Yellow'                  => array( 'text'=>'efec7d', 'background'=>'6c3c0a' ),
        'Green Yellow'                  => array( 'text'=>'efec7d', 'background'=>'00C31E' ),
        'Red Blue'                      => array( 'text'=>'c7d7f7', 'background'=>'95050f' )
    );

    public function __construct()
    {
        if(!self::$tdsRowsClass) self::$tdsRowsClass = new ToppsDailyScheduleRows();
        if(!self::$tdsColumnsClass) self::$tdsColumnsClass = new ToppsDailyScheduleColumns();
    }

    public function setFixedWidthFont($pdf) {
        $this->fixedWithFontName = $pdf->addTTFfont(PATH_APPLICATION_BASE.'libs\tcpdf\fonts\Consolas Bold.ttf', 'TrueTypeUnicode', '', 96);
    }

    protected function getTDSProjectColors() {
        $tdsRows = self::$tdsRowsClass->fetchByProjectId($this->project->id);
        $most_used_background_colors = array();
        $most_used_text_colors = array();
        $groupCol = self::$tdsColumnsClass->fetchByName('project_code');
        foreach($tdsRows as $tdsRow) {
            $tdsCell = $tdsRow->get_cell_by_column($groupCol);
            if($tdsCell) {
                if(strlen($tdsCell->background_color_user_assigned)) {
                    if(!isset($most_used_background_colors[$tdsCell->background_color_user_assigned]))
                        $most_used_background_colors[$tdsCell->background_color_user_assigned] = 0;
                    $most_used_background_colors[$tdsCell->background_color_user_assigned]++;
                }
                if(strlen($tdsCell->text_color_user_assigned)) {
                    if(!isset($most_used_text_colors[$tdsCell->text_color_user_assigned]))
                        $most_used_text_colors[$tdsCell->text_color_user_assigned] = 0;
                    $most_used_text_colors[$tdsCell->text_color_user_assigned]++;
                }
            }
        }

        if(count($most_used_background_colors))
            $this->TDS_project_background_color = array_search(max($most_used_background_colors), $most_used_background_colors);
        if(count($most_used_text_colors))
            $this->TDS_project_text_color = array_search(max($most_used_text_colors), $most_used_text_colors);
        if(!strlen($this->TDS_project_background_color))
            $this->TDS_project_background_color = '000000';
        if(!strlen($this->TDS_project_text_color))
            $this->TDS_project_text_color = 'FFFFFF';
    }

    protected function getUsedColorMapName() {
        $used_color_map_name = null;
        foreach(self::$job_bag_sticker_background_choice_map as $color_name => $sticker_color_map) {
            if($sticker_color_map['text'] === $this->TDS_project_text_color &&
                $sticker_color_map['background'] === $this->TDS_project_background_color) {
                $used_color_map_name = $color_name;
                break;
            }
        }
        return $used_color_map_name;
    }

    protected function getBodyColorStyle() {
        $used_color_map_name = $this->getUsedColorMapName();
        if($used_color_map_name && stripos($used_color_map_name, 'combo') !== false) {
            return "color: #{$this->TDS_project_background_color}; background-color: #{$this->TDS_project_text_color}; padding: 5px;";
        } else {
            return "color: #{$this->TDS_project_background_color};";
        }
    }

    protected function getTextColor() {
        return $this->TDS_project_background_color;
    }

    protected function getBackgroundColor() {
        $used_color_map_name = $this->getUsedColorMapName();
        if($used_color_map_name && stripos($used_color_map_name, 'combo') !== false) {
            return $this->TDS_project_text_color;
        } else {
            return null;
        }
    }

    protected function hex2rgb($hex) {
        $hex = str_replace("#", "", $hex);
        if(strlen($hex) == 3) {
            $r = hexdec(substr($hex,0,1).substr($hex,0,1));
            $g = hexdec(substr($hex,1,1).substr($hex,1,1));
            $b = hexdec(substr($hex,2,1).substr($hex,2,1));
        } else {
            $r = hexdec(substr($hex,0,2));
            $g = hexdec(substr($hex,2,2));
            $b = hexdec(substr($hex,4,2));
        }
        $rgb = array($r, $g, $b);
        return $rgb;
    }

    protected function getProjectName() {
        if(strlen($this->project->name) > 36) {
            return substr($this->project->name, 0, 36).'...';
        } else {
            return $this->project->name;
        }
    }
}
