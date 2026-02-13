<?php
require_once '../includes/config.inc.php';
require_once('../includes/class.ParallelCards.php');

if (isset($_GET['get_panel_filter'])) {
    $project_code = $_GET['get_panel_filter'];
    $res = mysql_query("SELECT DISTINCT CONCAT(pc.assembly_panel_code, pc.plate_number) panel_code
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
        INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
        WHERE
            pr.code='{$project_code}'
            AND pc.assembly_panel_code <> ''
        ORDER BY panel_code");
    $results = array();
    while ($row = mysql_fetch_assoc($res)) {
        $results[] = $row['panel_code'];
    }
    echo json_encode($results);
    exit();
}
else if(isset($_GET['get_panels_for_card_number'])) {
    $project_code = $_GET['project_code'];
    $card_num_prefix = $_GET['card_num_prefix'];
    $card_num = $_GET['card_num'];

    $res = mysql_query("SELECT DISTINCT CONCAT(pc.assembly_panel_code, pc.plate_number) panel_code
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
        INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
        INNER JOIN card_panels cp ON pc.card_id = cp.card_id
        INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
        WHERE
            pr.code='{$project_code}'
            AND psu.card_number_prefix = '{$card_num_prefix}'
            AND cs.card_number = '{$card_num_prefix}-{$card_num}'");

    $results = array();
    while ($row = mysql_fetch_assoc($res)) {
        $results[] = $row['panel_code'];
    }
    echo json_encode($results);
    exit();
}
else if (isset($_GET['get_parallel_filter'])) {
    $project_code = $_GET['project_code'];
    $panel = $_GET['panel'];
    $card_num_prefix = $_GET['card_num_prefix'];
    $card_num = $_GET['card_num'];

    $res = mysql_query("SELECT DISTINCT pt.name parallel_type_name
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
        INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
        INNER JOIN parallel_types pt ON psu.parallel_type_id = pt.id
        INNER JOIN card_panels cp ON pc.card_id = cp.card_id
        INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
        WHERE
            pr.code='{$project_code}'
            AND CONCAT(pc.assembly_panel_code, pc.plate_number) = '{$panel}'
            AND psu.card_number_prefix = '{$card_num_prefix}'
            AND cs.card_number = '{$card_num_prefix}-{$card_num}'
        ORDER BY parallel_type_name");
    $results = array();
    while ($row = mysql_fetch_assoc($res)) {
        $results[] = $row['parallel_type_name'];
    }
    echo json_encode($results);
    exit();
}
else if (isset($_GET['get_card_number_prefix_filter'])) {
    $project_code = $_GET['project_code'];
    $panel = $_GET['panel'];

    if(!empty($panel)) {
        $where_panel = "AND CONCAT(pc.assembly_panel_code, pc.plate_number) = '{$panel}'";
    } else {
        $where_panel = '';
    }

    $res = mysql_query("SELECT DISTINCT psu.card_number_prefix
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
        INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
        WHERE
            pr.code='{$project_code}'
            {$where_panel}
            AND psu.card_number_prefix <> ''
        ORDER BY psu.card_number_prefix");
    $results = array();
    while ($row = mysql_fetch_assoc($res)) {
        $results[] = $row['card_number_prefix'];
    }
    echo json_encode($results);
    exit();
}
else if (isset($_GET['get_card_num_filter'])) {
    $project_code = $_GET['project_code'];
    $panel = $_GET['panel'];
    $card_num_prefix = $_GET['card_num_prefix'];

    if(!empty($panel)) {
        $where_panel = "AND CONCAT(pc.assembly_panel_code, pc.plate_number) = '{$panel}'";
    } else {
        $where_panel = '';
    }

    $res = mysql_query("SELECT DISTINCT SUBSTRING_INDEX(SUBSTRING_INDEX(cs.card_number, '-', 2), '-', -1) as card_number
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
        INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
        INNER JOIN card_panels cp ON pc.card_id = cp.card_id
        INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
        WHERE
            pr.code='{$project_code}'
            {$where_panel}
            AND psu.card_number_prefix = '{$card_num_prefix}'
            AND cs.card_number LIKE '{$card_num_prefix}-%'
        ORDER BY cs.card_number");
    $results = array();
    while ($row = mysql_fetch_assoc($res)) {
        $results[] = $row['card_number'];
    }
    echo json_encode($results);
    exit();
}
else if (isset($_GET['get_inspections'])) {
    $res = mysql_query("SELECT *
        FROM parallels_rapid_inspections
        WHERE processed = 0
        ORDER BY created_at ASC");
    $results = array();
    while ($row = mysql_fetch_assoc($res)) {
        $results[] = $row;
    }
    echo json_encode($results);
    exit();
}
else if (isset($_POST['rapid_add_inspection'])) {
    $project_code = $_POST['project_code'];
    $panel = $_POST['panel'];
    $parallel = $_POST['parallel'];
    $card_num_prefix = $_POST['card_num_prefix'];
    $card_num = $_POST['card_num'];
    $num_inspected = intval($_POST['num_inspected']);
    $num_rejected = intval($_POST['num_rejected']);
    $note = mysql_real_escape_string($_POST['note']);
    $user_id = $_POST['user_id'];

    mysql_query("INSERT INTO parallels_rapid_inspections
        SET
            project_code='{$project_code}',
            panel='{$panel}',
            parallel='{$parallel}',
            card_num_prefix='{$card_num_prefix}',
            card_num='{$card_num}',
            num_inspected='{$num_inspected}',
            num_rejected='{$num_rejected}',
            note='{$note}',
            user_id='{$user_id}'
            ");

    echo json_encode(mysql_insert_id());
    exit();
}
else if (isset($_POST['mass_approve_parallel_subset'])) {
    $parallelSubsetsT = new ParallelSubsets();
    $parallel_subset = $parallelSubsetsT->fetchById(intval($_POST['parallel_subset_id']));
    $user_id = intval($_POST['user_id']);
    $response = array(
        'error' => 0,
        'error_message' => ''
    );
    if ($parallel_subset) {
        $project = $parallel_subset->fetchProject();
        $parallel_type_name = $parallel_subset->fetchParallelType()->name;
        foreach ($parallel_subset->fetchParallelCards() as $parallel_card) {
            $parallel_card->setup_completion_stats($parallel_subset);
            if ($parallel_card->num_required > 0 && !$parallel_card->is_complete) {
                $num_to_approve = $parallel_card->num_required - $parallel_card->num_approved;
                if ($num_to_approve > 0) {
                    $card = $parallel_card->fetchCard(false);
                    $card_num = $card->getCardNumber($parallel_card->plate_number);
                    $card_num_prefix = Card::getCardNumberPrefix($card_num);
                    $card_num_suffix = Card::getCardNumberSuffix($card_num);
                    $panel = $parallel_card->assembly_panel_code.$parallel_card->plate_number;

                    mysql_query("INSERT INTO parallels_rapid_inspections
                        SET
                            project_code='{$project->code}',
                            panel='{$panel}',
                            parallel='{$parallel_type_name}',
                            card_num_prefix='{$card_num_prefix}',
                            card_num='{$card_num_suffix}',
                            num_inspected='{$num_to_approve}',
                            num_rejected='0',
                            note='',
                            user_id='{$user_id}'
                            ");
                }
            }
        }
    }
    else {
        $response['error'] = 1;
        $response['error_message'] = 'Parallel subset not found.';
    }

    echo json_encode($response);
    exit();
}
else if (isset($_POST['delete_rapid_inspection'])) {
    $id = $_POST['delete_rapid_inspection'];
    $response = array(
        'error' => 0,
        'error_message' => ''
    );
    $res = mysql_query("SELECT * FROM parallels_rapid_inspections WHERE id={$id}");

    if ($row = mysql_fetch_assoc($res)) {
        if ($row['processed']) {
            $response['error'] = 1;
            $response['error_message'] = 'Rapid inspection has already been processed. It cannot be deleted.';
        }
        else {
            mysql_query("DELETE FROM parallels_rapid_inspections WHERE id={$id}");
        }
    }
    else {
        $response['error'] = 1;
        $response['error_message'] = 'Rapid inspection could not be found.';
    }

    echo json_encode($response);
    exit();
}
else if (isset($_POST['are_rapid_inspections_processed'])) {
    $res = mysql_query("SELECT id
        FROM parallels_rapid_inspections
        WHERE
            processed = 1
            AND id IN(" . implode(',', array_map('intval', $_POST['are_rapid_inspections_processed'])) . ")");
    $processed = array();
    while ($row = mysql_fetch_assoc($res)) {
        $processed[] = $row['id'];
    }
    echo json_encode($processed);
    exit();
}
else if (isset($_GET['get_number_required'])) {
    $project_code = $_GET['project_code'];
    $panel = $_GET['panel'];
    $parallel = $_GET['parallel'];
    $card_num_prefix = $_GET['card_num_prefix'];
    $card_num = $_GET['card_num'];

    $res = mysql_query("SELECT pc.override_num_parallels, psu.num_parallels
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
        INNER JOIN parallel_types pt ON psu.parallel_type_id = pt.id
        INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
        INNER JOIN card_panels cp ON pc.card_id = cp.card_id
        INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
        WHERE
            pr.code='{$project_code}'
            AND CONCAT(pc.assembly_panel_code, pc.plate_number) = '{$panel}'
            AND pt.name = '{$parallel}'
            AND psu.card_number_prefix = '{$card_num_prefix}'
            AND cs.card_number = '{$card_num_prefix}-{$card_num}'
        LIMIT 1");

    $row = mysql_fetch_assoc($res);
    $num_required = '';

    if ($row) {
        if ($row['override_num_parallels']) {
            $num_required = $row['override_num_parallels'];
        }
        else {
            $num_required = $row['num_parallels'];
        }
    }

    echo json_encode($num_required);
    exit();
}
