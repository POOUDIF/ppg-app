<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Laporan Data Santri</h1>
      <a :href="exportUrl" class="btn btn-sm btn-outline-success">
        <i class="fa-solid fa-file-excel mr-1"></i> Export Excel
      </a>
    </div>

    <FlashMsg />

    <!-- Statistik -->
    <div class="row mb-4">
      <div class="col-6 col-md-3 mb-3">
        <div class="card border-left-success shadow py-2 h-100">
          <div class="card-body py-1">
            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Aktif</div>
            <div class="h4 font-weight-bold text-gray-800 mb-0">{{ stats.totalAktif }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3 mb-3">
        <div class="card border-left-secondary shadow py-2 h-100">
          <div class="card-body py-1">
            <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">Non-Aktif</div>
            <div class="h4 font-weight-bold text-gray-800 mb-0">{{ stats.totalNonAktif }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3 mb-3">
        <div class="card border-left-info shadow py-2 h-100">
          <div class="card-body py-1">
            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Laki-laki</div>
            <div class="h4 font-weight-bold text-gray-800 mb-0">{{ stats.totalL }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3 mb-3">
        <div class="card border-left-warning shadow py-2 h-100">
          <div class="card-body py-1">
            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Perempuan</div>
            <div class="h4 font-weight-bold text-gray-800 mb-0">{{ stats.totalP }}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filter -->
    <div class="card shadow mb-3">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap align-items-center">
          <select class="form-control form-control-sm mr-2 mb-1" style="width:180px" v-model="filterForm.kelompok_id">
            <option value="">- Semua Kelompok -</option>
            <option v-for="k in kelompokList" :key="k.id" :value="k.id">{{ k.nama }}</option>
          </select>
          <select class="form-control form-control-sm mr-2 mb-1" style="width:130px" v-model="filterForm.status">
            <option value="">- Semua Status -</option>
            <option value="aktif">Aktif</option>
            <option value="non-aktif">Non-Aktif</option>
          </select>
          <select class="form-control form-control-sm mr-2 mb-1" style="width:130px" v-model="filterForm.jenis_kelamin">
            <option value="">- Semua JK -</option>
            <option value="L">Laki-laki</option>
            <option value="P">Perempuan</option>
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
                <th>#</th><th>No. Anggota</th><th>Nama</th><th>L/P</th>
                <th>Tgl Lahir</th><th>No. HP</th><th>Kelompok</th><th>Desa</th><th>Daerah</th><th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(s, i) in santri.data" :key="s.id">
                <td>{{ i + 1 }}</td>
                <td><code class="small">{{ s.no_anggota }}</code></td>
                <td>
                  <inertia-link :href="route('santri.show', s.id)" class="font-weight-bold text-primary">{{ s.nama }}</inertia-link>
                </td>
                <td>{{ s.jenis_kelamin }}</td>
                <td class="small">{{ s.tgl_lahir ? formatDate(s.tgl_lahir) : '-' }}</td>
                <td class="small">{{ s.no_hp || '-' }}</td>
                <td class="small">{{ s.kelompok ? s.kelompok.nama : '-' }}</td>
                <td class="small">{{ s.kelompok && s.kelompok.desa ? s.kelompok.desa.nama : '-' }}</td>
                <td class="small">{{ s.kelompok && s.kelompok.desa && s.kelompok.desa.daerah ? s.kelompok.desa.daerah.nama : '-' }}</td>
                <td><span class="badge" :class="s.status === 'aktif' ? 'badge-success' : 'badge-secondary'">{{ s.status }}</span></td>
              </tr>
              <tr v-if="santri.data.length === 0">
                <td colspan="10" class="text-center text-muted py-4">Tidak ada data.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <Pagination :links="santri.links" />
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
  props: ["santri", "stats", "kelompokList", "filters"],
  data() {
    return {
      filterForm: {
        kelompok_id:    (this.filters && this.filters.kelompok_id)    || "",
        status:         (this.filters && this.filters.status)         || "",
        jenis_kelamin:  (this.filters && this.filters.jenis_kelamin)  || "",
      },
    };
  },
  computed: {
    exportUrl() {
      var p = new URLSearchParams(this.filterForm).toString();
      return route("laporan.santri.export") + (p ? "?" + p : "");
    },
  },
  methods: {
    applyFilter() { this.$inertia.get(route("laporan.santri"), this.filterForm, { preserveState: true }); },
    resetFilter() { this.filterForm = { kelompok_id: "", status: "", jenis_kelamin: "" }; this.applyFilter(); },
    formatDate(d) { return new Date(d).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" }); },
  },
};
</script>
