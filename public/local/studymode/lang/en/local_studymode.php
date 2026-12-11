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
 * English language strings for local_studymode.
 *
 * @package   local_studymode
 * @copyright 2026 Hieu-NM17
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Study Mode';
$string['studymode:toggle'] = 'Toggle Study Mode on or off';
$string['studymode:usespace'] = 'Use personal self-study Question Bank and Quizzes in Study Mode';

$string['rolename'] = 'Study Mode';
$string['roledescription'] = 'Specialized revision mode that unlocks focused study tools such as the Pomodoro timer, wrong-question retry practice, and a personal Question Bank & Quiz space.';
$string['ownerrolename'] = 'Study Space Owner';
$string['ownerroledescription'] = 'Course-level role automatically granted only inside a learner\'s own private Study Space so they can manage their personal Question Bank and self-study Quizzes.';

$string['navbarinactive'] = 'Study Mode';
$string['navbaractive'] = 'Study Mode: ON';
$string['navbartoggleon'] = 'Switch to Study Mode (unlock Pomodoro timer, wrong-question retry, and personal Question Bank & Quizzes)';
$string['navbartoggleoff'] = 'Exit Study Mode';
$string['navbaractiveexternal'] = 'Study Mode is currently active via your assigned or switched role';
$string['navbarspace'] = 'My Study Space';
$string['navbarspacetitle'] = 'Open your personal Question Bank and self-study Quizzes';

$string['statusactivated'] = 'Study Mode enabled. Pomodoro timer, wrong-question retry, and your personal Study Space are now available.';
$string['statusdeactivated'] = 'Study Mode disabled. Returned to standard mode.';

$string['spacecategoryname'] = 'Study Mode Personal Spaces';
$string['spacecategorydesc'] = 'Private self-study spaces automatically managed by Study Mode.';
$string['spacecoursefullname'] = 'Study Space — {$a}';
$string['spacecoursesummary'] = 'Private self-study space for your personal Question Bank and practice Quizzes.';
$string['defaultqbankname'] = 'My Question Bank';

$string['spacetitle'] = 'My Study Space';
$string['spaceintro'] = 'Create and edit your own Question Bank and build practice Quizzes anytime, independently of teacher-provided materials. Your Pomodoro timer and Wrong-Question Retry work automatically on every quiz you take here.';
$string['spacenotready'] = 'Personal Study Space is not initialized yet. Please run Moodle\'s database upgrade first.';
$string['spacerequiresstudymode'] = 'Study Mode is currently off';
$string['spacerequiresstudymodedesc'] = 'Turn on Study Mode to access your personal Question Bank and create self-study Quizzes.';
$string['spaceenablebutton'] = 'Enable Study Mode';

$string['spaceqbankheading'] = 'My Question Bank';
$string['spaceqbankdesc'] = 'Add, edit, organize, import, or export your own revision questions. Only you can view and edit these questions.';
$string['spacequestioncount'] = '{$a} questions';
$string['spaceopenqbank'] = 'Open Question Bank';
$string['spaceopenbank'] = 'Open';
$string['spacemanagebanks'] = 'Manage Question Banks';

$string['spacequizzesheading'] = 'My Self-Study Quizzes';
$string['spacequizzesdesc'] = 'Create practice quizzes from your personal Question Bank and attempt them as many times as you like.';
$string['spacecreatequiz'] = 'Create Quiz';
$string['spaceattemptquiz'] = 'Attempt';
$string['spaceeditquestions'] = 'Add / Edit Questions';
$string['spacequizsettings'] = 'Settings';
$string['spacenoquizzes'] = 'You have no self-study quizzes yet. First add questions to your Question Bank, then click "Create Quiz" and pick questions from your bank.';
$string['spaceopencourse'] = 'Open full Study Space course view';

$string['privacy:metadata'] = 'The Study Mode plugin stores a mapping to each user\'s private personal Study Space course in addition to Moodle\'s standard role assignments.';
