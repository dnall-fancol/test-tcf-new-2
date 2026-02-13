<div>
    <form action="index.php?view=JobJacketKickbacks" method="post">
        <div>
            <?php
            $estStartDefault = date('Y-m-d', strtotime('yesterday'));
            ?>
            <label for="estimate_start">Estimate Start</label>
            <input type="date" name="settings[estimate_start]" id="estimate_start"
                   value="<?php echo $estStartDefault; ?>">
        </div>
        <div>
            <?php
            $estEndDefault = date('Y-m-d', strtotime('now'));
            ?>
            <label for="estimate_end">Estimate End</label>
            <input type="date" name="settings[estimate_end]" id="estimate_end" value="<?php echo $estEndDefault; ?>">
        </div>
        <div>
            <label for="from_department">From Department</label>
            <select name="settings[from_department]" id="from_department">
                <?php
                require_once('../includes/class.Departments.php');
                $departmentsT = new Departments();
                $allDepartments = $departmentsT->fetchAllDepartments('name');

                foreach ($allDepartments as $department) {
                    echo "<option value='{$department->name}'>{$department->name}</option>";
                }
                ?>
            </select>
        </div>
        <div>
            <label for="to_department">To Department</label>
            <select name="settings[to_department]" id="to_department">
                <?php
                foreach ($allDepartments as $department) {
                    echo "<option value='{$department->name}'>{$department->name}</option>";
                }
                ?>
            </select>
        </div>
        <div style="margin-top: 20px;">
            <input type="hidden" name="generator" value="RRDJobJacketKickbacksGenerator">
            <input type="submit" value="Request Job Jacket Kickbacks Report" name="requestReport">
        </div>
    </form>
</div>