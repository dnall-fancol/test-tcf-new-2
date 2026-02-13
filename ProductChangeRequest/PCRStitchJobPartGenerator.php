<?php

class PCRStitchJobPartGenerator
{
    private $PCRStitchJobPart;

    public function __construct(PCRStitchJobPart $PCRStitchJobPart)
    {
        $this->PCRStitchJobPart = $PCRStitchJobPart;
    }

    public function generate(TCPDF $pdf, $pageDimensions)
    {
        $pdf->AddPage('PORTRAIT', $pageDimensions);
        $pdf->writeHTML($this->buildPageHTML(), true);
    }

    private function buildPageHTML()
    {
        $request = $this->PCRStitchJobPart->pcr_request();

        $html = "
            <div>
                <h5>Product Change Request ID: {$request->id}</h5>
            ";

        if ($request->urgent) {
            $html .= "<p>
                    <img src=\"../images/urgent.png\" style=\"width: 20px;\"/>
                    This request is urgent.
                </p>";
        }

        if ($request->financial) {
            $html .= "<p>
                    <img src=\"../images/urgent.png\" style=\"width: 20px;\"/>
                    This request has financial implications.
                </p>";
        }

        $html .= "<div>";

        $html .= "<table>
                    <tbody>
                    <tr>
                        <td><label>Project</label></td>
                        <td><label>Change Type</label></td>
                        <td><label>Priority</label></td>
                        <td><label>Submitted By</label></td>";

        $html .= "
                    </tr>
                    <tr>
                        <td>";

        $project = $request->project();
        $allProjDistType = detectProjectDistributionType($project);
        $html .= $project->code;
        $html .= "<br/>";
        $html .= $allProjDistType->name;

        if ($allProjDistType->name === 'TEL Unstaged' || $allProjDistType->name === 'TEL') {
            $html .= "<br/>";
            $html .= $project->name;
        }

        $html .= "</td>";
        $html .= "<td>";
        $html .= implode(", ", $request->getChangeTypeNames());

        if ($request->hasChangeTypeName('Other')) {
            $html .= ': ' . $request->other_change_type_description;
        }

        $html .= "</td>";
        $html .= "<td>";
        $html .= $request->priority()->name;
        $html .= "</td>";
        $html .= "<td>";
        $html .= $request->created_by()->getFirstInitialLastName();
        $html .= "</td>";

        $html .= "</tr>";
        $html .= "<tr><td></td></tr>";
        $html .= "<tr>";
        $html .= "<td><label>Status</label></td>
                        <td><label>Created On</label></td>
                        <td><label>Due On</label></td>";

        if ($request->project()->hasStreetDate()) {
            $html .= "<td><label>Street Date</label></td>";
        }
        $html .= "</tr>";

        $html .= "<tr>";
        $html .= "<td>";
        $html .= $request->status()->name;
        $html .= " by ";
        $html .= $request->status_last_updated_by()->getFirstInitialLastName();
        $html .= "</td>";
        $html .= "<td>";
        $html .= date('n/j/y', strtotime($request->created_at));
        $html .= "</td>";
        $html .= "<td>";

        if ($request->due_on != '0000-00-00') {
            $html .= date('n/j/y', strtotime($request->due_on));
        }

        $html .= "</td>";

        if ($request->project()->hasStreetDate()) {
            $html .= "<td>";
            $html .= date('n/j/y', strtotime($request->project()->street_date));
            $html .= "</td>";
        }
        $html .= "</tr>";

        $html .= "
                    </tbody>
                </table>";


        $html .= "<br/><br/>
                <table>
                    <tbody>
                    <tr>
                        <td>Component(s)</td>
                    </tr>
                    <tr>
                        <td>";

        $subsetNames = array();

        foreach ($request->subsets() as $subset) {
            $subsetNames[] = $subset->name;
        }

        $html .= implode(', ', $subsetNames);
        $html .= "
                    </td>
                </tr>
                </tbody>
            </table>
            <br/><br/>
            <table>
                <tbody>
                <tr>
                    <td><label>Business Case for Change</label></td>
                </tr>
                <tr>
            <td>";
        $html .= nl2br($request->business_case_for_change);
        $html .= "</td>
                    </tr>
                    </tbody>
                </table>
                <br/><br/>
                <table>
                    <tbody>
                    <tr>
                        <td><label>Change Requested</label></td>
                    </tr>
                    <tr>
                        <td>";

        $html .= nl2br($request->change_requested);

        $html .= "</td>
                    </tr>
                    </tbody>
                </table>
            </div>
            </div>
        ";

        return $html;
    }

    public static function getGenerateFolderPath()
    {
        if (TCF_APP_ENV === 'PROD') {
            $folder = '\\\\192.168.14.149\Dev_storage$\LiveAppStorage\Topps\CardFactory\PCRStitch\generate\\';
        } else {
            $folder = '\\\\192.168.14.149\Dev_storage$\LiveAppStorage_dev\T\Topps\CardFactory\PCRStitch\generate\\';
        }

        return $folder;
    }
}
