<?php

/**
 * Multi-assistant hold rule (High-end availability mode).
 *
 * When one booking has services with two or more assistants, every one of them
 * stays busy for the whole booking (breaks excluded), not only during their own
 * services. Example: Mario 16:00-17:30 + Emanuela 17:30-17:50 holds Emanuela
 * from 16:00 too.
 *
 * Single source for the availability engine, the assistant view of the calendar
 * and the AI explanation, so the three never disagree.
 */
class SLN_Helper_Availability_MultiAttendantHold
{
    const SETTING = 'multi_attendant_hold';

    /**
     * On by default: an unset value keeps the behaviour shipped since 10.29.x.
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $settings = SLN_Plugin::getInstance()->getSettings();
        if ($settings->getAvailabilityMode() !== 'highend') {
            return false;
        }
        $val = $settings->get(self::SETTING);
        if ($val === null || $val === '') {
            return true;
        }

        return (bool) $val;
    }

    /**
     * Assistants held for the whole booking, keyed by id. Empty when the rule
     * does not apply (one assistant only, or partner-scoped parallel lines).
     *
     * An assistant who only works a partner-scoped parallel line stays busy for
     * that line alone, so a 30 min service frees its assistant while the paired
     * 60 min service continues.
     *
     * @param SLN_Wrapper_Booking $booking
     * @param bool                $ignoreSetting
     * @return SLN_Wrapper_Attendant[]
     */
    public static function getHeldAttendants($booking, $ignoreSetting = false)
    {
        if (! $ignoreSetting && ! self::isEnabled()) {
            return array();
        }
        $all    = array();
        $onOpen = array();
        foreach ($booking->getBookingServices()->getItems() as $bookingService) {
            $partnerScoped = $bookingService->getParallelExec() && $bookingService->isParallelPartnerScoped();
            foreach (self::lineAttendants($bookingService) as $id => $attendant) {
                $all[$id] = $attendant;
                if (! $partnerScoped) {
                    $onOpen[$id] = true;
                }
            }
        }
        $held = array();
        foreach ($all as $id => $attendant) {
            if (! empty($onOpen[$id])) {
                $held[$id] = $attendant;
            }
        }

        return count($held) > 1 ? $held : array();
    }

    /**
     * Periods the held assistants are busy (union of the booking lines, breaks
     * excluded). Each item: array(start DateTime, end DateTime), end excluded.
     *
     * @param SLN_Wrapper_Booking $booking
     * @return array
     */
    public static function getBusySegments($booking)
    {
        $segments = array();
        foreach ($booking->getBookingServices()->getItems() as $bookingService) {
            if ($bookingService->getParallelExec() && $bookingService->isParallelPartnerScoped()) {
                continue;
            }
            $start      = $bookingService->getStartsAt();
            $end        = $bookingService->getEndsAt();
            $breakStart = $bookingService->getBreakStartsAt();
            $breakEnd   = $bookingService->getBreakEndsAt();
            if ($breakStart && $breakEnd && $breakStart != $breakEnd && $breakStart >= $start && $breakEnd <= $end) {
                $segments[] = array(clone $start, clone $breakStart);
                if ($breakEnd < $end) {
                    $segments[] = array(clone $breakEnd, clone $end);
                }
            } else {
                $segments[] = array(clone $start, clone $end);
            }
        }

        return self::merge($segments);
    }

    /**
     * Periods each held assistant is blocked by the rule while not working one
     * of their own services in the booking: what the calendar draws as a hold
     * and the AI names as the cause.
     *
     * @param SLN_Wrapper_Booking $booking
     * @param bool                $ignoreSetting
     * @return array attendant id => list of array('start' => DateTime, 'end' => DateTime,
     *               'with' => assistant names working meanwhile, keyed by id)
     */
    public static function getHoldIntervals($booking, $ignoreSetting = false)
    {
        $held = self::getHeldAttendants($booking, $ignoreSetting);
        if (! $held) {
            return array();
        }
        $busy = self::getBusySegments($booking);
        $out  = array();
        foreach ($held as $attId => $attendant) {
            $own = array();
            foreach ($booking->getBookingServices()->getItems() as $bookingService) {
                if (isset(self::lineAttendants($bookingService)[$attId])) {
                    $own[] = array(clone $bookingService->getStartsAt(), clone $bookingService->getEndsAt());
                }
            }
            $free = self::subtract($busy, self::merge($own));
            foreach ($free as $seg) {
                $with = array();
                foreach ($booking->getBookingServices()->getItems() as $bookingService) {
                    if ($bookingService->getStartsAt() < $seg[1] && $bookingService->getEndsAt() > $seg[0]) {
                        foreach (self::lineAttendants($bookingService) as $id => $att) {
                            if ($id != $attId) {
                                $with[$id] = $att->getName();
                            }
                        }
                    }
                }
                $out[$attId][] = array('start' => $seg[0], 'end' => $seg[1], 'with' => $with);
            }
        }

        return $out;
    }

    /**
     * Hold periods for the app calendar (REST field assistant_holds). Empty
     * when the setting is off.
     *
     * @param SLN_Wrapper_Booking $booking
     * @return array list of array(assistant_id, start H:i, end H:i, with)
     */
    public static function toApiArray($booking)
    {
        $out = array();
        foreach (self::getHoldIntervals($booking) as $attId => $intervals) {
            foreach ($intervals as $hold) {
                $out[] = array(
                    'assistant_id' => (int) $attId,
                    'start'        => $hold['start']->format('H:i'),
                    'end'          => $hold['end']->format('H:i'),
                    'with'         => implode(', ', $hold['with']),
                );
            }
        }

        return $out;
    }

    /**
     * @param SLN_Wrapper_Booking_Service $bookingService
     * @return SLN_Wrapper_Attendant[]
     */
    public static function lineAttendants($bookingService)
    {
        $out       = array();
        $attendant = $bookingService->getAttendant();
        if ($attendant && ! is_array($attendant)) {
            $out[$attendant->getId()] = $attendant;
        } elseif (is_array($attendant)) {
            foreach ($attendant as $att) {
                if ($att) {
                    $out[$att->getId()] = $att;
                }
            }
        }

        return $out;
    }

    private static function merge(array $segments)
    {
        $segments = array_values(array_filter($segments, function ($s) {
            return $s[1] > $s[0];
        }));
        usort($segments, function ($a, $b) {
            return $a[0]->getTimestamp() - $b[0]->getTimestamp();
        });
        $out = array();
        foreach ($segments as $seg) {
            $last = count($out) - 1;
            if ($last >= 0 && $seg[0] <= $out[$last][1]) {
                if ($seg[1] > $out[$last][1]) {
                    $out[$last][1] = $seg[1];
                }
            } else {
                $out[] = $seg;
            }
        }

        return $out;
    }

    private static function subtract(array $from, array $remove)
    {
        $out = array();
        foreach ($from as $seg) {
            $pieces = array($seg);
            foreach ($remove as $r) {
                $next = array();
                foreach ($pieces as $p) {
                    if ($r[1] <= $p[0] || $r[0] >= $p[1]) {
                        $next[] = $p;
                        continue;
                    }
                    if ($r[0] > $p[0]) {
                        $next[] = array($p[0], $r[0]);
                    }
                    if ($r[1] < $p[1]) {
                        $next[] = array($r[1], $p[1]);
                    }
                }
                $pieces = $next;
            }
            $out = array_merge($out, $pieces);
        }

        return $out;
    }
}
