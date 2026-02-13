<?php
require_once('class.ProjectSticker.php');
require_once('class.ProjectEffects.php');

class FileFolderLabel extends ProjectSticker {
    /**
     * @param $project Project
     */
    public function __construct($project) {
        parent::__construct();
        $this->project = $project;
        $this->getTDSProjectColors();
    }

    public function get_manager_name($manager_ident) {
        if ($manager = $this->project->get_manager($manager_ident)) {
            return $manager->getFirstInitialLastName();
        }

        return 'N/A';
    }

    public function getStickerPDFEntry($pdf) {
        $project_code = $this->project->code;
        $project_name = $this->getProjectName();
        $pace_job = $this->project->getPaceJob();
        $job_number = ($pace_job) ? $pace_job->job_number : 'N/A';
        $retouch_vendor = $this->project->get_retouch_vendor();
        $retouch_vendor_name = ($retouch_vendor) ? $retouch_vendor->company : 'N/A';
        $apm_name = $this->get_manager_name('associate_project_manager');
        $editor_name = $this->get_manager_name('subject_list_editor');
        $art_director_name = $this->get_manager_name('art_director');
        $designer_name = $this->get_manager_name('lead_designer');
        $mastered_by_name = $this->get_manager_name('mastered_by');
        $production_assistant_name = $this->get_manager_name('production_assistant');
        $abm_name = $this->get_manager_name('assistant_brand_manager');
        $image_effect = $this->project->getEffectsDisplayStr();

        $projectEffectsT = new ProjectEffects();
        $project_effects = $projectEffectsT->fetchByProjectId($this->project->id);
        if (count($project_effects)) {
            $image_effect .= ' - ';
            $project_effect_names = array();
            foreach($project_effects as $project_effect) {
                $project_effect_names[] = $project_effect->name;
            }
            $image_effect .= implode(' / ', $project_effect_names);
        }

        $pdf->SetTextColorArray($this->hex2rgb($this->getTextColor()));

        $pdf->SetFont('freesans', '', 16);

        $apm_name_disp = $apm_name;
        if(strlen($apm_name_disp) > 13) {
            $apm_name_disp = substr($apm_name_disp, 0, 13).'..';
        }

        $html = "
            Job#: {$job_number}&nbsp;&nbsp;&nbsp;&nbsp;Proj. Code: {$project_code}&nbsp;&nbsp;&nbsp;&nbsp;{$project_name}
            <br/>
            <br/>
            <table>
                <tr>
                    <td align=\"right\">APM:&nbsp;&nbsp;&nbsp;</td>
                    <td>{$apm_name_disp}</td>
                    <td style=\"width: 30px;\"></td>
                    <td align=\"right\">Retoucher:&nbsp;&nbsp;&nbsp;</td>
                    <td>{$retouch_vendor_name}</td>
                </tr>
                <tr>
                    <td align=\"right\">Editor:&nbsp;&nbsp;&nbsp;</td>
                    <td>{$editor_name}</td>
                    <td style=\"width: 30px;\"></td>
                    <td align=\"right\">ABM:&nbsp;&nbsp;&nbsp;</td>
                    <td>{$abm_name}</td>
                </tr>
                <tr>
                    <td align=\"right\">Art Director:&nbsp;&nbsp;&nbsp;</td>
                    <td>{$art_director_name}</td>
                    <td style=\"width: 30px;\"></td>
                    <td align=\"right\">Prod. Asst.:&nbsp;&nbsp;&nbsp;</td>
                    <td>{$production_assistant_name}</td>
                </tr>
                <tr>
                    <td align=\"right\">Designer:&nbsp;&nbsp;&nbsp;</td>
                    <td>{$designer_name}</td>
                    <td style=\"width: 30px;\"></td>
                    <td align=\"right\">Image Effect:&nbsp;&nbsp;&nbsp;</td>
                    <td>{$image_effect}</td>
                </tr>
                <tr>
                    <td align=\"right\">Mastered By:&nbsp;&nbsp;&nbsp;</td>
                    <td>{$mastered_by_name}</td>
                    <td style=\"width: 30px;\"></td>
                    <td></td>
                </tr>
            </table>
        ";

        $pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);
    }
}
