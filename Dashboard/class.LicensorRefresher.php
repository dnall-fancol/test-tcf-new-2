<?php

require_once('../includes/config.inc.php');

class LicensorRefresher {
    public $licensor_image_name = null;
    public $licensor_file_name = null;

    public function __construct($licensor_image_name) {
        $this->licensor_image_name = $licensor_image_name;
        $this->get_licensor_file_name();
        $this->refresh();
    }

    protected function get_licensor_file_name() {
        $licensor_image_name_no_ext = $this->remove_extension($this->licensor_image_name);
        $licensor_image_name_no_ext = $this->remove_version($licensor_image_name_no_ext);
        $this->licensor_file_name = $licensor_image_name_no_ext . ".pdf.pdf";
    }

    protected function remove_version($v) {
        $v = explode("_", $v);
        foreach($v as $k=>$s) {
            if(substr($s, 0, 1) === 'V') {
                unset($v[$k]);
            }
        }
        return implode("_", $v);
    }

    protected function remove_extension($v) {
        $v = explode(".", $v);
        array_pop($v);
        return implode(".", $v); // put it back together with . just incase the name also has a . ^_^
    }

    public function refresh($specific_version = null) {
        $url = "http://toppslicensor.rex3.com:61522/createlicimages.asp?file={$this->licensor_file_name}";

        if($specific_version)
            $url .= "&licnumber={$specific_version}";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $str = curl_exec($ch);
        curl_close($ch);
        //echo $str;
    }
}

if(isset($_REQUEST) && isset($_REQUEST['ajax'])) {
    if(isset($_REQUEST['refresh_image'])) {
        $lr = new LicensorRefresher($_REQUEST['refresh_image']);
    }
}

?>