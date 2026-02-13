<?php

abstract class CropsterContainer {
    public $project_o;

    public $cropster_pending = 0;
    public $cropster_ready = 0;
}

class CropsterContainerProject extends CropsterContainer {
    public function __construct($project_id) {
        if(is_numeric($project_id))
            $this->project_o = MilestoneResolutionFunctions::gProject($project_id);
        else
            $this->project_o = $project_id;
    }
}

class CropsterContainerSubset extends CropsterContainer {
    public $subset_o;

    public function __construct($project_id, $subset_id) {
        $this->project_o = MilestoneResolutionFunctions::gProject($project_id);
        $this->subset_o = MilestoneResolutionFunctions::gSubsetById($subset_id);
        $this->get_info_from_dash_status();
    }

    protected function get_info_from_dash_status() {
        $subset_status = MilestoneResolutionFunctions::gDashboardSubsetStatus($this->subset_o->id);
        if($subset_status) {
            $this->cropster_pending = $subset_status['dash_cropster_pending_total'];
            $this->cropster_ready = $subset_status['dash_cropster_pending'];
        }
    }
}

class CropsterContainerBoard extends CropsterContainer {
    public $board = null;

    public function __construct($project_id, $board) {
        $this->project_o = MilestoneResolutionFunctions::gProject($project_id);
        $this->board = $board;
        $this->get_info_from_dash_status();
    }

    protected function get_info_from_dash_status() {
        $board_status = MilestoneResolutionFunctions::gDashboardBoardStatus($this->project_o->id, $this->board);
        if($board_status) {
            $this->cropster_pending = $board_status['dash_cropster_pending_total'];
            $this->cropster_ready = $board_status['dash_cropster_pending'];
        }
    }
}

class CropsterContainerManager {
    protected $cropster_projects = array();
    protected $cropster_subsets = array();
    protected $cropster_boards = array();

    public function add($container) {
        if($container instanceof CropsterContainerSubset)
            $this->cropster_subsets[] = $container;
        else if($container instanceof CropsterContainerBoard)
            $this->cropster_boards[] = $container;
        else if($container instanceof CropsterContainerProject)
            $this->cropster_projects[] = $container;
    }

    public function get_table_display() {
        $table_display_body_project = '';
        $table_display_body_group = '';

        $addup_projects_manually = true;

        foreach($this->cropster_subsets as $cropster_subset) {
            if($cropster_subset->cropster_pending == 0
                && $cropster_subset->cropster_ready == 0) {
                continue;
            }

            $table_display_body_group .= "
                <tr class='cropster_container_row_group'>
                    <td>{$cropster_subset->project_o['code']}</td>
                    <td>{$cropster_subset->subset_o['name']}</td>
                    <td>{$cropster_subset->cropster_pending}</td>
                    <td>{$cropster_subset->cropster_ready}</td>
                </tr>
            ";

            if($addup_projects_manually) {
                if(!isset($this->cropster_projects[$cropster_subset->project_o['id']])) {
                    $this->cropster_projects[$cropster_subset->project_o['id']] =
                        new CropsterContainerProject($cropster_subset->project_o);
                }

                $this->cropster_projects[$cropster_subset->project_o['id']]->cropster_pending
                    += $cropster_subset->cropster_pending;

                $this->cropster_projects[$cropster_subset->project_o['id']]->cropster_ready
                    += $cropster_subset->cropster_ready;
            }
        }

        foreach($this->cropster_boards as $cropster_board) {
            if($cropster_board->cropster_pending == 0
                && $cropster_board->cropster_ready == 0) {
                continue;
            }

            $table_display_body_group .= "
                <tr class='cropster_container_row_group'>
                    <td>{$cropster_board->project_o['code']}</td>
                    <td>Board: {$cropster_board->board}</td>
                    <td>{$cropster_board->cropster_pending}</td>
                    <td>{$cropster_board->cropster_ready}</td>
                </tr>
            ";

            if($addup_projects_manually) {
                if(!isset($this->cropster_projects[$cropster_board->project_o['id']])) {
                    $this->cropster_projects[$cropster_board->project_o['id']] =
                        new CropsterContainerProject($cropster_board->project_o);
                }

                $this->cropster_projects[$cropster_board->project_o['id']]->cropster_pending
                    += $cropster_board->cropster_pending;

                $this->cropster_projects[$cropster_board->project_o['id']]->cropster_ready
                    += $cropster_board->cropster_ready;
            }
        }

        foreach($this->cropster_projects as $cropster_project) {
            if($cropster_project->cropster_pending == 0
                && $cropster_project->cropster_ready == 0) {
                continue;
            }

            $table_display_body_project .= "
                <tr class='cropster_container_row_project'>
                    <td>{$cropster_project->project_o['code']}</td>
                    <td>{$cropster_project->cropster_pending}</td>
                    <td>{$cropster_project->cropster_ready}</td>
                </tr>
            ";
        }

        $wrapper_project = "
                    <div id='cropster_container_wrap_project'>
                        <div id='cropster_cotainer_filter_wrap_project'></div>
                        <table id='cropster_container_table_project'>
                            <thead>
                                <tr>
                                    <th>Project</th>
                                    <th title='Pending'>P</th>
                                    <th title='Ready'>R</th>
                                </tr>
                            </thead>
                            <tbody>".$table_display_body_project."</tbody>
                        </table>
                    </div>
        ";

        $wrapper_group = "
                    <div id='cropster_container_wrap_group'>
                        <div id='cropster_cotainer_filter_wrap_group'></div>
                        <table id='cropster_container_table_group'>
                            <thead>
                                <tr>
                                    <th>Project</th>
                                    <th>Group</th>
                                    <th title='Pending'>P</th>
                                    <th title='Ready'>R</th>
                                </tr>
                            </thead>
                            <tbody>".$table_display_body_group."</tbody>
                        </table>
                    </div>
        ";

        return "<div id='cropster_container_wrap_full'>
                    <span>Cropster Info</span> <span id='toggle_cropster_container_display'>Toggle Groups</span>"
                    .$wrapper_project.$wrapper_group
                ."</div>";
    }
}

?>