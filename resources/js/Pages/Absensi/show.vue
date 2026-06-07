<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Detail Absensi</h1>
      <div>
        <inertia-link :href="route('absensi.edit', absensi.id)" class="btn btn-sm btn-warning mr-1">
          <i class="fa-solid fa-edit mr-1"></i> Edit
        </inertia-link>
        <inertia-link :href="route('absensi.index')" class="btn btn-sm btn-secondary">
          <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
        </inertia-link>
      </div>
    </div>

    <FlashMsg />

    <div class="row mb-4">
      <!-- Info Sesi -->
      <div class="col-md-4">
        <div class="card shadow h-100">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Info Sesi</h6>
          </div>
          <div class="card-body">
            <table class="table table-sm table-borderless mb-0">
              <tr><td class="text-muted">Judul</td><td class="font-weight-bold">{{ absensi.judul }}</td></tr>
              <tr><td class="text-muted">Tanggal</td><td>{{ formatDate(absensi.tanggal) }}</td></tr>
              <tr><td class="text-muted">Kelompok</td><td>{{ absensi.kelompok ? absensi.kelompok.nama : '-' }}</td></tr>
              <tr><td class="text-muted">Desa</td><td>{{ absensi.kelompok && absensi.kelompok.desa ? absensi.kelompok.desa.nama : '-' }}</td></tr>
              <tr><td class="text-muted">Dicatat</td><td>{{ absensi.pencatat ? absensi.pencatat.name : '-' }}</td></tr>
              <tr v-if="absensi.keterangan"><td class="text-muted">Keterangan</td><td>{{ absensi.keterangan }}</td></tr>
            </table>
          </div>
        </div>
      </div>

      <!-- Statistik -->
      <div class="col-md-8">
        <div class="row">
          <div class="col-6 col-md-3 mb-3" v-for="(item, key) in statItems" :key="key">
            <div class="card border-left-primary shadow h-100 py-2" :class="'border-left-' + item.color">
              <div class="card-body p-2 text-center">
                <div class="text-xs font-weight-bold text-uppercase mb-1" :class="'text-' + item.color">
                  {{ item.label }}
                </div>
                <div class="h3 mb-0 font-weight-bold text-gray-800">{{ rekap[key] }}</div>
              </div>
            </div>
          </div>
          <!-- % Kehadiran -->
          <div class="col-12 mt-2" v-if="rekap.total > 0">
            <div class="card shadow py-2">
              <div class="card-body py-2">
                <div class="d-flex justify-content-between mb-1">
                  <span class="small font-weight-bold">Persentase Kehadiran</span>
                  <span class="small font-weight-bold">{{ Math.round(rekap.hadir / rekap.total * 100) }}%</span>
                </div>
                <div class="progress" style="height:10px">
                  <div class="progress-bar bg-success" :style="{ width: (rekap.hadir / rekap.total * 100) + '%' }"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Daftar Kehadiran -->
    <div class="card shadow mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Daftar Kehadiran</h6>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm table-bordered">
            <thead class="thead-light">
              <tr><th>#</th><th>Nama Santri</th><th>L/P</th><th>Status</th><th>Keterangan</th></tr>
            </thead>
            <tbody>
              <tr v-for="(d, i) in absensi.detail" :key="d.id">
                <td>{{ i + 1 }}</td>
                <td>{{ d.santri ? d.santri.nama : '-' }}</td>
                <td>{{ d.santri ? d.santri.jenis_kelamin : '-' }}</td>
                <td>
                  <span class="badge" :class="statusBadge(d.status)">{{ d.status }}</span>
                </td>
                <td class="text-muted small">{{ d.keterangan || '-' }}</td>
              </tr>
            </tbody>
          </table>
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
  props: ["absensi", "rekap"],
  data() {
    return {
      statItems: {
        hadir: { label: "Hadir",  color: "success" },
        izin:  { label: "Izin",   color: "warning" },
        sakit: { label: "Sakit",  color: "info" },
        alpha: { label: "Alpha",  color: "danger" },
      },
    };
  },
  methods: {
    formatDate(d) {
      if (!d) return "-";
      return new Date(d).toLocaleDateString("id-ID", { weekday: "long", day: "2-digit", month: "long", year: "numeric" });
    },
    statusBadge(s) {
      return { hadir: "badge-success", izin: "badge-warning", sakit: "badge-info", alpha: "badge-danger" }[s] || "badge-secondary";
    },
  },
};
</script>
