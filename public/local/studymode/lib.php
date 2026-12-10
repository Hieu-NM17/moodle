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
 * Library functions for local_studymode.
 *
 * @package   local_studymode
 * @copyright 2026 Hieu-NM17
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Render the Study Mode toggle / status pill in the top navbar.
 *
 * @param \renderer_base $output
 * @return string
 */
function local_studymode_render_navbar_output(\renderer_base $output): string {
    global $PAGE, $USER;

    if (during_initial_install() || !isloggedin() || isguestuser()) {
        return '';
    }

    $isactive = \local_studymode\manager::is_active(null, $PAGE->context);
    $cantoggle = \local_studymode\manager::can_toggle();

    if (!$cantoggle && !$isactive) {
        return '';
    }

    $isselfassigned = \local_studymode\manager::is_self_assigned((int) $USER->id);
    // If active via external course enrolment or native "Switch role to...", show status badge instead of a toggle form.
    $interactive = $cantoggle && (!$isactive || $isselfassigned);

    $returnurl = $PAGE->has_set_url()
        ? $PAGE->url->out(false)
        : (new \moodle_url('/my/'))->out(false);

    $label = get_string('navbarinactive', 'local_studymode');
    if ($isactive) {
        $title = $interactive
            ? get_string('navbartoggleoff', 'local_studymode')
            : get_string('navbaractiveexternal', 'local_studymode');
    } else {
        $title = get_string('navbartoggleon', 'local_studymode');
    }

    $spaceurl = '';
    $spacelabel = '';
    if ($isactive && \local_studymode\space_manager::is_table_ready()) {
        $spaceurl = (new \moodle_url('/local/studymode/space.php'))->out(false);
        $spacelabel = get_string('navbarspace', 'local_studymode');
    }

    return $output->render_from_template('local_studymode/navbar_toggle', [
        'isactive' => $isactive,
        'interactive' => $interactive,
        'nextstate' => $isactive ? 0 : 1,
        'actionurl' => (new \moodle_url('/local/studymode/toggle.php'))->out(false),
        'sesskey' => sesskey(),
        'returnurl' => $returnurl,
        'label' => $label,
        'title' => $title,
        'showspace' => $spaceurl !== '',
        'spaceurl' => $spaceurl,
        'spacelabel' => $spacelabel,
        'spacetitle' => get_string('navbarspacetitle', 'local_studymode'),
    ]);
}
