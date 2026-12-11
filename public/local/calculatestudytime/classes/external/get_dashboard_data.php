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

namespace local_calculatestudytime\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_calculatestudytime\studytime_manager;

/**
 * External API endpoint to fetch streak calendar month or subject line chart data.
 *
 * @package   local_calculatestudytime
 * @copyright 2026 Khoa
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_dashboard_data extends external_api {
    /**
     * Define parameters for execute().
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'year' => new external_value(PARAM_INT, 'Calendar year', VALUE_DEFAULT, 0),
            'month' => new external_value(PARAM_INT, 'Calendar month (1-12)', VALUE_DEFAULT, 0),
            'courseid' => new external_value(PARAM_INT, 'Course ID for chart (-1 for all)', VALUE_DEFAULT, 0),
            'days' => new external_value(PARAM_INT, 'Chart window in days (7 or 30)', VALUE_DEFAULT, 7),
            'subjectkey' => new external_value(PARAM_ALPHANUMEXT, 'Optional subject key for chart', VALUE_DEFAULT, ''),
            'period' => new external_value(PARAM_ALPHA, 'Bar chart period (day, week, month)', VALUE_DEFAULT, 'week'),
        ]);
    }

    /**
     * Return calendar month data and chart series.
     *
     * @param int $year
     * @param int $month
     * @param int $courseid
     * @param int $days
     * @return array
     */
    public static function execute(int $year = 0, int $month = 0, int $courseid = 0, int $days = 7, string $subjectkey = '', string $period = 'week'): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'year' => $year,
            'month' => $month,
            'courseid' => $courseid,
            'days' => $days,
            'subjectkey' => $subjectkey,
            'period' => $period,
        ]);

        self::validate_context(\context_system::instance());
        require_login();

        if (isguestuser()) {
            throw new \moodle_exception('noguest', 'error');
        }

        return [
            'calendar' => studytime_manager::get_streak_calendar(
                (int) $USER->id,
                (int) $params['year'],
                (int) $params['month']
            ),
            'chart' => studytime_manager::get_chart_series(
                (int) $USER->id,
                (int) $params['courseid'],
                (int) $params['days'],
                (string) $params['subjectkey']
            ),
            'barchart' => studytime_manager::get_bar_chart_data(
                (int) $USER->id,
                (string) $params['period']
            ),
        ];
    }

    /**
     * Define return structure for execute().
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        $cellstructure = new external_single_structure([
            'empty' => new external_value(PARAM_BOOL, 'Empty placeholder cell'),
            'day' => new external_value(PARAM_TEXT, 'Day number'),
            'date' => new external_value(PARAM_TEXT, 'YYYY-MM-DD date'),
            'displaydate' => new external_value(PARAM_TEXT, 'DD/MM/YYYY date'),
            'duration' => new external_value(PARAM_INT, 'Duration in seconds'),
            'formatted' => new external_value(PARAM_TEXT, 'Formatted duration'),
            'hasstudy' => new external_value(PARAM_BOOL, 'Whether user studied on this day'),
            'istoday' => new external_value(PARAM_BOOL, 'Whether cell is today'),
        ]);

        $weekstructure = new external_single_structure([
            'weeklabel' => new external_value(PARAM_TEXT, 'Week label'),
            'cells' => new external_multiple_structure($cellstructure),
        ]);

        return new external_single_structure([
            'calendar' => new external_single_structure([
                'year' => new external_value(PARAM_INT, 'Year'),
                'month' => new external_value(PARAM_INT, 'Month'),
                'monthlabel' => new external_value(PARAM_TEXT, 'Month/Year label'),
                'prevyear' => new external_value(PARAM_INT, 'Previous month year'),
                'prevmonth' => new external_value(PARAM_INT, 'Previous month number'),
                'nextyear' => new external_value(PARAM_INT, 'Next month year'),
                'nextmonth' => new external_value(PARAM_INT, 'Next month number'),
                'streak' => new external_value(PARAM_INT, 'Current streak days'),
                'streaklabel' => new external_value(PARAM_TEXT, 'Streak label'),
                'weeks' => new external_multiple_structure($weekstructure),
            ]),
            'chart' => new external_single_structure([
                'courseid' => new external_value(PARAM_INT, 'Course ID'),
                'subjectname' => new external_value(PARAM_TEXT, 'Subject name'),
                'days' => new external_value(PARAM_INT, 'Window days'),
                'points' => new external_multiple_structure(new external_single_structure([
                    'label' => new external_value(PARAM_TEXT, 'DD/MM label'),
                    'fulldate' => new external_value(PARAM_TEXT, 'DD/MM/YYYY date'),
                    'minutes' => new external_value(PARAM_FLOAT, 'Study minutes'),
                    'seconds' => new external_value(PARAM_INT, 'Study seconds'),
                    'formatted' => new external_value(PARAM_TEXT, 'Formatted duration'),
                ])),
            ]),
            'barchart' => new external_single_structure([
                'period' => new external_value(PARAM_ALPHA, 'Active period filter'),
                'bars' => new external_multiple_structure(new external_single_structure([
                    'label' => new external_value(PARAM_TEXT, 'Bar label'),
                    'minutes' => new external_value(PARAM_FLOAT, 'Study minutes'),
                    'seconds' => new external_value(PARAM_INT, 'Study seconds'),
                    'formatted' => new external_value(PARAM_TEXT, 'Formatted duration'),
                ])),
            ]),
        ]);
    }
}
