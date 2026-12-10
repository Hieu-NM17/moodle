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

use core\hook\output\before_footer_html_generation;

/**
 * Hook callbacks for local_calculatestudytime.
 *
 * @package   local_calculatestudytime
 * @copyright 2026 Khoa
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Load quiz-attempt time tracker during active quiz attempts and render Summary & Bar Chart block on /my/.
     *
     * @param before_footer_html_generation $hook
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $COURSE, $PAGE, $USER;

        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return;
        }

        if (in_array($PAGE->pagelayout, ['embedded', 'maintenance', 'print', 'redirect'], true)) {
            return;
        }

        // Only track time when the user is actively taking a quiz (attempt or summary page).
        if (in_array($PAGE->pagetype, ['mod-quiz-attempt', 'mod-quiz-summary'], true)) {
            $courseid = (!empty($COURSE->id) && (int) $COURSE->id > 1) ? (int) $COURSE->id : 0;

            $PAGE->requires->js_call_amd('local_calculatestudytime/tracker', 'init', [[
                'heartbeatInterval' => 30,
                'idleTimeoutSeconds' => 60,
                'courseid' => $courseid,
            ]]);
            return;
        }

        if ($PAGE->pagetype !== 'my-index') {
            return;
        }

        $userid = (int) $USER->id;
        $kpi = studytime_manager::get_kpi_stats($userid);
        $barchart = studytime_manager::get_bar_chart_data($userid, 'week');

        $PAGE->requires->js_call_amd('local_calculatestudytime/dashboard', 'init', []);

        $context = [
            'totalallcolon' => $kpi['totalallcolon'],
            'totalallformatted' => $kpi['totalallformatted'],
            'barchartjson' => json_encode($barchart),
            'str' => [
                'summarytitle' => get_string('summarytitle', 'local_calculatestudytime'),
                'totalaccumulated' => get_string('totalaccumulated', 'local_calculatestudytime'),
                'filter_day' => get_string('filter_day', 'local_calculatestudytime'),
                'filter_week' => get_string('filter_week', 'local_calculatestudytime'),
                'filter_month' => get_string('filter_month', 'local_calculatestudytime'),
            ],
        ];

        $hook->add_html($hook->renderer->render_from_template('local_calculatestudytime/dashboard_stats', $context));
    }
}
