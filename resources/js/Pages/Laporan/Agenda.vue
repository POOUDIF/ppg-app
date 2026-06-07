<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Laporan Agenda Kegiatan</h1>
      <a :href="exportUrl" class="btn btn-sm btn-outline-success">
        <i class="fa-solid fa-file-excel mr-1"></i> Export Excel
      </a>
    </div>

    <FlashMsg />

    <!-- Statistik per status -->
    <div class="row mb-4">
      <div class="col-6 col-md mb-3" v-for="(val, key) in statsAgenda" :key="key">
        <div class="card shadow py-2 h-100" :class="'border-left-' + statusColor(key)">
          <div class="card-body py-1 text-center">
            <div class="text-xs font-weight-bold text-uppercase mb-1" :class="'text-' + statusColor(key)">{{ key }}</div>
            <div class="h4 font-weight-bold text-gray-800 mb-0">{{ val }}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filter -->
    <div class="card shadow mb-3">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap align-items-center">
          <select class="form-control form-control-sm mr-2 mb-1" style="width:130px" v-model="filterForm.status">
            <option value="">- Semua Status -</option>
            <option value="draft">Draft</option>
            <option value="diajukan">Diajukan</option>
            <option value="disetujui">Disetujui</option>
            <option value="ditolak">Ditolak</option>
            <option value="selesai">Selesai</option>
          </select>
          <select class="form-control form-control-sm mr-2 mb-1" style="width:130px" v-model="filterForm.type">
            <option value="">- Semua Level -</option>
            <option value="daerah">Daerah</option>
            <option value="desa">Desa</option>
            <option value="kelompok">Kelompok</option>
          </select>
          <select class="form-control form-control-sm mr-2 mb-1" style="width:90px" v-model="filterForm.tahun">
            <option value="">- Tahun -</option>
            <option v-for="t in tahunList" :key="t" :value="t">{{ t }}</option>
          </select>
          <b-button variant="primary" size="sm" class="mr-1 mb-1" @click="applyFilter">Cari</b-button>
          <b-button variant="secondary" size="sm" class="mb-1" @click="resetFilter">Reset</b-button>
        </div>
      </div>
    </div>

    <div class="card shadow mb-4">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-sm table-hover">
            <thead class="thead-light">
              <tr>
                <th>#</th><th>Judul</th><th>Level</th><th>Tempat</th>
                <th>Tgl Mulai</th><th>Status</th><th>Dibuat Oleh</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(a, i) in agenda.data" :key="a.id">
                <td>{{ i + 1 }}</td>
                <td>
                  <inertia-link :href="route('agenda.show', a.id)" class="font-weight-bold text-primary">{{ a.judul }}</inertia-link>
                </td>
                <td><span class="badge badge-info small">{{ a.penyelenggara_type }}</span></td>
                <td class="small">{{ a.tempat || '-' }}</td>
                <td class="small text-nowrap">{{ formatDate(a.tgl_mulai) }}</td>
                <td><span class="badge" :class="statusBadge(a.status)">{{ a.status }}</span></td>
                <td class="small">{{ a.pembuat ? a.pembuat.name : '-' }}</td>
              </tr>
              <tr v-if="agenda.data.length === 0">
                <td colspan="7" class="text-center text-muted py-4">Tidak ada data.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <Pagination :links="agenda.links" />
      </div>
    </div>
  </Layout>
</template>

<script>
import Layout from "@/Shared/UserLayout";
import FlashMsg from "@/components/Alert";
import Pagination from "@/components/Pagination";

export default {
  components: { Layout, FlashMsg, Pagination },
  props: ["agenda", "statsAgenda", "filters", "tahunList"],
  data() {
    return {
      filterForm: {
        status: (this.filters && this.filters.status) || "",
        type:   (this.filters && this.filters.type)   || "",
        tahun:  (this.filters && this.filters.tahun)  || new Date().getFullYear(),
        bulan:  (this.filters && this.filters.bulan)  || "",
      },
    };
  },
  computed: {
    exportUrl() {
      var p = new URLSearchParams(this.filterForm).toString();
      return route("laporan.agenda.export") + (p ? "?" + p : "");
    },
  },
  methods: {
    applyFilter() { this.$inertia.get(route("laporan.agenda"), this.filterForm, { preserveState: true }); },
    resetFilter() { this.filterForm = { status: "", type: "", tahun: new Date().getFullYear(), bulan: "" }; this.applyFilter(); },
    formatDate(d) { if (!d) return "-"; return new Date(d).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" }); },
    statusColor(s) { return { draft: "secondary", diajukan: "warning", disetujui: "success", ditolak: "danger", selesai: "primary" }[s] || "secondary"; },
    statusBadge(s) { return { draft: "badge-secondary", diajukan: "badge-warning", disetujui: "badge-success", ditolak: "badge-danger", selesai: "badge-primary" }[s] || "badge-secondary"; },
  },
};
</script>
