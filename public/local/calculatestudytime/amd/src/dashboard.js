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
 * Interactive Dashboard controller for local_calculatestudytime (2x2 grid).
 *
 * @module     local_calculatestudytime/dashboard
 * @copyright  2026 Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

let initialized = false;

/**
 * Escape HTML special characters for safe attribute/text interpolation.
 *
 * @param {string} str
 * @return {string}
 */
const escapeHtml = (str) => String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

/**
 * Render an interactive SVG line chart into container.
 *
 * @param {HTMLElement} container
 * @param {Object} chartData
 */
const renderLineChart = (container, chartData) => {
    const points = chartData.points || [];
    const width = 520;
    const height = 190;
    const padLeft = 36;
    const padRight = 14;
    const padTop = 16;
    const padBottom = 28;
    const plotW = width - padLeft - padRight;
    const plotH = height - padTop - padBottom;

    const maxMin = Math.max(10, ...points.map((p) => Number(p.minutes) || 0));
    const count = Math.max(1, points.length);

    const coords = points.map((p, idx) => {
        const x = count === 1 ? padLeft + plotW / 2 : padLeft + (idx / (count - 1)) * plotW;
        const y = padTop + plotH - ((Number(p.minutes) || 0) / maxMin) * plotH;
        return {x, y, point: p};
    });

    const polyline = coords.map((c) => `${c.x.toFixed(1)},${c.y.toFixed(1)}`).join(' ');
    const areaPath = coords.length
        ? `M ${coords[0].x.toFixed(1)},${(padTop + plotH).toFixed(1)} ` +
          coords.map((c) => `L ${c.x.toFixed(1)},${c.y.toFixed(1)}`).join(' ') +
          ` L ${coords[coords.length - 1].x.toFixed(1)},${(padTop + plotH).toFixed(1)} Z`
        : '';

    const yTicks = [0, 0.5, 1].map((ratio) => {
        const val = Math.round(maxMin * ratio);
        const y = padTop + plotH - ratio * plotH;
        return `<line x1="${padLeft}" y1="${y}" x2="${width - padRight}" y2="${y}" stroke="#e2e8f0" stroke-dasharray="3,3"/>` +
            `<text x="${padLeft - 6}" y="${y + 4}" text-anchor="end" font-size="10" fill="#64748b">${val}m</text>`;
    }).join('');

    const step = points.length > 10 ? 5 : 1;
    const xLabels = coords.filter((_, idx) => idx % step === 0 || idx === coords.length - 1).map((c) =>
        `<text x="${c.x.toFixed(1)}" y="${height - 6}" text-anchor="middle" font-size="10" fill="#64748b">${escapeHtml(c.point.label)}</text>`
    ).join('');

    const dots = coords.map((c, idx) =>
        `<g class="local-cst-chart-point" data-idx="${idx}" style="cursor:pointer">` +
        `<circle cx="${c.x.toFixed(1)}" cy="${c.y.toFixed(1)}" r="10" fill="transparent"/>` +
        `<circle cx="${c.x.toFixed(1)}" cy="${c.y.toFixed(1)}" r="4" fill="#0f6cbf" stroke="#ffffff" stroke-width="1.5"/>` +
        `</g>`
    ).join('');

    container.innerHTML = `
        <svg viewBox="0 0 ${width} ${height}" style="width:100%;height:auto;display:block;" role="img" aria-label="${escapeHtml(chartData.subjectname)}">
            ${yTicks}
            ${xLabels}
            ${areaPath ? `<path d="${areaPath}" fill="rgba(15, 108, 191, 0.12)"/>` : ''}
            ${polyline ? `<polyline fill="none" stroke="#0f6cbf" stroke-width="2.5" stroke-linejoin="round" points="${polyline}"/>` : ''}
            ${dots}
        </svg>
    `;

    const tooltip = document.getElementById('local-cst-chart-tooltip');
    container.querySelectorAll('.local-cst-chart-point').forEach((dot) => {
        dot.addEventListener('mouseenter', (e) => {
            const p = points[Number(dot.dataset.idx)];
            if (!tooltip || !p) {
                return;
            }
            tooltip.textContent = `${p.fulldate}: ${p.formatted}`;
            tooltip.classList.remove('d-none');
            const parentRect = container.parentElement.getBoundingClientRect();
            const left = Math.min(Math.max(8, e.clientX - parentRect.left - 45), Math.max(8, parentRect.width - 140));
            const top = Math.max(8, e.clientY - parentRect.top - 34);
            tooltip.style.left = `${left}px`;
            tooltip.style.top = `${top}px`;
        });
        dot.addEventListener('mouseleave', () => {
            if (tooltip) {
                tooltip.classList.add('d-none');
            }
        });
    });
};

/**
 * Render calendar grid HTML inside Card 3.
 *
 * @param {HTMLElement} card
 * @param {Object} cal
 */
const renderCalendar = (card, cal) => {
    card.dataset.year = cal.year;
    card.dataset.month = cal.month;
    const streakPill = document.getElementById('local-cst-streak-pill');
    if (streakPill) {
        streakPill.textContent = cal.streaklabel;
    }

    const body = document.getElementById('local-cst-calendar-body');
    if (!body) {
        return;
    }

    const weeksHtml = (cal.weeks || []).map((w) => {
        const cellsHtml = (w.cells || []).map((c) => {
            const cls = [
                'local-cst-cal-cell',
                c.empty ? 'is-empty' : '',
                c.hasstudy ? 'is-studied' : '',
                c.istoday ? 'is-today' : '',
            ].filter(Boolean).join(' ');
            return `<button type="button" class="${cls}" ${c.empty ? 'disabled' : ''} ` +
                `data-date="${escapeHtml(c.date)}" data-displaydate="${escapeHtml(c.displaydate)}" ` +
                `data-formatted="${escapeHtml(c.formatted)}">${escapeHtml(c.day)}</button>`;
        }).join('');
        return `<div class="local-cst-cal-row"><div class="local-cst-cal-week">${escapeHtml(w.weeklabel)}</div>` +
            `<div class="local-cst-cal-days">${cellsHtml}</div></div>`;
    }).join('');

    body.innerHTML = `${weeksHtml}
        <div class="local-cst-cal-footer">
            <div class="local-cst-month-nav">
                <button type="button" class="local-cst-nav-btn" id="local-cst-prev-month"
                        data-year="${cal.prevyear}" data-month="${cal.prevmonth}" aria-label="Previous month">‹</button>
                <span class="local-cst-month-label" id="local-cst-month-label">${escapeHtml(cal.monthlabel)}</span>
                <button type="button" class="local-cst-nav-btn" id="local-cst-next-month"
                        data-year="${cal.nextyear}" data-month="${cal.nextmonth}" aria-label="Next month">›</button>
            </div>
            <div class="local-cst-cal-weekdays">
                <span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span>
            </div>
        </div>`;
};

/**
 * Sync a custom subject column into or remove it from the Weekly Study Time table.
 *
 * @param {HTMLElement|null} table
 * @param {string} subjectkey
 * @param {string} subjectname
 */
const upsertWeeklySubjectColumn = (table, subjectkey, subjectname) => {
    if (!table || !subjectkey || !subjectkey.startsWith('custom_')) {
        return;
    }
    const existingHeader = table.querySelector(`thead th[data-subjectkey="${subjectkey}"]`);
    if (existingHeader) {
        const btn = existingHeader.querySelector('.local-cst-col-btn');
        if (btn) {
            btn.dataset.subjectname = subjectname;
            btn.innerHTML = `${escapeHtml(subjectname)} <span class="local-cst-chart-mini" aria-hidden="true">📈</span>`;
        }
        return;
    }

    const headRow = table.querySelector('thead tr');
    if (headRow) {
        const th = document.createElement('th');
        th.dataset.subjectkey = subjectkey;
        th.innerHTML = `<button type="button" class="local-cst-col-btn" ` +
            `data-courseid="0" data-subjectkey="${escapeHtml(subjectkey)}" data-subjectname="${escapeHtml(subjectname)}" ` +
            `title="Xem biểu đồ xu hướng">${escapeHtml(subjectname)} ` +
            `<span class="local-cst-chart-mini" aria-hidden="true">📈</span></button>`;
        headRow.appendChild(th);
    }

    table.querySelectorAll('tbody tr').forEach((row) => {
        const td = document.createElement('td');
        td.dataset.subjectkey = subjectkey;
        td.textContent = '-';
        row.appendChild(td);
    });

    const footRow = table.querySelector('tfoot tr');
    if (footRow) {
        const th = document.createElement('th');
        th.dataset.subjectkey = subjectkey;
        th.textContent = '0m';
        footRow.appendChild(th);
    }
};

/**
 * Remove a custom subject column from the Weekly Study Time table.
 *
 * @param {HTMLElement|null} table
 * @param {string} subjectkey
 */
const removeWeeklySubjectColumn = (table, subjectkey) => {
    if (!table || !subjectkey || !subjectkey.startsWith('custom_')) {
        return;
    }
    table.querySelectorAll(`[data-subjectkey="${subjectkey}"]`).forEach((el) => el.remove());
};

/**
 * Initialize Dashboard 2x2 interactions.
 */
export const init = () => {
    if (initialized) {
        return;
    }
    const root = document.getElementById('local-calculatestudytime-dashboard');
    if (!root) {
        return;
    }
    initialized = true;

    const weeklyTable = document.getElementById('local-cst-weekly-table');

    // Card 1: Goals inline editor.
    const goalForm = document.getElementById('local-cst-goal-form');
    const goalKeyInput = document.getElementById('local-cst-goal-key');
    const goalCourseInput = document.getElementById('local-cst-goal-courseid');
    const goalNameInput = document.getElementById('local-cst-goal-name');
    const goalScoreInput = document.getElementById('local-cst-goal-score');
    const goalsList = document.getElementById('local-cst-goals-list');

    const openGoalForm = (key, name, rawScore, courseId, allowEditName) => {
        if (!goalForm) {
            return;
        }
        goalKeyInput.value = key;
        goalCourseInput.value = courseId || 0;
        goalNameInput.value = name;
        goalNameInput.readOnly = !allowEditName;
        goalScoreInput.value = rawScore || '';
        goalForm.classList.remove('d-none');
        (allowEditName ? goalNameInput : goalScoreInput).focus();
    };

    const addGoalBtn = root.querySelector('.local-cst-add-goal-btn');
    if (addGoalBtn) {
        addGoalBtn.addEventListener('click', () => {
            openGoalForm('new', '', '', 0, true);
        });
    }

    if (goalsList) {
        goalsList.addEventListener('click', (e) => {
            const deleteBtn = e.target.closest('.local-cst-delete-goal-btn');
            const editBtn = e.target.closest('.local-cst-edit-goal-btn');
            const item = e.target.closest('.local-cst-goal-item');
            if (!item) {
                return;
            }
            const subjectkey = item.dataset.subjectkey || '';
            if (deleteBtn) {
                e.stopPropagation();
                if (!subjectkey.startsWith('custom_')) {
                    return;
                }
                Ajax.call([{
                    methodname: 'local_calculatestudytime_delete_goal',
                    args: {subjectkey},
                }])[0].then((res) => {
                    if (res && res.deleted) {
                        item.remove();
                        removeWeeklySubjectColumn(weeklyTable, subjectkey);
                    }
                    return res;
                }).catch(() => {});
                return;
            }
            if (editBtn) {
                e.stopPropagation();
                const isCustom = subjectkey.startsWith('custom_');
                openGoalForm(
                    subjectkey,
                    item.dataset.subjectname,
                    item.dataset.rawscore,
                    item.dataset.courseid,
                    isCustom
                );
                return;
            }
            const courseId = Number(item.dataset.courseid);
            if (courseId > 1 || subjectkey.startsWith('custom_')) {
                loadChart(courseId, 7, subjectkey);
            }
        });
    }

    const cancelGoalBtn = document.getElementById('local-cst-goal-cancel');
    if (cancelGoalBtn && goalForm) {
        cancelGoalBtn.addEventListener('click', () => goalForm.classList.add('d-none'));
    }

    const saveGoalBtn = document.getElementById('local-cst-goal-save');
    const submitGoal = () => {
        const key = goalKeyInput.value;
        const name = goalNameInput.value.trim();
        const score = goalScoreInput.value.trim();
        const courseid = Number(goalCourseInput.value) || 0;
        if (!name) {
            goalNameInput.focus();
            return;
        }
        Ajax.call([{
            methodname: 'local_calculatestudytime_save_goal',
            args: {subjectkey: key, subjectname: name, targetscore: score, courseid},
        }])[0].then((res) => {
            let card = goalsList.querySelector(`[data-subjectkey="${res.subjectkey}"]`);
            if (!card) {
                card = document.createElement('div');
                card.className = 'local-cst-goal-item';
                card.dataset.subjectkey = res.subjectkey;
                card.dataset.courseid = '0';
                card.innerHTML = `<div class="local-cst-goal-name"></div>` +
                    `<div class="local-cst-goal-bottom"><span class="local-cst-goal-score"></span>` +
                    `<div class="local-cst-goal-actions">` +
                    `<button type="button" class="local-cst-pencil-btn local-cst-edit-goal-btn" title="Chỉnh sửa">` +
                    `<span aria-hidden="true">✎</span></button>` +
                    `<button type="button" class="local-cst-pencil-btn local-cst-delete-goal-btn" title="Xóa">` +
                    `<span aria-hidden="true">×</span></button>` +
                    `</div></div>`;
                goalsList.appendChild(card);
            }
            card.dataset.subjectname = res.subjectname;
            card.dataset.rawscore = res.rawscore;
            const nameEl = card.querySelector('.local-cst-goal-name');
            nameEl.textContent = res.subjectname;
            nameEl.title = res.subjectname;
            card.querySelector('.local-cst-goal-score').textContent = res.targetscore;
            upsertWeeklySubjectColumn(weeklyTable, res.subjectkey, res.subjectname);
            goalForm.classList.add('d-none');
            return res;
        }).catch(() => {});
    };

    if (saveGoalBtn) {
        saveGoalBtn.addEventListener('click', submitGoal);
    }
    [goalNameInput, goalScoreInput].forEach((inp) => {
        if (!inp) {
            return;
        }
        inp.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitGoal();
            } else if (e.key === 'Escape' && goalForm) {
                goalForm.classList.add('d-none');
            }
        });
    });

    // Card 2: Exam date editor.
    const examEditBtn = document.getElementById('local-cst-exam-edit-btn');
    const examEditor = document.getElementById('local-cst-exam-editor');
    const examInput = document.getElementById('local-cst-exam-input');
    const examSaveBtn = document.getElementById('local-cst-exam-save');
    const examCancelBtn = document.getElementById('local-cst-exam-cancel');
    const examDateDisplay = document.getElementById('local-cst-exam-date-display');
    const examDaysDisplay = document.getElementById('local-cst-exam-days-display');

    if (examEditBtn && examEditor) {
        examEditBtn.addEventListener('click', () => examEditor.classList.toggle('d-none'));
    }
    if (examCancelBtn && examEditor) {
        examCancelBtn.addEventListener('click', () => examEditor.classList.add('d-none'));
    }
    if (examSaveBtn && examInput) {
        examSaveBtn.addEventListener('click', () => {
            Ajax.call([{
                methodname: 'local_calculatestudytime_save_exam_date',
                args: {examdate: examInput.value || ''},
            }])[0].then((res) => {
                if (examDateDisplay) {
                    examDateDisplay.textContent = res.formatteddate;
                }
                if (examDaysDisplay) {
                    examDaysDisplay.textContent = res.daysleftlabel;
                }
                if (examEditor) {
                    examEditor.classList.add('d-none');
                }
                return res;
            }).catch(() => {});
        });
    }

    // Card 3: Streak calendar day click & month switch.
    const streakCard = document.getElementById('local-cst-streak-card');
    const dayDetail = document.getElementById('local-cst-day-detail');
    if (streakCard) {
        streakCard.addEventListener('click', (e) => {
            const navBtn = e.target.closest('.local-cst-nav-btn');
            if (navBtn) {
                const year = Number(navBtn.dataset.year);
                const month = Number(navBtn.dataset.month);
                Ajax.call([{
                    methodname: 'local_calculatestudytime_get_dashboard_data',
                    args: {year, month, courseid: 0, days: 7, subjectkey: ''},
                }])[0].then((res) => {
                    if (res && res.calendar) {
                        renderCalendar(streakCard, res.calendar);
                    }
                    return res;
                }).catch(() => {});
                return;
            }
            const dayBtn = e.target.closest('.local-cst-cal-cell:not(.is-empty)');
            if (dayBtn && dayDetail) {
                streakCard.querySelectorAll('.local-cst-cal-cell.is-selected').forEach((el) => {
                    el.classList.remove('is-selected');
                });
                dayBtn.classList.add('is-selected');
                dayDetail.textContent = `📅 ${dayBtn.dataset.displaydate}: ${dayBtn.dataset.formatted}`;
                dayDetail.classList.remove('d-none');
            }
        });
    }

    // Card 4: Weekly table column click -> highlight active header + Line Chart.
    const chartPanel = document.getElementById('local-cst-chart-panel');
    const chartTitle = document.getElementById('local-cst-chart-title');
    const chartBody = document.getElementById('local-cst-chart-body');
    const chartClose = document.getElementById('local-cst-chart-close');
    let currentCourseId = 0;
    let currentSubjectKey = '';

    const setActiveColumn = (subjectkey) => {
        if (!weeklyTable) {
            return;
        }
        weeklyTable.querySelectorAll('.local-cst-col-btn').forEach((btn) => {
            btn.classList.toggle('is-active', Boolean(subjectkey) && btn.dataset.subjectkey === subjectkey);
        });
    };

    const loadChart = (courseid, days, subjectkey = '') => {
        currentCourseId = courseid;
        currentSubjectKey = subjectkey;
        setActiveColumn(subjectkey);
        const year = Number(streakCard?.dataset.year) || 0;
        const month = Number(streakCard?.dataset.month) || 0;
        Ajax.call([{
            methodname: 'local_calculatestudytime_get_dashboard_data',
            args: {year, month, courseid, days, subjectkey},
        }])[0].then((res) => {
            if (!res || !res.chart || !chartPanel) {
                return res;
            }
            chartTitle.textContent = `${res.chart.subjectname} (${days} ngày)`;
            chartPanel.classList.remove('d-none');
            chartPanel.querySelectorAll('[data-days]').forEach((b) => {
                b.classList.toggle('active', Number(b.dataset.days) === days);
            });
            renderLineChart(chartBody, res.chart);
            return res;
        }).catch(() => {});
    };

    if (weeklyTable) {
        weeklyTable.addEventListener('click', (e) => {
            const btn = e.target.closest('.local-cst-col-btn');
            if (!btn) {
                return;
            }
            loadChart(Number(btn.dataset.courseid), 7, btn.dataset.subjectkey || '');
        });
    }

    if (chartPanel) {
        chartPanel.querySelectorAll('[data-days]').forEach((btn) => {
            btn.addEventListener('click', () => {
                loadChart(currentCourseId, Number(btn.dataset.days), currentSubjectKey);
            });
        });
    }

    if (chartClose && chartPanel) {
        chartClose.addEventListener('click', () => {
            chartPanel.classList.add('d-none');
            setActiveColumn('');
        });
    }
};
