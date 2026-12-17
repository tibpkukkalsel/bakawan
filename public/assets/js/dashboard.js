'use strict';

document.addEventListener('DOMContentLoaded', function () {
  if (typeof ApexCharts === 'undefined') return;

  function formatRupiah(val) {
    return (
      'Rp ' +
      new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      }).format(Number(val || 0))
    );
  }

  function formatAxisCompact(val) {
    const num = Number(val || 0);
    if (num >= 1000000000) return 'Rp ' + (num / 1000000000).toFixed(1).replace('.', ',') + ' M';
    if (num >= 1000000) return 'Rp ' + (num / 1000000).toFixed(1).replace('.', ',') + ' Jt';
    if (num >= 1000) return 'Rp ' + Math.round(num / 1000) + ' Rb';
    return 'Rp ' + num;
  }

  const monthlyEl = document.getElementById('chart-realisasi-bulanan');
  if (monthlyEl && monthlyEl.dataset.bulanan) {
    const bulananData = JSON.parse(monthlyEl.dataset.bulanan);
    const fullMonthNames = [
      'Januari',
      'Februari',
      'Maret',
      'April',
      'Mei',
      'Juni',
      'Juli',
      'Agustus',
      'September',
      'Oktober',
      'November',
      'Desember',
    ];

    const monthlyChart = new ApexCharts(monthlyEl, {
      chart: {
        type: 'line',
        height: 310,
        toolbar: { show: false },
        fontFamily: 'Public Sans, sans-serif',
        animations: {
          enabled: true,
          easing: 'easeinout',
          speed: 850,
          animateGradually: { enabled: true, delay: 75 },
          dynamicAnimation: { enabled: true, speed: 450 },
        },
      },
      series: [{ name: 'Realisasi', type: 'column', data: bulananData.nominal }],
      colors: ['#59c7d8', '#0B2545'],
      plotOptions: {
        bar: { columnWidth: '52%', borderRadius: 6 },
      },
      fill: {
        type: ['gradient', 'solid'],
        gradient: {
          shade: 'light',
          type: 'vertical',
          shadeIntensity: 0.25,
          gradientToColors: ['#138A72'],
          inverseColors: false,
          opacityFrom: 0.95,
          opacityTo: 0.78,
          stops: [0, 100],
        },
      },
      stroke: { width: [0, 3], curve: 'smooth' },
      markers: { size: [0, 4], hover: { sizeOffset: 2 } },
      dataLabels: { enabled: false },
      xaxis: {
        categories: bulananData.labels,
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { colors: '#697a8d', fontSize: '12px' } },
      },
      yaxis: {
        min: 0,
        labels: {
          style: { colors: '#697a8d', fontSize: '11px' },
          formatter: formatAxisCompact,
        },
      },
      grid: {
        borderColor: '#eceef1',
        strokeDashArray: 4,
        padding: { top: 6, bottom: 0, left: 6, right: 6 },
      },
      tooltip: {
        shared: true,
        intersect: false,
        x: {
          formatter: function (val, opts) {
            return fullMonthNames[opts?.dataPointIndex] ?? val;
          },
        },
        y: {
          formatter: function (val, opts) {
            const idx = opts.dataPointIndex;
            if (opts.seriesIndex === 1) {
              return (
                formatRupiah(val) +
                ' (' +
                (bulananData.persen_kumulatif[idx] ?? 0).toFixed(2).replace('.', ',') +
                '%)'
              );
            }
            return formatRupiah(val);
          },
        },
      },
      legend: { position: 'top', horizontalAlign: 'left' },
    });

    monthlyChart.render();

    const btnBulanan = document.getElementById('btn-chart-bulanan');
    const btnKumulatif = document.getElementById('btn-chart-kumulatif');
    if (btnBulanan && btnKumulatif) {
      btnBulanan.addEventListener('click', function () {
        btnBulanan.className = 'btn btn-primary active';
        btnKumulatif.className = 'btn btn-outline-primary';
        monthlyChart.updateSeries([{ name: 'Realisasi', type: 'column', data: bulananData.nominal }]);
      });

      btnKumulatif.addEventListener('click', function () {
        btnKumulatif.className = 'btn btn-primary active';
        btnBulanan.className = 'btn btn-outline-primary';
        monthlyChart.updateSeries([
          { name: 'Realisasi', type: 'column', data: bulananData.nominal },
          { name: 'Akumulasi s.d. Bulan', type: 'line', data: bulananData.kumulatif },
        ]);
      });
    }
  }

  const quarterEl = document.getElementById('chart-realisasi-triwulan');
  if (quarterEl && quarterEl.dataset.triwulan) {
    const triwulanData = JSON.parse(quarterEl.dataset.triwulan);
    const quarterChart = new ApexCharts(quarterEl, {
      chart: {
        type: 'bar',
        height: 245,
        toolbar: { show: false },
        fontFamily: 'Public Sans, sans-serif',
        animations: {
          enabled: true,
          easing: 'easeinout',
          speed: 900,
          animateGradually: { enabled: true, delay: 120 },
          dynamicAnimation: { enabled: true, speed: 450 },
        },
      },
      series: [{ name: 'Realisasi Triwulan', data: triwulanData.nominal }],
      colors: ['#59c7d8', '#138A72', '#ffab00', '#71dd37'],
      plotOptions: {
        bar: {
          distributed: true,
          columnWidth: '50%',
          borderRadius: 8,
          dataLabels: { position: 'top' },
        },
      },
      dataLabels: {
        enabled: true,
        offsetY: -20,
        style: { fontSize: '11px', fontWeight: 600, colors: ['#566a7f'] },
        formatter: function (val, opts) {
          const p = triwulanData.persen[opts.dataPointIndex] ?? 0;
          return Number(p).toFixed(1).replace('.', ',') + '%';
        },
      },
      legend: { show: false },
      xaxis: {
        categories: ['TW I', 'TW II', 'TW III', 'TW IV'],
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { colors: '#566a7f', fontSize: '12px', fontWeight: 600 } },
      },
      yaxis: {
        min: 0,
        labels: {
          style: { colors: '#697a8d', fontSize: '11px' },
          formatter: formatAxisCompact,
        },
      },
      grid: {
        borderColor: '#eceef1',
        strokeDashArray: 4,
        padding: { top: 18, bottom: 0, left: 6, right: 6 },
      },
      tooltip: {
        y: {
          formatter: function (val, opts) {
            const idx = opts.dataPointIndex;
            const p = (triwulanData.persen[idx] ?? 0).toFixed(2).replace('.', ',');
            return formatRupiah(val) + ' (' + p + '%)';
          },
          title: {
            formatter: function (seriesName, opts) {
              return 'Triwulan ' + (opts.dataPointIndex + 1);
            },
          },
        },
      },
    });

    quarterChart.render();
  }

  const sidebarToggle = document.getElementById('sidebar-toggle-btn');
  if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function () {
      setTimeout(function () {
        window.dispatchEvent(new Event('resize'));
      }, 280);
    });
  }
});
