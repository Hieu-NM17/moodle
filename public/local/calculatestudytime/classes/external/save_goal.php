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
 * External API endpoint to save a target score goal.
 *
 * @package   local_calculatestudytime
 * @copyright 2026 Khoa
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_goal extends external_api {
    /**
     * Define parameters for execute().
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'subjectkey' => new external_value(PARAM_ALPHANUMEXT, 'Unique subject key or "new"', VALUE_DEFAULT, ''),
            'subjectname' => new external_value(PARAM_TEXT, 'Subject display name', VALUE_DEFAULT, ''),
            'targetscore' => new external_value(PARAM_TEXT, 'Target score string', VALUE_DEFAULT, ''),
            'courseid' => new external_value(PARAM_INT, 'Course ID if linked', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Save or update target score goal for current user.
     *
     * @param string $subjectkey
     * @param string $subjectname
     * @param string $targetscore
     * @param int $courseid
     * @return array
     */
    public static function execute(
        string $subjectkey = '',
        string $subjectname = '',
        string $targetscore = '',
        int $courseid = 0
    ): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'subjectkey' => $subjectkey,
            'subjectname' => $subjectname,
            'targetscore' => $targetscore,
            'courseid' => $courseid,
        ]);

        self::validate_context(\context_system::instance());
        require_login();

        if (isguestuser()) {
            throw new \moodle_exception('noguest', 'error');
        }

        return studytime_manager::save_goal(
            (int) $USER->id,
            $params['subjectkey'],
            $params['subjectname'],
            $params['targetscore'],
            (int) $params['courseid']
        );
    }

    /**
     * Define return structure for execute().
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'subjectkey' => new external_value(PARAM_ALPHANUMEXT, 'Saved subject key'),
            'subjectname' => new external_value(PARAM_TEXT, 'Saved subject name'),
            'targetscore' => new external_value(PARAM_TEXT, 'Display target score'),
            'rawscore' => new external_value(PARAM_TEXT, 'Raw target score'),
        ]);
    }
}
