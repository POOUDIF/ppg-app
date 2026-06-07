<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Detail Agenda</h1>
      <div>
        <inertia-link v-if="canEdit" :href="route('agenda.edit', agenda.id)" class="btn btn-sm btn-warning mr-1">
          <i class="fa-solid fa-edit mr-1"></i> Edit
        </inertia-link>
        <inertia-link :href="route('agenda.index')" class="btn btn-sm btn-secondary">
          <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
        </inertia-link>
      </div>
    </div>

    <FlashMsg />

    <div class="row">
      <!-- Info Utama -->
      <div class="col-md-8 mb-4">
        <div class="card shadow">
          <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">{{ agenda.judul }}</h6>
            <span class="badge badge-lg" :class="statusBadge(agenda.status)">{{ agenda.status }}</span>
          </div>
          <div class="card-body">
            <table class="table table-sm table-borderless mb-3">
              <tr><td class="text-muted" width="30%">Tanggal</td>
                  <td>{{ formatDate(agenda.tgl_mulai) }}
                    <span v-if="agenda.tgl_selesai"> — {{ formatDate(agenda.tgl_selesai) }}</span>
                  </td></tr>
              <tr><td class="text-muted">Tempat</td><td>{{ agenda.tempat || '-' }}</td></tr>
              <tr><td class="text-muted">Penyelenggara</td>
                  <td><span class="badge badge-info mr-1">{{ agenda.penyelenggara_type }}</span>
                      {{ penyelenggara ? penyelenggara.nama : '-' }}</td></tr>
              <tr><td class="text-muted">Dibuat oleh</td><td>{{ agenda.pembuat ? agenda.pembuat.name : '-' }}</td></tr>
              <tr v-if="agenda.disetujui_oleh"><td class="text-muted">Disetujui oleh</td>
                  <td>{{ agenda.approver ? agenda.approver.name : '-' }}</td></tr>
            </table>

            <div v-if="agenda.deskripsi" class="mb-3">
              <h6 class="font-weight-bold small text-uppercase text-muted">Deskripsi</h6>
              <p>{{ agenda.deskripsi }}</p>
            </div>
            <div v-if="agenda.tujuan" class="mb-3">
              <h6 class="font-weight-bold small text-uppercase text-muted">Tujuan</h6>
              <p>{{ agenda.tujuan }}</p>
            </div>

            <!-- Catatan Approver (jika ditolak) -->
            <div v-if="agenda.catatan_approver" class="alert alert-warning mt-3">
              <strong>Catatan:</strong> {{ agenda.catatan_approver }}
            </div>

            <!-- Aksi Status -->
            <div class="mt-3 d-flex flex-wrap">
              <b-button v-if="canSubmit" variant="primary" class="mr-2 mb-2" @click="doSubmit">
                <i class="fa-solid fa-paper-plane mr-1"></i> Ajukan untuk Disetujui
              </b-button>
              <b-button v-if="canComplete" variant="success" class="mr-2 mb-2" @click="doComplete">
                <i class="fa-solid fa-check-circle mr-1"></i> Tandai Selesai
              </b-button>
              <div v-if="canApprove" class="d-flex mr-2 mb-2">
                <b-button variant="success" class="mr-1" @click="showApproveModal = true">
                  <i class="fa-solid fa-thumbs-up mr-1"></i> Setujui
                </b-button>
                <b-button variant="danger" @click="showRejectModal = true">
                  <i class="fa-solid fa-thumbs-down mr-1"></i> Tolak
                </b-button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Timeline Status -->
      <div class="col-md-4 mb-4">
        <div class="card shadow">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Timeline Status</h6>
          </div>
          <div class="card-body">
            <div v-for="(t, i) in timeline" :key="i" class="d-flex align-items-start mb-3">
              <div class="mr-3 text-center" style="width:28px">
                <div class="rounded-circle d-flex align-items-center justify-content-center"
                  :class="t.done ? 'bg-success' : 'bg-light border'"
                  style="width:28px;height:28px">
                  <i class="fa-solid fa-check text-white small" v-if="t.done"></i>
                  <i class="fa-solid fa-circle text-muted" style="font-size:8px" v-else></i>
                </div>
                <div v-if="i < timeline.length - 1" class="mx-auto mt-1"
                  style="width:2px;height:20px;background:#dee2e6"></div>
              </div>
              <div>
                <div class="font-weight-bold small" :class="t.done ? 'text-dark' : 'text-muted'">{{ t.label }}</div>
                <div class="text-muted" style="font-size:0.7rem" v-if="t.date">{{ formatDateTime(t.date) }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Dokumentasi -->
      <div class="col-12 mb-4">
        <div class="card shadow">
          <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Dokumentasi</h6>
            <b-button size="sm" variant="outline-primary" @click="showUploadModal = true">
              <i class="fa-solid fa-upload mr-1"></i> Upload
            </b-button>
          </div>
          <div class="card-body">
            <div v-if="agenda.dokumentasi && agenda.dokumentasi.length" class="row">
              <div class="col-6 col-md-3 col-lg-2 mb-3" v-for="dok in agenda.dokumentasi" :key="dok.id">
                <div class="position-relative">
                  <a v-if="dok.file_type === 'image'" :href="'/storage/' + dok.file_path" target="_blank">
                    <img :src="'/storage/' + dok.file_path" class="img-fluid rounded" style="height:100px;width:100%;object-fit:cover" />
                  </a>
                  <a v-else :href="'/storage/' + dok.file_path" target="_blank"
                    class="d-flex align-items-center justify-content-center bg-light rounded" style="height:100px">
                    <i class="fa-solid fa-file-pdf fa-2x text-danger"></i>
                  </a>
                  <b-button size="sm" variant="danger" class="position-absolute" style="top:4px;right:4px;padding:2px 5px;font-size:0.65rem"
                    @click="deleteDok(dok)">×</b-button>
                </div>
                <p class="small text-muted mt-1 mb-0 text-truncate">{{ dok.keterangan || 'Dokumentasi' }}</p>
              </div>
            </div>
            <p v-else class="text-muted text-center py-3 mb-0">Belum ada dokumentasi.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Approve -->
    <b-modal v-model="showApproveModal" title="Setujui Agenda" centered>
      <div class="form-group">
        <label>Catatan (opsional)</label>
        <textarea class="form-control" v-model="approveNote" rows="2" placeholder="Catatan persetujuan..."></textarea>
      </div>
      <template v-slot:modal-footer>
        <b-button variant="secondary" @click="showApproveModal = false">Batal</b-button>
        <b-button variant="success" @click="doApprove" :disabled="loading">Setujui</b-button>
      </template>
    </b-modal>

    <!-- Modal Reject -->
    <b-modal v-model="showRejectModal" title="Tolak Agenda" centered>
      <div class="form-group">
        <label>Alasan Penolakan <span class="text-danger">*</span></label>
        <textarea class="form-control" v-model="rejectNote" rows="3" placeholder="Jelaskan alasan penolakan..." required></textarea>
      </div>
      <template v-slot:modal-footer>
        <b-button variant="secondary" @click="showRejectModal = false">Batal</b-button>
        <b-button variant="danger" @click="doReject" :disabled="loading || !rejectNote">Tolak</b-button>
      </template>
    </b-modal>

    <!-- Modal Upload -->
    <b-modal v-model="showUploadModal" title="Upload Dokumentasi" centered>
      <div class="form-group">
        <label>File (jpg, png, pdf) — maks 10 file</label>
        <input type="file" ref="uploadFiles" multiple accept=".jpg,.jpeg,.png,.gif,.pdf" class="form-control-file" />
      </div>
      <div class="form-group">
        <label>Keterangan</label>
        <input type="text" class="form-control" v-model="uploadKet" placeholder="Opsional..." />
      </div>
      <template v-slot:modal-footer>
        <b-button variant="secondary" @click="showUploadModal = false">Batal</b-button>
        <b-button variant="primary" @click="doUpload" :disabled="loading">Upload</b-button>
      </template>
    </b-modal>
  </Layout>
</template>

<script>
import Layout from "@/Shared/UserLayout";
import FlashMsg from "@/components/Alert";

export default {
  components: { Layout, FlashMsg },
  props: ["agenda", "penyelenggara", "timeline", "canEdit", "canSubmit", "canApprove", "canComplete"],
  data() {
    return {
      loading: false,
      showApproveModal: false,
      showRejectModal:  false,
      showUploadModal:  false,
      approveNote: "",
      rejectNote:  "",
      uploadKet:   "",
    };
  },
  methods: {
    formatDate(d) {
      if (!d) return "-";
      return new Date(d).toLocaleDateString("id-ID", { day: "2-digit", month: "long", year: "numeric" });
    },
    formatDateTime(d) {
      if (!d) return "";
      return new Date(d).toLocaleString("id-ID");
    },
    statusBadge(s) {
      return { draft: "badge-secondary", diajukan: "badge-warning", disetujui: "badge-success", ditolak: "badge-danger", selesai: "badge-primary" }[s] || "badge-secondary";
    },
    doSubmit() {
      this.loading = true;
      this.$inertia.patch(route("agenda.submit", this.agenda.id), {}, { onFinish: () => { this.loading = false; } });
    },
    doApprove() {
      this.loading = true;
      this.$inertia.patch(route("agenda.approve", this.agenda.id), { catatan: this.approveNote }, {
        onFinish: () => { this.loading = false; this.showApproveModal = false; },
      });
    },
    doReject() {
      if (!this.rejectNote) return;
      this.loading = true;
      this.$inertia.patch(route("agenda.reject", this.agenda.id), { catatan: this.rejectNote }, {
        onFinish: () => { this.loading = false; this.showRejectModal = false; },
      });
    },
    doComplete() {
      this.loading = true;
      this.$inertia.patch(route("agenda.complete", this.agenda.id), {}, { onFinish: () => { this.loading = false; } });
    },
    doUpload() {
      var files = this.$refs.uploadFiles.files;
      if (!files.length) return alert("Pilih file terlebih dahulu.");
      this.loading = true;
      var fd = new FormData();
      Array.from(files).forEach(function(f) { fd.append("files[]", f); });
      fd.append("keterangan", this.uploadKet);
      this.$inertia.post(route("agenda.dokumentasi.upload", this.agenda.id), fd, {
        onFinish: () => { this.loading = false; this.showUploadModal = false; this.uploadKet = ""; },
      });
    },
    deleteDok(dok) {
      if (!confirm("Hapus dokumentasi ini?")) return;
      this.$inertia.delete(route("agenda.dokumentasi.delete", dok.id));
    },
  },
};
</script>
