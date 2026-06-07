<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Manajemen Desa</h1>
    </div>

    <FlashMsg />

    <!-- Filter -->
    <div class="card shadow mb-3">
      <div class="card-body py-2">
        <div class="d-flex align-items-center">
          <input type="text" class="form-control form-control-sm mr-2" style="width:200px"
            v-model="filterForm.search" placeholder="Cari nama desa..." />
          <select class="form-control form-control-sm mr-2" style="width:180px" v-model="filterForm.daerah_id">
            <option value="">- Semua Daerah -</option>
            <option v-for="d in daerahList" :key="d.id" :value="d.id">{{ d.nama }}</option>
          </select>
          <b-button variant="primary" size="sm" class="mr-1" @click="applyFilter">Cari</b-button>
          <b-button variant="secondary" size="sm" @click="resetFilter">Reset</b-button>
        </div>
      </div>
    </div>

    <div class="card shadow mb-4">
      <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Daftar Desa</h6>
        <b-button variant="primary" size="sm" @click="openCreate">
          <i class="fa-solid fa-plus mr-1"></i> Tambah Desa
        </b-button>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-sm">
            <thead>
              <tr>
                <th>#</th>
                <th>Kode</th>
                <th>Nama Desa</th>
                <th>Daerah</th>
                <th>Alamat</th>
                <th>Kelompok</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, i) in desa.data" :key="item.id">
                <td>{{ i + 1 }}</td>
                <td><code>{{ item.kode }}</code></td>
                <td>{{ item.nama }}</td>
                <td>{{ item.daerah ? item.daerah.nama : '-' }}</td>
                <td>{{ item.alamat || '-' }}</td>
                <td><span class="badge badge-success">{{ item.kelompok_count }}</span></td>
                <td>
                  <b-button size="sm" variant="warning" class="mr-1" @click="openEdit(item)">Edit</b-button>
                  <b-button size="sm" variant="danger" @click="confirmDelete(item)">Hapus</b-button>
                </td>
              </tr>
              <tr v-if="desa.data.length === 0">
                <td colspan="7" class="text-center text-muted">Tidak ada data desa.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <Pagination :links="desa.links" />
      </div>
    </div>

    <!-- Modal Form -->
    <b-modal v-model="modal.show" :title="modal.isEdit ? 'Edit Desa' : 'Tambah Desa'" centered>
      <div class="form-group">
        <label>Daerah <span class="text-danger">*</span></label>
        <select class="form-control" v-model="form.daerah_id">
          <option value="">- Pilih Daerah -</option>
          <option v-for="d in daerahList" :key="d.id" :value="d.id">{{ d.nama }}</option>
        </select>
      </div>
      <div class="form-group">
        <label>Kode <span class="text-danger">*</span></label>
        <input type="text" class="form-control" v-model="form.kode" placeholder="DES-001" />
      </div>
      <div class="form-group">
        <label>Nama Desa <span class="text-danger">*</span></label>
        <input type="text" class="form-control" v-model="form.nama" placeholder="Bintara" />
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
    <b-modal v-model="deleteModal.show" title="Hapus Desa" centered>
      <p>Yakin ingin menghapus desa <strong>{{ deleteModal.nama }}</strong>?</p>
      <p class="text-danger small">Desa yang masih memiliki Kelompok tidak dapat dihapus.</p>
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
  props: ["desa", "daerahList", "filters"],
  data() {
    return {
      loading: false,
      filterForm: {
        search:    (this.filters && this.filters.search)    || "",
        daerah_id: (this.filters && this.filters.daerah_id) || "",
      },
      form: { daerah_id: "", kode: "", nama: "", alamat: "" },
      modal: { show: false, isEdit: false, editId: null },
      deleteModal: { show: false, id: null, nama: "" },
    };
  },
  methods: {
    applyFilter() {
      this.$inertia.get(route("wilayah.desa.index"), this.filterForm, { preserveState: true });
    },
    resetFilter() {
      this.filterForm = { search: "", daerah_id: "" };
      this.applyFilter();
    },
    openCreate() {
      this.form = { daerah_id: "", kode: "", nama: "", alamat: "" };
      this.modal = { show: true, isEdit: false, editId: null };
    },
    openEdit(item) {
      this.form = { daerah_id: item.daerah_id, kode: item.kode, nama: item.nama, alamat: item.alamat || "" };
      this.modal = { show: true, isEdit: true, editId: item.id };
    },
    submitForm() {
      this.loading = true;
      var url    = this.modal.isEdit ? route("wilayah.desa.update", this.modal.editId) : route("wilayah.desa.store");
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
      this.$inertia.delete(route("wilayah.desa.destroy", this.deleteModal.id), {
        onFinish: () => { this.loading = false; this.deleteModal.show = false; },
      });
    },
  },
};
</script>
