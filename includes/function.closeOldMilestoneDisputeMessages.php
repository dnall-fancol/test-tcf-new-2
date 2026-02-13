<?php
function closeOldMilestoneDisputeMessages() {
    mysql_query("UPDATE messages
    SET is_addressed=1, addressed_by_id=68, addressed_date=NOW()
    WHERE message_type_id=8 AND is_addressed=0 AND date_added < CURDATE() - INTERVAL 30 day");
}
