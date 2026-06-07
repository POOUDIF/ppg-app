<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ absensi ? 'Edit Absensi' : 'Input Absensi' }}</h1>
      <inertia-link :href="route('absensi.index')" class="btn btn-sm btn-secondary">
        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
      </inertia-link>
    </div>

    <FlashMsg />

    <div class="card shadow mb-4">
      <div class="card-body">
        <!-- Info Sesi -->
        <div class="row mb-3">
          <div class="col-md-4 form-group">
            <label>Kelompok <span class="text-danger">*</span></label>
            <select class="form-control" v-model="form.kelompok_id"
              @change="loadSantri" :disabled="!!absensi">
              <option value="">- Pilih Kelompok -</option>
              <option v-for="k in kelompokList" :key="k.id" :value="k.id">{{ k.nama }}</option>
            </select>
          </div>
          <div class="col-md-4 form-group">
            <label>Tanggal <span class="text-danger">*</span></label>
            <input type="date" class="form-control" v-model="form.tanggal" required />
          </div>
          <div class="col-md-4 form-group">
            <label>Judul Kegiatan <span class="text-danger">*</span></label>
            <input type="text" class="form-control" v-model="form.judul"
              placeholder="Pertemuan Rutin, Kajian, dll" required />
          </div>
          <div class="col-12 form-group">
            <label>Keterangan</label>
            <input type="text" class="form-control" v-model="form.keterangan" placeholder="Opsional" />
          </div>
        </div>

        <!-- Daftar Santri -->
        <div v-if="form.kelompok_id">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="font-weight-bold text-primary mb-0">
              Daftar Santri <span class="badge badge-secondary ml-1">{{ localSantri.length }}</span>
            </h6>
            <div>
              <b-button size="sm" variant="outline-success" class="mr-1" @click="setAllStatus('hadir')">Semua Hadir</b-button>
              <b-button size="sm" variant="outline-secondary" @click="setAllStatus('alpha')">Semua Alpha</b-button>
            </div>
          </div>

          <div v-if="loadingSantri" class="text-center py-3 text-muted">
            <i class="fa-solid fa-spinner fa-spin mr-1"></i> Memuat data santri...
          </div>

          <div v-else-if="localSantri.length === 0" class="alert alert-warning">
            Tidak ada santri aktif di kelompok ini.
          </div>

          <div v-else class="table-responsive">
            <table class="table table-sm table-bordered">
              <thead class="thead-light">
                <tr>
                  <th width="30">#</th>
                  <th>Nama Santri</th>
                  <th width="80">L/P</th>
                  <th width="200">Status Kehadiran</th>
                  <th>Keterangan</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(s, i) in localSantri" :key="s.santri_id">
                  <td>{{ i + 1 }}</td>
                  <td class="font-weight-bold">{{ s.nama }}</td>
                  <td>{{ s.jenis_kelamin }}</td>
                  <td>
                    <div class="d-flex">
                      <label v-for="st in statusList" :key="st.value"
                        class="mr-2 mb-0 d-flex align-items-center" style="cursor:pointer">
                        <input type="radio" :value="st.value" v-model="s.status" class="mr-1" />
                        <span class="badge" :class="st.badge">{{ st.label }}</span>
                      </label>
                    </div>
                  </td>
                  <td>
                    <input type="text" class="form-control form-control-sm" v-model="s.keterangan"
                      placeholder="Alasan izin/sakit..." v-if="s.status !== 'hadir'" />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div v-else class="alert alert-info">
          Pilih kelompok terlebih dahulu untuk menampilkan daftar santri.
        </div>

        <div class="d-flex justify-content-end mt-3">
          <inertia-link :href="route('absensi.index')" class="btn btn-secondary mr-2">Batal</inertia-link>
          <button class="btn btn-primary" @click="submitForm" :disabled="loading || localSantri.length === 0">
            {{ loading ? 'Menyimpan...' : 'Simpan Absensi' }}
          </button>
        </div>
      </div>
    </div>
  </Layout>
</template>

<script>
import Layout from "@/Shared/UserLayout";
import FlashMsg from "@/components/Alert";

export default {
  components: { Layout, FlashMsg },
  props: ["absensi", "kelompokList", "santriList", "defaultDate", "preKelompok"],
  data() {
    var a = this.absensi;
    return {
      loading: false,
      loadingSantri: false,
      form: {
        kelompok_id: a ? a.kelompok_id      : (this.preKelompok || ""),
        tanggal:     a ? a.tanggal.substring(0,10) : (this.defaultDate || ""),
        judul:       a ? a.judul            : "",
        keterangan:  a ? (a.keterangan||"") : "",
      },
      localSantri: [],
      statusList: [
        { value: "hadir", label: "H", badge: "badge-success" },
        { value: "izin",  label: "I", badge: "badge-warning" },
        { value: "sakit", label: "S", badge: "badge-info" },
        { value: "alpha", label: "A", badge: "badge-danger" },
      ],
    };
  },
  mounted() {
    if (this.santriList && this.santriList.length) {
      this.buildLocalSantri(this.santriList);
    } else if (this.form.kelompok_id) {
      this.loadSantri();
    }
  },
  methods: {
    buildLocalSantri(santriList) {
      var existingDetail = {};
      if (this.absensi && this.absensi.detail) {
        this.absensi.detail.forEach(function(d) {
          existingDetail[d.santri_id] = d;
        });
      }
      this.localSantri = santriList.map(function(s) {
        var d = existingDetail[s.id];
        return {
          santri_id:    s.id,
          nama:         s.nama,
          no_anggota:   s.no_anggota,
          jenis_kelamin:s.jenis_kelamin,
          status:       d ? d.status : "hadir",
          keterangan:   d ? (d.keterangan || "") : "",
        };
      });
    },
    loadSantri() {
      if (!this.form.kelompok_id) { this.localSantri = []; return; }
      this.loadingSantri = true;
      axios.get(route("absensi.santri-by-kelompok"), { params: { kelompok_id: this.form.kelompok_id } })
        .then((res) => { this.buildLocalSantri(res.data); })
        .finally(() => { this.loadingSantri = false; });
    },
    setAllStatus(status) {
      this.localSantri.forEach(function(s) { s.status = status; s.keterangan = ""; });
    },
    submitForm() {
      if (!this.form.kelompok_id || !this.form.tanggal || !this.form.judul) {
        return alert("Harap lengkapi kelompok, tanggal, dan judul kegiatan.");
      }
      if (this.localSantri.length === 0) return alert("Tidak ada santri untuk diabsensi.");

      this.loading = true;
      var payload = Object.assign({}, this.form, {
        detail: this.localSantri.map(function(s) {
          return { santri_id: s.santri_id, status: s.status, keterangan: s.keterangan };
        }),
      });

      if (this.absensi) {
        this.$inertia.put(route("absensi.update", this.absensi.id), payload, {
          onFinish: () => { this.loading = false; },
        });
      } else {
        this.$inertia.post(route("absensi.store"), payload, {
          onFinish: () => { this.loading = false; },
        });
      }
    },
  },
};
</script>
