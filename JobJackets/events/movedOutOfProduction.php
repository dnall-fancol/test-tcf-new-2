<?php

function movedOutOfProduction(JobJacket $jobJacket)
{
    $tdsRow = $jobJacket->getTDSRow();

    if ($tdsRow) {
        $tdsColumnsClass = new ToppsDailyScheduleColumns();
        $columnSide = null;

        if ($jobJacket->card_panel_side === 'F') {
            $columnSide = $tdsColumnsClass->fetchByName('front');
        } else if ($jobJacket->card_panel_side === 'B') {
            $columnSide = $tdsColumnsClass->fetchByName('back');
        }

        if ($columnSide) {
            $tdsRow->hideAllUserNotesForColumn($columnSide, 68,
                false, array(), 'ba3740');
        }
    }
}
