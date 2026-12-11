<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_calculatestudytime;

defined('MOODLE_INTERNAL') || die();

/**
 * Manager for study time tracking, goals, exam countdown, streak calendar, and charts.
 *
 * @package   local_calculatestudytime
 * @copyright 2026 Khoa
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class studytime_manager {
    /** @var int Maximum seconds accepted in a single heartbeat. */
    public const MAX_HEARTBEAT_SECONDS = 120;

    /**
     * Record active study seconds for a user and course on today's date.
     *
     * @param int $userid
     * @param int $seconds
     * @param int $courseid
     * @return array Updated KPI stats
     */
    public static function record_time(int $userid, int $seconds, int $courseid = 0): array {
        global $DB;

        $seconds = max(1, min(self::MAX_HEARTBEAT_SECONDS, $seconds));
        $courseid = $courseid > 1 ? $courseid : 0;
        $now = time();
        $today = self::now_dt()->format('Y-m-d');

        $record = $DB->get_record('local_calculatestudytime', [
            'userid' => $userid,
            'courseid' => $courseid,
            'studydate' => $today,
        ]);

        if ($record) {
            $record->duration += $seconds;
            $record->timemodified = $now;
            $DB->update_record('local_calculatestudytime', $record);
        } else {
            $DB->insert_record('local_calculatestudytime', (object) [
                'userid' => $userid,
                'courseid' => $courseid,
                'studydate' => $today,
                'duration' => $seconds,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        $hour = (int) self::now_dt()->format('G');
        $hourly = $DB->get_record('local_calculatestudytime_hourly', [
            'userid' => $userid,
            'studydate' => $today,
            'studyhour' => $hour,
        ]);
        if ($hourly) {
            $hourly->duration += $seconds;
            $hourly->timemodified = $now;
            $DB->update_record('local_calculatestudytime_hourly', $hourly);
        } else {
            $DB->insert_record('local_calculatestudytime_hourly', (object) [
                'userid' => $userid,
                'studydate' => $today,
                'studyhour' => $hour,
                'duration' => $seconds,
                'timemodified' => $now,
            ]);
        }

        return self::get_kpi_stats($userid);
    }

    /**
     * Get top-bar KPI stats: 1 day, 1 week, 1 month, 1 year.
     *
     * @param int $userid
     * @return array
     */
    public static function get_kpi_stats(int $userid): array {
        global $DB;

        $now = self::now_dt();
        $todaystr = $now->format('Y-m-d');
        $dow = (int) $now->format('N');
        $weekstr = $now->modify('-' . ($dow - 1) . ' days')->format('Y-m-d');
        $monthstr = $now->format('Y-m-01');
        $yearstr = $now->format('Y-01-01');
        $earliest = min($weekstr, $yearstr);

        $records = $DB->get_records_select(
            'local_calculatestudytime',
            'userid = :userid AND studydate >= :since',
            ['userid' => $userid, 'since' => $earliest],
            '',
            'id, studydate, duration'
        );

        $totals = ['today' => 0, 'week' => 0, 'month' => 0, 'year' => 0];
        foreach ($records as $rec) {
            $d = $rec->studydate;
            $dur = (int) $rec->duration;
            if ($d >= $todaystr) {
                $totals['today'] += $dur;
            }
            if ($d >= $weekstr) {
                $totals['week'] += $dur;
            }
            if ($d >= $monthstr) {
                $totals['month'] += $dur;
            }
            if ($d >= $yearstr) {
                $totals['year'] += $dur;
            }
        }

        $totalall = (int) $DB->get_field_sql(
            'SELECT COALESCE(SUM(duration), 0) FROM {local_calculatestudytime} WHERE userid = :userid',
            ['userid' => $userid]
        );

        $out = [];
        foreach ($totals as $k => $sec) {
            $out[$k . 'seconds'] = $sec;
            $out[$k . 'formatted'] = self::format_hm($sec, false);
        }
        $out['totalallseconds'] = $totalall;
        $out['totalallformatted'] = self::format_hm($totalall, false);
        $out['totalallcolon'] = sprintf('%02d : %02d', intdiv($totalall, 3600), intdiv($totalall % 3600, 60));
        return $out;
    }

    /**
     * Get user's goal cards (Overall + enrolled courses + custom subjects).
     *
     * @param int $userid
     * @return array
     */
    public static function get_goals(int $userid): array {
        global $DB;

        $saved = $DB->get_records('local_calculatestudytime_goal', ['userid' => $userid], 'sortorder ASC, id ASC');
        $bykey = [];
        foreach ($saved as $row) {
            $bykey[$row->subjectkey] = $row;
        }

        $cards = [];
        $overall = $bykey['overall'] ?? null;
        $cards[] = [
            'subjectkey' => 'overall',
            'courseid' => 0,
            'subjectname' => $overall ? $overall->subjectname : get_string('overallscore', 'local_calculatestudytime'),
            'targetscore' => $overall && $overall->targetscore !== '' ? $overall->targetscore : '—',
            'rawscore' => $overall ? $overall->targetscore : '',
            'isoverall' => true,
            'iscustom' => false,
        ];

        $courses = enrol_get_users_courses($userid, true, 'id, fullname, shortname');
        foreach ($courses as $course) {
            $key = 'course_' . $course->id;
            $row = $bykey[$key] ?? null;
            $name = format_string($course->fullname ?: $course->shortname);
            $cards[] = [
                'subjectkey' => $key,
                'courseid' => (int) $course->id,
                'subjectname' => $name,
                'targetscore' => $row && $row->targetscore !== '' ? $row->targetscore : '—',
                'rawscore' => $row ? $row->targetscore : '',
                'isoverall' => false,
                'iscustom' => false,
            ];
        }

        foreach ($saved as $row) {
            if (strpos($row->subjectkey, 'custom_') === 0) {
                $cards[] = [
                    'subjectkey' => $row->subjectkey,
                    'courseid' => 0,
                    'subjectname' => $row->subjectname,
                    'targetscore' => $row->targetscore !== '' ? $row->targetscore : '—',
                    'rawscore' => $row->targetscore,
                    'isoverall' => false,
                    'iscustom' => true,
                ];
            }
        }

        return $cards;
    }

    /**
     * Save or update a target score goal.
     *
     * @param int $userid
     * @param string $subjectkey
     * @param string $subjectname
     * @param string $targetscore
     * @param int $courseid
     * @return array
     */
    public static function save_goal(
        int $userid,
        string $subjectkey,
        string $subjectname,
        string $targetscore,
        int $courseid = 0
    ): array {
        global $DB;

        $now = time();
        $subjectkey = trim($subjectkey);
        if ($subjectkey === '' || $subjectkey === 'new') {
            $subjectkey = 'custom_' . substr(sha1($userid . '_' . $now . '_' . mt_rand()), 0, 10);
        }

        $targetscore = trim($targetscore);
        $subjectname = trim($subjectname);
        if ($subjectkey === 'overall' && $subjectname === '') {
            $subjectname = get_string('overallscore', 'local_calculatestudytime');
        }

        $existing = $DB->get_record('local_calculatestudytime_goal', [
            'userid' => $userid,
            'subjectkey' => $subjectkey,
        ]);

        if ($existing) {
            if ($subjectname !== '') {
                $existing->subjectname = $subjectname;
            }
            $existing->targetscore = $targetscore;
            $existing->timemodified = $now;
            $DB->update_record('local_calculatestudytime_goal', $existing);
        } else {
            $DB->insert_record('local_calculatestudytime_goal', (object) [
                'userid' => $userid,
                'courseid' => $courseid,
                'subjectkey' => $subjectkey,
                'subjectname' => $subjectname !== '' ? $subjectname : $subjectkey,
                'targetscore' => $targetscore,
                'sortorder' => $subjectkey === 'overall' ? 0 : 10,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        return [
            'subjectkey' => $subjectkey,
            'subjectname' => $subjectname,
            'targetscore' => $targetscore !== '' ? $targetscore : '—',
            'rawscore' => $targetscore,
        ];
    }

    /**
     * Delete a custom target score goal for a user.
     *
     * @param int $userid
     * @param string $subjectkey
     * @return bool
     */
    public static function delete_goal(int $userid, string $subjectkey): bool {
        global $DB;

        $subjectkey = trim($subjectkey);
        if (strpos($subjectkey, 'custom_') !== 0) {
            return false;
        }

        return $DB->delete_records('local_calculatestudytime_goal', [
            'userid' => $userid,
            'subjectkey' => $subjectkey,
        ]);
    }

    /**
     * Get user's exam date and countdown days.
     *
     * @param int $userid
     * @return array
     */
    public static function get_exam_info(int $userid): array {
        global $DB;

        $rec = $DB->get_record('local_calculatestudytime_exam', ['userid' => $userid]);
        $examdate = $rec ? trim($rec->examdate) : '';

        return self::format_exam_info($examdate);
    }

    /**
     * Save or update user's exam date.
     *
     * @param int $userid
     * @param string $examdate YYYY-MM-DD or empty
     * @return array
     */
    public static function save_exam_date(int $userid, string $examdate): array {
        global $DB;

        $examdate = trim($examdate);
        if ($examdate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $examdate)) {
            throw new \invalid_parameter_exception('Invalid exam date format. Expected YYYY-MM-DD.');
        }

        $now = time();
        $existing = $DB->get_record('local_calculatestudytime_exam', ['userid' => $userid]);
        if ($existing) {
            $existing->examdate = $examdate;
            $existing->timemodified = $now;
            $DB->update_record('local_calculatestudytime_exam', $existing);
        } else {
            $DB->insert_record('local_calculatestudytime_exam', (object) [
                'userid' => $userid,
                'examdate' => $examdate,
                'title' => '',
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        return self::format_exam_info($examdate);
    }

    /**
     * Format exam date and compute remaining days.
     *
     * @param string $examdate
     * @return array
     */
    private static function format_exam_info(string $examdate): array {
        if ($examdate === '' || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $examdate, $m)) {
            return [
                'examdate' => '',
                'formatteddate' => '_ / _ / _',
                'daysleft' => -1,
                'daysleftlabel' => get_string('daysleftunset', 'local_calculatestudytime'),
            ];
        }

        $tz = \core_date::get_user_timezone_object();
        $today = self::now_dt()->setTime(0, 0, 0);
        $target = (new \DateTimeImmutable($examdate, $tz))->setTime(0, 0, 0);
        $diffdays = (int) $today->diff($target)->format('%r%a');

        $formatteddate = "{$m[3]} / {$m[2]} / {$m[1]}";
        $daysleftlabel = $diffdays >= 0
            ? get_string('daysleftvalue', 'local_calculatestudytime', $diffdays)
            : get_string('daysleftunset', 'local_calculatestudytime');

        return [
            'examdate' => $examdate,
            'formatteddate' => $formatteddate,
            'daysleft' => $diffdays,
            'daysleftlabel' => $daysleftlabel,
        ];
    }

    /**
     * Build the monthly study streak calendar and current streak count.
     *
     * @param int $userid
     * @param int $year
     * @param int $month
     * @return array
     */
    public static function get_streak_calendar(int $userid, int $year = 0, int $month = 0): array {
        global $DB;

        $tz = \core_date::get_user_timezone_object();
        $now = self::now_dt();
        if ($year < 2000 || $month < 1 || $month > 12) {
            $year = (int) $now->format('Y');
            $month = (int) $now->format('n');
        }

        $firstday = (new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month), $tz))->setTime(0, 0, 0);
        $daysinmonth = (int) $firstday->format('t');
        $startweekday = (int) $firstday->format('N'); // 1 (Mon) .. 7 (Sun).

        $monthstartstr = $firstday->format('Y-m-01');
        $monthendstr = $firstday->format(sprintf('Y-m-%02d', $daysinmonth));

        // Fetch daily totals for this month.
        $sql = "SELECT studydate, SUM(duration) AS total
                  FROM {local_calculatestudytime}
                 WHERE userid = :userid AND studydate >= :start AND studydate <= :end
              GROUP BY studydate";
        $monthrows = $DB->get_records_sql($sql, [
            'userid' => $userid,
            'start' => $monthstartstr,
            'end' => $monthendstr,
        ]);

        $daytotals = [];
        foreach ($monthrows as $r) {
            $daytotals[$r->studydate] = (int) $r->total;
        }

        // Build 6-week grid (Tuần 1..6, T2..CN).
        $weeks = [];
        $daynum = 1;
        $todaystr = $now->format('Y-m-d');
        for ($w = 1; $w <= 6; $w++) {
            $cells = [];
            $hasanyday = false;
            for ($col = 1; $col <= 7; $col++) {
                if (($w === 1 && $col < $startweekday) || $daynum > $daysinmonth) {
                    $cells[] = [
                        'empty' => true,
                        'day' => '',
                        'date' => '',
                        'displaydate' => '',
                        'duration' => 0,
                        'formatted' => '0m',
                        'hasstudy' => false,
                        'istoday' => false,
                    ];
                } else {
                    $hasanyday = true;
                    $datestr = sprintf('%04d-%02d-%02d', $year, $month, $daynum);
                    $displaydate = sprintf('%02d/%02d/%04d', $daynum, $month, $year);
                    $dur = $daytotals[$datestr] ?? 0;
                    $cells[] = [
                        'empty' => false,
                        'day' => $daynum,
                        'date' => $datestr,
                        'displaydate' => $displaydate,
                        'duration' => $dur,
                        'formatted' => self::format_hm($dur, true),
                        'hasstudy' => $dur > 0,
                        'istoday' => ($datestr === $todaystr),
                    ];
                    $daynum++;
                }
            }
            $weeks[] = [
                'weeklabel' => get_string('weeknum', 'local_calculatestudytime', $w),
                'cells' => $cells,
            ];
        }

        $streak = self::compute_current_streak($userid);

        $prev = $firstday->modify('-1 month');
        $next = $firstday->modify('+1 month');

        return [
            'year' => $year,
            'month' => $month,
            'monthlabel' => get_string('monthyearlabel', 'local_calculatestudytime', [
                'month' => $month,
                'year' => $year,
            ]),
            'prevyear' => (int) $prev->format('Y'),
            'prevmonth' => (int) $prev->format('n'),
            'nextyear' => (int) $next->format('Y'),
            'nextmonth' => (int) $next->format('n'),
            'streak' => $streak,
            'streaklabel' => get_string('streakdays', 'local_calculatestudytime', $streak),
            'weeks' => $weeks,
        ];
    }

    /**
     * Compute consecutive active study days up to today (or yesterday).
     *
     * @param int $userid
     * @return int
     */
    private static function compute_current_streak(int $userid): int {
        global $DB;

        $sql = "SELECT studydate, SUM(duration) AS total
                  FROM {local_calculatestudytime}
                 WHERE userid = :userid AND duration > 0
              GROUP BY studydate
              ORDER BY studydate DESC";
        $rows = $DB->get_records_sql($sql, ['userid' => $userid], 0, 366);
        if (!$rows) {
            return 0;
        }

        $dates = [];
        foreach ($rows as $r) {
            if ((int) $r->total > 0) {
                $dates[$r->studydate] = true;
            }
        }

        $cursor = self::now_dt()->setTime(0, 0, 0);
        if (!isset($dates[$cursor->format('Y-m-d')])) {
            $cursor = $cursor->modify('-1 day');
            if (!isset($dates[$cursor->format('Y-m-d')])) {
                return 0;
            }
        }

        $streak = 0;
        while (isset($dates[$cursor->format('Y-m-d')])) {
            $streak++;
            $cursor = $cursor->modify('-1 day');
        }
        return $streak;
    }

    /**
     * Build weekly study time breakdown table (Mon..Sun + Totals) by course/subject.
     *
     * @param int $userid
     * @return array
     */
    public static function get_weekly_table(int $userid): array {
        global $DB;

        $now = self::now_dt();
        $dow = (int) $now->format('N');
        $monday = $now->modify('-' . ($dow - 1) . ' days')->setTime(0, 0, 0);
        $sunday = $monday->modify('+6 days');

        $rowsdb = $DB->get_records_select(
            'local_calculatestudytime',
            'userid = :userid AND studydate >= :start AND studydate <= :end',
            [
                'userid' => $userid,
                'start' => $monday->format('Y-m-d'),
                'end' => $sunday->format('Y-m-d'),
            ],
            '',
            'id, courseid, studydate, duration'
        );

        $grid = [];
        $hasgeneral = false;
        foreach ($rowsdb as $r) {
            $cid = (int) $r->courseid;
            if ($cid === 0) {
                $hasgeneral = true;
            }
            $grid[$r->studydate][$cid] = ($grid[$r->studydate][$cid] ?? 0) + (int) $r->duration;
        }

        $columns = [];
        $courses = enrol_get_users_courses($userid, true, 'id, fullname, shortname');
        foreach ($courses as $course) {
            $columns[] = [
                'courseid' => (int) $course->id,
                'subjectkey' => 'course_' . $course->id,
                'name' => format_string($course->shortname ?: $course->fullname),
            ];
        }

        // Also include custom subjects added in Your Goals.
        $customgoals = $DB->get_records_select(
            'local_calculatestudytime_goal',
            "userid = :userid AND subjectkey LIKE 'custom_%'",
            ['userid' => $userid],
            'sortorder ASC, id ASC',
            'id, subjectkey, subjectname'
        );
        foreach ($customgoals as $goal) {
            $columns[] = [
                'courseid' => -(int) $goal->id - 1000,
                'subjectkey' => $goal->subjectkey,
                'name' => format_string($goal->subjectname),
            ];
        }

        if (empty($columns) || $hasgeneral) {
            $columns[] = [
                'courseid' => 0,
                'subjectkey' => 'general',
                'name' => get_string('generalstudy', 'local_calculatestudytime'),
            ];
        }

        $coltotals = array_fill(0, count($columns), 0);
        $grandtotal = 0;
        $rows = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $monday->modify("+{$i} days");
            $dstr = $day->format('Y-m-d');
            $cells = [];
            $rowtotal = 0;
            foreach ($columns as $idx => $col) {
                $sec = $grid[$dstr][$col['courseid']] ?? 0;
                $rowtotal += $sec;
                $coltotals[$idx] += $sec;
                $cells[] = [
                    'subjectkey' => $col['subjectkey'],
                    'value' => $sec > 0 ? self::format_hm($sec, true) : '-',
                    'seconds' => $sec,
                ];
            }
            $grandtotal += $rowtotal;
            $rows[] = [
                'date' => $dstr,
                'displaydate' => $day->format('d/m/Y'),
                'cells' => $cells,
                'rowtotal' => $rowtotal > 0 ? self::format_hm($rowtotal, true) : '0m',
            ];
        }

        $totalcells = [];
        foreach ($coltotals as $idx => $sec) {
            $totalcells[] = [
                'subjectkey' => $columns[$idx]['subjectkey'],
                'value' => $sec > 0 ? self::format_hm($sec, true) : '0m',
            ];
        }

        return [
            'columns' => $columns,
            'rows' => $rows,
            'totalcells' => $totalcells,
            'grandtotal' => $grandtotal > 0 ? self::format_hm($grandtotal, true) : '0m',
        ];
    }

    /**
     * Get daily time series (7 or 30 days) for a specific course (or all if courseid < 0).
     *
     * @param int $userid
     * @param int $courseid
     * @param int $days
     * @return array
     */
    public static function get_chart_series(int $userid, int $courseid = 0, int $days = 7, string $subjectkey = ''): array {
        global $DB;

        $days = ($days === 30) ? 30 : 7;
        $now = self::now_dt()->setTime(0, 0, 0);
        $start = $now->modify('-' . ($days - 1) . ' days');

        $params = [
            'userid' => $userid,
            'start' => $start->format('Y-m-d'),
            'end' => $now->format('Y-m-d'),
        ];

        $subjectkey = trim($subjectkey);
        $customgoal = null;
        if ($subjectkey !== '' && strpos($subjectkey, 'custom_') === 0) {
            $customgoal = $DB->get_record('local_calculatestudytime_goal', [
                'userid' => $userid,
                'subjectkey' => $subjectkey,
            ], 'id, subjectname');
            if ($customgoal) {
                $courseid = -(int) $customgoal->id - 1000;
            }
        } else if ($subjectkey === 'all') {
            $courseid = -1;
        } else if ($subjectkey === 'general') {
            $courseid = 0;
        } else if (preg_match('/^course_(\d+)$/', $subjectkey, $cm)) {
            $courseid = (int) $cm[1];
        }

        $coursewhere = '';
        if ($courseid !== -1) {
            $coursewhere = ' AND courseid = :courseid';
            $params['courseid'] = $courseid;
        }

        $sql = "SELECT studydate, SUM(duration) AS total
                  FROM {local_calculatestudytime}
                 WHERE userid = :userid AND studydate >= :start AND studydate <= :end {$coursewhere}
              GROUP BY studydate";
        $rows = $DB->get_records_sql($sql, $params);

        $map = [];
        foreach ($rows as $r) {
            $map[$r->studydate] = (int) $r->total;
        }

        $points = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $start->modify("+{$i} days");
            $dstr = $d->format('Y-m-d');
            $sec = $map[$dstr] ?? 0;
            $points[] = [
                'label' => $d->format('d/m'),
                'fulldate' => $d->format('d/m/Y'),
                'minutes' => round($sec / 60, 1),
                'seconds' => $sec,
                'formatted' => $sec > 0 ? self::format_hm($sec, true) : '0m',
            ];
        }

        $subjectname = get_string('generalstudy', 'local_calculatestudytime');
        if ($customgoal) {
            $subjectname = format_string($customgoal->subjectname);
        } else if ($courseid > 1) {
            $course = $DB->get_record('course', ['id' => $courseid], 'id, fullname, shortname');
            if ($course) {
                $subjectname = format_string($course->fullname ?: $course->shortname);
            }
        } else if ($courseid === -1) {
            $subjectname = get_string('totalstudytime', 'local_calculatestudytime');
        }

        return [
            'courseid' => $courseid,
            'subjectname' => $subjectname,
            'days' => $days,
            'points' => $points,
        ];
    }

    /**
     * Get aggregated bar chart data across all courses for 'day', 'week', or 'month'.
     *
     * @param int $userid
     * @param string $period
     * @return array
     */
    public static function get_bar_chart_data(int $userid, string $period = 'week'): array {
        global $DB;

        $period = in_array($period, ['day', 'week', 'month'], true) ? $period : 'week';
        $now = self::now_dt()->setTime(0, 0, 0);
        $bars = [];

        if ($period === 'day') {
            $today = $now->format('Y-m-d');
            $rows = $DB->get_records('local_calculatestudytime_hourly', [
                'userid' => $userid,
                'studydate' => $today,
            ], '', 'id, studyhour, duration');

            $buckets = [0, 0, 0, 0, 0, 0];
            foreach ($rows as $r) {
                $slot = min(5, max(0, intdiv((int) $r->studyhour, 4)));
                $buckets[$slot] += (int) $r->duration;
            }
            $labels = ['00-04h', '04-08h', '08-12h', '12-16h', '16-20h', '20-24h'];
            foreach ($labels as $idx => $lbl) {
                $sec = $buckets[$idx];
                $bars[] = [
                    'label' => $lbl,
                    'minutes' => round($sec / 60, 1),
                    'seconds' => $sec,
                    'formatted' => $sec > 0 ? self::format_hm($sec, true) : '0m',
                ];
            }
        } else if ($period === 'month') {
            $daysinmonth = (int) $now->format('t');
            $start = $now->format('Y-m-01');
            $end = $now->format(sprintf('Y-m-%02d', $daysinmonth));
            $sql = "SELECT studydate, SUM(duration) AS total
                      FROM {local_calculatestudytime}
                     WHERE userid = :userid AND studydate >= :start AND studydate <= :end
                  GROUP BY studydate";
            $rows = $DB->get_records_sql($sql, ['userid' => $userid, 'start' => $start, 'end' => $end]);

            $numweeks = (int) ceil($daysinmonth / 7);
            $weektotals = array_fill(1, $numweeks, 0);
            foreach ($rows as $r) {
                $daynum = (int) substr($r->studydate, 8, 2);
                $w = min($numweeks, max(1, (int) ceil($daynum / 7)));
                $weektotals[$w] += (int) $r->total;
            }
            for ($w = 1; $w <= $numweeks; $w++) {
                $sec = $weektotals[$w];
                $bars[] = [
                    'label' => get_string('weeknum', 'local_calculatestudytime', $w),
                    'minutes' => round($sec / 60, 1),
                    'seconds' => $sec,
                    'formatted' => $sec > 0 ? self::format_hm($sec, true) : '0m',
                ];
            }
        } else {
            $dow = (int) $now->format('N');
            $monday = $now->modify('-' . ($dow - 1) . ' days');
            $sunday = $monday->modify('+6 days');
            $sql = "SELECT studydate, SUM(duration) AS total
                      FROM {local_calculatestudytime}
                     WHERE userid = :userid AND studydate >= :start AND studydate <= :end
                  GROUP BY studydate";
            $rows = $DB->get_records_sql($sql, [
                'userid' => $userid,
                'start' => $monday->format('Y-m-d'),
                'end' => $sunday->format('Y-m-d'),
            ]);
            $map = [];
            foreach ($rows as $r) {
                $map[$r->studydate] = (int) $r->total;
            }
            $daynames = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
            for ($i = 0; $i < 7; $i++) {
                $dstr = $monday->modify("+{$i} days")->format('Y-m-d');
                $sec = $map[$dstr] ?? 0;
                $bars[] = [
                    'label' => $daynames[$i],
                    'minutes' => round($sec / 60, 1),
                    'seconds' => $sec,
                    'formatted' => $sec > 0 ? self::format_hm($sec, true) : '0m',
                ];
            }
        }

        return [
            'period' => $period,
            'bars' => $bars,
        ];
    }

    /**
     * Format seconds as "Xh Ym" (or "Ym" when compact and < 1 hour).
     *
     * @param int $seconds
     * @param bool $compact
     * @return string
     */
    public static function format_hm(int $seconds, bool $compact = false): string {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($compact && $hours === 0) {
            return $minutes . 'm';
        }
        return $hours . 'h ' . $minutes . 'm';
    }

    /**
     * Current DateTimeImmutable in the user's Moodle timezone.
     *
     * @return \DateTimeImmutable
     */
    private static function now_dt(): \DateTimeImmutable {
        return new \DateTimeImmutable('now', \core_date::get_user_timezone_object());
    }
}
