<?php

function createExternalRequest($requestProcessor, $data, $createdBy,
                               $pollProcessor = null, $moduleKey = null,
                               $supportWorkerQueue = 0)
{
    $requestProcessor = mysql_real_escape_string($requestProcessor);
    $createdBy = mysql_real_escape_string($createdBy);
    $data = json_encode($data);
    //$data = mysql_real_escape_string($data);
    $supportWorkerQueue = (int)$supportWorkerQueue;

    if ($pollProcessor) {
        $pollProcessor = "'" . mysql_real_escape_string($pollProcessor) . "'";
    } else {
        $pollProcessor = "null";
    }

    if ($moduleKey) {
        $moduleKey = "'" . mysql_real_escape_string($moduleKey) . "'";
    } else {
        $moduleKey = "null";
    }

    mysql_query("INSERT INTO external_requests 
                    (processor_request, data_request, created_at, created_by, processor_poll, module_key, support_worker_queue) 
                    VALUES ('{$requestProcessor}', '{$data}', now(), '{$createdBy}', {$pollProcessor}, {$moduleKey}, '{$supportWorkerQueue}')");

    if (mysql_error()) {
        throw new Exception("ERQ Create Error: " . mysql_error());
    }

    return mysql_insert_id();
}
