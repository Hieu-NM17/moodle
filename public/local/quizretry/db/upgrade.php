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
 * Upgrade steps for local_quizretry.
 *
 * @package   local_quizretry
 * @copyright 2026 Hieu-NM17
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade local_quizretry.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_quizretry_upgrade(int $oldversion): bool {
    if ($oldversion < 2026120100) {
        // Move local/quizretry:use out of standard roles so it is gated behind the Study Mode role.
        $standardarchetypes = ['student', 'teacher', 'editingteacher', 'manager'];
        foreach ($standardarchetypes as $archetype) {
            foreach (get_archetype_roles($archetype) as $role) {
                if ($role->shortname === 'studymode') {
                    continue;
                }
                unassign_capability('local/quizretry:use', $role->id);
            }
        }

        if (class_exists(\local_studymode\manager::class)) {
            \local_studymode\manager::sync_study_capabilities();
        }

        upgrade_plugin_savepoint(true, 2026120100, 'local', 'quizretry');
    }

    return true;
}
