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
 * External API endpoint to delete a custom subject goal.
 *
 * @package   local_calculatestudytime
 * @copyright 2026 Khoa
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delete_goal extends external_api {
    /**
     * Define parameters for execute().
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'subjectkey' => new external_value(PARAM_ALPHANUMEXT, 'Custom subject key to delete'),
        ]);
    }

    /**
     * Delete a custom subject goal for current user.
     *
     * @param string $subjectkey
     * @return array
     */
    public static function execute(string $subjectkey): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'subjectkey' => $subjectkey,
        ]);

        self::validate_context(\context_system::instance());
        require_login();

        if (isguestuser()) {
            throw new \moodle_exception('noguest', 'error');
        }

        $deleted = studytime_manager::delete_goal((int) $USER->id, $params['subjectkey']);

        return [
            'deleted' => $deleted,
            'subjectkey' => $params['subjectkey'],
        ];
    }

    /**
     * Define return structure for execute().
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'deleted' => new external_value(PARAM_BOOL, 'Whether the goal was deleted'),
            'subjectkey' => new external_value(PARAM_ALPHANUMEXT, 'Deleted subject key'),
        ]);
    }
}
