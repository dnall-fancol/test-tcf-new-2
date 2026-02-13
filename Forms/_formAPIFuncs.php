<?php

function formAPIError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}
