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

namespace local_studymode;

defined('MOODLE_INTERNAL') || die();

/**
 * Event observers to keep local_studymode_space clean when users or courses are deleted.
 *
 * @package   local_studymode
 * @copyright 2026 Hieu-NM17
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * Remove space mapping when a user is deleted.
     *
     * @param \core\event\user_deleted $event
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;

        if (!space_manager::is_table_ready()) {
            return;
        }
        $DB->delete_records(space_manager::TABLE, ['userid' => (int) $event->objectid]);
    }

    /**
     * Remove space mapping when a personal study course is deleted.
     *
     * @param \core\event\course_deleted $event
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        global $DB;

        if (!space_manager::is_table_ready()) {
            return;
        }
        $DB->delete_records(space_manager::TABLE, ['courseid' => (int) $event->objectid]);
    }
}
