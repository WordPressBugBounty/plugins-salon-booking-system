<?php

/**
 * Confirm-first: assign one assistant to many existing reservations at once
 * (e.g. “assign every booking without an assistant to Enrico”).
 *
 * Only the `attendant` of each service row in _sln_booking_services changes;
 * date, time, price, status and customer stay as they are. Undo restores the
 * previous assistant on every row that still holds the one we set.
 */
class SLN_AI_Tools_BulkAssignAssistant extends SLN_AI_Tools_Abstract
{
	const MAX_BOOKINGS = 5000;
	const EXAMPLES     = 5;

	public function getName()
	{
		return 'assign_bookings_assistant';
	}

	public function getTier()
	{
		return 'confirm';
	}

	/**
	 * @param array $arguments
	 * @return array|WP_Error
	 */
	public function preview(array $arguments)
	{
		$mapped = $this->mapArguments($arguments);
		if (is_wp_error($mapped)) {
			return $mapped;
		}

		$plan = $this->plan($mapped, null);
		$lang = $mapped['lang'];
		if (! $plan['changes']) {
			return new WP_Error('sln_ai_bulk_assign_none', $this->formatNothingToDo($mapped, $plan, $lang));
		}
		if (count($plan['changes']) > self::MAX_BOOKINGS) {
			return new WP_Error(
				'sln_ai_bulk_assign_too_many',
				sprintf(
					/* translators: 1: bookings found, 2: maximum */
					__('%1$d bookings match, more than the %2$d allowed at once. Narrow it with a date range.', 'salon-booking-system'),
					count($plan['changes']),
					self::MAX_BOOKINGS
				)
			);
		}

		$mapped['booking_ids'] = array_map('intval', array_keys($plan['changes']));

		return array(
			'ok'        => true,
			'summary'   => $this->formatSummary($mapped, $plan, $lang),
			'arguments' => $mapped,
			'tool'      => $this->getName(),
			'proposed'  => array(
				'assistant_id' => $mapped['assistant_id'],
				'bookings'     => count($plan['changes']),
				'services'     => $plan['services_changed'],
			),
		);
	}

	/**
	 * @param array $arguments Mapped arguments stored by preview().
	 * @return array|WP_Error
	 */
	public function apply(array $arguments)
	{
		$mapped = $this->mapArguments($arguments);
		if (is_wp_error($mapped)) {
			return $mapped;
		}
		// Only the bookings the merchant saw in the preview.
		$only = isset($arguments['booking_ids']) && is_array($arguments['booking_ids'])
			? array_map('absint', $arguments['booking_ids'])
			: array();
		if (! $only) {
			return new WP_Error('sln_ai_bulk_assign_none', __('The preview is missing its booking list. Ask again.', 'salon-booking-system'));
		}

		@set_time_limit(300);
		$plan   = $this->plan($mapped, $only);
		$before = array();
		foreach ($plan['changes'] as $id => $rows) {
			$services = get_post_meta($id, '_sln_booking_services', true);
			if (! is_array($services)) {
				continue;
			}
			$old = array();
			foreach ($rows as $k => $newValue) {
				$old[ $k ] = isset($services[ $k ]['attendant']) ? $services[ $k ]['attendant'] : false;
				$services[ $k ]['attendant'] = $newValue;
			}
			if ($this->writeServices($id, $services)) {
				$before[ $id ] = array('old' => $old, 'new' => $rows);
			}
		}

		if (! $before) {
			return new WP_Error('sln_ai_bulk_assign_none', __('Nothing left to change: those bookings were already updated.', 'salon-booking-system'));
		}

		$this->afterBulkWrite();
		$lang = $mapped['lang'];

		return array(
			'ok'      => true,
			'before'  => array('_bulk_assign' => true, 'lang' => $lang, 'bookings' => $before),
			'after'   => array('assistant_id' => $mapped['assistant_id'], 'count' => count($before)),
			'message' => SLN_AI_Language::phrase(
				$lang,
				'bulk_assign_done',
				__('%1$s assigned to %2$d bookings.', 'salon-booking-system'),
				array($mapped['assistant_name'], count($before))
			),
		);
	}

	/**
	 * @param mixed $previous
	 * @return array|WP_Error
	 */
	public function restore($previous)
	{
		if (! is_array($previous) || empty($previous['_bulk_assign']) || empty($previous['bookings']) || ! is_array($previous['bookings'])) {
			return new WP_Error('sln_ai_restore', __('Cannot undo the bulk assistant change.', 'salon-booking-system'));
		}

		@set_time_limit(300);
		$restored = 0;
		foreach ($previous['bookings'] as $id => $row) {
			$id       = absint($id);
			$services = get_post_meta($id, '_sln_booking_services', true);
			if (! $id || ! is_array($services) || empty($row['old']) || ! is_array($row['old'])) {
				continue;
			}
			$touched = false;
			foreach ($row['old'] as $k => $oldValue) {
				$set = isset($row['new'][ $k ]) ? $row['new'][ $k ] : null;
				// Leave rows edited again after the bulk change alone.
				if (! isset($services[ $k ]) || ! array_key_exists('attendant', $services[ $k ]) || $services[ $k ]['attendant'] != $set) {
					continue;
				}
				$services[ $k ]['attendant'] = $oldValue;
				$touched = true;
			}
			if ($touched && $this->writeServices($id, $services)) {
				$restored++;
			}
		}

		$this->afterBulkWrite();

		return array(
			'ok'      => true,
			'message' => SLN_AI_Language::phrase(
				isset($previous['lang']) ? (string) $previous['lang'] : 'en',
				'bulk_assign_undone',
				/* translators: %d: number of bookings */
				__('Bulk assistant change undone on %d bookings.', 'salon-booking-system'),
				array($restored)
			),
		);
	}

	/**
	 * Save one booking's services row list without the per-booking meta hooks.
	 *
	 * update_post_meta() fires SLN_PostType_Booking::onBookingMetaUpdate, which clears
	 * every availability transient and queues a salon_cache rebuild for each booking:
	 * about 2 minutes for 1,100 bookings, past most hosts' time limit. Only the assistant
	 * changes here, so afterBulkWrite() rebuilds those caches once instead.
	 *
	 * @param int   $id
	 * @param array $services
	 * @return bool
	 */
	private function writeServices($id, array $services)
	{
		global $wpdb;
		$done = $wpdb->update(
			$wpdb->postmeta,
			array('meta_value' => maybe_serialize($services)),
			array('post_id' => (int) $id, 'meta_key' => '_sln_booking_services'),
			array('%s'),
			array('%d', '%s')
		);
		wp_cache_delete((int) $id, 'post_meta');
		clean_post_cache((int) $id);

		return $done !== false;
	}

	private function afterBulkWrite()
	{
		if (class_exists('SLN_WeeklySchedule_Cache')) {
			SLN_WeeklySchedule_Cache::flush();
		}
		$this->refreshBookingCaches();
	}

	/**
	 * @param array $arguments
	 * @return array|WP_Error
	 */
	private function mapArguments(array $arguments)
	{
		$lang = isset($arguments['lang']) && is_string($arguments['lang']) && $arguments['lang'] !== ''
			? $arguments['lang']
			: SLN_AI_Language::detect(isset($arguments['_user_message']) ? (string) $arguments['_user_message'] : '');

		$att = SLN_AI_Tools_BookingWriteHelper::resolveAssistant($this->plugin, $arguments);
		if (is_wp_error($att)) {
			return $att;
		}
		if (! $att) {
			return new WP_Error('sln_ai_bulk_assign_assistant', __('Which assistant should get the bookings? Give a name or id.', 'salon-booking-system'));
		}

		$from = null;
		if (! empty($arguments['from_assistant_id']) || ! empty($arguments['from_assistant_name'])) {
			$from = SLN_AI_Tools_BookingWriteHelper::resolveAssistant(
				$this->plugin,
				array(
					'assistant_id'   => isset($arguments['from_assistant_id']) ? $arguments['from_assistant_id'] : 0,
					'assistant_name' => isset($arguments['from_assistant_name']) ? $arguments['from_assistant_name'] : '',
				)
			);
			if (is_wp_error($from)) {
				return $from;
			}
			if ($from && (int) $from->getId() === (int) $att->getId()) {
				return new WP_Error('sln_ai_bulk_assign_same', __('The two assistants are the same.', 'salon-booking-system'));
			}
		}

		$service = null;
		if (! empty($arguments['service_id']) || ! empty($arguments['service_name'])) {
			$service = SLN_AI_Tools_BookingWriteHelper::resolveService($this->plugin, $arguments);
			if (is_wp_error($service)) {
				return $service;
			}
		}

		$fromDate = $this->normalizeDate(isset($arguments['from_date']) ? $arguments['from_date'] : '');
		$toDate   = $this->normalizeDate(isset($arguments['to_date']) ? $arguments['to_date'] : '');
		$period   = isset($arguments['period']) && in_array($arguments['period'], array('future', 'past', 'all'), true)
			? $arguments['period']
			: 'all';
		$today = current_time('Y-m-d');
		if ($period === 'future' && ($fromDate === '' || $fromDate < $today)) {
			$fromDate = $today;
		}
		if ($period === 'past') {
			$yesterday = gmdate('Y-m-d', strtotime($today . ' -1 day'));
			if ($toDate === '' || $toDate > $yesterday) {
				$toDate = $yesterday;
			}
		}
		if ($fromDate !== '' && $toDate !== '' && $fromDate > $toDate) {
			return new WP_Error('sln_ai_bulk_assign_dates', __('The start date is after the end date.', 'salon-booking-system'));
		}

		$scope = isset($arguments['scope']) && $arguments['scope'] === 'all' ? 'all' : 'unassigned';
		if ($from) {
			$scope = 'from_assistant';
		}

		return array(
			'lang'                => $lang,
			'assistant_id'        => (int) $att->getId(),
			'assistant_name'      => (string) $att->getName(),
			'from_assistant_id'   => $from ? (int) $from->getId() : 0,
			'from_assistant_name' => $from ? (string) $from->getName() : '',
			'service_id'          => $service ? (int) $service->getId() : 0,
			'service_name'        => $service ? (string) $service->getName() : '',
			'scope'               => $scope,
			'period'              => $period,
			'from_date'           => $fromDate,
			'to_date'             => $toDate,
			'include_unoffered'   => ! empty($arguments['include_unoffered']),
		);
	}

	/**
	 * @param string $value
	 * @return string Y-m-d or ''
	 */
	private function normalizeDate($value)
	{
		$value = trim((string) $value);
		if ($value === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
			return '';
		}

		return $value;
	}

	/**
	 * Work out which service rows change, without writing.
	 *
	 * @param array      $mapped
	 * @param int[]|null $only Restrict to these booking ids (apply).
	 * @return array
	 */
	private function plan(array $mapped, $only)
	{
		$attId     = $mapped['assistant_id'];
		$attendant = $this->plugin->createAttendant($attId);
		$offersAll = $attendant->hasAllServices();

		$out = array(
			'changes'               => array(),
			'services_changed'      => 0,
			'skipped_not_offered'   => 0,
			'skipped_no_assistants' => 0,
			'skipped_other'         => 0,
			'already'               => 0,
			'first_date'            => '',
			'last_date'             => '',
			'examples'              => array(),
			'conflicts'             => 0,
		);

		$query = array(
			'post_type'        => SLN_Plugin::POST_TYPE_BOOKING,
			'post_status'      => 'any',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		);
		$metaQuery = array();
		if ($mapped['from_date'] !== '') {
			$metaQuery[] = array('key' => '_sln_booking_date', 'value' => $mapped['from_date'], 'compare' => '>=', 'type' => 'DATE');
		}
		if ($mapped['to_date'] !== '') {
			$metaQuery[] = array('key' => '_sln_booking_date', 'value' => $mapped['to_date'], 'compare' => '<=', 'type' => 'DATE');
		}
		if ($metaQuery) {
			$query['meta_query'] = $metaQuery;
		}
		if ($only !== null) {
			$query['post__in'] = $only;
		}

		$ids        = get_posts($query);
		$serviceOk  = array();
		$skipStatus = array(SLN_Enum_BookingStatus::DRAFT, SLN_Enum_BookingStatus::TRASH);

		foreach (array_chunk($ids, 500) as $chunk) {
			update_meta_cache('post', $chunk);
			foreach ($chunk as $id) {
				if (in_array(get_post_status($id), $skipStatus, true)) {
					continue;
				}
				$services = get_post_meta($id, '_sln_booking_services', true);
				if (! is_array($services) || ! $services) {
					continue;
				}
				$rows = array();
				foreach ($services as $k => $item) {
					if (! is_array($item) || empty($item['service'])) {
						continue;
					}
					$sid = (int) $item['service'];
					if ($mapped['service_id'] && $sid !== $mapped['service_id']) {
						continue;
					}
					$current = isset($item['attendant']) ? $item['attendant'] : false;
					$ids_now = is_array($current) ? array_map('intval', $current) : ($current ? array((int) $current) : array());

					if (in_array($attId, $ids_now, true)) {
						$out['already']++;
						continue;
					}
					if ($mapped['scope'] === 'from_assistant') {
						if (! in_array($mapped['from_assistant_id'], $ids_now, true)) {
							continue;
						}
					} elseif ($ids_now && $mapped['scope'] === 'unassigned') {
						$out['skipped_other']++;
						continue;
					}
					if ($ids_now && count($ids_now) > 1) {
						// Several assistants on one service: not a single-assistant swap.
						$out['skipped_other']++;
						continue;
					}

					if (! isset($serviceOk[ $sid ])) {
						$svc = $this->plugin->createService($sid);
						$serviceOk[ $sid ] = array(
							'exists'  => ! $svc->isEmpty(),
							'needs'   => ! $svc->isEmpty() && $svc->isAttendantsEnabled(),
							'offered' => $offersAll || (! $svc->isEmpty() && $attendant->hasService($svc)),
							'multi'   => ! $svc->isEmpty() && $svc->isMultipleAttendantsForServiceEnabled(),
						);
					}
					$info = $serviceOk[ $sid ];
					if (! $info['needs']) {
						$out['skipped_no_assistants']++;
						continue;
					}
					if (! $info['offered'] && ! $mapped['include_unoffered']) {
						$out['skipped_not_offered']++;
						continue;
					}
					// Same shape the plugin writes: a list for multi-assistant services, an id otherwise.
					$rows[ $k ] = $info['multi'] ? array($attId) : $attId;
				}
				if (! $rows) {
					continue;
				}
				$out['changes'][ $id ]  = $rows;
				$out['services_changed'] += count($rows);

				$date = (string) get_post_meta($id, '_sln_booking_date', true);
				if ($date !== '') {
					if ($out['first_date'] === '' || $date < $out['first_date']) {
						$out['first_date'] = $date;
					}
					if ($out['last_date'] === '' || $date > $out['last_date']) {
						$out['last_date'] = $date;
					}
				}
				if (count($out['examples']) < self::EXAMPLES) {
					$out['examples'][] = array(
						'id'   => $id,
						'date' => $date,
						'time' => (string) get_post_meta($id, '_sln_booking_time', true),
						'name' => trim(get_post_meta($id, '_sln_booking_firstname', true) . ' ' . get_post_meta($id, '_sln_booking_lastname', true)),
					);
				}
			}
		}

		if ($only === null && $out['changes']) {
			$out['conflicts'] = $this->countFutureOverlaps($attId, $out['changes']);
		}

		return $out;
	}

	/**
	 * Upcoming bookings that would overlap another appointment of the same assistant
	 * (an existing one, or another booking in this batch). A warning only.
	 *
	 * @param int   $attId
	 * @param array $changes booking id => rows
	 * @return int
	 */
	private function countFutureOverlaps($attId, array $changes)
	{
		$today   = current_time('Y-m-d');
		$ignore  = array(SLN_Enum_BookingStatus::CANCELED, SLN_Enum_BookingStatus::ERROR, SLN_Enum_BookingStatus::DRAFT, SLN_Enum_BookingStatus::TRASH);
		$byDate  = array();
		$ids     = get_posts(
			array(
				'post_type'        => SLN_Plugin::POST_TYPE_BOOKING,
				'post_status'      => 'any',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_query'       => array(
					array('key' => '_sln_booking_date', 'value' => $today, 'compare' => '>=', 'type' => 'DATE'),
				),
			)
		);

		foreach (array_chunk($ids, 500) as $chunk) {
			update_meta_cache('post', $chunk);
			foreach ($chunk as $id) {
				if (in_array(get_post_status($id), $ignore, true)) {
					continue;
				}
				$services = get_post_meta($id, '_sln_booking_services', true);
				if (! is_array($services)) {
					continue;
				}
				foreach ($services as $k => $item) {
					if (! is_array($item)) {
						continue;
					}
					$att  = isset($item['attendant']) ? $item['attendant'] : false;
					$list = is_array($att) ? array_map('intval', $att) : ($att ? array((int) $att) : array());
					$mine = in_array($attId, $list, true) || isset($changes[ $id ][ $k ]);
					if (! $mine) {
						continue;
					}
					$span = $this->rowSpan($item);
					if ($span) {
						$byDate[ $span[0] ][] = array($id, $span[1], $span[2], isset($changes[ $id ][ $k ]));
					}
				}
			}
		}

		$conflicting = array();
		foreach ($byDate as $rows) {
			$n = count($rows);
			for ($i = 0; $i < $n; $i++) {
				for ($j = $i + 1; $j < $n; $j++) {
					list($idA, $startA, $endA, $newA) = $rows[ $i ];
					list($idB, $startB, $endB, $newB) = $rows[ $j ];
					if ($idA === $idB || (! $newA && ! $newB)) {
						continue;
					}
					if ($startA < $endB && $startB < $endA) {
						if ($newA) {
							$conflicting[ $idA ] = true;
						}
						if ($newB) {
							$conflicting[ $idB ] = true;
						}
					}
				}
			}
		}

		return count($conflicting);
	}

	/**
	 * @param array $item Service row.
	 * @return array|null [date, start minute, end minute]
	 */
	private function rowSpan(array $item)
	{
		if (empty($item['start_date']) || empty($item['start_time'])) {
			return null;
		}
		$start = SLN_Func::getMinutesFromDuration($item['start_time']);
		$len   = ! empty($item['duration']) ? SLN_Func::getMinutesFromDuration($item['duration']) : 0;
		if ($len <= 0) {
			return null;
		}

		return array((string) $item['start_date'], $start, $start + $len);
	}

	/**
	 * @param array  $mapped
	 * @param array  $plan
	 * @param string $lang
	 * @return string
	 */
	private function formatSummary(array $mapped, array $plan, $lang)
	{
		$lines   = array();
		$lines[] = SLN_AI_Language::phrase(
			$lang,
			'bulk_assign_summary',
			__('Assign %1$s to %2$d bookings (%3$d services).', 'salon-booking-system'),
			array($mapped['assistant_name'], count($plan['changes']), $plan['services_changed'])
		);

		if ($mapped['scope'] === 'from_assistant') {
			$lines[] = SLN_AI_Language::phrase($lang, 'bulk_assign_scope_from', __('Replaces %s on those services.', 'salon-booking-system'), array($mapped['from_assistant_name']));
		} elseif ($mapped['scope'] === 'all') {
			$lines[] = SLN_AI_Language::phrase($lang, 'bulk_assign_scope_all', __('Services without an assistant and services assigned to someone else.', 'salon-booking-system'));
		} else {
			$lines[] = SLN_AI_Language::phrase($lang, 'bulk_assign_scope_unassigned', __('Only services without an assistant.', 'salon-booking-system'));
		}
		if ($mapped['service_name'] !== '') {
			$lines[] = SLN_AI_Language::phrase($lang, 'bulk_assign_service', __('Service: %s.', 'salon-booking-system'), array($mapped['service_name']));
		}
		if ($plan['first_date'] !== '') {
			$lines[] = SLN_AI_Language::phrase(
				$lang,
				'bulk_assign_range',
				__('Booking dates: %1$s – %2$s.', 'salon-booking-system'),
				array($this->formatDate($plan['first_date']), $this->formatDate($plan['last_date']))
			);
		}
		if ($plan['skipped_not_offered']) {
			$lines[] = SLN_AI_Language::phrase(
				$lang,
				'bulk_assign_skip_not_offered',
				__('%1$d services skipped because %2$s does not offer them. Ask to include them anyway if that is wrong.', 'salon-booking-system'),
				array($plan['skipped_not_offered'], $mapped['assistant_name'])
			);
		}
		if ($plan['skipped_no_assistants']) {
			$lines[] = SLN_AI_Language::phrase(
				$lang,
				'bulk_assign_skip_no_assistants',
				__('%d services skipped because they do not use assistants.', 'salon-booking-system'),
				array($plan['skipped_no_assistants'])
			);
		}
		if ($plan['skipped_other'] && $mapped['scope'] === 'unassigned') {
			$lines[] = SLN_AI_Language::phrase(
				$lang,
				'bulk_assign_skip_other',
				__('%d services already have another assistant and stay as they are.', 'salon-booking-system'),
				array($plan['skipped_other'])
			);
		}
		if ($plan['conflicts']) {
			$lines[] = '';
			$lines[] = SLN_AI_Language::phrase(
				$lang,
				'bulk_assign_conflicts',
				__('Warning: %1$d upcoming bookings would overlap with other appointments of %2$s.', 'salon-booking-system'),
				array($plan['conflicts'], $mapped['assistant_name'])
			);
		}

		if ($plan['examples']) {
			$lines[] = '';
			$lines[] = SLN_AI_Language::phrase($lang, 'bulk_assign_examples', __('For example:', 'salon-booking-system'));
			foreach ($plan['examples'] as $ex) {
				$lines[] = sprintf('- #%d %s %s %s', $ex['id'], $this->formatDate($ex['date']), $ex['time'], $ex['name']);
			}
		}
		$lines[] = '';
		$lines[] = SLN_AI_Language::phrase($lang, 'bulk_assign_undo_note', __('Only the assistant changes. You can undo it afterwards.', 'salon-booking-system'));

		return implode("\n", $lines);
	}

	/**
	 * @param array  $mapped
	 * @param array  $plan
	 * @param string $lang
	 * @return string
	 */
	private function formatNothingToDo(array $mapped, array $plan, $lang)
	{
		$msg = SLN_AI_Language::phrase(
			$lang,
			'bulk_assign_none',
			__('No bookings to change for %s with these filters.', 'salon-booking-system'),
			array($mapped['assistant_name'])
		);
		$why = array();
		if ($plan['already']) {
			$why[] = sprintf('already assigned: %d', $plan['already']);
		}
		if ($plan['skipped_other']) {
			$why[] = sprintf('assigned to another assistant: %d', $plan['skipped_other']);
		}
		if ($plan['skipped_not_offered']) {
			$why[] = sprintf('service not offered by the assistant: %d', $plan['skipped_not_offered']);
		}
		if ($plan['skipped_no_assistants']) {
			$why[] = sprintf('service without assistants: %d', $plan['skipped_no_assistants']);
		}

		return $why ? $msg . ' (' . implode('; ', $why) . ')' : $msg;
	}

	/**
	 * @param string $date Y-m-d
	 * @return string
	 */
	private function formatDate($date)
	{
		if ($date === '') {
			return '';
		}
		try {
			return $this->plugin->format()->date(new SLN_DateTime($date));
		} catch (Exception $e) {
			return $date;
		}
	}
}
