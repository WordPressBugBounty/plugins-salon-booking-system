<?php

namespace SLB_Zapier;

/**
 * Queue of new booking ids that the Zapier "new booking" trigger has not
 * picked up yet.
 *
 * The queue is only filled while Zapier is really in use (it polled in the
 * last ACTIVE_DAYS days), never holds the same id twice, is capped at
 * MAX_IDS and is stored without autoload.
 */
class Store {

    const NEW_BOOKINGS_KEY = 'sln_zapier_new_bookings_ids';
    const LAST_POLL_KEY    = 'sln_zapier_last_poll';

    /** Stop collecting ids when Zapier has not polled for this many days. */
    const ACTIVE_DAYS = 30;

    /** Bookings older than this are dropped from the queue. */
    const MAX_AGE_DAYS = 30;

    /** Hard cap on the queue size. */
    const MAX_IDS = 500;

    public function __construct() {
	add_action('sln.booking_builder.create.booking_created', array($this, 'add_new_booking'));
	add_action( 'wp_insert_post', array($this, 'add_booking'), 10, 3 );
    }

    public function add_new_booking($booking) {
	self::add_id($booking->getId());
    }

    public function add_booking($post_ID, $post, $update) {

        if ($update || $post->post_type !== \SLN_Plugin::POST_TYPE_BOOKING) {
            return;
        }

        self::add_id($post_ID);
    }

    /**
     * True when Zapier polled the webhook in the last ACTIVE_DAYS days.
     */
    public static function is_active() {
	$last_poll = (int) get_option(self::LAST_POLL_KEY, 0);
	return $last_poll > time() - self::ACTIVE_DAYS * DAY_IN_SECONDS;
    }

    /**
     * Called by the webhook after a successful authentication.
     * Written at most once an hour to keep database writes low.
     */
    public static function mark_polled() {
	$last_poll = (int) get_option(self::LAST_POLL_KEY, 0);
	if ($last_poll < time() - HOUR_IN_SECONDS) {
	    update_option(self::LAST_POLL_KEY, time(), false);
	}
    }

    protected static function add_id($id) {
	$id = (int) $id;
	if (!$id || !self::is_active()) {
	    return;
	}
	$ids = self::get_new_bookings_ids();
	if (in_array($id, $ids, true)) {
	    return;
	}
	array_unshift($ids, $id);
	self::update_new_bookings_ids($ids);
    }

    public static function get_new_bookings_ids() {
	$ids = get_option(self::NEW_BOOKINGS_KEY, array());
	return is_array($ids) ? array_map('intval', $ids) : array();
    }

    public static function update_new_bookings_ids($bookings_ids) {
	$bookings_ids = array_values(array_unique(array_filter(array_map('intval', (array) $bookings_ids))));
	if (count($bookings_ids) > self::MAX_IDS) {
	    // Newest ids are first: keep those.
	    $bookings_ids = array_slice($bookings_ids, 0, self::MAX_IDS);
	}
	if (empty($bookings_ids)) {
	    delete_option(self::NEW_BOOKINGS_KEY);
	    return;
	}
	update_option(self::NEW_BOOKINGS_KEY, $bookings_ids, false);
    }

    /**
     * True when the queued id still points to a booking young enough to send.
     */
    public static function is_sendable($id) {
	$post = get_post((int) $id);
	if (!$post || $post->post_type !== \SLN_Plugin::POST_TYPE_BOOKING) {
	    return false;
	}
	$created = strtotime($post->post_date_gmt !== '0000-00-00 00:00:00' ? $post->post_date_gmt . ' UTC' : $post->post_date);
	return !$created || $created > time() - self::MAX_AGE_DAYS * DAY_IN_SECONDS;
    }

    /**
     * One-time cleanup of the queue left by older versions: duplicates, deleted
     * or old bookings, no autoload. When Zapier is not in use the queue is
     * removed. Existing sites get one ACTIVE_DAYS grace period, so a live Zap
     * keeps receiving bookings until it polls again.
     */
    public static function cleanup_legacy_queue() {
	if (!get_option(self::LAST_POLL_KEY)) {
	    $settings = \SLN_Plugin::getInstance()->getSettings();
	    if ($settings->get('zapier_api_key')) {
		update_option(self::LAST_POLL_KEY, time(), false);
	    }
	}

	if (!self::is_active()) {
	    delete_option(self::NEW_BOOKINGS_KEY);
	    return;
	}

	// The old queue can hold tens of thousands of ids: keep only those that
	// are still recent bookings, with one query instead of one per id.
	global $wpdb;
	$recent = $wpdb->get_col($wpdb->prepare(
	    "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_date_gmt > %s",
	    \SLN_Plugin::POST_TYPE_BOOKING,
	    gmdate('Y-m-d H:i:s', time() - self::MAX_AGE_DAYS * DAY_IN_SECONDS)
	));
	$ids = array_values(array_intersect(self::get_new_bookings_ids(), array_map('intval', $recent)));
	// Rewrite even when unchanged: this also turns autoload off.
	delete_option(self::NEW_BOOKINGS_KEY);
	self::update_new_bookings_ids($ids);
    }

}
