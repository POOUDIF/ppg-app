<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ santri ? 'Edit Santri' : 'Tambah Santri' }}</h1>
      <inertia-link :href="route('santri.index')" class="btn btn-sm btn-secondary">
        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
      </inertia-link>
    </div>

    <FlashMsg />

    <div class="card shadow mb-4">
      <div class="card-body">
        <form @submit.prevent="submitForm" enctype="multipart/form-data">
          <div class="row">
            <!-- Kolom Kiri -->
            <div class="col-md-8">
              <div class="row">
                <div class="col-md-6 form-group">
                  <label>No. Anggota</label>
                  <input type="text" class="form-control" :value="santri ? santri.no_anggota : noAnggota" disabled />
                </div>
                <div class="col-md-6 form-group">
                  <label>NIK <small class="text-muted">(opsional)</small></label>
                  <input type="text" class="form-control" v-model="form.nik" maxlength="16" placeholder="16 digit" />
                  <div v-if="errors.nik" class="text-danger small">{{ errors.nik[0] }}</div>
                </div>
                <div class="col-12 form-group">
                  <label>Nama Lengkap <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" v-model="form.nama" required />
                  <div v-if="errors.nama" class="text-danger small">{{ errors.nama[0] }}</div>
                </div>
                <div class="col-md-6 form-group">
                  <label>Tempat Lahir</label>
                  <input type="text" class="form-control" v-model="form.tempat_lahir" />
                </div>
                <div class="col-md-6 form-group">
                  <label>Tanggal Lahir</label>
                  <input type="date" class="form-control" v-model="form.tgl_lahir" />
                </div>
                <div class="col-md-6 form-group">
                  <label>Jenis Kelamin <span class="text-danger">*</span></label>
                  <select class="form-control" v-model="form.jenis_kelamin" required>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                  </select>
                </div>
                <div class="col-md-6 form-group">
                  <label>No. HP / WhatsApp</label>
                  <input type="text" class="form-control" v-model="form.no_hp" placeholder="08xx-xxxx-xxxx" />
                </div>
                <div class="col-12 form-group">
                  <label>Alamat</label>
                  <textarea class="form-control" v-model="form.alamat" rows="2"></textarea>
                </div>
              </div>
            </div>

            <!-- Kolom Kanan -->
            <div class="col-md-4">
              <div class="form-group text-center">
                <label>Foto</label>
                <div class="mb-2">
                  <img v-if="fotoPreview || (santri && santri.foto)"
                    :src="fotoPreview || '/storage/' + santri.foto"
                    class="rounded img-thumbnail" style="width:120px;height:120px;object-fit:cover" />
                  <div v-else class="bg-light rounded d-flex align-items-center justify-content-center mx-auto"
                    style="width:120px;height:120px;">
                    <i class="fa-solid fa-user fa-3x text-gray-300"></i>
                  </div>
                </div>
                <input type="file" ref="fotoInput" accept="image/*" class="d-none" @change="onFotoChange" />
                <b-button size="sm" variant="outline-secondary" @click="$refs.fotoInput.click()">
                  Pilih Foto
                </b-button>
              </div>
            </div>
          </div>

          <hr />
          <div class="row">
            <div class="col-md-4 form-group">
              <label>Daerah</label>
              <select class="form-control" v-model="selectedDaerah" @change="form.desa_id = ''; form.kelompok_id = ''">
                <option value="">- Pilih Daerah -</option>
                <option v-for="d in daerahList" :key="d.id" :value="d.id">{{ d.nama }}</option>
              </select>
            </div>
            <div class="col-md-4 form-group">
              <label>Desa</label>
              <select class="form-control" v-model="form.desa_id" @change="form.kelompok_id = ''" :disabled="!selectedDaerah">
                <option value="">- Pilih Desa -</option>
                <option v-for="d in filteredDesa" :key="d.id" :value="d.id">{{ d.nama }}</option>
              </select>
            </div>
            <div class="col-md-4 form-group">
              <label>Kelompok <span class="text-danger">*</span></label>
              <select class="form-control" v-model="form.kelompok_id" required :disabled="!form.desa_id">
                <option value="">- Pilih Kelompok -</option>
                <option v-for="k in filteredKelompok" :key="k.id" :value="k.id">{{ k.nama }}</option>
              </select>
              <div v-if="errors.kelompok_id" class="text-danger small">{{ errors.kelompok_id[0] }}</div>
            </div>
            <div class="col-md-4 form-group">
              <label>Status <span class="text-danger">*</span></label>
              <select class="form-control" v-model="form.status" required>
                <option value="aktif">Aktif</option>
                <option value="non-aktif">Non-Aktif</option>
              </select>
            </div>
            <div class="col-md-4 form-group">
              <label>Tanggal Bergabung</label>
              <input type="date" class="form-control" v-model="form.tgl_bergabung" />
            </div>
            <div class="col-12 form-group">
              <label>Catatan</label>
              <textarea class="form-control" v-model="form.catatan" rows="2"></textarea>
            </div>
          </div>

          <div class="d-flex justify-content-end">
            <inertia-link :href="route('santri.index')" class="btn btn-secondary mr-2">Batal</inertia-link>
            <button type="submit" class="btn btn-primary" :disabled="loading">
              {{ loading ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Layout>
</template>

<script>
import Layout from "@/Shared/UserLayout";
import FlashMsg from "@/components/Alert";

export default {
  components: { Layout, FlashMsg },
  props: ["santri", "kelompokList", "desaList", "daerahList", "noAnggota"],
  data() {
    var s = this.santri;
    return {
      loading: false,
      fotoPreview: null,
      fotoFile: null,
      selectedDaerah: s && s.kelompok && s.kelompok.desa ? s.kelompok.desa.daerah_id : "",
      form: {
        kelompok_id:    s ? s.kelompok_id    : "",
        desa_id:        s && s.kelompok ? s.kelompok.desa_id : "",
        nama:           s ? s.nama           : "",
        nik:            s ? (s.nik || "")    : "",
        tempat_lahir:   s ? (s.tempat_lahir || "") : "",
        tgl_lahir:      s && s.tgl_lahir ? s.tgl_lahir.substring(0, 10) : "",
        jenis_kelamin:  s ? s.jenis_kelamin  : "L",
        alamat:         s ? (s.alamat || "") : "",
        no_hp:          s ? (s.no_hp || "")  : "",
        status:         s ? s.status         : "aktif",
        tgl_bergabung:  s && s.tgl_bergabung ? s.tgl_bergabung.substring(0, 10) : "",
        catatan:        s ? (s.catatan || "") : "",
      },
    };
  },
  computed: {
    errors() { return this.$page.errors || {}; },
    filteredDesa() {
      if (!this.selectedDaerah) return [];
      return this.desaList.filter(function(d) { return d.daerah_id == this.selectedDaerah; }, this);
    },
    filteredKelompok() {
      if (!this.form.desa_id) return [];
      return this.kelompokList.filter(function(k) { return k.desa_id == this.form.desa_id; }, this);
    },
  },
  methods: {
    onFotoChange(e) {
      var file = e.target.files[0];
      if (!file) return;
      this.fotoFile = file;
      this.fotoPreview = URL.createObjectURL(file);
    },
    submitForm() {
      this.loading = true;
      var data = Object.assign({}, this.form);

      if (this.santri) {
        // Update — gunakan FormData jika ada foto
        if (this.fotoFile) {
          var fd = new FormData();
          fd.append("_method", "PUT");
          Object.keys(data).forEach(function(k) { fd.append(k, data[k] || ""); });
          fd.append("foto", this.fotoFile);
          this.$inertia.post(route("santri.update", this.santri.id), fd, {
            onFinish: () => { this.loading = false; },
          });
        } else {
          this.$inertia.put(route("santri.update", this.santri.id), data, {
            onFinish: () => { this.loading = false; },
          });
        }
      } else {
        // Store
        if (this.fotoFile) {
          var fd2 = new FormData();
          Object.keys(data).forEach(function(k) { fd2.append(k, data[k] || ""); });
          fd2.append("foto", this.fotoFile);
          this.$inertia.post(route("santri.store"), fd2, {
            onFinish: () => { this.loading = false; },
          });
        } else {
          this.$inertia.post(route("santri.store"), data, {
            onFinish: () => { this.loading = false; },
          });
        }
      }
    },
  },
};
</script>
