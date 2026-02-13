<?php

function getLicensorPDFPath(SubsetPanel $subsetPanel,
                            Subset      $subset,
                            Card        $card,
                            Project     $project,
                                        $side,
                                        $debug)
{
    if ($subsetPanel->panel_code === 'A') {
        $fileName = "{$project->code}_{$card->topps_card_id}_{$side}.pdf.pdf";
    } else {
        $fileName = "{$project->code}_{$card->topps_card_id}{$subsetPanel->panel_code}_{$side}.pdf.pdf";
    }

    $commonFolder = $project->code . '\\' . $project->code . '_Licensors\\' . $subset->rampage_name . '\lic_1\\';
    $baseProductionFolder = '\\\\192.168.14.202\main\t\topps\CARDS\\';
    $baseArchiveFolder = '\\\\192.168.14.49\Topps\CARDS\\' . projectCodeToYearFolder($project->code) . '_CARDS\\';
    $productionFullPath = $baseProductionFolder . $commonFolder . $fileName;
    $archiveFullPath = $baseArchiveFolder . $commonFolder . $fileName;
    $licensorPath = null;

    if (file_exists($productionFullPath)) {
        $licensorPath = $productionFullPath;
    } else if (file_exists($archiveFullPath)) {
        $licensorPath = $archiveFullPath;
    }

    if ($debug && !$licensorPath) {
        echo "<pre>";
        print_r(array(
            'prod' => $productionFullPath,
            'arch' => $archiveFullPath,
        ));
        echo "</pre>";
    }

    return $licensorPath;
}

function projectCodeToYearFolder($projectCode)
{
    $firstTwo = substr($projectCode, 0, 2);
    return "20{$firstTwo}";
}
