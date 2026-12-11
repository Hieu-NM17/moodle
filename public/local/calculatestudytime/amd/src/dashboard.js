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
 * Interactive Dashboard controller for local_calculatestudytime.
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
 * Render an interactive SVG bar chart into container (Day / Week / Month).
 *
 * @param {HTMLElement} container
 * @param {Object} barData
 */
const renderBarChart = (container, barData) => {
    const bars = (barData && barData.bars) || [];
    const width = 680;
    const height = 220;
    const padLeft = 42;
    const padRight = 16;
    const padTop = 18;
    const padBottom = 32;
    const plotW = width - padLeft - padRight;
    const plotH = height - padTop - padBottom;

    const maxMin = Math.max(10, ...bars.map((b) => Number(b.minutes) || 0));
    const count = Math.max(1, bars.length);
    const slotW = plotW / count;
    const barW = Math.min(44, Math.max(20, slotW * 0.52));

    const yTicks = [0, 0.5, 1].map((ratio) => {
        const val = Math.round(maxMin * ratio);
        const y = padTop + plotH - ratio * plotH;
        return `<line x1="${padLeft}" y1="${y}" x2="${width - padRight}" y2="${y}" stroke="#e2e8f0" stroke-dasharray="3,3"/>` +
            `<text x="${padLeft - 8}" y="${y + 4}" text-anchor="end" font-size="11" fill="#64748b">${val}m</text>`;
    }).join('');

    const rects = bars.map((b, idx) => {
        const mins = Number(b.minutes) || 0;
        const barH = mins > 0 ? Math.max(4, (mins / maxMin) * plotH) : 2;
        const x = padLeft + idx * slotW + (slotW - barW) / 2;
        const y = padTop + plotH - barH;
        const fill = mins > 0 ? '#0f6cbf' : '#e2e8f0';
        const labelX = padLeft + idx * slotW + slotW / 2;
        return `<g class="local-cst-bar-item" data-idx="${idx}" style="cursor:pointer">` +
            `<rect x="${(padLeft + idx * slotW).toFixed(1)}" y="${padTop}" width="${slotW.toFixed(1)}" height="${plotH}" fill="transparent"/>` +
            `<rect x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${barW.toFixed(1)}" height="${barH.toFixed(1)}" rx="6" fill="${fill}"/>` +
            `<text x="${labelX.toFixed(1)}" y="${height - 8}" text-anchor="middle" font-size="11.5" fill="#475569">${escapeHtml(b.label)}</text>` +
            `</g>`;
    }).join('');

    container.innerHTML = `
        <svg viewBox="0 0 ${width} ${height}" style="width:100%;height:auto;display:block;" role="img" aria-label="Study time bar chart">
            ${yTicks}
            ${rects}
        </svg>
    `;

    const tooltip = document.getElementById('local-cst-barchart-tooltip');
    container.querySelectorAll('.local-cst-bar-item').forEach((item) => {
        item.addEventListener('mouseenter', (e) => {
            const b = bars[Number(item.dataset.idx)];
            if (!tooltip || !b) {
                return;
            }
            tooltip.textContent = `${b.label}: ${b.formatted}`;
            tooltip.classList.remove('d-none');
            const parentRect = container.parentElement.getBoundingClientRect();
            const left = Math.min(Math.max(8, e.clientX - parentRect.left - 35), Math.max(8, parentRect.width - 120));
            const top = Math.max(4, e.clientY - parentRect.top - 34);
            tooltip.style.left = `${left}px`;
            tooltip.style.top = `${top}px`;
        });
        item.addEventListener('mouseleave', () => {
            if (tooltip) {
                tooltip.classList.add('d-none');
            }
        });
    });
};

/**
 * Initialize Dashboard Summary & Bar Chart interactions.
 */
export const init = () => {
    if (initialized) {
        return;
    }
    const summaryCard = document.getElementById('local-cst-summary-card');
    const barChartBody = document.getElementById('local-cst-barchart-body');
    if (!summaryCard || !barChartBody) {
        return;
    }
    initialized = true;

    try {
        const initialBarData = JSON.parse(summaryCard.dataset.barchart || '{}');
        renderBarChart(barChartBody, initialBarData);
    } catch (e) {
        renderBarChart(barChartBody, {bars: []});
    }

    summaryCard.querySelectorAll('.local-cst-period-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const period = btn.dataset.period || 'week';
            summaryCard.querySelectorAll('.local-cst-period-btn').forEach((b) => {
                b.classList.toggle('active', b === btn);
            });
            Ajax.call([{
                methodname: 'local_calculatestudytime_get_dashboard_data',
                args: {year: 0, month: 0, courseid: 0, days: 7, subjectkey: '', period},
            }])[0].then((res) => {
                if (res && res.barchart) {
                    renderBarChart(barChartBody, res.barchart);
                }
                return res;
            }).catch(() => {});
        });
    });
};
