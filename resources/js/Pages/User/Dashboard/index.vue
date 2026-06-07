<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
      <span class="small text-muted">{{ $page.userinfo ? $page.userinfo.name : '' }}</span>
    </div>

    <FlashMsg />

    <!-- Kartu Statistik -->
    <div class="row mb-4">
      <div class="col-md-3 col-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
          <div class="card-body">
            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Santri Aktif</div>
            <div class="h4 mb-0 font-weight-bold text-gray-800">{{ stats.totalSantriAktif }}</div>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
          <div class="card-body">
            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Kehadiran Bulan Ini</div>
            <div class="h4 mb-0 font-weight-bold text-gray-800">{{ stats.pctHadir }}%</div>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
          <div class="card-body">
            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Agenda Bulan Ini</div>
            <div class="h4 mb-0 font-weight-bold text-gray-800">{{ stats.agendaBulanIni }}</div>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
          <div class="card-body">
            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Kelompok</div>
            <div class="h4 mb-0 font-weight-bold text-gray-800">{{ stats.totalKelompok }}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Aksi Cepat -->
    <div class="row mb-4">
      <div class="col-12">
        <div class="card shadow">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Aksi Cepat</h6>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-6 col-md-3 mb-3">
                <inertia-link :href="route('absensi.create')" class="btn btn-success btn-block">
                  <i class="fa-solid fa-clipboard-list d-block mb-1 fa-lg"></i>
                  <span class="small">Input Absensi</span>
                </inertia-link>
              </div>
              <div class="col-6 col-md-3 mb-3">
                <inertia-link :href="route('agenda.create')" class="btn btn-primary btn-block">
                  <i class="fa-solid fa-calendar-plus d-block mb-1 fa-lg"></i>
                  <span class="small">Buat Agenda</span>
                </inertia-link>
              </div>
              <div class="col-6 col-md-3 mb-3">
                <inertia-link :href="route('santri.create')" class="btn btn-info btn-block text-white">
                  <i class="fa-solid fa-user-plus d-block mb-1 fa-lg"></i>
                  <span class="small">Tambah Santri</span>
                </inertia-link>
              </div>
              <div class="col-6 col-md-3 mb-3">
                <inertia-link :href="route('absensi.rekap')" class="btn btn-outline-secondary btn-block">
                  <i class="fa-solid fa-chart-bar d-block mb-1 fa-lg"></i>
                  <span class="small">Rekap Kehadiran</span>
                </inertia-link>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <!-- Agenda Terbaru -->
      <div class="col-md-6 mb-4">
        <div class="card shadow">
          <div class="card-header py-3 d-flex justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Agenda Terbaru</h6>
            <inertia-link :href="route('agenda.index')" class="small text-primary">Lihat semua →</inertia-link>
          </div>
          <div class="card-body p-0">
            <div v-if="recentAgenda.length === 0" class="text-center text-muted py-4 small">Belum ada agenda.</div>
            <ul class="list-group list-group-flush" v-else>
              <li v-for="a in recentAgenda" :key="a.id" class="list-group-item px-3 py-2 d-flex justify-content-between">
                <inertia-link :href="route('agenda.show', a.id)" class="small font-weight-bold text-dark">{{ a.judul }}</inertia-link>
                <span class="badge" :class="statusBadge(a.status)" style="font-size:0.65rem">{{ a.status }}</span>
              </li>
            </ul>
          </div>
        </div>
      </div>

      <!-- Santri Baru -->
      <div class="col-md-6 mb-4">
        <div class="card shadow">
          <div class="card-header py-3 d-flex justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Santri Terbaru</h6>
            <inertia-link :href="route('santri.index')" class="small text-primary">Lihat semua →</inertia-link>
          </div>
          <div class="card-body p-0">
            <div v-if="recentSantri.length === 0" class="text-center text-muted py-4 small">Belum ada santri.</div>
            <ul class="list-group list-group-flush" v-else>
              <li v-for="s in recentSantri" :key="s.id" class="list-group-item px-3 py-2 d-flex justify-content-between">
                <span class="small font-weight-bold">{{ s.nama }}</span>
                <span class="badge" :class="s.status === 'aktif' ? 'badge-success' : 'badge-secondary'" style="font-size:0.65rem">{{ s.status }}</span>
              </li>
            </ul>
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
  props: ["stats", "recentAgenda", "recentSantri", "maintenances"],
  methods: {
    statusBadge(s) {
      return { draft: "badge-secondary", diajukan: "badge-warning", disetujui: "badge-success", ditolak: "badge-danger", selesai: "badge-primary" }[s] || "badge-secondary";
    },
  },
};
</script>
