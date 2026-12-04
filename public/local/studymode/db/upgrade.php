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
 * Upgrade steps for local_studymode.
 *
 * @package   local_studymode
 * @copyright 2026 Hieu-NM17
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade local_studymode.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_studymode_upgrade(int $oldversion): bool {
    if ($oldversion < 2026120101) {
        // Re-sync study capabilities now that sibling plugins (e.g. local_studytimer) have registered theirs.
        \local_studymode\manager::ensure_role_configured();
        upgrade_plugin_savepoint(true, 2026120101, 'local', 'studymode');
    }

    return true;
}
