<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Manajemen Kelompok</h1>
    </div>

    <FlashMsg />

    <!-- Filter -->
    <div class="card shadow mb-3">
      <div class="card-body py-2">
        <div class="d-flex align-items-center flex-wrap">
          <input type="text" class="form-control form-control-sm mr-2 mb-1" style="width:200px"
            v-model="filterForm.search" placeholder="Cari nama kelompok..." />
          <select class="form-control form-control-sm mr-2 mb-1" style="width:180px" v-model="filterForm.desa_id">
            <option value="">- Semua Desa -</option>
            <option v-for="d in desaList" :key="d.id" :value="d.id">{{ d.nama }}</option>
          </select>
          <b-button variant="primary" size="sm" class="mr-1 mb-1" @click="applyFilter">Cari</b-button>
          <b-button variant="secondary" size="sm" class="mb-1" @click="resetFilter">Reset</b-button>
        </div>
      </div>
    </div>

    <div class="card shadow mb-4">
      <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Daftar Kelompok</h6>
        <b-button variant="primary" size="sm" @click="openCreate">
          <i class="fa-solid fa-plus mr-1"></i> Tambah Kelompok
        </b-button>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-sm">
            <thead>
              <tr>
                <th>#</th>
                <th>Kode</th>
                <th>Nama Kelompok</th>
                <th>Desa</th>
                <th>Daerah</th>
                <th>Alamat</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, i) in kelompok.data" :key="item.id">
                <td>{{ i + 1 }}</td>
                <td><code>{{ item.kode }}</code></td>
                <td>{{ item.nama }}</td>
                <td>{{ item.desa ? item.desa.nama : '-' }}</td>
                <td>{{ item.desa && item.desa.daerah ? item.desa.daerah.nama : '-' }}</td>
                <td>{{ item.alamat || '-' }}</td>
                <td>
                  <b-button size="sm" variant="warning" class="mr-1" @click="openEdit(item)">Edit</b-button>
                  <b-button size="sm" variant="danger" @click="confirmDelete(item)">Hapus</b-button>
                </td>
              </tr>
              <tr v-if="kelompok.data.length === 0">
                <td colspan="7" class="text-center text-muted">Tidak ada data kelompok.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <Pagination :links="kelompok.links" />
      </div>
    </div>

    <!-- Modal Form -->
    <b-modal v-model="modal.show" :title="modal.isEdit ? 'Edit Kelompok' : 'Tambah Kelompok'" centered>
      <div class="form-group">
        <label>Desa <span class="text-danger">*</span></label>
        <select class="form-control" v-model="form.desa_id">
          <option value="">- Pilih Desa -</option>
          <optgroup v-for="d in daerahList" :key="d.id" :label="d.nama">
            <option v-for="ds in desaByDaerah(d.id)" :key="ds.id" :value="ds.id">
              {{ ds.nama }}
            </option>
          </optgroup>
        </select>
      </div>
      <div class="form-group">
        <label>Kode <span class="text-danger">*</span></label>
        <input type="text" class="form-control" v-model="form.kode" placeholder="KEL-001" />
      </div>
      <div class="form-group">
        <label>Nama Kelompok <span class="text-danger">*</span></label>
        <input type="text" class="form-control" v-model="form.nama" placeholder="Kelompok Bintara 1" />
      </div>
      <div class="form-group">
        <label>Alamat</label>
        <textarea class="form-control" v-model="form.alamat" rows="2"></textarea>
      </div>
      <template v-slot:modal-footer>
        <b-button variant="secondary" @click="modal.show = false">Batal</b-button>
        <b-button variant="primary" @click="submitForm" :disabled="loading">
          {{ loading ? 'Menyimpan...' : 'Simpan' }}
        </b-button>
      </template>
    </b-modal>

    <!-- Modal Hapus -->
    <b-modal v-model="deleteModal.show" title="Hapus Kelompok" centered>
      <p>Yakin ingin menghapus kelompok <strong>{{ deleteModal.nama }}</strong>?</p>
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
  props: ["kelompok", "desaList", "daerahList", "filters"],
  data() {
    return {
      loading: false,
      filterForm: {
        search:  (this.filters && this.filters.search)  || "",
        desa_id: (this.filters && this.filters.desa_id) || "",
      },
      form: { desa_id: "", kode: "", nama: "", alamat: "" },
      modal: { show: false, isEdit: false, editId: null },
      deleteModal: { show: false, id: null, nama: "" },
    };
  },
  methods: {
    desaByDaerah(daerahId) {
      return this.desaList.filter(function(d) { return d.daerah_id == daerahId; });
    },
    applyFilter() {
      this.$inertia.get(route("wilayah.kelompok.index"), this.filterForm, { preserveState: true });
    },
    resetFilter() {
      this.filterForm = { search: "", desa_id: "" };
      this.applyFilter();
    },
    openCreate() {
      this.form = { desa_id: "", kode: "", nama: "", alamat: "" };
      this.modal = { show: true, isEdit: false, editId: null };
    },
    openEdit(item) {
      this.form = { desa_id: item.desa_id, kode: item.kode, nama: item.nama, alamat: item.alamat || "" };
      this.modal = { show: true, isEdit: true, editId: item.id };
    },
    submitForm() {
      this.loading = true;
      var url    = this.modal.isEdit ? route("wilayah.kelompok.update", this.modal.editId) : route("wilayah.kelompok.store");
      var method = this.modal.isEdit ? "put" : "post";
      this.$inertia[method](url, this.form, {
        onFinish: () => { this.loading = false; this.modal.show = false; },
      });
    },
    confirmDelete(item) {
      this.deleteModal = { show: true, id: item.id, nama: item.nama };
    },
    doDelete() {
      this.loading = true;
      this.$inertia.delete(route("wilayah.kelompok.destroy", this.deleteModal.id), {
        onFinish: () => { this.loading = false; this.deleteModal.show = false; },
      });
    },
  },
};
</script>
