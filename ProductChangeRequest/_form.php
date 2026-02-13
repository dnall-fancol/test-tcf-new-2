<?php
/**
 * @var PCRRequest $request
 */
?>
<form name="form" id="form" action="requestHelper.php" method="post">
    <table class="pcr_layout">
        <tbody>
        <tr>
            <td><label>Project</label></td>
            <td><label>Component(s)</label></td>
            <?php if ($request->id) { ?>
                <td><label>ID</label></td>
            <?php } ?>
        </tr>
        <tr>
            <td>
                <?php if (isset($useDivisionProjectSelectFilter, $allProjectDivisions)
                    && $useDivisionProjectSelectFilter
                    && count($allProjectDivisions)) { ?>
                    <select name="project_division_id"
                            id="project_division_id"
                            class="division_project_select_filter"
                            data-dpsf-for="project_id">
                        <option value="">All Divisions</option>
                        <?php
                        foreach ($allProjectDivisions as $allProjectDivision) {
                            echo "<option  value='{$allProjectDivision->name}'>{$allProjectDivision->name}</option>";
                        }
                        ?>
                    </select>
                    <br/>
                <?php } ?>

                <select name="project_id" id="project_id" style="max-width: 275px;">
                    <option value="">Project</option>
                    <?php
                    foreach ($allProjects as $allProject) {
                        $sel = ($request->project_id == $allProject->id) ? 'selected="selected"' : '';
                        $allProjSelText = $allProject->code;
                        $allProjDistType = detectProjectDistributionType($allProject);

                        if ($allProjDistType->name === 'TEL Unstaged' || $allProjDistType->name === 'TEL') {
                            if ($allProject->name) {
                                $allProjSelText .= " - " . $allProject->name;
                            }

                            $allProjSelText .= " ($allProjDistType->name)";
                        }

                        echo '<option ' . $sel . ' value="' . $allProject->id . '">' . $allProjSelText . '</option>';
                    }
                    ?>
                </select>
            </td>
            <td class="subset_ids_wrap">
                <select name="subset_ids[]" id="subset_ids" multiple>
                    <optgroup label="Project Subsets" id="subset_ids_opt"></optgroup>
                    <optgroup label="Additional Components">
                        <?php
                        foreach ($allAdditionalSubsets as $allAdditionalSubset) {
                            if ($request->id && in_array($allAdditionalSubset->id, $request->additional_subset_ids())) {
                                $sel = 'selected="selected"';
                            } else {
                                $sel = '';
                            }
                            echo '<option ' . $sel . ' value="pcr_subset_id_' . $allAdditionalSubset->id . '">' . $allAdditionalSubset->name . '</option>';
                        }
                        ?>
                    </optgroup>
                </select>
            </td>
            <?php if ($request->id) { ?>
                <td><?php echo $request->id; ?></td>
            <?php } ?>
        </tr>
        <tr>
            <td><label>Change Type</label></td>
            <td class="other-change-type-wrap"><label>Other Change Type</label></td>
            <?php if ($request->id) { ?>
                <td>
                    <label>Submitted By</label>
                </td>
            <?php } ?>
        </tr>
        <tr>
            <td>
                <select name="change_type_id[]" id="change_type_id" multiple>
                    <option value="">Change Type</option>
                    <?php
                    foreach ($allChangeTypes as $allChangeType) {
                        $sel = ($request && $request->id && $request->hasChangeTypeId($allChangeType->id)) ? 'selected="selected"' : '';
                        echo '<option ' . $sel . ' value="' . $allChangeType->id . '">' . $allChangeType->name . '</option>';
                    }
                    ?>
                </select>
            </td>
            <td class="other-change-type-wrap">
                <input type="text" value="<?php echo $request->other_change_type_description; ?>"
                       name="other_change_type_description" id="other_change_type_description"/>
            </td>
            <?php if ($request->id) { ?>
                <td>
                    <?php
                    echo $request->created_by()->getFirstInitialLastName() . ' on ' . date('n/j/y', strtotime($request->created_at));
                    ?>
                </td>
            <?php } ?>
        </tr>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>">
                <input type="checkbox" name="urgent" id="urgent_chk"
                       value="1" <?php if ($request->urgent) echo "checked='checked'"; ?> />

                <label style="display: inline; margin-right: 20px;" for="urgent_chk">Urgent: Issue Immediately</label>

                <input type="checkbox" name="financial" id="financial_chk"
                       value="1" <?php if ($request->financial) echo "checked='checked'"; ?> />

                <label style="display: inline; margin-right: 20px;" for="financial_chk">Financial Implications</label>

                <input type="checkbox" name="for_engineering_meeting" id="for_engineering_meeting_chk"
                       value="1" <?php if ($request->for_engineering_meeting) echo "checked='checked'"; ?> />

                <label style="display: inline;" for="for_engineering_meeting_chk">For Engineering Meeting</label>
            </td>
        </tr>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>"><label>Street Date</label></td>
        </tr>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>" id="street_date_wrap">
                <?php
                if ($request->id && $request->project()->hasStreetDate()) {
                    $streetDateTime = strtotime($request->project()->street_date);

                    if ($streetDateTime) {
                        echo date('n/j/y', $streetDateTime);
                    } else {
                        echo 'Not Set';
                    }
                } else {
                    echo 'Not Set';
                }
                ?>
            </td>
        </tr>
        <tr>
            <td><label>Due Date</label></td>
            <td><label>Cut Bait Due Date</label></td>
        </tr>
        <tr>
            <td>
                <?php
                $dueOnDt = '';

                if ($request->due_on !== '0000-00-00') {
                    $dueOnTime = strtotime($request->due_on);

                    if ($dueOnTime) {
                        $dueOnDt = date('m/d/y', $dueOnTime);
                    }
                }
                ?>
                <input type="text" name="due_on" id="due_on" value="<?php echo $dueOnDt; ?>"/>
            </td>
            <td>
                <?php
                $cutBaitDueOnDt = '';

                if ($request->cut_bait_due_on !== '0000-00-00') {
                    $cutBaitDueOnTime = strtotime($request->cut_bait_due_on);

                    if ($cutBaitDueOnTime) {
                        $cutBaitDueOnDt = date('m/d/y', $cutBaitDueOnTime);
                    }
                }
                ?>
                <input type="text" name="cut_bait_due_on" id="cut_bait_due_on" value="<?php echo $cutBaitDueOnDt; ?>"/>
            </td>
        </tr>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>"><label>Business Case for Change</label></td>
        </tr>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>">
                <textarea name="business_case_for_change" id="business_case_for_change"
                          rows="10"><?php echo $request->business_case_for_change; ?></textarea>
            </td>
        </tr>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>"><label>Change Requested</label></td>
        </tr>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>">
                <textarea name="change_requested" id="change_requested"
                          rows="10"><?php echo $request->change_requested; ?></textarea>
            </td>
        </tr>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>">
                <label class="inline">Priority</label>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                <select name="priority_id" id="priority_id">
                    <?php
                    foreach ($allPriorities as $allPriority) {
                        $sel = ($request->priority_id == $allPriority->id) ? 'selected="selected"' : '';
                        echo '<option ' . $sel . ' value="' . $allPriority->id . '">' . $allPriority->name . '</option>';
                    }
                    ?>
                </select>
            </td>
        </tr>
        <?php
        $pcrStatusesT = new PCRStatuses();
        $pendingStatus = $pcrStatusesT->fetchByName('Pending');
        ?>
        <?php
        if ($request->id) {
            $approvedStatus = $pcrStatusesT->fetchByName('Approved');
            $rejectedStatus = $pcrStatusesT->fetchByName('Rejected');
            ?>
            <tr>
                <td colspan="<?php echo ($request->id) ? 3 : 2; ?>">
                    <?php if ($User->hasRole('Planning Team') || $User->hasRole('Associate Project Manager') || $User->hasRole('Topps Coordinator')) { ?>
                        <label class="inline">Status</label>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        <span class="radio-wrap"><input type="radio" name="status_id"
                                                        value="<?php echo $pendingStatus->id ?>" <?php if ($request->status_id == $pendingStatus->id) echo 'checked="checked"'; ?> /> Pending</span>
                        <span class="radio-wrap"><input type="radio" name="status_id"
                                                        value="<?php echo $approvedStatus->id ?>_nobom" <?php if ($request->status_id == $approvedStatus->id) echo 'checked="checked"'; ?> /> Approved: No BOM Change</span>
                        <span class="radio-wrap"><input type="radio" name="status_id"
                                                        value="<?php echo $approvedStatus->id ?>_bom" <?php if ($request->status_id == $approvedStatus->id) echo 'checked="checked"'; ?> /> Approved: BOM Change Required</span>
                        <span class="radio-wrap"><input type="radio" name="status_id"
                                                        value="<?php echo $rejectedStatus->id ?>" <?php if ($request->status_id == $rejectedStatus->id) echo 'checked="checked"'; ?> /> Rejected</span>
                    <?php } else { ?>
                        <input type="hidden" name="status_id" value="<?php echo $request->status_id; ?>"/>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>">
                <input type="hidden" name="user_id" value="<?php echo $User->id; ?>">
                <?php if ($request->id) { ?>
                    <input type="hidden" name="id" value="<?php echo $request->id; ?>">
                    <input type="hidden" name="created_by_user_id" value="<?php echo $request->created_by_user_id; ?>">
                    <input type="submit" name="submit" value="Save Change Request">
                <?php } else { ?>
                    <input type="hidden" name="created_by_user_id" value="<?php echo $User->id; ?>">
                    <input type="hidden" name="status_id" value="<?php echo $pendingStatus->id; ?>">
                    <input type="submit" name="submit" value="Submit Change Request">
                <?php } ?>
            </td>
        </tr>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>">
                <ul id="errors"></ul>
            </td>
        </tr>
        <tr>
            <td colspan="<?php echo ($request->id) ? 3 : 2; ?>">
                <ul id="success_messages">
                    <?php if (!empty($_REQUEST['success_messages'])) {
                        $success_messages = json_decode($_REQUEST['success_messages']);
                        foreach ($success_messages as $success_message) {
                            echo '<li>' . $success_message . '</li>';
                        }
                    } ?>
                </ul>
            </td>
        </tr>
        </tbody>
    </table>
</form>