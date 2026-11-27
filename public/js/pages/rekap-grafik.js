/**
 * rekap-grafik.js — DebugTIK Portal Guru
 * Visualisasi grafik perkembangan nilai kuis siswa per minggu & info jumlah kuis mingguan.
 */

let chartInstance = null;
let currentGrafikData = null;

function showChartMessage(title, description) {
    const emptyState = document.getElementById('chartEmptyState');
    if (!emptyState) return;

    hideTrendNotice();
    const titleElement = document.getElementById('chartEmptyTitle');
    const descriptionElement = document.getElementById('chartEmptyDescription');
    if (titleElement) titleElement.textContent = title;
    if (descriptionElement) descriptionElement.textContent = description;
    emptyState.classList.remove('hidden');
}

function hideChartMessage() {
    document.getElementById('chartEmptyState')?.classList.add('hidden');
}

function showTrendNotice(message) {
    const notice = document.getElementById('chartTrendNotice');
    if (!notice) return;
    notice.textContent = message;
    notice.classList.remove('hidden');
}

function hideTrendNotice() {
    document.getElementById('chartTrendNotice')?.classList.add('hidden');
}

function destroyChart() {
    if (!chartInstance) return;
    chartInstance.destroy();
    chartInstance = null;
}

async function loadGrafikData(kuisId = '') {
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
            destroyChart();
            showChartMessage(
                'Grafik tidak dapat dimuat',
                'Muat ulang halaman atau coba pilih kuis lagi.'
            );
            return;
        }

        const json = await res.json();
        if (!json.success || !json.data) {
            destroyChart();
            showChartMessage(
                'Data grafik tidak tersedia',
                'Muat ulang halaman untuk mencoba kembali.'
            );
            return;
        }

        currentGrafikData = json.data;

        // Populate dropdown siswa
        updateSiswaDropdown(
            currentGrafikData.siswa_list || [],
            currentGrafikData.jumlah_siswa
        );

        // Render / refresh grafik
        renderGrafikChart();

    } catch (err) {
        console.error('Error saat fetch rekap grafik:', err);
        destroyChart();
        showChartMessage(
            'Grafik tidak dapat dimuat',
            'Periksa koneksi, lalu muat ulang halaman.'
        );
    }
}

function updateSiswaDropdown(siswaList, jumlahSiswa) {
    const siswaSelect = document.getElementById('siswaSelect');
    const siswaCount = document.getElementById('grafikJumlahSiswa');
    const siswaLabel = document.querySelector('label[for="siswaSelect"]');
    if (siswaCount) {
        siswaCount.textContent = `${jumlahSiswa ?? siswaList.length} siswa terdaftar`;
    }
    if (siswaLabel) {
        siswaLabel.textContent = `Siswa (${jumlahSiswa ?? siswaList.length}):`;
    }
    if (!siswaSelect) return;

    const currentVal = siswaSelect.value;
    siswaSelect.innerHTML = '<option value="all">Semua siswa (rata-rata)</option>';

    siswaList.forEach(siswa => {
        const opt = document.createElement('option');
        opt.value = siswa.user_key;
        opt.textContent = siswa.kelas
            ? `${siswa.nama} · ${siswa.kelas}`
            : siswa.nama;
        siswaSelect.appendChild(opt);
    });

    if (siswaList.some(s => s.user_key === currentVal)) {
        siswaSelect.value = currentVal;
    } else {
        siswaSelect.value = 'all';
    }
}

function renderGrafikChart() {
    const canvas = document.getElementById('nilaiChart');
    if (!canvas) return;

    if (typeof Chart === 'undefined') {
        destroyChart();
        showChartMessage(
            'Grafik tidak dapat ditampilkan',
            'Komponen grafik gagal dimuat. Muat ulang halaman untuk mencoba kembali.'
        );
        return;
    }

    if (!currentGrafikData || !currentGrafikData.labels) {
        destroyChart();
        showChartMessage(
            'Data grafik tidak tersedia',
            'Muat ulang halaman untuk mencoba kembali.'
        );
        return;
    }

    const scoreWeekCount = currentGrafikData.rata_rata_kelas?.filter(
        score => score !== null && score !== undefined
    ).length ?? 0;

    if (scoreWeekCount > 0) {
        hideChartMessage();
        if (scoreWeekCount === 1) {
            showTrendNotice(
                'Nilai baru tercatat di satu minggu. Garis tren akan terbentuk setelah ada nilai dari minggu lain.'
            );
        } else {
            hideTrendNotice();
        }
    } else {
        hideTrendNotice();
        showChartMessage(
            'Belum ada nilai kuis bulan ini',
            'Grafik akan terisi setelah siswa mengerjakan kuis.'
        );
    }

    const ctx = canvas.getContext('2d');
    // Labels minggu dibuat di backend; jumlah kuis dan peserta tampil di tooltip.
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
            pointRadius: scoreWeekCount === 1 ? 7 : 5,
            pointHoverRadius: scoreWeekCount === 1 ? 9 : 7,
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
        const siswa = currentGrafikData.siswa_list.find(s => s.user_key === selectedSiswaId);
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

    destroyChart();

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
                            const jumlahKuis = currentGrafikData.jumlah_kuis?.[idx] ?? 0;
                            const jumlahSiswa = currentGrafikData.jumlah_siswa_per_minggu?.[idx] ?? 0;
                            return `${items[0].label} · ${jumlahKuis} kuis · ${jumlahSiswa} siswa mengerjakan`;
                        },
                        label: function (context) {
                            if (context.parsed.y === null) {
                                return ` ${context.dataset.label}: Belum mengerjakan`;
                            }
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
