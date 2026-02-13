<?php

class ImageReportDebug
{
    protected static $handler;
    public static $debugLogName;
    public static $suffixName;

    public static function log($msg)
    {
        if (!self::$handler) {
            self::setupHandler();
        }

        list($sec, $usec) = explode('.', microtime(true));
        fwrite(self::$handler, date('Y-m-d H:i:s.', $sec) . $usec . ': ' . $msg . "\n");
    }

    protected static function setupHandler()
    {
        $dt = date("Y_m_d");
        $suffix = self::$suffixName;
        $logName = "_log_imageReportDebug_{$dt}_{$suffix}.txt";
        $logFolder = "logs\\image_report_debug\\";
        $logPath = PATH_APPLICATION_BASE . $logFolder . $logName;
        self::$debugLogName = $logName;
        self::$handler = fopen($logPath, 'a+');
    }
}
