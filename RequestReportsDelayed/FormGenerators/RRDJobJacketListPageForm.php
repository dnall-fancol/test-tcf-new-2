<div>
    <?php if (!empty($_GET['showQueuedMessage'])) { ?>
        <p style="color: #ea0000; font-weight: bold;">
            Your report has been queued for processing.
            You will receive an email when complete.
        </p>

        <p>
            A history of previous reports is below.
        </p>
    <?php } else { ?>
        <p>This report can only be generated from the Job Jacket list page.</p>
    <?php } ?>
</div>