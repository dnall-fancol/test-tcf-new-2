<?php

/**
 * @property int $id
 * @property int $notification_id unique
 * @property string $created_at
 * @property string $serialized_email BLOB
 */
class NotificationSerializedEmail
    extends Zend_Db_Table_Row_Abstract
    implements NotificationSenderInterface
{
    public function send()
    {
        if (!class_exists('Zend_Mail')) {
            require_once('Zend/Mail.php');
            require_once('Zend/Mail/Transport/Smtp.php');
        }

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        /**
         * @var Zend_Mail $unSerMail
         */
        $unSerMail = unserialize($this->serialized_email);
        //echo "Unserialized type: " . get_class($unSerMail) . "<br/>";
        $unSerMail->send();
    }
}
