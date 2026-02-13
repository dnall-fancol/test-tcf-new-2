<?php
/*****************************
 * Dan Nall
 * 2011-02-14
 * loops through an array of tasks and runs them in sequential order
*****************************/

//insert each task into an array
//to run a task more often, insert it more than once
$scheduledTasks = array(
    "../DataTools/syncCardVariables.php",
    "../DataTools/syncCardVariablesWithDataRepository.php"
);

//file path/name to log info
$logFileName = "./scheduledTaskLog.txt";

//loop through tasks
foreach ($scheduledTasks as $scheduledTask)
{
    //catch and log errors to make sure each runs even if errors in previous scripts
    try
    {
        file_put_contents($logFileName, date("[d-M-Y H:I:S] ") . "STARTING TASK: " . $scheduledTask . ' '. memory_get_peak_usage(true) . "\n", FILE_APPEND);

        //set some defaults (per file in case previous files override)
        error_reporting(0);
        set_time_limit(0);
        ini_set("memory_limit", "1G");
        ini_set("max_execution_time", "0");

        //run the file
        include($scheduledTask);

        file_put_contents($logFileName, date("[d-M-Y H:I:S] ") . "TASK COMPLETE: " . $scheduledTask . ' '. memory_get_peak_usage(true) . "\n", FILE_APPEND);
    }
    catch (Exception $e)
    {
        //log the message
        //main log will log full exception with backtrace
        file_put_contents($logFileName, date("[d-M-Y H:I:S] ") . $e->getMessage() . "\n", FILE_APPEND);
    }
}
