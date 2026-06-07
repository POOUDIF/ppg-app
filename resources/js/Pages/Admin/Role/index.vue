<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Manajemen Role</h1>
    </div>

    <FlashMsg />

    <div class="card shadow mb-4">
      <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Daftar Role</h6>
        <b-button variant="primary" size="sm" @click="openCreate">
          <i class="fa-solid fa-plus mr-1"></i> Tambah Role
        </b-button>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-sm">
            <thead>
              <tr>
                <th>#</th>
                <th>Nama</th>
                <th>Slug</th>
                <th>Level</th>
                <th>Sistem</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(role, i) in roles.data" :key="role.id">
                <td>{{ i + 1 }}</td>
                <td>{{ role.name }}</td>
                <td><code>{{ role.slug }}</code></td>
                <td>
                  <span class="badge" :class="levelClass(role.level)">{{ role.level }}</span>
                </td>
                <td>
                  <i v-if="role.is_system" class="fa-solid fa-check text-success"></i>
                  <span v-else class="text-muted">-</span>
                </td>
                <td>
                  <template v-if="!role.is_system">
                    <b-button size="sm" variant="warning" class="mr-1" @click="openEdit(role)">Edit</b-button>
                    <b-button size="sm" variant="danger" @click="confirmDelete(role)">Hapus</b-button>
                  </template>
                  <span v-else class="text-muted small">Sistem</span>
                </td>
              </tr>
              <tr v-if="roles.data.length === 0">
                <td colspan="6" class="text-center text-muted">Tidak ada data.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <Pagination :links="roles.links" />
      </div>
    </div>

    <!-- Modal Create/Edit -->
    <b-modal v-model="modal.show" :title="modal.isEdit ? 'Edit Role' : 'Tambah Role'" centered>
      <div class="form-group">
        <label>Nama Role</label>
        <input type="text" class="form-control" v-model="form.name" placeholder="Ketua Daerah" />
      </div>
      <div class="form-group">
        <label>Slug</label>
        <input type="text" class="form-control" v-model="form.slug" placeholder="ketua_daerah" />
        <small class="text-muted">Huruf kecil, tanpa spasi, gunakan underscore.</small>
      </div>
      <div class="form-group">
        <label>Level</label>
        <select class="form-control" v-model="form.level">
          <option value="daerah">Daerah</option>
          <option value="desa">Desa</option>
          <option value="kelompok">Kelompok</option>
        </select>
      </div>
      <template v-slot:modal-footer>
        <b-button variant="secondary" @click="modal.show = false">Batal</b-button>
        <b-button variant="primary" @click="submitForm" :disabled="loading">
          {{ loading ? 'Menyimpan...' : 'Simpan' }}
        </b-button>
      </template>
    </b-modal>

    <!-- Modal Hapus -->
    <b-modal v-model="deleteModal.show" title="Hapus Role" centered>
      <p>Yakin ingin menghapus role <strong>{{ deleteModal.roleName }}</strong>?</p>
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
  props: ["roles", "search"],
  data() {
    return {
      loading: false,
      form: { name: "", slug: "", level: "kelompok" },
      modal: { show: false, isEdit: false, editId: null },
      deleteModal: { show: false, roleId: null, roleName: "" },
    };
  },
  methods: {
    levelClass(level) {
      var map = { daerah: "badge-primary", desa: "badge-info", kelompok: "badge-success", system: "badge-secondary" };
      return map[level] || "badge-secondary";
    },
    openCreate() {
      this.form = { name: "", slug: "", level: "kelompok" };
      this.modal = { show: true, isEdit: false, editId: null };
    },
    openEdit(role) {
      this.form = { name: role.name, slug: role.slug, level: role.level };
      this.modal = { show: true, isEdit: true, editId: role.id };
    },
    submitForm() {
      this.loading = true;
      var url    = this.modal.isEdit ? route("admin.roles.update", this.modal.editId) : route("admin.roles.store");
      var method = this.modal.isEdit ? "put" : "post";
      this.$inertia[method](url, this.form, {
        onFinish: () => { this.loading = false; this.modal.show = false; },
      });
    },
    confirmDelete(role) {
      this.deleteModal = { show: true, roleId: role.id, roleName: role.name };
    },
    doDelete() {
      this.loading = true;
      this.$inertia.delete(route("admin.roles.destroy", this.deleteModal.roleId), {
        onFinish: () => { this.loading = false; this.deleteModal.show = false; },
      });
    },
  },
};
</script>
