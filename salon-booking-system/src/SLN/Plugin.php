<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
class SLN_Plugin
{
    const POST_TYPE_SERVICE = 'sln_service';
    const POST_TYPE_ATTENDANT = 'sln_attendant';
    const POST_TYPE_SHOP = 'sln_shop';
    const POST_TYPE_BOOKING = 'sln_booking';
    const TAXONOMY_SERVICE_CATEGORY = 'sln_service_category';
    const POST_TYPE_RESOURCE = 'sln_resource';
    const USER_ROLE_STAFF = 'sln_staff';
    const USER_ROLE_CUSTOMER = 'sln_customer';
    const USER_ROLE_WORKER = 'sln_worker';
    const TEXT_DOMAIN = 'salon-booking-system';
    const DEBUG_ENABLED = false;
    const DEBUG_CACHE_ENABLED = false;
    const CATEGORY_ORDER = 'sln_service_category_order';
    const LOG_GUARD = "<?php exit; ?>\r\n";

    private static $instance;
    /**
     * @var array<string,string|false>
     */
    private static $logFilePaths = array();
    private $settings;
    private $repositories;
    private $phpServices = array();

    public static function getInstance()
    {
        if (!self::$instance) {
            self::$instance = new self;
        }

        return self::$instance;
    }

    public function __construct()
    {
        $obj = new SLN_Action_Init($this);
        
        // Initialize cache warmer scheduler (automatic fallback if external cron not configured)
        new SLN_Helper_CacheWarmerScheduler($this);
    }


    /** @return SLN_Settings */
    public function getSettings()
    {
        if (!isset($this->settings)) {
            $this->settings = new SLN_Settings();
        }

        return $this->settings;
    }

    /**
     * @param $attendant
     * @return SLN_Wrapper_Attendant
     * @throws Exception
     */
    public function createAttendant($attendant)
    {
        if(is_array($attendant)){
            $ret = array();
            $repository = $this->getRepository(self::POST_TYPE_ATTENDANT);
            foreach($attendant as $attId){
                $ret[] = $repository->create($attId);
            }
            return $ret;
        }
        return $this->getRepository(self::POST_TYPE_ATTENDANT)->create($attendant);
    }

    /**
     * @param $service
     * @return SLN_Wrapper_Service
     * @throws Exception
     */
    public function createService($service)
    {
        return $this->getRepository(self::POST_TYPE_SERVICE)->create($service);
    }

    public function createBooking($booking)
    {
        if (is_string($booking) && strpos($booking, '-') !== false) {
            $booking = str_replace('?sln_step_page=summary', '',$booking);
            $secureId = $booking;
            $booking = intval($booking);
        }
        if (is_int($booking)) {
            $booking = get_post($booking);
        }
        $ret = new SLN_Wrapper_Booking($booking);
        if (isset($secureId) && $ret->getUniqueId() != $secureId) {
            throw new Exception('Not allowed, failing secure id');
        }

        return $ret;
    }

    /**
     * @return SLN_Wrapper_Booking_Builder
     */
    public function getBookingBuilder()
    {
        if(!isset($this->phpServices['bookingBuilder'])){
            $this->phpServices['bookingBuilder'] = new SLN_Wrapper_Booking_Builder($this);
        }
        return $this->phpServices['bookingBuilder'];
    }
    
    /**
     * Reset the BookingBuilder singleton
     * Use this when client_id or session changes (e.g., after login)
     * Forces a new BookingBuilder to be created with current request data
     */
    public function resetBookingBuilder()
    {
        if (isset($this->phpServices['bookingBuilder'])) {
            unset($this->phpServices['bookingBuilder']);
        }
    }

    public function getViewFile($view)
    {
        return SLN_PLUGIN_DIR.'/views/'.$view.'.php';
    }

    public function loadView($view, $data = array())
    {
        $langState = $this->shouldApplyBookingLanguageToView($view, $data)
            ? $this->applyLanguageContextFromMessageData($data)
            : array('set' => false);
        try {
            return $this->templating()->loadView($view, $data);
        } finally {
            $this->restoreLanguageContext($langState);
        }
    }

    /**
     * Customer-facing mail/SMS templates follow the booking (or customer) language.
     * Admin copies and reports stay in the current request language.
     *
     * @param string $view
     * @param array  $data
     * @return bool
     */
    protected function shouldApplyBookingLanguageToView($view, $data)
    {
        if (!empty($data['forAdmin'])) {
            return false;
        }
        if (strpos($view, 'admin') !== false || strpos($view, 'weekly_report') !== false) {
            return false;
        }
        return (strpos($view, 'mail/') === 0 || strpos($view, 'sms/') === 0);
    }

    /**
     * Activate the Multi-Shops "current shop" context from a booking's shop meta.
     *
     * Messages can be rendered outside of any admin/browser request (e.g. during the
     * WP-Cron SMS reminder run). In that context the Multi-Shops add-on has no
     * "current shop", so per-shop settings ([SALON NAME]/gen_name, gen_address,
     * sms_new_attendant, message templates, etc.) fall back to the default shop and
     * produce the WRONG location in outgoing messages. Setting the shop from the
     * booking before rendering fixes this. sendMail() and every SMS flow use this
     * helper so email and SMS resolve the shop identically.
     *
     * @param SLN_Wrapper_Booking|mixed $booking
     * @return array State to pass back to restoreShopContext()
     */
    public function applyShopContextFromBooking($booking)
    {
        $state = array(
            'set'      => false,
            'previous' => array_key_exists('shop', $_GET) ? $_GET['shop'] : null,
        );

        if ($booking instanceof SLN_Wrapper_Booking && class_exists('\SalonMultishop\Addon')) {
            $shopId = $booking->getMeta('shop');
            if ($shopId) {
                \SalonMultishop\Addon::getInstance()->setCurrentShop($shopId);
                $_GET['shop'] = $shopId;
                $state['set'] = true;
            }
        }

        return $state;
    }

    /**
     * Restore the shop context previously altered by applyShopContextFromBooking().
     *
     * @param array $state
     * @return void
     */
    public function restoreShopContext($state)
    {
        if (empty($state['set'])) {
            return;
        }
        if (isset($state['previous']) && $state['previous'] !== null) {
            $_GET['shop'] = $state['previous'];
        } else {
            unset($_GET['shop']);
        }
    }

    /**
     * Switch WPML/Polylang + gettext to the booking's stored language so
     * confirmation/reminder templates and admin-text strings match the customer.
     *
     * @param SLN_Wrapper_Booking|mixed $booking
     * @return array
     */
    public function applyLanguageContextFromBooking($booking)
    {
        $data = array();
        if ($booking instanceof SLN_Wrapper_Booking) {
            $data['booking'] = $booking;
        }
        return $this->applyLanguageContextFromMessageData($data);
    }

    /**
     * @param array $data Template data that may contain booking and/or customer.
     * @return array
     */
    public function applyLanguageContextFromMessageData($data)
    {
        $state = array(
            'set'  => false,
            'lang' => null,
        );

        $code = '';
        if (!empty($data['booking']) && $data['booking'] instanceof SLN_Wrapper_Booking) {
            $code = SLN_Helper_Multilingual::getBookingLanguage($data['booking']);
        }
        if (!$code && !empty($data['customer']) && $data['customer'] instanceof SLN_Wrapper_Customer && !$data['customer']->isEmpty()) {
            $code = SLN_Helper_Multilingual::sanitizeLanguageCode($data['customer']->getMeta('language'));
        }
        if (!$code) {
            return $state;
        }

        $state['set']  = true;
        $state['lang'] = SLN_Helper_Multilingual::applyLanguage($code);
        $this->getSettings()->load();

        return $state;
    }

    /**
     * @param array $state
     * @return void
     */
    public function restoreLanguageContext($state)
    {
        if (empty($state['set'])) {
            return;
        }
        SLN_Helper_Multilingual::restoreLanguage(isset($state['lang']) ? $state['lang'] : array());
        $this->getSettings()->load();
    }

    public function sendMail($view, $data)
    {
	$data['data'] = $settings = new ArrayObject($data);

	$settings['attachments'] = array();
    $additional_fields = SLN_Enum_CheckoutFields::additional();
    $uploads_basedir = realpath(wp_get_upload_dir()['basedir']);
    foreach($additional_fields as $field){
        if($field['type'] === 'file' && isset($data['booking'])){
            $attachments = $data['booking']->getMeta($field['key']);
            if(is_array($attachments)){
                foreach($data['booking']->getMeta($field['key']) as $f){
                    if($f){
                        $candidate = implode('/', array_filter(array(wp_get_upload_dir()['basedir'], trim($f['subdir'], '/'), basename((string) $f['file']))));
                        $real = realpath($candidate);
                        if ($real && $uploads_basedir && strpos($real, $uploads_basedir) === 0) {
                            $settings['attachments'][] = $real;
                        }
                    }
                }
            }
        }
    }

        $bookingForShop = null;
        if (isset($data['booking']) && $data['booking'] instanceof SLN_Wrapper_Booking) {
            $bookingForShop = $data['booking'];
        }
        $shopState = $this->applyShopContextFromBooking($bookingForShop);
        $langState = $this->shouldApplyBookingLanguageToView($view, $data)
            ? $this->applyLanguageContextFromMessageData($data)
            : array('set' => false);

        try {
            try {
                $content = $this->loadView($view, $data);
            } catch (SLN_Exception $e) {
                // Template not found - use fallback email and log error
                self::addLog("EMAIL TEMPLATE MISSING: {$view} - Using fallback email. Error: " . $e->getMessage());

                // Send error notification to support
                if (class_exists('SLN_Helper_ErrorNotification')) {
                    SLN_Helper_ErrorNotification::send(
                        'MISSING_EMAIL_TEMPLATE',
                        "Email template '{$view}' not found",
                        "Template path: {$view}\nBooking ID: " . (isset($data['booking']) ? $data['booking']->getId() : 'N/A')
                    );
                }

                // Generate fallback email content
                $content = $this->generateFallbackEmail($view, $data);
            }
            if (!function_exists('sln_html_content_type')) {

                function sln_html_content_type()
                {
                    return 'text/html';
                }
            }

            add_filter('wp_mail_content_type', 'sln_html_content_type');
            $headers = array_merge(array(
                'From: '.$this->getSettings()->getSalonName($bookingForShop).' <'.$this->getSettings()->getSalonEmail().'>',
                'booking-id: ' . (isset($data['booking']) ? $data['booking']->getId() : '0'),
                'remind: ' . ($data['remind'] ?? '0'),
            ), isset($settings['headers']) ? $settings['headers'] : array());
            if(empty($settings['to'])){
                remove_filter('wp_mail_content_type', 'sln_html_content_type');
                return;
                //throw new Exception('Receiver not defined');
            }

            $admin_users = get_users(array(
                'role' => 'administrator'
            ));
            // Subjects are stored escaped, but an email subject is plain text.
            wp_mail($settings['to'], SLN_Service_Sms::plainText($settings['subject']), $content, $headers, $settings['attachments']);

            remove_filter('wp_mail_content_type', 'sln_html_content_type');
        } finally {
            if (class_exists('SLN_Helper_CalendarLink')) {
                SLN_Helper_CalendarLink::deleteTempFiles();
            }
            $this->restoreLanguageContext($langState);
            $this->restoreShopContext($shopState);
        }
    }

    /**
     * Generate fallback email content when template is missing
     * 
     * @param string $view Template name that was missing
     * @param array $data Email data
     * @return string HTML email content
     */
    private function generateFallbackEmail($view, $data)
    {
        $booking = isset($data['booking']) ? $data['booking'] : null;
        $salon_name = $this->getSettings()->getSalonName() ?: get_bloginfo('name');
        
        // Build basic HTML email
        $html = '<!DOCTYPE html>';
        $html .= '<html><head><meta charset="UTF-8"></head><body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">';
        $html .= '<div style="max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;">';
        $html .= '<div style="background: #fff; padding: 30px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
        
        // Header
        $html .= '<h2 style="color: #2171B1; margin-top: 0;">' . esc_html($salon_name) . '</h2>';
        
        // Determine email type and content
        if (strpos($view, 'summary') !== false) {
            if ($booking) {
                $html .= '<h3>' . esc_html__('Booking Confirmation', 'salon-booking-system') . '</h3>';
                $html .= '<p>' . esc_html__('Thank you for your booking!', 'salon-booking-system') . '</p>';
                
                // Booking details
                $html .= '<div style="background: #f5f5f5; padding: 15px; border-radius: 3px; margin: 20px 0;">';
                $html .= '<p style="margin: 5px 0;"><strong>' . esc_html__('Booking ID:', 'salon-booking-system') . '</strong> ' . esc_html($booking->getId()) . '</p>';
                
                if ($booking->getDate()) {
                    $bookingDateTime = $this->getSettings()->isDisplaySlotsCustomerTimezone() && $booking->getCustomerTimezone() 
                        ? (new SLN_DateTime($booking->getDate()->format('Y-m-d') . ' ' . $booking->getTime()->format('H:i')))->setTimezone(new DateTimeZone($booking->getCustomerTimezone())) 
                        : new SLN_DateTime($booking->getDate()->format('Y-m-d') . ' ' . $booking->getTime()->format('H:i'));
                    
                    $html .= '<p style="margin: 5px 0;"><strong>' . esc_html__('Date:', 'salon-booking-system') . '</strong> ' . esc_html($this->format()->date($bookingDateTime)) . '</p>';
                    $html .= '<p style="margin: 5px 0;"><strong>' . esc_html__('Time:', 'salon-booking-system') . '</strong> ' . esc_html($this->format()->time($bookingDateTime)) . '</p>';
                }
                
                if ($booking->getDisplayName()) {
                    $html .= '<p style="margin: 5px 0;"><strong>' . esc_html__('Name:', 'salon-booking-system') . '</strong> ' . esc_html($booking->getDisplayName()) . '</p>';
                }
                
                if ($booking->getEmail()) {
                    $html .= '<p style="margin: 5px 0;"><strong>' . esc_html__('Email:', 'salon-booking-system') . '</strong> ' . esc_html($booking->getEmail()) . '</p>';
                }
                
                if ($booking->getPhone()) {
                    $html .= '<p style="margin: 5px 0;"><strong>' . esc_html__('Phone:', 'salon-booking-system') . '</strong> ' . esc_html($booking->getPhone()) . '</p>';
                }
                
                // Services
                $services = $booking->getBookingServices()->getItems();
                if (!empty($services)) {
                    $html .= '<p style="margin: 15px 0 5px 0;"><strong>' . esc_html__('Services:', 'salon-booking-system') . '</strong></p>';
                    $html .= '<ul style="margin: 5px 0; padding-left: 20px;">';
                    foreach ($services as $bookingService) {
                        $html .= '<li>' . esc_html($bookingService->getService()->getName()) . '</li>';
                    }
                    $html .= '</ul>';
                }
                
                if ($booking->getAmount()) {
                    $html .= '<p style="margin: 15px 0 5px 0;"><strong>' . esc_html__('Total:', 'salon-booking-system') . '</strong> ' . esc_html($this->format()->money($booking->getAmount(), false, false, true, true)) . '</p>';
                }
                
                $html .= '</div>';
                
                // Status message
                $status_labels = array(
                    'confirmed' => __('Your booking is confirmed!', 'salon-booking-system'),
                    'paid' => __('Your booking is confirmed and paid!', 'salon-booking-system'),
                    'pending' => __('Your booking is pending confirmation.', 'salon-booking-system'),
                    'pending_payment' => __('Your booking is awaiting payment.', 'salon-booking-system'),
                );
                
                $status = $booking->getStatus();
                if (isset($status_labels[$status])) {
                    $html .= '<p style="margin: 20px 0;"><strong>' . esc_html($status_labels[$status]) . '</strong></p>';
                }
            } else {
                $html .= '<p>' . esc_html__('Booking Details', 'salon-booking-system') . '</p>';
            }
        } elseif (strpos($view, 'reminder') !== false) {
            $html .= '<h3>' . esc_html__('Appointment Reminder', 'salon-booking-system') . '</h3>';
            $html .= '<p>' . esc_html__('This is a reminder of your upcoming appointment.', 'salon-booking-system') . '</p>';
        } elseif (strpos($view, 'feedback') !== false) {
            $html .= '<h3>' . esc_html__('How was your experience?', 'salon-booking-system') . '</h3>';
            $html .= '<p>' . esc_html__('We would love to hear your feedback!', 'salon-booking-system') . '</p>';
        } else {
            $html .= '<p>' . esc_html__('Notification from', 'salon-booking-system') . ' ' . esc_html($salon_name) . '</p>';
        }
        
        // Contact info
        if ($this->getSettings()->getSalonEmail() || $this->getSettings()->getSalonPhone()) {
            $html .= '<div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">';
            $html .= '<p style="font-size: 14px; color: #666; margin: 5px 0;"><strong>' . esc_html__('Contact Us:', 'salon-booking-system') . '</strong></p>';
            if ($this->getSettings()->getSalonEmail()) {
                $html .= '<p style="font-size: 14px; color: #666; margin: 5px 0;">' . esc_html__('Email:', 'salon-booking-system') . ' ' . esc_html($this->getSettings()->getSalonEmail()) . '</p>';
            }
            if ($this->getSettings()->getSalonPhone()) {
                $html .= '<p style="font-size: 14px; color: #666; margin: 5px 0;">' . esc_html__('Phone:', 'salon-booking-system') . ' ' . esc_html($this->getSettings()->getSalonPhone()) . '</p>';
            }
            $html .= '</div>';
        }
        
        // Footer note
        $html .= '<div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 3px; font-size: 12px; color: #856404;">';
        $html .= '<p style="margin: 0;"><strong>' . esc_html__('Note:', 'salon-booking-system') . '</strong> ' . esc_html__('This email was generated using a basic template because the custom email template could not be loaded. Please contact the website administrator to restore full email functionality.', 'salon-booking-system') . '</p>';
        $html .= '</div>';
        
        $html .= '</div></div></body></html>';
        
        return $html;
    }

    /**
     * @return SLN_Formatter
     */
    public function format()
    {
        if (!isset($this->phpServices['formatter'])) {
            $this->phpServices['formatter'] = new SLN_Formatter($this);
        }

        return $this->phpServices['formatter'];
    }

    /**
     * @return SLN_Service_Templating
     */
    public function templating()
    {
        if ( ! isset($this->phpServices['templating'])) {
            $obj = new SLN_Service_Templating($this);
            $obj->addPath(get_stylesheet_directory().'/salon-booking-templates/%s.php', 7);
            $obj->addPath(get_template_directory().'/salon-booking-templates/%s.php', 8);
            $obj->addPath(SLN_PLUGIN_DIR.'/views/%s.php', 10);
            $this->phpServices['templating'] = $obj;
        }

        return $this->phpServices['templating'];
    }

    /**
     * @return SLN_Helper_Availability
     */
    public function getAvailabilityHelper()
    {
        if (!isset($this->phpServices['availabilityHelper'])) {
            $this->phpServices['availabilityHelper'] = new SLN_Helper_Availability($this);
        }

        return $this->phpServices['availabilityHelper'];
    }

    /**
     * @return SLN_Wrapper_Booking_Cache
     */
    public function getBookingCache()
    {
        if (!isset($this->phpServices['bookingCache'])) {
            $this->phpServices['bookingCache'] = new SLN_Wrapper_Booking_Cache($this);
        }

        return $this->phpServices['bookingCache'];
    }

    /**
     * @param Datetime $datetime
     * @return \SLN_Helper_Intervals
     */
    public function getIntervals(DateTime $datetime, $duration = null)
    {
        $obj = new SLN_Helper_Intervals($this->getAvailabilityHelper());
        $obj->setDatetime($datetime, $duration);

        return $obj;
    }

    /**
     * AJAX methods of the booking form and My Account => repositories limited to
     * published posts. Several also serve the back-end booking editor (CheckServices,
     * checkDate, CheckAttendants, CalcBookingTotal...), which keeps drafts.
     * Reschedule limits assistants only: its services are those of the customer's
     * existing booking, which must keep counting even if a service is now a draft.
     */
    const BOOKING_FORM_AJAX_METHODS = array(
        'salonstep'                  => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'checkservices'              => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'checkdate'                  => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'checkattendants'            => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'checkresources'             => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'checkoverbooking'           => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'getfreshdates'              => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'applytipsamount'            => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'applydiscountidonstart'     => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'packagesstep'               => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'calcbookingtotal'           => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'checkbookingavailability'   => array(self::POST_TYPE_SERVICE, self::POST_TYPE_ATTENDANT),
        'reschedulebooking'          => array(self::POST_TYPE_ATTENDANT),
        'reschedulebookingcheckdate' => array(self::POST_TYPE_ATTENDANT),
    );

    /**
     * In admin-ajax WP_Query returns draft, pending and future services and
     * assistants (is_admin() is true), so the booking form could list them, skip
     * or show the services step depending on the request, and book them.
     * Limit the booking form's requests to published ones, except the back-end
     * booking editor's requests (post_ID of a booking the user can edit).
     *
     * @param string $method
     */
    private function maybeBookingFormPublishedOnly($method)
    {
        $method = strtolower($method);
        if ( ! isset(self::BOOKING_FORM_AJAX_METHODS[$method])) {
            return;
        }
        // The back-end booking editor posts its whole form, post_ID included.
        // The field is client-controlled: it counts only for a user who can edit that booking.
        $nonce  = isset($_POST['security']) ? sanitize_text_field(wp_unslash($_POST['security'])) : '';
        $postId = 0;
        if ($nonce !== '' && wp_verify_nonce($nonce, 'ajax_post_validation') && isset($_POST['post_ID'])) {
            $postId = absint(wp_unslash($_POST['post_ID']));
        }
        if ($postId && get_post_type($postId) === self::POST_TYPE_BOOKING && current_user_can('edit_post', $postId)) {
            return;
        }
        foreach (self::BOOKING_FORM_AJAX_METHODS[$method] as $postType) {
            $this->getRepository($postType)->setPublishedOnly(true);
        }
    }

    public function ajax()
    {
        // Start output buffering to prevent PHP notices from corrupting JSON response
        ob_start();
        
        SLN_TimeFunc::startRealTimezone();
        
        try {
            $method = sanitize_text_field(wp_unslash( $_REQUEST['method'] ));
            $className = 'SLN_Action_Ajax_'.ucwords($method);
            $classAltName = 'SLN_Action_Ajax_'.ucwords($method).'Alt';

            $isAlt = $this->getSettings()->isFormStepsAltOrder() && class_exists($classAltName);

            if ($isAlt || class_exists($className)) {
                if ($isAlt) {
                    $className = $classAltName;
                }
                SLN_Plugin::addLog('calling ajax '.$className);
                $this->maybeBookingFormPublishedOnly($method);
                /** @var SLN_Action_Ajax_Abstract $obj */
                $obj = new $className($this);
                $ret = $obj->execute();
                SLN_Plugin::addLog("$className returned:\r\n".wp_json_encode($ret));
                
                // Clean output buffer (discard any notices/warnings)
                ob_end_clean();
                
                if (is_array($ret)) {
                    header('Content-Type: application/json');
                    echo wp_json_encode($ret);
                } elseif (is_string($ret)) {
                    echo $ret;
                } else {
                    SLN_Plugin::addLog("ERROR: No valid content returned from $className");
                    throw new Exception("no content returned from $className");
                }
                exit();
            } else {
                SLN_Plugin::addLog("ERROR: ajax method not found: '$method'");
                throw new Exception("ajax method not found '$method'");
            }
        } catch (SLN_Action_Ajax_RedirectException $e) {
            // Clean output buffer before sending response
            ob_end_clean();
            
            // Handle redirect exceptions by returning proper JSON response
            SLN_Plugin::addLog("Redirect exception caught in ajax(): " . $e->getMessage());
            header('Content-Type: application/json');
            echo wp_json_encode(array(
                'redirect' => $e->getMessage()
            ));
            exit();
        } catch (Exception $e) {
            // Clean output buffer before sending error response
            ob_end_clean();
            
            SLN_Plugin::addLog("EXCEPTION in ajax: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
            
            // Send error notification to support
            if (class_exists('SLN_Helper_ErrorNotification')) {
                SLN_Helper_ErrorNotification::send(
                    'AJAX_EXCEPTION',
                    $e->getMessage(),
                    "Stack Trace:\n" . $e->getTraceAsString()
                );
            }
            
            // Return proper error JSON instead of letting WordPress return "0"
            header('Content-Type: application/json');
            $response = array(
                'error' => true,
                'message' => __('An error occurred during the booking process. Please try again or contact the website administrator.', 'salon-booking-system'),
            );
            
            // Include detailed error message if debug mode is enabled
            if (self::isDebugEnabled()) {
                $response['debug'] = $e->getMessage();
                $response['trace'] = $e->getTraceAsString();
            }
            
            echo wp_json_encode($response);
            exit();
        } catch (Throwable $e) {
            // Catch PHP 7+ fatal errors
            // CRITICAL: Always log fatal errors, regardless of debug settings
            $errorMsg = "FATAL ERROR in ajax: " . $e->getMessage();
            $trace = "File: " . $e->getFile() . " Line: " . $e->getLine() . "\nTrace: " . $e->getTraceAsString();
            
            // Log to plugin log if available
            SLN_Plugin::addLog($errorMsg . "\n" . $trace);
            
            // ALWAYS log to WordPress debug.log as fallback
            error_log('[Salon Booking System] ' . $errorMsg);
            error_log('[Salon Booking System] ' . $trace);
            
            // Send critical error notification to support
            if (class_exists('SLN_Helper_ErrorNotification')) {
                SLN_Helper_ErrorNotification::send(
                    'FATAL_ERROR',
                    $e->getMessage(),
                    "Stack Trace:\n" . $e->getTraceAsString()
                );
            }
            
            header('Content-Type: application/json');
            echo wp_json_encode(array(
                'error' => true,
                'message' => __('A system error occurred. Please contact the website administrator.', 'salon-booking-system'),
                'debug' => $errorMsg,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ));
            exit();
        }
    }

    /**
     * Whether to log verbose per-slot availability checks (validate attendant, count by hour, etc.).
     * Disabled by default to avoid 100k+ lines and slowdown; enable via filter for deep debugging.
     *
     * @return bool
     */
    public static function isAvailabilityVerboseEnabled()
    {
        return (bool) apply_filters('sln_availability_verbose_log', false);
    }

    /**
     * Log only when both debug and availability-verbose are enabled (for hot-path per-slot logs).
     */
    public static function addLogVerbose($txt)
    {
        if (self::isDebugEnabled() && self::isAvailabilityVerboseEnabled()) {
            self::writeLogLine('log.txt', $txt);
        }
    }

    public static function addLog($txt)
    {
        if (self::isDebugEnabled()) {
            if (!self::writeLogLine('log.txt', $txt)) {
                error_log('Salon Booking System: Unable to write to the debug log. Please review filesystem permissions.');
            }
        }
    }

    public static function addLogCacheData($txt)
    {
        if (self::isDebugCacheEnabled()) {
            if (!self::writeLogLine('log-cache.txt', $txt)) {
                error_log('Salon Booking System: Unable to write to the cache log. Please review filesystem permissions.');
            }
        }
    }

    /**
     * Append one redacted line to a log file.
     *
     * @param string $fileName
     * @param mixed  $txt
     * @return bool
     */
    private static function writeLogLine($fileName, $txt)
    {
        $logPath = self::getLogFilePath($fileName);
        if (!$logPath) {
            return false;
        }
        // Deleted since the path was resolved: recreate it with the exit guard first.
        clearstatcache(true, $logPath);
        if (!file_exists($logPath)) {
            if (false === @file_put_contents($logPath, self::LOG_GUARD, LOCK_EX)) {
                return false;
            }
        }

        file_put_contents(
            $logPath,
            '['.date('Y-m-d H:i:s').'] '.self::redactLogText((string) $txt)."\r\n",
            FILE_APPEND | LOCK_EX
        );

        return true;
    }

    /**
     * Mask login/booking tokens, client IDs, nonces, passwords and customer contact data
     * before they reach a log file.
     *
     * @param string $txt
     * @return string
     */
    public static function redactLogText($txt)
    {
        // Sensitive words; a key matches when it contains one of them, with any prefix or
        // suffix (client_id_in_GET, new_client_id, customer_email, "Client ID", "Phone" ...).
        $words = 'customer[_ ]?login|client[_ ]?id|clientid|booking[_ ]?id|hash|token|nonce|security|'
            .'pass|pwd|session[_ ]?id|phpsessid|cookie|e-?mail|phone|mobile|first[_ ]?name|last[_ ]?name|'
            .'address|license|licence|api[_ ]?key|secret|key|auth';
        // Starts only at the beginning of a name, with bounded lengths: no runaway backtracking
        // on long tokens or base64/hex blobs.
        $key   = '(?<![A-Za-z0-9_\-])[A-Za-z0-9_\-]{0,40}?(?:'.$words.')[A-Za-z0-9_\-]{0,40}+';

        $rules = array(
            // URL-encoded query strings (e.g. inside redirect_to): name%3Dvalue
            '/('.$key.')%3D[^&\s%]++/i' => '$1%3D[redacted]',
            // Phone numbers may contain spaces: "Phone: +39 333 1234567"
            '/((?<![A-Za-z0-9_\-])[A-Za-z0-9_\-]{0,40}?(?:phone|mobile)[A-Za-z0-9_\-]{0,40}+)(\s*[=:]\s*)\+?[0-9][0-9 ()\-.\/]{0,30}[0-9]/i' => '$1$2[redacted]',
            // key=value and key: value (query strings, "k=v" and "Label: value" log fragments)
            '/('.$key.')(\s*[=:]\s*)(?!\s|\[redacted\])[^&\s,;"\')\]]++/i' => '$1$2[redacted]',
            // print_r style: [key] => value
            '/\[('.$key.')\] => [^\r\n]*+/i' => '[$1] => [redacted]',
            // JSON style: "key":"value"
            '/"('.$key.')"\s*:\s*"[^"]*+"/i' => '"$1":"[redacted]"',
            // Any remaining e-mail address
            '/(?<![A-Z0-9._%+\-])[A-Z0-9._%+\-]{1,64}@[A-Z0-9\-]{1,63}(?:\.[A-Z0-9\-]{1,63}){0,8}\.[A-Z]{2,24}/i' => '[email]',
        );
        foreach ($rules as $pattern => $replacement) {
            $txt = preg_replace($pattern, $replacement, $txt);
            if ($txt === null) {
                // Never fall back to the raw text: it may contain tokens or personal data.
                return '[log line not written: redaction failed]';
            }
        }
        // The log file is PHP behind an exit guard: never let logged text open a PHP tag.
        $txt = str_replace('<?', '<_?', $txt);

        return $txt;
    }

    /**
     * Directory that holds the plugin logs (uploads/salon-booking-system/logs),
     * protected against web access.
     *
     * @return string|false
     */
    private static function getLogDir()
    {
        if (!function_exists('wp_upload_dir')) {
            return false;
        }
        $uploadDir = wp_upload_dir(null, false);
        if (empty($uploadDir['basedir'])) {
            return false;
        }

        $dir = rtrim($uploadDir['basedir'], '/\\').'/salon-booking-system/logs';
        if (!is_dir($dir) && !wp_mkdir_p($dir)) {
            return false;
        }
        if (!is_writable($dir)) {
            return false;
        }

        // Apache: deny all. nginx and other servers ignore .htaccess, which is why the
        // log files themselves are PHP files that exit before printing anything.
        if (!file_exists($dir.'/.htaccess')) {
            @file_put_contents($dir.'/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }
        if (!file_exists($dir.'/index.php')) {
            @file_put_contents($dir.'/index.php', "<?php\n// Silence is golden.\n");
        }

        return $dir;
    }

    /**
     * Resolve the writable path for a log file. "log.txt" is stored as
     * uploads/salon-booking-system/logs/log-<site key>.php: it starts with an exit guard so
     * that it never prints its content when requested from the web, on any server, and its
     * name cannot be guessed in case a server serves PHP files in uploads as plain text.
     *
     * @param string $fileName
     * @return string|false
     */
    private static function getLogFilePath($fileName)
    {
        if (isset(self::$logFilePaths[$fileName])) {
            return self::$logFilePaths[$fileName];
        }

        $dir = self::getLogDir();
        if (!$dir) {
            self::$logFilePaths[$fileName] = false;
            return false;
        }

        // wp_hash()/wp_salt() are pluggable and may not be loaded yet: use the salt constants.
        $siteKey = substr(hash('sha256', 'sln-log|'.(defined('AUTH_KEY') ? AUTH_KEY : '').'|'.(defined('AUTH_SALT') ? AUTH_SALT : '').'|'.ABSPATH), 0, 16);
        $path    = $dir.'/'.sanitize_file_name(pathinfo($fileName, PATHINFO_FILENAME)).'-'.$siteKey.'.php';

        if (!file_exists($path)) {
            if (false === @file_put_contents($path, self::LOG_GUARD, LOCK_EX)) {
                self::$logFilePaths[$fileName] = false;
                return false;
            }
        } elseif (!is_writable($path)) {
            self::$logFilePaths[$fileName] = false;
            return false;
        }

        self::$logFilePaths[$fileName] = $path;

        return $path;
    }

    /**
     * Delete log files that earlier versions wrote as plain text in web-readable places
     * (plugin folder and uploads). Done once per plugin version; retried on later requests
     * while a file could not be deleted.
     */
    public static function purgeLegacyLogFiles()
    {
        if (get_option('sln_legacy_logs_purged') === SLN_VERSION) {
            return;
        }

        $files = array();
        $pluginDir = rtrim(SLN_PLUGIN_DIR, '/\\');
        foreach (array('log.txt', 'log-cache.txt', 'availability-debug.log') as $name) {
            $files[] = $pluginDir.'/'.$name;
        }
        $files[] = $pluginDir.'/src/SLN/Third/debug.log';
        $uploadDir = wp_upload_dir(null, false);
        if (!empty($uploadDir['basedir'])) {
            $base = rtrim($uploadDir['basedir'], '/\\');
            foreach (array('log.txt', 'log-cache.txt', 'availability-debug.log') as $name) {
                $files[] = $base.'/salon-booking-system/logs/'.$name;
            }
            $files[] = $base.'/sln_uploads/log.txt';
        }

        $done   = true;
        $notify = !get_transient('sln_legacy_logs_purge_failed');
        foreach ($files as $file) {
            if (is_file($file) && !@unlink($file)) {
                $done = false;
                if ($notify) {
                    error_log('Salon Booking System: could not delete the old log file '.$file.'. Please delete it: it may be readable from the web.');
                }
            }
        }
        if (!$done && $notify) {
            set_transient('sln_legacy_logs_purge_failed', 1, DAY_IN_SECONDS);
        }

        if ($done) {
            update_option('sln_legacy_logs_purged', SLN_VERSION, true);
        }
    }

    /**
     * Determine if standard debugging is enabled.
     *
     * @return bool
     */
    public static function isDebugEnabled()
    {
        $enabled = self::DEBUG_ENABLED;

        if (function_exists('get_option')) {
            $stored = get_option('sln_debug_enabled', null);
            if ($stored !== null && $stored !== false) {
                $enabled = self::normalizeBooleanFlag($stored);
            }
        }

        if (function_exists('getenv')) {
            $envFlag = getenv('SLN_DEBUG_ENABLED');
            if ($envFlag !== false && $envFlag !== null && $envFlag !== '') {
                $enabled = self::normalizeBooleanFlag($envFlag);
            }
        }

        if (defined('SLN_DEBUG_FORCE')) {
            $enabled = self::normalizeBooleanFlag(SLN_DEBUG_FORCE);
        }

        if (function_exists('apply_filters')) {
            $enabled = (bool) apply_filters('sln_debug_enabled', $enabled);
        }

        return $enabled;
    }

    /**
     * Determine if cache debugging is enabled.
     *
     * @return bool
     */
    public static function isDebugCacheEnabled()
    {
        $enabled = self::DEBUG_CACHE_ENABLED;

        if (function_exists('get_option')) {
            $stored = get_option('sln_debug_cache_enabled', null);
            if ($stored !== null && $stored !== false) {
                $enabled = self::normalizeBooleanFlag($stored);
            }
        }

        if (function_exists('getenv')) {
            $envFlag = getenv('SLN_DEBUG_CACHE_ENABLED');
            if ($envFlag !== false && $envFlag !== null && $envFlag !== '') {
                $enabled = self::normalizeBooleanFlag($envFlag);
            }
        }

        if (defined('SLN_DEBUG_CACHE_FORCE')) {
            $enabled = self::normalizeBooleanFlag(SLN_DEBUG_CACHE_FORCE);
        }

        if (function_exists('apply_filters')) {
            $enabled = (bool) apply_filters('sln_debug_cache_enabled', $enabled);
        }

        return $enabled;
    }

    /**
     * Normalize a truthy value coming from configuration sources.
     *
     * @param mixed $value
     * @return bool
     */
    private static function normalizeBooleanFlag($value)
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value === 1;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            if ($normalized === '') {
                return false;
            }

            return in_array($normalized, array('1', 'true', 'yes', 'on', 'enabled'), true);
        }

        return (bool) $value;
    }

    /**
     * @param $post
     *
     * @return SLN_Wrapper_Abstract
     * @throws Exception
     */
    public function createFromPost($post)
    {
        if (!is_object($post)) {
            $post = get_post($post);
            if (!$post) {
                throw new Exception('post not found');
            }
        } elseif (!isset($post->post_type)) {
            // Third-party wrapper object (e.g. SalonMultishop\Wrapper\Shop) — resolve to WP_Post.
            $id = isset($post->ID) ? intval($post->ID) : 0;
            if (!$id) {
                throw new Exception('post not found');
            }
            $post = get_post($id);
            if (!$post) {
                throw new Exception('post not found');
            }
        }

        return $this->getRepository($post->post_type)->create($post);
    }

    public function addRepository(SLN_Repository_AbstractRepository $repo)
    {
        foreach ($repo->getBindings() as $k) {
            $this->repositories[$k] = $repo;
        }
    }

    /**
     * @param $binding
     * @return SLN_Repository_AbstractRepository
     * @throws \Exception
     */
    public function getRepository($binding)
    {
        if (!isset($this->repositories[$binding])) {
            throw new Exception(sprintf('repository for "%s" not found', $binding));
        }
        $ret = $this->repositories[$binding];
        if (!$ret) {
            throw new Exception(sprintf('repository for "%s" not found', $binding));
        }

        return $ret;
    }

    /**
     * @return SLN_Service_Sms
     */
    public function sms()
    {
        if (!isset($this->phpServices['sms'])) {
            $this->phpServices['sms'] = new SLN_Service_Sms($this);
        }

        return $this->phpServices['sms'];
    }

    /**
     * @return SLN_Service_Messages
     */
    public function messages()
    {
        if (!isset($this->phpServices['messages'])) {
            $this->phpServices['messages'] = new SLN_Service_Messages($this);
        }

        return $this->phpServices['messages'];
    }

    /**
     * @param $resource
     * @return SLN_Wrapper_Resource
     * @throws Exception
     */
    public function createResource($resource)
    {
        return $this->getRepository(self::POST_TYPE_RESOURCE)->create($resource);
    }
}

function sln_sms_reminder()
{
    if (apply_filters('sln.scheduled.sms_reminder', false)) {
        return;
    }

    $obj = new SLN_Action_Reminder(SLN_Plugin::getInstance());
    $obj->executeSms();
}

function sln_email_reminder()
{
    if (apply_filters('sln.scheduled.email_reminder', false)) {
        return;
    }

    $obj = new SLN_Action_Reminder(SLN_Plugin::getInstance());
    $obj->executeEmail();
}

function sln_sms_followup()
{
    if (apply_filters('sln.scheduled.sms_followup', false)) {
        return;
    }

    $obj = new SLN_Action_FollowUp(SLN_Plugin::getInstance());
    $obj->executeSms();
}

function sln_email_followup()
{
    if (apply_filters('sln.scheduled.email_followup', false)) {
        return;
    }

    $obj = new SLN_Action_FollowUp(SLN_Plugin::getInstance());
    $obj->executeEmail();
}

function sln_email_feedback()
{
    if (apply_filters('sln.scheduled.email_feedback', false)) {
        return;
    }

    $obj = new SLN_Action_Feedback(SLN_Plugin::getInstance());
    $obj->execute();
}

function sln_cancel_bookings()
{
    $obj = new SLN_Action_CancelBookings(SLN_Plugin::getInstance());
    $obj->execute();
}

function sln_email_weekly_report()
{
    $obj = new SLN_Action_WeeklyReport(SLN_Plugin::getInstance());
    $obj->executeEmail();
}

function sln_forecast_notify_email()
{
    if ( apply_filters( 'sln.scheduled.forecast_notify_email', false ) ) {
        return;
    }

    $obj = new SLN_Action_ForecastNotify( SLN_Plugin::getInstance() );
    $obj->executeEmail();
}

function sln_clean_up_database()
{
    $obj = new SLN_Action_CleanUpDatabase(SLN_Plugin::getInstance());
    $obj->execute();
}
