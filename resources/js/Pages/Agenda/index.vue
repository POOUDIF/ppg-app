<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Agenda Kegiatan</h1>
      <div>
        <inertia-link v-if="needApprovalCount > 0" :href="route('agenda.approval')"
          class="btn btn-sm btn-warning mr-1">
          <i class="fa-solid fa-bell mr-1"></i> Perlu Disetujui
          <span class="badge badge-light ml-1">{{ needApprovalCount }}</span>
        </inertia-link>
        <inertia-link :href="route('agenda.create')" class="btn btn-sm btn-primary">
          <i class="fa-solid fa-plus mr-1"></i> Buat Agenda
        </inertia-link>
      </div>
    </div>

    <FlashMsg />

    <!-- Filter -->
    <div class="card shadow mb-3">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap align-items-center">
          <select class="form-control form-control-sm mr-2 mb-1" style="width:140px" v-model="filterForm.status">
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
            <option v-for="t in tahunList" :key="t" :value="t">{{ t }}</option>
          </select>
          <b-button variant="primary" size="sm" class="mr-1 mb-1" @click="applyFilter">Cari</b-button>
          <b-button variant="secondary" size="sm" class="mb-1" @click="resetFilter">Reset</b-button>
        </div>
      </div>
    </div>

    <!-- Daftar Agenda -->
    <div class="row">
      <div class="col-12" v-if="agenda.data.length === 0">
        <div class="card shadow">
          <div class="card-body text-center text-muted py-5">
            <i class="fa-solid fa-calendar-xmark fa-3x mb-3 text-gray-300"></i>
            <p>Belum ada agenda kegiatan.</p>
            <inertia-link :href="route('agenda.create')" class="btn btn-primary btn-sm">Buat Agenda Baru</inertia-link>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-lg-4 mb-4" v-for="a in agenda.data" :key="a.id">
        <div class="card shadow h-100 border-left-agenda" :class="'border-left-' + statusColor(a.status)">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="badge" :class="statusBadge(a.status)">{{ a.status }}</span>
              <span class="small text-muted">{{ typeBadge(a.penyelenggara_type) }}</span>
            </div>
            <h6 class="font-weight-bold mb-1">
              <inertia-link :href="route('agenda.show', a.id)" class="text-dark">{{ a.judul }}</inertia-link>
            </h6>
            <p class="small text-muted mb-2">
              <i class="fa-solid fa-calendar mr-1"></i> {{ formatDate(a.tgl_mulai) }}
              <span v-if="a.tempat"><br><i class="fa-solid fa-location-dot mr-1"></i> {{ a.tempat }}</span>
            </p>
            <p class="small text-muted mb-0" v-if="a.pembuat">
              <i class="fa-solid fa-user mr-1"></i> {{ a.pembuat.name }}
            </p>
          </div>
          <div class="card-footer bg-transparent py-2 d-flex justify-content-end">
            <inertia-link :href="route('agenda.show', a.id)" class="btn btn-xs btn-outline-primary mr-1" style="font-size:0.75rem;padding:0.15rem 0.5rem">Detail</inertia-link>
            <inertia-link v-if="a.status === 'draft' || a.status === 'ditolak'"
              :href="route('agenda.edit', a.id)" class="btn btn-xs btn-outline-warning mr-1" style="font-size:0.75rem;padding:0.15rem 0.5rem">Edit</inertia-link>
            <b-button v-if="a.status === 'draft' || a.status === 'ditolak'"
              size="sm" variant="danger" style="font-size:0.75rem;padding:0.15rem 0.4rem"
              @click="confirmDelete(a)">Hapus</b-button>
          </div>
        </div>
      </div>
    </div>

    <Pagination :links="agenda.links" />

    <!-- Modal Hapus -->
    <b-modal v-model="deleteModal.show" title="Hapus Agenda" centered>
      <p>Yakin hapus agenda <strong>{{ deleteModal.judul }}</strong>?</p>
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
  props: ["agenda", "filters", "tahunList", "needApprovalCount"],
  data() {
    return {
      loading: false,
      filterForm: {
        status: (this.filters && this.filters.status) || "",
        type:   (this.filters && this.filters.type)   || "",
        tahun:  (this.filters && this.filters.tahun)  || new Date().getFullYear(),
        bulan:  (this.filters && this.filters.bulan)  || "",
      },
      deleteModal: { show: false, id: null, judul: "" },
    };
  },
  methods: {
    applyFilter() { this.$inertia.get(route("agenda.index"), this.filterForm, { preserveState: true }); },
    resetFilter() { this.filterForm = { status: "", type: "", tahun: new Date().getFullYear(), bulan: "" }; this.applyFilter(); },
    formatDate(d) { if (!d) return "-"; return new Date(d).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" }); },
    statusColor(s) { return { draft: "secondary", diajukan: "warning", disetujui: "success", ditolak: "danger", selesai: "primary" }[s] || "secondary"; },
    statusBadge(s) { return { draft: "badge-secondary", diajukan: "badge-warning", disetujui: "badge-success", ditolak: "badge-danger", selesai: "badge-primary" }[s] || "badge-secondary"; },
    typeBadge(t) { return { daerah: "Tingkat Daerah", desa: "Tingkat Desa", kelompok: "Tingkat Kelompok" }[t] || t; },
    confirmDelete(a) { this.deleteModal = { show: true, id: a.id, judul: a.judul }; },
    doDelete() {
      this.loading = true;
      this.$inertia.delete(route("agenda.destroy", this.deleteModal.id), {
        onFinish: () => { this.loading = false; this.deleteModal.show = false; },
      });
    },
  },
};
</script>

<style scoped>
.border-left-agenda { border-left: 4px solid #ccc; }
.border-left-secondary { border-left-color: #858796 !important; }
.border-left-warning   { border-left-color: #f6c23e !important; }
.border-left-success   { border-left-color: #1cc88a !important; }
.border-left-danger    { border-left-color: #e74a3b !important; }
.border-left-primary   { border-left-color: #4e73df !important; }
</style>
