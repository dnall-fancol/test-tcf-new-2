<?php

function quickPostTrackJobBags($url, $fields = array())
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $server_output = curl_exec($ch);
    curl_close($ch);
    return $server_output;
}

function trackJobBagsCreateNote($bagInfo)
{
    $noteTDSIdent = array('Cur.Loc.:', 'Department:');
    $noteTDS = 'Cur.Loc.: ' . $bagInfo['location'];

    if (!empty($bagInfo['created_at'])) {
        $createdAtTime = strtotime($bagInfo['created_at']);

        if ($createdAtTime) {
            $noteTDS .= ' ' . date('m/d/y', $createdAtTime);
        }
    }

    $paceJobsT = new PaceJobs();
    $paceJobPartsT = new PaceJobParts();
    $tdsRowsT = new ToppsDailyScheduleRows();

    $paceJob = $paceJobsT->fetchRowByJobNumber($bagInfo['job']);

    if (!$paceJob) {
        throw new Exception('Pace job not found (trackJobBags): ' . $bagInfo['job'] . '.');
    }

    $paceJobPart = $paceJobPartsT->fetchByPaceJobAndJobPart($paceJob->id, $bagInfo['jobPart']);

    $board_number = null;
    $subset_id = null;
    $imposition_id = null;

    if ($paceJobPart) {
        if ($paceJobPart->imposition_id) {
            $imposition_id = $paceJobPart->imposition_id;
        }

        if ($paceJobPart->subset_id) {
            $subset_id = $paceJobPart->subset_id;
        }

        if ($paceJobPart->board_number) {
            $board_number = $paceJobPart->board_number;
        }
    }

    if ($imposition_id) {
        $tdsRow = $tdsRowsT->fetchByGroup($paceJob->project_id, null, $imposition_id, null, null);
    } else if ($board_number) {
        $tdsRow = $tdsRowsT->fetchByGroup($paceJob->project_id, null, null, null, $board_number);
    } else if ($subset_id) {
        $tdsRow = $tdsRowsT->fetchByGroup($paceJob->project_id, $subset_id);
    } else {
        // If we can't find the group information from the pace job parts system, try using the job part cell on the TDS.
        $tdsRow = $tdsRowsT->findByJobPartNumberInCell($paceJob->project_id, $bagInfo['jobPart']);
    }

    if (!$tdsRow) {
        throw new Exception("No tds row exists for job part (trackJobBags): " . $bagInfo['job'] . ':' . $bagInfo['jobPart'] . '.');
    }

    $tdsColumnsT = new ToppsDailyScheduleColumns();
    $columnName = ($bagInfo['side'] === 'FR') ? 'front' : 'back';

    if ($tdsColumn = $tdsColumnsT->fetchByName($columnName)) {
        if ($tdsCell = $tdsRow->getCellByColumn($tdsColumn)) {
            $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();
            $usersT = new Users();

            $userAction = $usersT->fetchByUserName('not_assigned');

            $newNoteId = $tdsCellPartsUserClass->insertNoteFor(
                $tdsRow,
                $columnName,
                $userAction->id,
                $noteTDS,
                '0000EE',
                $noteTDSIdent,
                true
            );

            if ($newNoteId) {
                return $newNoteId;
            } else {
                throw new Exception('Unable to add new note.');
            }
        }
    }
}

function getLatestTrackJobBagNote($projectId, $subsetId, $boardNumber, $side)
{
    $side = strtoupper($side);

    if (!strlen($side)) {
        return null;
    }

    $tdsRowsT = new ToppsDailyScheduleRows();
    $tdsColumnsT = new ToppsDailyScheduleColumns();
    $columnName = ($side[0] === 'F') ? 'front' : 'back';

    if ($boardNumber) {
        $tdsRow = $tdsRowsT->fetchByGroup($projectId, null, null, null, $boardNumber);
    } else {
        $tdsRow = $tdsRowsT->fetchByGroup($projectId, $subsetId);
    }

    if (!$tdsRow) {
        return null;
    }

    $tdsColumn = $tdsColumnsT->fetchByName($columnName);

    if (!$tdsColumn) {
        return null;
    }

    $tdsCell = $tdsRow->getCellByColumn($tdsColumn);

    if (!$tdsCell) {
        return null;
    }

    $lastCells = $tdsCell->getUserNotesMatchesPos('Cur.Loc.');

    if (count($lastCells)) {
        return $lastCells[0]->value;
    } else {
        return null;
    }
}
