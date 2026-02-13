<?php

/**
 * @param Project $project
 * @return PCRDistributionType|null
 */
function detectProjectDistributionType(Project $project)
{
    $distType = null;
    $overridesT = new PCRProjectDistributionOverrides();
    $override = $overridesT->fetchByProjectId($project->id);

    if ($override) {
        $distType = $override->distributionType();
    }

    if (!$distType) {
        $distTypesT = new PCRDistributionTypes();
        $projectDivision = $project->getProjectDivision();

        if (!$projectDivision || $projectDivision->name === 'NASE') {
            $distType = $distTypesT->fetchByName('NASE');
        } else if ($projectDivision->name === 'TEL') {
            if (strpos($project->code, 'T') === 0) {
                $distType = $distTypesT->fetchByName('TEL Unstaged');
            } else {
                $distType = $distTypesT->fetchByName('TEL');
            }
        } else {
            $distType = $distTypesT->fetchByName('NASE');
        }
    }

    return $distType;
}
