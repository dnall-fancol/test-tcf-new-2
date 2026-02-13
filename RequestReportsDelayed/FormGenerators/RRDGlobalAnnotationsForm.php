<div>
    <form action="index.php?view=GlobalAnnotations" method="post">
        <div>
            <?php
            $estStartDefault = date('Y-m-d', strtotime('last week monday'));
            ?>
            <label for="start">Start</label>
            <input type="date" name="settings[start]" id="start"
                   value="<?php echo $estStartDefault; ?>">
        </div>
        <div>
            <?php
            $estEndDefault = date('Y-m-d', strtotime('last week sunday'));
            ?>
            <label for="end">End</label>
            <input type="date" name="settings[end]" id="end" value="<?php echo $estEndDefault; ?>">
        </div>
        <div style="margin-top: 20px;">
            <input type="hidden" name="generator" value="RRDGlobalAnnotationsGenerator">
            <input type="submit" value="Request Global Annotations Report" name="requestReport">
        </div>
    </form>
</div>