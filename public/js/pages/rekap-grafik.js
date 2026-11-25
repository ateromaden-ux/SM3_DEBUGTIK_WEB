/**
 * rekap-grafik.js — DebugTIK Portal Guru
 * Visualisasi grafik perkembangan nilai kuis siswa per minggu & info jumlah kuis mingguan.
 */

let chartInstance = null;
let currentGrafikData = null;

async function loadGrafikData(kuisId = '') {
    const emptyState = document.getElementById('chartEmptyState');
    const canvas = document.getElementById('nilaiChart');

    if (!kuisId) {
        const kuisSelect = document.getElementById('kuisSelect') || document.getElementById('materiSelect');
        if (kuisSelect && kuisSelect.value) {
            kuisId = kuisSelect.value;
        }
    }

    try {
        const queryParam = kuisId ? `?kuis_id=${encodeURIComponent(kuisId)}` : '?kuis_id=all';
        const res = await fetch(`/api/rekap/grafik${queryParam}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!res.ok) {
            console.warn('Gagal memuat data grafik:', res.status, res.statusText);
            if (emptyState) emptyState.classList.remove('hidden');
            if (chartInstance) {
                chartInstance.destroy();
                chartInstance = null;
            }
            return;
        }

        const json = await res.json();
        if (!json.success || !json.data) {
            if (emptyState) emptyState.classList.remove('hidden');
            return;
        }

        currentGrafikData = json.data;

        // Populate dropdown siswa
        updateSiswaDropdown(currentGrafikData.siswa_list || []);

        // Render / refresh grafik
        renderGrafikChart();

    } catch (err) {
        console.error('Error saat fetch rekap grafik:', err);
        if (emptyState) emptyState.classList.remove('hidden');
    }
}

function updateSiswaDropdown(siswaList) {
    const siswaSelect = document.getElementById('siswaSelect');
    if (!siswaSelect) return;

    const currentVal = siswaSelect.value;
    siswaSelect.innerHTML = '<option value="all">Semua siswa (rata-rata)</option>';

    siswaList.forEach(siswa => {
        const opt = document.createElement('option');
        opt.value = siswa.user_id;
        opt.textContent = siswa.nama;
        siswaSelect.appendChild(opt);
    });

    if (siswaList.some(s => String(s.user_id) === String(currentVal))) {
        siswaSelect.value = currentVal;
    } else {
        siswaSelect.value = 'all';
    }
}

function renderGrafikChart() {
    const emptyState = document.getElementById('chartEmptyState');
    const canvas = document.getElementById('nilaiChart');
    if (!canvas || typeof Chart === 'undefined') return;

    if (!currentGrafikData || !currentGrafikData.labels || currentGrafikData.labels.length === 0) {
        if (emptyState) emptyState.classList.remove('hidden');
        if (chartInstance) {
            chartInstance.destroy();
            chartInstance = null;
        }
        return;
    }

    if (emptyState) emptyState.classList.add('hidden');

    const ctx = canvas.getContext('2d');
    // Labels langsung dari backend (berisi "Minggu 1 (X Kuis)", dst.)
    const labels = currentGrafikData.labels;
    const kkmVal = currentGrafikData.kkm || 70;
    const kkmLine = labels.map(() => kkmVal);

    const datasets = [
        {
            label: 'Rata-Rata Kelas',
            data: currentGrafikData.rata_rata_kelas || [],
            borderColor: '#0284c7',
            backgroundColor: 'rgba(2, 132, 199, 0.08)',
            borderWidth: 2.5,
            tension: 0.25,
            fill: true,
            pointBackgroundColor: '#0284c7',
            pointRadius: 5,
            pointHoverRadius: 7,
        },
        {
            label: `Batas KKM (${kkmVal})`,
            data: kkmLine,
            borderColor: '#ef4444',
            borderWidth: 1.5,
            borderDash: [6, 6],
            fill: false,
            pointRadius: 0,
            pointHoverRadius: 0,
        }
    ];

    // Cek apakah ada siswa spesifik yang dipilih
    const siswaSelect = document.getElementById('siswaSelect');
    const selectedSiswaId = siswaSelect ? siswaSelect.value : 'all';

    if (selectedSiswaId !== 'all' && currentGrafikData.siswa_list) {
        const siswa = currentGrafikData.siswa_list.find(s => String(s.user_id) === String(selectedSiswaId));
        if (siswa) {
            datasets.unshift({
                label: `Nilai: ${siswa.nama}`,
                data: siswa.scores,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                tension: 0.2,
                fill: false,
                pointBackgroundColor: '#10b981',
                pointRadius: 6,
                pointHoverRadius: 8,
            });
        }
    }

    if (chartInstance) {
        chartInstance.destroy();
    }

    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        font: { size: 12, family: 'Instrument Sans, sans-serif' },
                        color: '#475569'
                    }
                },
                tooltip: {
                    padding: 12,
                    cornerRadius: 8,
                    callbacks: {
                        title: function (items) {
                            if (!items.length) return '';
                            const idx = items[0].dataIndex;
                            const jumlah = currentGrafikData.jumlah_kuis ? currentGrafikData.jumlah_kuis[idx] : 0;
                            return `${items[0].label} (${jumlah} Kuis Aktif)`;
                        },
                        label: function (context) {
                            return ` ${context.dataset.label}: ${context.parsed.y}`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    min: 0,
                    max: 100,
                    ticks: {
                        stepSize: 20,
                        color: '#64748b',
                        font: { size: 11 }
                    },
                    grid: {
                        color: 'rgba(148, 163, 184, 0.15)'
                    }
                },
                x: {
                    ticks: {
                        color: '#475569',
                        font: { size: 11, weight: '500' }
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Inisialisasi event listener
document.addEventListener('DOMContentLoaded', () => {
    const kuisSelect = document.getElementById('kuisSelect') || document.getElementById('materiSelect');
    const siswaSelect = document.getElementById('siswaSelect');
    const viewRekap = document.getElementById('view-rekap');

    if (kuisSelect) {
        kuisSelect.addEventListener('change', function () {
            loadGrafikData(this.value);
        });
    }

    if (siswaSelect) {
        siswaSelect.addEventListener('change', function () {
            renderGrafikChart();
        });
    }

    // Pantau ketika tab view-rekap ditampilkan dari kondisi hidden
    if (viewRekap) {
        const observer = new MutationObserver(() => {
            if (!viewRekap.classList.contains('hidden')) {
                if (!chartInstance) {
                    loadGrafikData(kuisSelect ? kuisSelect.value : 'all');
                } else {
                    chartInstance.resize();
                }
            }
        });
        observer.observe(viewRekap, { attributes: true, attributeFilter: ['class'] });

        // Jika saat load tab rekap langsung terbuka
        if (!viewRekap.classList.contains('hidden')) {
            loadGrafikData(kuisSelect ? kuisSelect.value : 'all');
        }
    } else {
        loadGrafikData();
    }
});
