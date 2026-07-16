/**
 * report.js - Chata Brews Sales Analytics
 */

let salesChart, categoryChart;

// 1. Initialize Charts with Figma Design Styles
function initCharts() {
    const salesEl = document.getElementById('salesTrendChart');
    const catEl = document.getElementById('categoryPieChart');

    if (!salesEl || !catEl) return;

    // Line Chart - Sales Trend
    salesChart = new Chart(salesEl.getContext('2d'), {
        type: 'line',
        data: {
            labels: ['8AM', '9AM', '10AM', '11AM', '12PM', '1PM', '2PM', '3PM', '4PM', '5PM', '6PM', '7PM', '8PM', '9PM', '10PM'],
            datasets: [{
                label: 'Sales',
                data: new Array(15).fill(0),
                borderColor: '#D16A00',
                backgroundColor: 'transparent',
                borderWidth: 3,
                tension: 0.4, 
                pointBackgroundColor: '#fff',
                pointBorderColor: '#D16A00',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: true, position: 'bottom', labels: { usePointStyle: true, padding: 20 } },
                tooltip: { backgroundColor: '#fff', titleColor: '#333', bodyColor: '#666', borderColor: '#ddd', borderWidth: 1, padding: 10, displayColors: false }
            },
            scales: {
                y: { beginAtZero: true, grid: { borderDash: [5, 5], drawBorder: false }, ticks: { callback: (v) => '₱' + v.toLocaleString() } },
                x: { grid: { display: false } }
            }
        }
    });

    // Doughnut Chart - Categories
    categoryChart = new Chart(catEl.getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Horchata', 'Cookies', 'Nachos'],
            datasets: [{
                data: [],
                backgroundColor: ['#D16A00', '#FFB74D', '#FB8C00'], 
                borderWidth: 0,
                hoverOffset: 20
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%', 
            plugins: { legend: { display: true, position: 'bottom', labels: { usePointStyle: true, padding: 20 } } }
        }
    });
}

// 2. Load and Update Data (Includes Dynamic Trend Logic)
async function loadReportData(range = 'daily') {
    try {
        const response = await fetch(`./get_report_data.php?range=${range}`);
        if (!response.ok) throw new Error("Network response was not ok");
        const data = await response.json();

        // --- DYNAMIC TREND LOGIC ---
        const currentRev = parseFloat(data.summary.total_revenue) || 0;
        const prevRev = parseFloat(data.summary.prev_revenue) || 0; 
        
        const trendContainer = document.getElementById('revenueTrendContainer');
        const trendSpan = document.getElementById('trendPercentage');
        const trendIcon = document.getElementById('trendIcon');

        if (trendContainer && trendSpan && trendIcon) {
            let percentage = 0;
            if (prevRev > 0) {
                percentage = ((currentRev - prevRev) / prevRev) * 100;
            } else if (currentRev > 0) {
                percentage = 100; 
            }

            const isUp = percentage >= 0;
            trendSpan.innerText = `${isUp ? '+' : ''}${percentage.toFixed(1)}%`;
            trendContainer.className = `trend ${isUp ? 'up' : 'down'}`;
            trendIcon.className = `fas ${isUp ? 'fa-arrow-up' : 'fa-arrow-down'}`;
        }

        // Update Summary Cards
        document.getElementById('totalRevenue').innerText = `₱${currentRev.toLocaleString(undefined, {minimumFractionDigits: 2})}`;
        document.getElementById('totalOrders').innerText = data.summary.total_orders || 0;
        document.getElementById('avgOrder').innerText = `₱${(parseFloat(data.summary.avg_order) || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}`;

        // Update Table
        const tableBody = document.getElementById('performanceTableBody');
        if (tableBody && data.products) {
            tableBody.innerHTML = data.products.length > 0 
                ? data.products.map(p => {
                    const avgPrice = p.units_sold > 0 ? p.revenue / p.units_sold : 0;
                    const badgeClass = `badge-${p.category.toLowerCase().replace(/\s+/g, '-')}`;
                    return `
                        <tr>
                            <td><strong>${p.name}</strong></td>
                            <td><span class="category-badge ${badgeClass}">${p.category}</span></td>
                            <td style="text-align:center;">${p.units_sold}</td>
                            <td style="font-weight:bold;">₱${p.revenue.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                            <td style="color:#666;">₱${avgPrice.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                        </tr>`;
                }).join('') 
                : '<tr><td colspan="5" style="text-align:center; padding:20px;">No sales found for this period.</td></tr>';
        }

        // Update Sales Trend Chart
        if (salesChart) {
            salesChart.data.labels = data.chartData.labels || ['8AM', '9AM', '10AM', '11AM', '12PM', '1PM', '2PM', '3PM', '4PM', '5PM', '6PM', '7PM', '8PM', '9PM', '10PM'];
            salesChart.data.datasets[0].data = data.chartData.sales;
            salesChart.update();
        }

        // Update Category Doughnut
        if (categoryChart && data.products) {
            const categories = { 'Horchata': 0, 'Cookies': 0, 'Nachos': 0 };
            data.products.forEach(p => {
                if (categories.hasOwnProperty(p.category)) categories[p.category] += parseInt(p.units_sold);
                else categories['Other'] = (categories['Other'] || 0) + parseInt(p.units_sold);
            });
            if (categories['Other'] === 0) delete categories['Other'];
            categoryChart.data.labels = Object.keys(categories);
            categoryChart.data.datasets[0].data = Object.values(categories);
            categoryChart.update();
        }
    } catch (error) { console.error("Failed to load reports:", error); }
}

// 3. Modal and Export Logic

function toggleRangeSection() {
    const type = document.getElementById('reportType').value;
    const rangeSection = document.getElementById('rangeSection');
    if (rangeSection) rangeSection.style.display = type === 'sales' ? 'block' : 'none';
}

function getWeekBounds(dateStr) {
    const d = new Date(dateStr + 'T00:00:00');
    const day = d.getDay(); // 0=Sun
    const diffToMon = (day === 0) ? -6 : 1 - day;
    const mon = new Date(d); mon.setDate(d.getDate() + diffToMon);
    const sun = new Date(mon); sun.setDate(mon.getDate() + 6);
    const fmt = (dt) => dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    const iso = (dt) => dt.toISOString().split('T')[0];
    return { label: `${fmt(mon)} – ${fmt(sun)}`, start: iso(mon), end: iso(sun) };
}

function updateWeekLabel() {
    const val = document.getElementById('weeklyDate').value;
    const lbl = document.getElementById('weekRangeLabel');
    if (val && lbl) lbl.textContent = 'Week: ' + getWeekBounds(val).label;
}

function showPicker(range) {
    ['daily','weekly','monthly','yearly'].forEach(r => {
        const el = document.getElementById('picker-' + r);
        if (el) el.style.display = (r === range) ? 'block' : 'none';
    });
    if (range === 'weekly') updateWeekLabel();
}

function initModal() {
    const modal      = document.getElementById("exportModal");
    const openBtn    = document.querySelector(".export-report-btn");
    const closeBtn   = document.querySelector(".close-modal");
    const confirmBtn = document.getElementById("confirmExportBtn");
    const rangeBtns  = document.querySelectorAll(".range-btn");
    const weeklyInput = document.getElementById('weeklyDate');

    if (!modal || !openBtn) return;

    let selectedRange = 'daily';
    showPicker('daily');

    // Range button toggle
    rangeBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            rangeBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            selectedRange = btn.dataset.range;
            showPicker(selectedRange);
        });
    });

    // Update week label when date changes
    if (weeklyInput) weeklyInput.addEventListener('change', updateWeekLabel);

    openBtn.onclick = () => { modal.style.display = "flex"; toggleRangeSection(); };
    closeBtn.onclick = () => modal.style.display = "none";
    window.onclick = (e) => { if (e.target == modal) modal.style.display = "none"; };

    confirmBtn.onclick = () => {
        const format     = document.getElementById("exportFormat").value;
        const reportType = document.getElementById("reportType").value;
        let url = `./export_sales.php?format=${format}&report_type=${reportType}`;

        if (reportType === 'sales') {
            url += `&range=${selectedRange}`;

            if (selectedRange === 'daily') {
                const d = document.getElementById('dailyDate').value;
                url += `&date=${d}`;

            } else if (selectedRange === 'weekly') {
                const d = document.getElementById('weeklyDate').value;
                const bounds = getWeekBounds(d);
                url += `&start=${bounds.start}&end=${bounds.end}`;

            } else if (selectedRange === 'monthly') {
                url += `&month=${document.getElementById('monthlyMonth').value}`;
                url += `&year=${document.getElementById('monthlyYear').value}`;

            } else if (selectedRange === 'yearly') {
                url += `&year=${document.getElementById('yearlyYear').value}`;
            }
        }

        window.location.href = url;
        modal.style.display = "none";
    };
}

// 4. Initialization
document.addEventListener('DOMContentLoaded', () => {
    const tabs = document.getElementById('reportTabs');
    if (tabs) {
        tabs.addEventListener('click', (e) => {
            if (e.target.classList.contains('tab-btn')) {
                document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
                e.target.classList.add('active');
                loadReportData(e.target.dataset.range);
            }
        });
    }

    initCharts();
    initModal(); 
    loadReportData('daily');
});