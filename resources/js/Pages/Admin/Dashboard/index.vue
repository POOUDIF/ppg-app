<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
      <span class="small text-muted">{{ $page.userinfo ? $page.userinfo.name : '' }} — {{ roleName }}</span>
    </div>

    <FlashMsg />

    <div v-if="maintenances && maintenances.length" class="alert alert-warning mb-4">
      <i class="fa-solid fa-triangle-exclamation mr-1"></i>
      <span v-for="m in maintenances" :key="m.id">{{ m.message }}</span>
    </div>

    <!-- Kartu Statistik Baris 1 -->
    <div class="row mb-4">
      <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
          <div class="card-body">
            <div class="row no-gutters align-items-center">
              <div class="col mr-2">
                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Santri Aktif</div>
                <div class="h4 mb-0 font-weight-bold text-gray-800">{{ stats.totalSantriAktif }}</div>
                <div class="text-muted small">+ {{ stats.totalSantriNonAktif }} non-aktif</div>
              </div>
              <div class="col-auto"><i class="fa-solid fa-users fa-2x text-gray-300"></i></div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
          <div class="card-body">
            <div class="row no-gutters align-items-center">
              <div class="col mr-2">
                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Kehadiran Bulan Ini</div>
                <div class="h4 mb-0 font-weight-bold text-gray-800">{{ stats.pctHadir }}%</div>
                <div class="text-muted small">{{ stats.totalHadir }}/{{ stats.totalDetail }} hadir</div>
              </div>
              <div class="col-auto"><i class="fa-solid fa-clipboard-check fa-2x text-gray-300"></i></div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
          <div class="card-body">
            <div class="row no-gutters align-items-center">
              <div class="col mr-2">
                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Agenda Bulan Ini</div>
                <div class="h4 mb-0 font-weight-bold text-gray-800">{{ stats.agendaBulanIni }}</div>
                <div class="text-muted small">{{ stats.agendaSelesai }} selesai</div>
              </div>
              <div class="col-auto"><i class="fa-solid fa-calendar-check fa-2x text-gray-300"></i></div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
          <div class="card-body">
            <div class="row no-gutters align-items-center">
              <div class="col mr-2">
                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Agenda Perlu Disetujui</div>
                <div class="h4 mb-0 font-weight-bold text-gray-800">{{ stats.agendaMenunggu }}</div>
                <inertia-link v-if="stats.agendaMenunggu > 0" :href="route('agenda.approval')" class="small text-warning">
                  Lihat sekarang →
                </inertia-link>
              </div>
              <div class="col-auto"><i class="fa-solid fa-bell fa-2x text-gray-300"></i></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Chart & Recent -->
    <div class="row">
      <!-- Grafik Kehadiran -->
      <div class="col-xl-8 col-lg-7 mb-4">
        <div class="card shadow">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Grafik Kehadiran 6 Bulan Terakhir</h6>
          </div>
          <div class="card-body">
            <canvas ref="kehadiranChart" height="100"></canvas>
          </div>
        </div>
      </div>

      <!-- Agenda Terbaru -->
      <div class="col-xl-4 col-lg-5 mb-4">
        <div class="card shadow">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Agenda Terbaru</h6>
          </div>
          <div class="card-body p-0">
            <div v-if="recentAgenda.length === 0" class="text-center text-muted py-4 small">Belum ada agenda.</div>
            <ul class="list-group list-group-flush" v-else>
              <li v-for="a in recentAgenda" :key="a.id" class="list-group-item px-3 py-2">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <inertia-link :href="route('agenda.show', a.id)" class="font-weight-bold small text-dark">
                      {{ a.judul }}
                    </inertia-link>
                    <div class="text-muted" style="font-size:0.7rem">{{ a.penyelenggara_type }}</div>
                  </div>
                  <span class="badge ml-2" :class="statusBadge(a.status)" style="font-size:0.65rem">{{ a.status }}</span>
                </div>
              </li>
            </ul>
            <div class="text-center py-2">
              <inertia-link :href="route('agenda.index')" class="small text-primary">Lihat semua →</inertia-link>
            </div>
          </div>
        </div>
      </div>

      <!-- Santri Baru -->
      <div class="col-xl-6 mb-4">
        <div class="card shadow">
          <div class="card-header py-3 d-flex justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Santri Terbaru</h6>
            <inertia-link :href="route('santri.index')" class="small text-primary">Lihat semua →</inertia-link>
          </div>
          <div class="card-body p-0">
            <div v-if="recentSantri.length === 0" class="text-center text-muted py-4 small">Belum ada data santri.</div>
            <ul class="list-group list-group-flush" v-else>
              <li v-for="s in recentSantri" :key="s.id" class="list-group-item px-3 py-2 d-flex justify-content-between align-items-center">
                <div>
                  <inertia-link :href="route('santri.show', s.id)" class="font-weight-bold small text-dark">{{ s.nama }}</inertia-link>
                  <div class="text-muted" style="font-size:0.7rem">{{ s.kelompok ? s.kelompok.nama : '-' }}</div>
                </div>
                <span class="badge" :class="s.status === 'aktif' ? 'badge-success' : 'badge-secondary'" style="font-size:0.65rem">{{ s.status }}</span>
              </li>
            </ul>
          </div>
        </div>
      </div>

      <!-- Shortcut Laporan -->
      <div class="col-xl-6 mb-4">
        <div class="card shadow">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Akses Cepat Laporan</h6>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-6 mb-3">
                <inertia-link :href="route('laporan.santri')" class="btn btn-outline-primary btn-block">
                  <i class="fa-solid fa-users d-block mb-1 fa-lg"></i>
                  <span class="small">Laporan Santri</span>
                </inertia-link>
              </div>
              <div class="col-6 mb-3">
                <inertia-link :href="route('absensi.rekap')" class="btn btn-outline-success btn-block">
                  <i class="fa-solid fa-clipboard-list d-block mb-1 fa-lg"></i>
                  <span class="small">Rekap Absensi</span>
                </inertia-link>
              </div>
              <div class="col-6 mb-3">
                <inertia-link :href="route('laporan.agenda')" class="btn btn-outline-info btn-block">
                  <i class="fa-solid fa-calendar-alt d-block mb-1 fa-lg"></i>
                  <span class="small">Laporan Agenda</span>
                </inertia-link>
              </div>
              <div class="col-6 mb-3">
                <inertia-link :href="route('absensi.index')" class="btn btn-outline-warning btn-block">
                  <i class="fa-solid fa-plus-circle d-block mb-1 fa-lg"></i>
                  <span class="small">Input Absensi</span>
                </inertia-link>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>

<script>
import Layout from "@/Shared/UserLayout";
import FlashMsg from "@/components/Alert";

export default {
  components: { Layout, FlashMsg },
  props: ["stats", "chart", "recentAgenda", "recentSantri", "maintenances"],
  computed: {
    roleName() {
      var u = this.$page.userinfo;
      return u && u.role ? u.role.name : "";
    },
  },
  mounted() {
    this.initChart();
  },
  methods: {
    initChart() {
      var Chart = require("chart.js/auto");
      var ctx   = this.$refs.kehadiranChart;
      if (!ctx || !this.chart) return;
      new Chart.default(ctx, {
        type: "bar",
        data: {
          labels: this.chart.labels,
          datasets: [
            { label: "Hadir",  data: this.chart.hadir, backgroundColor: "rgba(28,200,138,0.5)", borderColor: "#1cc88a", borderWidth: 1 },
            { label: "Alpha",  data: this.chart.alpha, backgroundColor: "rgba(231,74,59,0.4)",  borderColor: "#e74a3b", borderWidth: 1 },
          ],
        },
        options: {
          responsive: true,
          plugins: { legend: { position: "bottom" } },
          scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
      });
    },
    statusBadge(s) {
      return { draft: "badge-secondary", diajukan: "badge-warning", disetujui: "badge-success", ditolak: "badge-danger", selesai: "badge-primary" }[s] || "badge-secondary";
    },
  },
};
</script>
