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
 * Vietnamese language strings for local_studymode.
 *
 * @package   local_studymode
 * @copyright 2026 Hieu-NM17
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Chế độ ôn tập';
$string['studymode:toggle'] = 'Bật hoặc tắt Chế độ ôn tập';
$string['studymode:usespace'] = 'Sử dụng Ngân hàng câu hỏi và Bài quiz tự luyện cá nhân trong Chế độ ôn tập';

$string['rolename'] = 'Người ôn tập';
$string['roledescription'] = 'Vai trò chuyên biệt cho chế độ ôn tập, mở khóa các công cụ như đồng hồ Pomodoro, làm lại câu hỏi sai và không gian ngân hàng câu hỏi & bài quiz cá nhân.';
$string['ownerrolename'] = 'Chủ không gian tự học';
$string['ownerroledescription'] = 'Vai trò cấp khóa học chỉ được gán tự động trong không gian tự học riêng của người học để tự quản lý Ngân hàng câu hỏi và bài Quiz ôn tập cá nhân.';

$string['navbarinactive'] = 'Chế độ ôn tập';
$string['navbaractive'] = 'Đang ôn tập';
$string['navbartoggleon'] = 'Chuyển sang Chế độ ôn tập (mở đồng hồ Pomodoro, làm lại câu hỏi sai và Không gian tự học)';
$string['navbartoggleoff'] = 'Thoát Chế độ ôn tập';
$string['navbaractiveexternal'] = 'Chế độ ôn tập đang được bật thông qua vai trò được gán hoặc chuyển vai trò';
$string['navbarspace'] = 'Không gian tự học';
$string['navbarspacetitle'] = 'Mở Ngân hàng câu hỏi và bài Quiz tự luyện của riêng bạn';

$string['statusactivated'] = 'Đã bật Chế độ ôn tập. Bạn có thể sử dụng đồng hồ Pomodoro, làm lại câu hỏi sai và Không gian tự học cá nhân.';
$string['statusdeactivated'] = 'Đã tắt Chế độ ôn tập. Đã quay lại chế độ thông thường.';

$string['spacecategoryname'] = 'Không gian tự học cá nhân';
$string['spacecategorydesc'] = 'Các không gian tự học riêng tư được quản lý tự động bởi Chế độ ôn tập.';
$string['spacecoursefullname'] = 'Không gian tự học — {$a}';
$string['spacecoursesummary'] = 'Không gian riêng tư cho Ngân hàng câu hỏi và bài Quiz tự luyện của bạn.';
$string['defaultqbankname'] = 'Ngân hàng câu hỏi của tôi';

$string['spacetitle'] = 'Không gian tự học của tôi';
$string['spaceintro'] = 'Tự thêm, chỉnh sửa Ngân hàng câu hỏi của riêng bạn và tạo bài Quiz ôn tập bất cứ lúc nào mà không phụ thuộc vào giáo viên. Đồng hồ Pomodoro và tính năng làm lại câu sai sẽ tự động hoạt động với các bài quiz tại đây.';
$string['spacenotready'] = 'Không gian tự học chưa được khởi tạo. Vui lòng chạy nâng cấp cơ sở dữ liệu Moodle trước.';
$string['spacerequiresstudymode'] = 'Chế độ ôn tập đang tắt';
$string['spacerequiresstudymodedesc'] = 'Hãy bật Chế độ ôn tập để truy cập Ngân hàng câu hỏi cá nhân và tự tạo bài Quiz ôn tập.';
$string['spaceenablebutton'] = 'Bật Chế độ ôn tập';

$string['spaceqbankheading'] = 'Ngân hàng câu hỏi của tôi';
$string['spaceqbankdesc'] = 'Thêm, sửa, phân loại, nhập hoặc xuất câu hỏi ôn tập của riêng bạn. Chỉ mình bạn có thể xem và chỉnh sửa các câu hỏi này.';
$string['spacequestioncount'] = '{$a} câu hỏi';
$string['spaceopenqbank'] = 'Mở Ngân hàng câu hỏi';
$string['spaceopenbank'] = 'Mở';
$string['spacemanagebanks'] = 'Quản lý các ngân hàng câu hỏi';

$string['spacequizzesheading'] = 'Bài Quiz tự luyện của tôi';
$string['spacequizzesdesc'] = 'Tạo bài quiz từ Ngân hàng câu hỏi cá nhân và làm lại bao nhiêu lần tùy thích.';
$string['spacecreatequiz'] = 'Tạo bài Quiz mới';
$string['spaceattemptquiz'] = 'Làm bài';
$string['spaceeditquestions'] = 'Thêm / Sửa câu hỏi';
$string['spacequizsettings'] = 'Cài đặt';
$string['spacenoquizzes'] = 'Bạn chưa có bài quiz tự luyện nào. Hãy thêm câu hỏi vào Ngân hàng câu hỏi của bạn trước, sau đó nhấn "Tạo bài Quiz mới" và chọn câu hỏi từ ngân hàng của mình.';
$string['spaceopencourse'] = 'Mở giao diện đầy đủ của không gian tự học';

$string['privacy:metadata'] = 'Plugin Chế độ ôn tập lưu ánh xạ tới không gian tự học riêng tư của từng người dùng cùng với hệ thống phân quyền chuẩn của Moodle.';
