<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ agenda ? 'Edit Agenda' : 'Buat Agenda Baru' }}</h1>
      <inertia-link :href="route('agenda.index')" class="btn btn-sm btn-secondary">
        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
      </inertia-link>
    </div>

    <FlashMsg />

    <div class="card shadow mb-4">
      <div class="card-body">
        <div class="row">
          <div class="col-12 form-group">
            <label>Judul Kegiatan <span class="text-danger">*</span></label>
            <input type="text" class="form-control" v-model="form.judul" placeholder="Nama kegiatan..." required />
            <div v-if="errors.judul" class="text-danger small">{{ errors.judul[0] }}</div>
          </div>

          <div class="col-md-6 form-group">
            <label>Tanggal Mulai <span class="text-danger">*</span></label>
            <input type="date" class="form-control" v-model="form.tgl_mulai" required />
          </div>
          <div class="col-md-6 form-group">
            <label>Tanggal Selesai</label>
            <input type="date" class="form-control" v-model="form.tgl_selesai" :min="form.tgl_mulai" />
          </div>

          <div class="col-12 form-group">
            <label>Tempat / Lokasi</label>
            <input type="text" class="form-control" v-model="form.tempat" placeholder="Nama tempat pelaksanaan..." />
          </div>

          <div class="col-md-4 form-group">
            <label>Tingkat Penyelenggara <span class="text-danger">*</span></label>
            <select class="form-control" v-model="form.penyelenggara_type" @change="form.penyelenggara_id = ''">
              <option value="daerah">Daerah</option>
              <option value="desa">Desa</option>
              <option value="kelompok">Kelompok</option>
            </select>
          </div>
          <div class="col-md-8 form-group">
            <label>Penyelenggara <span class="text-danger">*</span></label>
            <select class="form-control" v-model="form.penyelenggara_id" required>
              <option value="">- Pilih -</option>
              <option v-for="w in currentWilayahList" :key="w.id" :value="w.id">{{ w.nama }}</option>
            </select>
            <div v-if="errors.penyelenggara_id" class="text-danger small">{{ errors.penyelenggara_id[0] }}</div>
          </div>

          <div class="col-12 form-group">
            <label>Deskripsi Kegiatan</label>
            <textarea class="form-control" v-model="form.deskripsi" rows="3" placeholder="Jelaskan kegiatan..."></textarea>
          </div>
          <div class="col-12 form-group">
            <label>Tujuan Kegiatan</label>
            <textarea class="form-control" v-model="form.tujuan" rows="2" placeholder="Tujuan yang ingin dicapai..."></textarea>
          </div>
        </div>

        <div class="d-flex justify-content-end">
          <inertia-link :href="route('agenda.index')" class="btn btn-secondary mr-2">Batal</inertia-link>
          <button class="btn btn-primary" @click="submitForm" :disabled="loading">
            {{ loading ? 'Menyimpan...' : (agenda ? 'Simpan Perubahan' : 'Buat Agenda') }}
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
  props: ["agenda", "wilayahOptions", "defaultType"],
  data() {
    var a = this.agenda;
    return {
      loading: false,
      form: {
        judul:               a ? a.judul               : "",
        deskripsi:           a ? (a.deskripsi || "")    : "",
        tujuan:              a ? (a.tujuan || "")       : "",
        tempat:              a ? (a.tempat || "")       : "",
        tgl_mulai:           a && a.tgl_mulai ? a.tgl_mulai.substring(0,10) : "",
        tgl_selesai:         a && a.tgl_selesai ? a.tgl_selesai.substring(0,10) : "",
        penyelenggara_type:  a ? a.penyelenggara_type   : (this.defaultType || "kelompok"),
        penyelenggara_id:    a ? a.penyelenggara_id     : "",
      },
    };
  },
  computed: {
    errors() { return this.$page.errors || {}; },
    currentWilayahList() {
      return (this.wilayahOptions && this.wilayahOptions[this.form.penyelenggara_type]) || [];
    },
  },
  methods: {
    submitForm() {
      this.loading = true;
      if (this.agenda) {
        this.$inertia.put(route("agenda.update", this.agenda.id), this.form, {
          onFinish: () => { this.loading = false; },
        });
      } else {
        this.$inertia.post(route("agenda.store"), this.form, {
          onFinish: () => { this.loading = false; },
        });
      }
    },
  },
};
</script>
