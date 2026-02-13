<?php

$dir = "../libs/phpseclib-2.0";

$composer = json_decode(file_get_contents("$dir/composer.json"), 1);
    $namespaces = $composer['autoload']['psr-4'];

    // Foreach namespace specified in the composer, load the given classes
    foreach ($namespaces as $namespace => $classpaths) {
        if (!is_array($classpaths)) {
            $classpaths = array($classpaths);
        }
        spl_autoload_register(function ($classname) use ($namespace, $classpaths, $dir) {
            // Check if the namespace matches the class we are looking for
            if (preg_match("#^".preg_quote($namespace)."#", $classname)) {
                // Remove the namespace from the file path since it's psr4
                $classname = str_replace($namespace, "", $classname);
                $filename = preg_replace("#\\\\#", "/", $classname).".php";
                foreach ($classpaths as $classpath) {
                    $fullpath = $dir."/".$classpath."/$filename";
                    if (file_exists($fullpath)) {
                        include_once $fullpath;
                    }
                }
            }
        });
    }

use phpseclib\Net\SFTP;

class stageXMPieSftp
{
    private $xmpieCloudServer = "fanaticssftp.xmpiecloud.com";
    private $xmpieCloudUser = "fanatics-sftp";
    private $xmpieCloudPass = "kofl?iV4cdhvR3hoTtRo";

    private $sftp = null;
    private $firstTime = true;

    private function getConnection() {

        if ($this->firstTime) {
            $this->sftp = new SFTP($this->xmpieCloudServer);       
            $this->firstTime = false;
        } 
        
        if (!$this->sftp->isConnected()) {              
            if (!$this->sftp->login($this->xmpieCloudUser, $this->xmpieCloudPass)) {                
                throw new Exception("XMPie cloud Login failed.");
            }
        }
    }
      
    public function scandir($directory) {
       
        $this->getConnection();

        $fileList = $this->sftp->nlist($directory);
        
        return $fileList;
    }
    
    public function file_exists($path) {

        $this->getConnection();

        $file = $this->sftp->file_exists($path);        

        return $file;
    }

    public function getFileLastModifiedDate($path) {

        $this->getConnection();

        $fileDetails = $this->sftp->stat($path);        

        if ($fileDetails !== false) {                        
            return date('Y-m-d H:i:s', $fileDetails['mtime']);            
        } else {
            return "File not found or unable to retrieve details";
        }
    }

    public function disconnect() {
        $this->sftp->disconnect();
        $this->firstTime = true;
        unset($this->sftp);
    }
}
