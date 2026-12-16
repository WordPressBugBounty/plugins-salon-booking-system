<?php

class SLN_Service_Sms
{
    const MAX_LENGTH = 160;

    private $plugin;
    private $exception;

    public function __construct(SLN_Plugin $plugin)
    {
        $this->plugin = $plugin;
    }

    public function send($number, $message, $sms_prefix = '')
    {
        try {
            $provider = SLN_Enum_SmsProvider::getService(
                $this->plugin->getSettings()->get('sms_provider'),
                $this->plugin
            );
            $provider->send($number, trim(self::plainText($message)), $sms_prefix);
        } catch (Exception $e) {
            $this->exception = $e;
        }
    }

    public function hasError()
    {
        return isset($this->exception);
    }

    public function getError()
    {
        return $this->getException()->getMessage();
    }

    /**
     * @return Exception
     */
    public function getException()
    {
        return $this->exception;
    }

    public function clearError()
    {
        $this->exception = null;
    }

    /**
     * Send a test with details that may not be saved yet.
     *
     * @param string $number
     * @param string $message
     * @param array  $details setting key => value typed in the form; other keys are ignored
     * @return bool
     */
    public function sendTest($number, $message, array $details)
    {
        $keys = array('sms_provider', 'sms_account', 'sms_password', 'sms_prefix', 'sms_from', 'sms_trunk_prefix', 'whatsapp_enabled');
        foreach (array_keys(SLN_Enum_SmsProvider::toArray()) as $key) {
            $keys = array_merge($keys, SLN_Enum_SmsProvider::getService($key, $this->plugin)->getFields());
        }
        $typed = array();
        foreach ($keys as $key) {
            if (isset($details[$key]) && is_scalar($details[$key])) {
                // The same clean-up the settings page does before saving.
                $typed[$key] = trim(stripcslashes((string) $details[$key]));
            }
        }

        $override = function ($value, $key) use ($typed) {
            return array_key_exists($key, $typed) ? $typed[$key] : $value;
        };
        // In test mode the message is an email: tell when it could not be sent.
        $mailFailed = function ($error) {
            $this->exception = new Exception($error->get_error_message());
        };

        $this->clearError();
        add_filter('sln.settings.get', $override, 1000, 2);
        add_action('wp_mail_failed', $mailFailed);
        try {
            $this->send($number, $message);
        } finally {
            remove_filter('sln.settings.get', $override, 1000);
            remove_action('wp_mail_failed', $mailFailed);
        }

        return !$this->hasError();
    }

    /**
     * Saved texts hold HTML codes (&#039; for an apostrophe): a phone shows them as they are.
     *
     * @param string $text
     * @return string
     */
    public static function plainText($text)
    {
        return html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Final text of a message: plain text, without accents when the option is on,
     * and not longer than 160 characters.
     *
     * @param string $message
     * @param bool   $cut false for texts that end with a link or a code
     * @return string
     */
    public static function prepareText($message, $cut = true)
    {
        $ascii = SLN_Plugin::getInstance()->getSettings()->get('sms_ascii_mode');
        $message = trim(str_replace("\r\n", "\n", self::plainText($message)));
        if ($ascii) {
            $message = remove_accents($message);
        }
        if ($cut && mb_strlen($message, 'UTF-8') > self::MAX_LENGTH) {
            $more = self::plainText(__('...more details in the email confirmation', 'salon-booking-system'));
            $more = $ascii ? remove_accents($more) : $more;
            $message = mb_substr($message, 0, self::MAX_LENGTH - 1 - mb_strlen($more, 'UTF-8'), 'UTF-8') . $more;
        }

        return $message;
    }
}
