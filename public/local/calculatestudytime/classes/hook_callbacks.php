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
     * Load active study time tracker on logged-in pages and render 2x2 Dashboard widget on /my/.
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

        $courseid = (!empty($COURSE->id) && (int) $COURSE->id > 1) ? (int) $COURSE->id : 0;

        $PAGE->requires->js_call_amd('local_calculatestudytime/tracker', 'init', [[
            'heartbeatInterval' => 30,
            'idleTimeout' => 150,
            'courseid' => $courseid,
        ]]);

        if ($PAGE->pagetype !== 'my-index') {
            return;
        }

        $userid = (int) $USER->id;
        $kpi = studytime_manager::get_kpi_stats($userid);
        $goals = studytime_manager::get_goals($userid);
        $exam = studytime_manager::get_exam_info($userid);
        $calendar = studytime_manager::get_streak_calendar($userid);
        $weekly = studytime_manager::get_weekly_table($userid);

        $PAGE->requires->js_call_amd('local_calculatestudytime/dashboard', 'init', []);

        $context = [
            'kpicards' => [
                ['key' => 'today', 'label' => get_string('period_day', 'local_calculatestudytime'), 'value' => $kpi['todayformatted']],
                ['key' => 'week', 'label' => get_string('period_week', 'local_calculatestudytime'), 'value' => $kpi['weekformatted']],
                ['key' => 'month', 'label' => get_string('period_month', 'local_calculatestudytime'), 'value' => $kpi['monthformatted']],
                ['key' => 'year', 'label' => get_string('period_year', 'local_calculatestudytime'), 'value' => $kpi['yearformatted']],
            ],
            'goals' => $goals,
            'exam' => $exam,
            'calendar' => $calendar,
            'weekly' => $weekly,
            'str' => [
                'goalstitle' => get_string('goalstitle', 'local_calculatestudytime'),
                'addsubject' => get_string('addsubject', 'local_calculatestudytime'),
                'examtitle' => get_string('examtitle', 'local_calculatestudytime'),
                'examdatelabel' => get_string('examdatelabel', 'local_calculatestudytime'),
                'daysleftlabel' => get_string('daysleftlabel', 'local_calculatestudytime'),
                'streaktitle' => get_string('streaktitle', 'local_calculatestudytime'),
                'streaksubtitle' => get_string('streaksubtitle', 'local_calculatestudytime'),
                'hasstudybadge' => get_string('hasstudybadge', 'local_calculatestudytime'),
                'weeklytitle' => get_string('weeklytitle', 'local_calculatestudytime'),
                'col_date' => get_string('col_date', 'local_calculatestudytime'),
                'col_total' => get_string('col_total', 'local_calculatestudytime'),
                'row_total' => get_string('row_total', 'local_calculatestudytime'),
                'chart7days' => get_string('chart7days', 'local_calculatestudytime'),
                'chart30days' => get_string('chart30days', 'local_calculatestudytime'),
                'closechart' => get_string('closechart', 'local_calculatestudytime'),
                'save' => get_string('save', 'local_calculatestudytime'),
                'cancel' => get_string('cancel', 'local_calculatestudytime'),
                'subjectnameplaceholder' => get_string('subjectnameplaceholder', 'local_calculatestudytime'),
                'targetscoreplaceholder' => get_string('targetscoreplaceholder', 'local_calculatestudytime'),
            ],
        ];

        $hook->add_html($hook->renderer->render_from_template('local_calculatestudytime/dashboard_stats', $context));
    }
}
