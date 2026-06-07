<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Data Santri</h1>
      <div>
        <a :href="route('santri.template')" class="btn btn-sm btn-outline-secondary mr-1">
          <i class="fa-solid fa-download mr-1"></i> Template Import
        </a>
        <b-button size="sm" variant="outline-success" class="mr-1" @click="showImport = true">
          <i class="fa-solid fa-file-excel mr-1"></i> Import
        </b-button>
        <a :href="exportUrl" class="btn btn-sm btn-outline-info mr-1">
          <i class="fa-solid fa-file-export mr-1"></i> Export Excel
        </a>
        <inertia-link :href="route('santri.create')" class="btn btn-sm btn-primary">
          <i class="fa-solid fa-plus mr-1"></i> Tambah Santri
        </inertia-link>
      </div>
    </div>

    <FlashMsg />

    <!-- Filter -->
    <div class="card shadow mb-3">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap align-items-center">
          <input type="text" class="form-control form-control-sm mr-2 mb-1" style="width:200px"
            v-model="filterForm.search" placeholder="Nama / NIK / No. Anggota" />
          <select class="form-control form-control-sm mr-2 mb-1" style="width:180px" v-model="filterForm.kelompok_id">
            <option value="">- Semua Kelompok -</option>
            <option v-for="k in kelompokList" :key="k.id" :value="k.id">{{ k.nama }}</option>
          </select>
          <select class="form-control form-control-sm mr-2 mb-1" style="width:130px" v-model="filterForm.status">
            <option value="">- Semua Status -</option>
            <option value="aktif">Aktif</option>
            <option value="non-aktif">Non-Aktif</option>
          </select>
          <b-button variant="primary" size="sm" class="mr-1 mb-1" @click="applyFilter">Cari</b-button>
          <b-button variant="secondary" size="sm" class="mb-1" @click="resetFilter">Reset</b-button>
        </div>
      </div>
    </div>

    <div class="card shadow mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
          Daftar Santri <span class="text-muted font-weight-normal">({{ santri.data.length }} ditampilkan)</span>
        </h6>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-sm table-hover">
            <thead class="thead-light">
              <tr>
                <th>#</th>
                <th>No. Anggota</th>
                <th>Nama</th>
                <th>L/P</th>
                <th>No. HP</th>
                <th>Kelompok</th>
                <th>Desa</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(s, i) in santri.data" :key="s.id">
                <td>{{ i + 1 }}</td>
                <td><code class="small">{{ s.no_anggota }}</code></td>
                <td>
                  <inertia-link :href="route('santri.show', s.id)" class="font-weight-bold text-primary">
                    {{ s.nama }}
                  </inertia-link>
                </td>
                <td>{{ s.jenis_kelamin }}</td>
                <td>{{ s.no_hp || '-' }}</td>
                <td>{{ s.kelompok ? s.kelompok.nama : '-' }}</td>
                <td>{{ s.kelompok && s.kelompok.desa ? s.kelompok.desa.nama : '-' }}</td>
                <td>
                  <span class="badge" :class="s.status === 'aktif' ? 'badge-success' : 'badge-secondary'">
                    {{ s.status }}
                  </span>
                </td>
                <td>
                  <inertia-link :href="route('santri.edit', s.id)" class="btn btn-xs btn-warning mr-1">Edit</inertia-link>
                  <b-button size="sm" variant="danger" style="font-size:0.75rem;padding:0.15rem 0.4rem"
                    @click="confirmDelete(s)">Hapus</b-button>
                </td>
              </tr>
              <tr v-if="santri.data.length === 0">
                <td colspan="9" class="text-center text-muted py-4">Tidak ada data santri.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <Pagination :links="santri.links" />
      </div>
    </div>

    <!-- Modal Import -->
    <b-modal v-model="showImport" title="Import Data Santri" centered>
      <p class="small text-muted">Gunakan template Excel yang disediakan. Kolom wajib: <strong>Nama Lengkap</strong>, <strong>Kelompok</strong>.</p>
      <div class="form-group">
        <label>File Excel (.xlsx / .xls / .csv)</label>
        <input type="file" class="form-control-file" ref="importFile" accept=".xlsx,.xls,.csv" />
      </div>
      <template v-slot:modal-footer>
        <b-button variant="secondary" @click="showImport = false">Batal</b-button>
        <b-button variant="primary" @click="doImport" :disabled="importing">
          {{ importing ? 'Mengimport...' : 'Import' }}
        </b-button>
      </template>
    </b-modal>

    <!-- Modal Hapus -->
    <b-modal v-model="deleteModal.show" title="Hapus Data Santri" centered>
      <p>Yakin ingin menghapus data santri <strong>{{ deleteModal.nama }}</strong>?</p>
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
  props: ["santri", "kelompokList", "desaList", "filters"],
  data() {
    return {
      loading: false,
      importing: false,
      showImport: false,
      filterForm: {
        search:      (this.filters && this.filters.search)      || "",
        kelompok_id: (this.filters && this.filters.kelompok_id) || "",
        status:      (this.filters && this.filters.status)      || "",
      },
      deleteModal: { show: false, id: null, nama: "" },
    };
  },
  computed: {
    exportUrl() {
      var params = new URLSearchParams(this.filterForm).toString();
      return route("santri.export") + (params ? "?" + params : "");
    },
  },
  methods: {
    applyFilter() {
      this.$inertia.get(route("santri.index"), this.filterForm, { preserveState: true });
    },
    resetFilter() {
      this.filterForm = { search: "", kelompok_id: "", status: "" };
      this.applyFilter();
    },
    confirmDelete(s) {
      this.deleteModal = { show: true, id: s.id, nama: s.nama };
    },
    doDelete() {
      this.loading = true;
      this.$inertia.delete(route("santri.destroy", this.deleteModal.id), {
        onFinish: () => { this.loading = false; this.deleteModal.show = false; },
      });
    },
    doImport() {
      var file = this.$refs.importFile.files[0];
      if (!file) return alert("Pilih file terlebih dahulu.");
      this.importing = true;
      var formData = new FormData();
      formData.append("file", file);
      this.$inertia.post(route("santri.import"), formData, {
        onFinish: () => { this.importing = false; this.showImport = false; },
      });
    },
  },
};
</script>
