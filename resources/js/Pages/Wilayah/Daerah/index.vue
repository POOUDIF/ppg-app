<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Manajemen Daerah</h1>
    </div>

    <FlashMsg />

    <div class="card shadow mb-4">
      <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Daftar Daerah</h6>
        <b-button variant="primary" size="sm" @click="openCreate">
          <i class="fa-solid fa-plus mr-1"></i> Tambah Daerah
        </b-button>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-sm">
            <thead>
              <tr>
                <th>#</th>
                <th>Kode</th>
                <th>Nama</th>
                <th>Alamat</th>
                <th>Desa</th>
                <th>Kelompok</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, i) in daerah.data" :key="item.id">
                <td>{{ i + 1 }}</td>
                <td><code>{{ item.kode }}</code></td>
                <td>{{ item.nama }}</td>
                <td>{{ item.alamat || '-' }}</td>
                <td><span class="badge badge-info">{{ item.desa_count }}</span></td>
                <td><span class="badge badge-success">{{ item.kelompok_count }}</span></td>
                <td>
                  <b-button size="sm" variant="warning" class="mr-1" @click="openEdit(item)">Edit</b-button>
                  <b-button size="sm" variant="danger" @click="confirmDelete(item)">Hapus</b-button>
                </td>
              </tr>
              <tr v-if="daerah.data.length === 0">
                <td colspan="7" class="text-center text-muted">Tidak ada data daerah.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <Pagination :links="daerah.links" />
      </div>
    </div>

    <!-- Modal Form -->
    <b-modal v-model="modal.show" :title="modal.isEdit ? 'Edit Daerah' : 'Tambah Daerah'" centered>
      <div class="form-group">
        <label>Kode <span class="text-danger">*</span></label>
        <input type="text" class="form-control" v-model="form.kode" placeholder="DAE-001" />
      </div>
      <div class="form-group">
        <label>Nama Daerah <span class="text-danger">*</span></label>
        <input type="text" class="form-control" v-model="form.nama" placeholder="Bekasi Barat" />
      </div>
      <div class="form-group">
        <label>Alamat</label>
        <textarea class="form-control" v-model="form.alamat" rows="2" placeholder="Alamat lengkap..."></textarea>
      </div>
      <template v-slot:modal-footer>
        <b-button variant="secondary" @click="modal.show = false">Batal</b-button>
        <b-button variant="primary" @click="submitForm" :disabled="loading">
          {{ loading ? 'Menyimpan...' : 'Simpan' }}
        </b-button>
      </template>
    </b-modal>

    <!-- Modal Hapus -->
    <b-modal v-model="deleteModal.show" title="Hapus Daerah" centered>
      <p>Yakin ingin menghapus daerah <strong>{{ deleteModal.nama }}</strong>?</p>
      <p class="text-danger small">Daerah yang masih memiliki Desa tidak dapat dihapus.</p>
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
  props: ["daerah", "search"],
  data() {
    return {
      loading: false,
      form: { kode: "", nama: "", alamat: "" },
      modal: { show: false, isEdit: false, editId: null },
      deleteModal: { show: false, id: null, nama: "" },
    };
  },
  methods: {
    openCreate() {
      this.form = { kode: "", nama: "", alamat: "" };
      this.modal = { show: true, isEdit: false, editId: null };
    },
    openEdit(item) {
      this.form = { kode: item.kode, nama: item.nama, alamat: item.alamat || "" };
      this.modal = { show: true, isEdit: true, editId: item.id };
    },
    submitForm() {
      this.loading = true;
      var url    = this.modal.isEdit ? route("wilayah.daerah.update", this.modal.editId) : route("wilayah.daerah.store");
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
      this.$inertia.delete(route("wilayah.daerah.destroy", this.deleteModal.id), {
        onFinish: () => { this.loading = false; this.deleteModal.show = false; },
      });
    },
  },
};
</script>
