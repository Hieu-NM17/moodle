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
 * Toggles the current user's Study Mode role on/off and redirects back.
 *
 * @package   local_studymode
 * @copyright 2026 Hieu-NM17
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

require_login();
if (isguestuser()) {
    throw new \moodle_exception('noguest');
}

require_sesskey();

$syscontext = context_system::instance();
require_capability('local/studymode:toggle', $syscontext);

$returnurlparam = optional_param('returnurl', '', PARAM_LOCALURL);
$fallbackurl = new moodle_url('/my/');

if ($returnurlparam !== '') {
    $returnurl = new moodle_url($returnurlparam);
} else {
    $returnurl = $fallbackurl;
}

$enableparam = optional_param('enable', -1, PARAM_INT);
$currentlyselfassigned = \local_studymode\manager::is_self_assigned((int) $USER->id);
$newstate = ($enableparam === 0 || $enableparam === 1)
    ? (bool) $enableparam
    : !$currentlyselfassigned;

\local_studymode\manager::set_active((int) $USER->id, $newstate);

// If turning Study Mode off while viewing a Study-Mode-only page (e.g. local_quizretry,
// personal study space, or an activity inside the user's personal study course),
// redirect to dashboard so the user does not land on a permission error page.
if (!$newstate) {
    $returnpath = $returnurl->get_path();
    if (
        strpos($returnpath, '/local/quizretry/') !== false ||
        strpos($returnpath, '/local/studymode/space.php') !== false ||
        \local_studymode\space_manager::is_user_space_url($returnurl, (int) $USER->id)
    ) {
        $returnurl = $fallbackurl;
    }
}

$message = get_string($newstate ? 'statusactivated' : 'statusdeactivated', 'local_studymode');
$type = $newstate ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_INFO;

redirect($returnurl, $message, null, $type);
