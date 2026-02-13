<?php
    require_once('../includes/config.inc.php');
    require_once('../ProofReviewCenter/class.MiscProof.php');

    $project_id = $_REQUEST['project_id'];
    $side = $_REQUEST['side'];
    $categories = $_REQUEST['categories'];
    $status = $_REQUEST['status'];

    if(isset($_REQUEST['showBySubset']) && !empty($categories)) {
        $subsets_arr = explode(",", $categories);
        $subsets_quoted = "";
        foreach($subsets_arr as $sub) {
            $subsets_quoted .= "'{$sub}',";
        }
        $subsets_quoted = substr($subsets_quoted, 0, -1);
        $subsets_str = " AND su.id IN ({$subsets_quoted}) ";
        $showByBoard = false;
    } else if(isset($_REQUEST['showByBoard'])) {
        $showByBoard = true;
        $boards = explode(",", $categories);
        $subsets_str = "";
    } else {
        $subsets_str = "";
        $showByBoard = false;
    }

    if(isset($_REQUEST['include_inactive']) && $_REQUEST['include_inactive'])
        $include_inactive = true;
    else
        $include_inactive= false;

    $res_cps_query = "SELECT
                        cache.subset_id,
                        cache.card_object,
                        su.name AS subset_name,
                        cp.subset_panel_id
                      FROM projects p
                      INNER JOIN components cmp ON p.id = cmp.project_id
                      INNER JOIN subsets su ON cmp.id = su.component_id
                      INNER JOIN subset_status_summary_panel_side cache ON su.id = cache.subset_id
                      INNER JOIN cards ca ON cache.subset_id = ca.subset_id
                                          AND cache.topps_card_id = ca.topps_card_id
                      LEFT JOIN card_panels cp ON cache.card_panel_id = cp.id
                      WHERE
                        p.id='{$project_id}'
                        {$subsets_str}
                        AND ca.do_not_compose=''";

    $res_cps = mysql_query($res_cps_query);
    $card_panel_sides = Array(); $i = 0;

    while($cps = mysql_fetch_assoc($res_cps)) {
        $card_obj = json_decode($cps['card_object'], true);
        if($showByBoard && !in_array($card_obj['board'], $boards)) { continue; }
        if(!empty($side) && $side != $card_obj['side']) { continue; }
        if(!empty($status)
            && $status == "Pending Composition"
            && $card_obj['status'] != "Pending Composition"
            && $card_obj['status'] != "Pending Revised Composition") {
            continue;
        }
        else if(!empty($status)
                && $status != "Pending Composition"
                && $status != $card_obj['status']) {
            continue;
        }
        if(!$include_inactive && empty($card_obj['active'])) { continue; }
        $card_panel_sides[$i]['name'] = $card_obj['name'];
        $card_panel_sides[$i]['status'] = $card_obj['status'];
        $card_panel_sides[$i]['panel'] = $card_obj['panel_code'];
        $card_panel_sides[$i]['side'] = $card_obj['side'];
        $card_panel_sides[$i]['board'] = $card_obj['board'];
        $card_panel_sides[$i]['card_id'] = $card_obj['cardId'];
        $card_panel_sides[$i]['subset_name'] = $cps['subset_name'];
        $card_panel_sides[$i]['subset_id'] = $cps['subset_id'];
        $card_panel_sides[$i]['topps_card_id'] = $card_obj['topps_card_id'];
        $card_panel_sides[$i]['subset_panel_id'] = $cps['subset_panel_id'];
        $card_panel_sides[$i]['active'] = $card_obj['active'];

        if($cps['subset_panel_id'])
            $card_panel_sides[$i]['licensor_version'] = MiscProof::get_subset_panel_ink_max_version($cps['subset_panel_id'], $card_obj['side']);
        else
            $card_panel_sides[$i]['licensor_version'] = 1;

        // this is for the table at the bottom
        $card_panel_sides[$i]['round'] = $card_obj['round'];
        $name_arr = explode(" ", $card_obj['name']);
        $card_panel_sides[$i]['name'] = substr($name_arr[0], 0, 1) . ". " . $name_arr[1];
        $card_panel_sides[$i]['full_name'] = $card_obj['name'];
        $card_panel_sides[$i]['status'] = $card_obj['status'];

        $i++;
    }

    echo json_encode($card_panel_sides);
?>