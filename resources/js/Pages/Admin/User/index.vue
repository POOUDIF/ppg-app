<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Manajemen User</h1>
    </div>

    <FlashMsg />

    <div class="card shadow mb-3">
      <div class="card-body py-2">
        <div class="d-flex align-items-center">
          <input type="text" class="form-control form-control-sm mr-2" style="width:220px"
            v-model="filterForm.search" placeholder="Cari nama / email..." />
          <select class="form-control form-control-sm mr-2" style="width:180px" v-model="filterForm.role_id">
            <option value="">- Semua Role -</option>
            <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
          </select>
          <b-button variant="primary" size="sm" class="mr-1" @click="applyFilter">Cari</b-button>
          <b-button variant="secondary" size="sm" @click="resetFilter">Reset</b-button>
        </div>
      </div>
    </div>

    <div class="card shadow mb-4">
      <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Daftar User</h6>
        <b-button variant="primary" size="sm" @click="openCreate">
          <i class="fa-solid fa-plus mr-1"></i> Tambah User
        </b-button>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-sm">
            <thead>
              <tr>
                <th>#</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(user, i) in users.data" :key="user.id">
                <td>{{ i + 1 }}</td>
                <td>{{ user.name }}</td>
                <td>{{ user.email }}</td>
                <td>{{ user.role ? user.role.name : '-' }}</td>
                <td>
                  <span class="badge" :class="user.is_active ? 'badge-success' : 'badge-secondary'">
                    {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td>
                  <b-button size="sm" variant="warning" class="mr-1" @click="openEdit(user)">Edit</b-button>
                  <b-button size="sm" class="mr-1"
                    :variant="user.is_active ? 'secondary' : 'success'"
                    @click="toggleActive(user)">
                    {{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </b-button>
                  <b-button size="sm" variant="danger" @click="confirmDelete(user)">Hapus</b-button>
                </td>
              </tr>
              <tr v-if="users.data.length === 0">
                <td colspan="6" class="text-center text-muted">Tidak ada data.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <Pagination :links="users.links" />
      </div>
    </div>

    <!-- Modal Create/Edit -->
    <b-modal v-model="modal.show" :title="modal.isEdit ? 'Edit User' : 'Tambah User'" centered>
      <div class="form-group">
        <label>Nama</label>
        <input type="text" class="form-control" v-model="form.name" />
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" class="form-control" v-model="form.email" />
      </div>
      <div class="form-group">
        <label>Role</label>
        <select class="form-control" v-model="form.role_id">
          <option value="">- Pilih Role -</option>
          <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
        </select>
      </div>
      <div class="form-group" v-if="modal.isEdit">
        <label class="d-flex align-items-center">
          <input type="checkbox" v-model="form.is_active" class="mr-2" /> Aktif
        </label>
      </div>
      <div class="form-group">
        <label>{{ modal.isEdit ? 'Password Baru (kosongkan jika tidak diubah)' : 'Password' }}</label>
        <input type="password" class="form-control" v-model="form.password" />
      </div>
      <div class="form-group">
        <label>Konfirmasi Password</label>
        <input type="password" class="form-control" v-model="form.password_confirmation" />
      </div>
      <template v-slot:modal-footer>
        <b-button variant="secondary" @click="modal.show = false">Batal</b-button>
        <b-button variant="primary" @click="submitForm" :disabled="loading">
          {{ loading ? 'Menyimpan...' : 'Simpan' }}
        </b-button>
      </template>
    </b-modal>

    <!-- Modal Hapus -->
    <b-modal v-model="deleteModal.show" title="Hapus User" centered>
      <p>Yakin ingin menghapus user <strong>{{ deleteModal.userName }}</strong>?</p>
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
  props: ["users", "roles", "filters"],
  data() {
    return {
      loading: false,
      filterForm: {
        search:  (this.filters && this.filters.search)  || "",
        role_id: (this.filters && this.filters.role_id) || "",
      },
      form: { name: "", email: "", role_id: "", password: "", password_confirmation: "", is_active: true },
      modal: { show: false, isEdit: false, editId: null },
      deleteModal: { show: false, userId: null, userName: "" },
    };
  },
  methods: {
    applyFilter() {
      this.$inertia.get(route("admin.users.index"), this.filterForm, { preserveState: true });
    },
    resetFilter() {
      this.filterForm = { search: "", role_id: "" };
      this.applyFilter();
    },
    openCreate() {
      this.form = { name: "", email: "", role_id: "", password: "", password_confirmation: "", is_active: true };
      this.modal = { show: true, isEdit: false, editId: null };
    },
    openEdit(user) {
      this.form = {
        name: user.name, email: user.email,
        role_id: user.role_id || "",
        password: "", password_confirmation: "",
        is_active: user.is_active,
      };
      this.modal = { show: true, isEdit: true, editId: user.id };
    },
    submitForm() {
      this.loading = true;
      var url    = this.modal.isEdit ? route("admin.users.update", this.modal.editId) : route("admin.users.store");
      var method = this.modal.isEdit ? "put" : "post";
      this.$inertia[method](url, this.form, {
        onFinish: () => { this.loading = false; this.modal.show = false; },
      });
    },
    toggleActive(user) {
      this.$inertia.patch(route("admin.users.toggle-active", user.id));
    },
    confirmDelete(user) {
      this.deleteModal = { show: true, userId: user.id, userName: user.name };
    },
    doDelete() {
      this.loading = true;
      this.$inertia.delete(route("admin.users.destroy", this.deleteModal.userId), {
        onFinish: () => { this.loading = false; this.deleteModal.show = false; },
      });
    },
  },
};
</script>
