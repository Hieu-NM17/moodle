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

/**
 * Web service definitions for local_calculatestudytime.
 *
 * @package   local_calculatestudytime
 * @copyright 2026 Khoa
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_calculatestudytime_record_study_time' => [
        'classname' => '\local_calculatestudytime\external\record_study_time',
        'methodname' => 'execute',
        'description' => 'Record active study time in seconds for the current logged-in user and course.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_calculatestudytime_save_goal' => [
        'classname' => '\local_calculatestudytime\external\save_goal',
        'methodname' => 'execute',
        'description' => 'Save or update a target score goal for a subject.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_calculatestudytime_delete_goal' => [
        'classname' => '\local_calculatestudytime\external\delete_goal',
        'methodname' => 'execute',
        'description' => 'Delete a custom subject target score goal.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_calculatestudytime_save_exam_date' => [
        'classname' => '\local_calculatestudytime\external\save_exam_date',
        'methodname' => 'execute',
        'description' => 'Save or update the user target exam date.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_calculatestudytime_get_dashboard_data' => [
        'classname' => '\local_calculatestudytime\external\get_dashboard_data',
        'methodname' => 'execute',
        'description' => 'Get streak calendar month data and line chart series.',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => true,
    ],
];
