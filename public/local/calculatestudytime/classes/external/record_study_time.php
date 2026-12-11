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
use core_external\external_single_structure;
use core_external\external_value;
use local_calculatestudytime\studytime_manager;

/**
 * External API endpoint to record active study time for the current user.
 *
 * @package   local_calculatestudytime
 * @copyright 2026 Khoa
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class record_study_time extends external_api {
    /**
     * Define parameters for execute().
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'seconds' => new external_value(PARAM_INT, 'Active study time in seconds since last heartbeat'),
            'courseid' => new external_value(PARAM_INT, 'Course ID (0 for general self-study)', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Record active study time for the logged-in user.
     *
     * @param int $seconds
     * @param int $courseid
     * @return array
     */
    public static function execute(int $seconds, int $courseid = 0): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'seconds' => $seconds,
            'courseid' => $courseid,
        ]);

        self::validate_context(\context_system::instance());
        require_login();

        if (isguestuser()) {
            throw new \moodle_exception('noguest', 'error');
        }

        return studytime_manager::record_time((int) $USER->id, (int) $params['seconds'], (int) $params['courseid']);
    }

    /**
     * Define return structure for execute().
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'todayseconds' => new external_value(PARAM_INT, 'Total study seconds today'),
            'todayformatted' => new external_value(PARAM_TEXT, 'Formatted study time today'),
            'weekseconds' => new external_value(PARAM_INT, 'Total study seconds this week'),
            'weekformatted' => new external_value(PARAM_TEXT, 'Formatted study time this week'),
            'monthseconds' => new external_value(PARAM_INT, 'Total study seconds this month'),
            'monthformatted' => new external_value(PARAM_TEXT, 'Formatted study time this month'),
            'yearseconds' => new external_value(PARAM_INT, 'Total study seconds this year'),
            'yearformatted' => new external_value(PARAM_TEXT, 'Formatted study time this year'),
            'totalallseconds' => new external_value(PARAM_INT, 'Total cumulative study seconds'),
            'totalallformatted' => new external_value(PARAM_TEXT, 'Formatted cumulative study time'),
            'totalallcolon' => new external_value(PARAM_TEXT, 'Cumulative study time in HH : MM format'),
        ]);
    }
}
