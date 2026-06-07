<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Absensi Santri</h1>
      <div>
        <inertia-link :href="route('absensi.rekap')" class="btn btn-sm btn-outline-info mr-1">
          <i class="fa-solid fa-chart-bar mr-1"></i> Rekap Kehadiran
        </inertia-link>
        <inertia-link :href="route('absensi.create')" class="btn btn-sm btn-primary">
          <i class="fa-solid fa-plus mr-1"></i> Input Absensi
        </inertia-link>
      </div>
    </div>

    <FlashMsg />

    <!-- Filter -->
    <div class="card shadow mb-3">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap align-items-center">
          <select class="form-control form-control-sm mr-2 mb-1" style="width:180px" v-model="filterForm.kelompok_id">
            <option value="">- Semua Kelompok -</option>
            <option v-for="k in kelompokList" :key="k.id" :value="k.id">{{ k.nama }}</option>
          </select>
          <select class="form-control form-control-sm mr-2 mb-1" style="width:120px" v-model="filterForm.bulan">
            <option value="">- Bulan -</option>
            <option v-for="(b, i) in bulanList" :key="i+1" :value="i+1">{{ b }}</option>
          </select>
          <select class="form-control form-control-sm mr-2 mb-1" style="width:100px" v-model="filterForm.tahun">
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
                <th>#</th>
                <th>Tanggal</th>
                <th>Judul Kegiatan</th>
                <th>Kelompok</th>
                <th>Desa</th>
                <th>Total</th>
                <th>Hadir</th>
                <th>%</th>
                <th>Dicatat Oleh</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(a, i) in absensi.data" :key="a.id">
                <td>{{ i + 1 }}</td>
                <td class="text-nowrap">{{ formatDate(a.tanggal) }}</td>
                <td>
                  <inertia-link :href="route('absensi.show', a.id)" class="font-weight-bold text-primary">
                    {{ a.judul }}
                  </inertia-link>
                </td>
                <td>{{ a.kelompok ? a.kelompok.nama : '-' }}</td>
                <td>{{ a.kelompok && a.kelompok.desa ? a.kelompok.desa.nama : '-' }}</td>
                <td>{{ a.detail_count }}</td>
                <td><span class="badge badge-success">{{ a.hadir_count }}</span></td>
                <td>
                  <span v-if="a.detail_count > 0">
                    {{ Math.round(a.hadir_count / a.detail_count * 100) }}%
                  </span>
                  <span v-else class="text-muted">-</span>
                </td>
                <td class="small">{{ a.pencatat ? a.pencatat.name : '-' }}</td>
                <td>
                  <inertia-link :href="route('absensi.edit', a.id)" class="btn btn-xs btn-warning mr-1" style="font-size:0.75rem;padding:0.15rem 0.4rem">Edit</inertia-link>
                  <b-button size="sm" variant="danger" style="font-size:0.75rem;padding:0.15rem 0.4rem" @click="confirmDelete(a)">Hapus</b-button>
                </td>
              </tr>
              <tr v-if="absensi.data.length === 0">
                <td colspan="10" class="text-center text-muted py-4">Belum ada data absensi.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <Pagination :links="absensi.links" />
      </div>
    </div>

    <b-modal v-model="deleteModal.show" title="Hapus Absensi" centered>
      <p>Yakin ingin menghapus sesi absensi <strong>{{ deleteModal.judul }}</strong>?</p>
      <p class="text-danger small">Semua data kehadiran dalam sesi ini akan ikut terhapus.</p>
      <template v-slot:modal-footer>
        <b-button variant="secondary" @click="deleteModal.show = false">Batal</b-button>
        <b-button variant="danger" @click="doDelete" :disabled="loading">Hapus</b-button>
      </template>
    </b-modal>
  </Layout>
</template>

<script>
import Layout from "@/Shared/UserLayout";
import FlashMsg from "@/components/Alert";
import Pagination from "@/components/Pagination";

export default {
  components: { Layout, FlashMsg, Pagination },
  props: ["absensi", "kelompokList", "filters", "tahunList"],
  data() {
    return {
      loading: false,
      filterForm: {
        kelompok_id: (this.filters && this.filters.kelompok_id) || "",
        bulan:       (this.filters && this.filters.bulan)       || "",
        tahun:       (this.filters && this.filters.tahun)       || new Date().getFullYear(),
      },
      deleteModal: { show: false, id: null, judul: "" },
      bulanList: ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"],
    };
  },
  methods: {
    formatDate(d) {
      if (!d) return "-";
      return new Date(d).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" });
    },
    applyFilter() {
      this.$inertia.get(route("absensi.index"), this.filterForm, { preserveState: true });
    },
    resetFilter() {
      this.filterForm = { kelompok_id: "", bulan: "", tahun: new Date().getFullYear() };
      this.applyFilter();
    },
    confirmDelete(a) {
      this.deleteModal = { show: true, id: a.id, judul: a.judul };
    },
    doDelete() {
      this.loading = true;
      this.$inertia.delete(route("absensi.destroy", this.deleteModal.id), {
        onFinish: () => { this.loading = false; this.deleteModal.show = false; },
      });
    },
  },
};
</script>
