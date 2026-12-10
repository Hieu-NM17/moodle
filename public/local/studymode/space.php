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
 * Personal Study Space page: lets any learner in Study Mode manage their own private
 * Question Bank and create/attempt self-study Quizzes independently of teachers.
 *
 * @package   local_studymode
 * @copyright 2026 Hieu-NM17
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_studymode\manager;
use local_studymode\space_manager;

require_once(__DIR__ . '/../../config.php');

require_login();
if (isguestuser()) {
    throw new \moodle_exception('noguest');
}

$syscontext = context_system::instance();
$pageurl = new moodle_url('/local/studymode/space.php');

$PAGE->set_context($syscontext);
$PAGE->set_url($pageurl);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('spacetitle', 'local_studymode'));
$PAGE->set_heading(get_string('spacetitle', 'local_studymode'));

echo $OUTPUT->header();

if (!space_manager::is_table_ready()) {
    echo $OUTPUT->notification(get_string('spacenotready', 'local_studymode'), \core\output\notification::NOTIFY_WARNING);
    echo $OUTPUT->footer();
    exit;
}

if (!manager::is_active(null, $syscontext)) {
    $cantoggle = manager::can_toggle();
    echo $OUTPUT->render_from_template('local_studymode/space', [
        'studymodeinactive' => true,
        'cantoggle' => $cantoggle,
        'toggleurl' => (new moodle_url('/local/studymode/toggle.php'))->out(false),
        'sesskey' => sesskey(),
        'returnurl' => $pageurl->out(false),
    ]);
    echo $OUTPUT->footer();
    exit;
}

if (get_capability_info('local/studymode:usespace')) {
    require_capability('local/studymode:usespace', $syscontext);
}

$space = space_manager::ensure_user_space((int) $USER->id);
$summary = space_manager::get_space_summary($space);
$summary['studymodeinactive'] = false;

echo $OUTPUT->render_from_template('local_studymode/space', $summary);
echo $OUTPUT->footer();
