<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Detail Santri</h1>
      <div>
        <inertia-link :href="route('santri.edit', santri.id)" class="btn btn-sm btn-warning mr-1">
          <i class="fa-solid fa-edit mr-1"></i> Edit
        </inertia-link>
        <inertia-link :href="route('santri.index')" class="btn btn-sm btn-secondary">
          <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
        </inertia-link>
      </div>
    </div>

    <FlashMsg />

    <div class="row">
      <!-- Info Utama -->
      <div class="col-md-4 mb-4">
        <div class="card shadow h-100">
          <div class="card-body text-center">
            <img v-if="santri.foto" :src="'/storage/' + santri.foto"
              class="rounded-circle img-thumbnail mb-3" style="width:120px;height:120px;object-fit:cover" />
            <div v-else class="bg-light rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3"
              style="width:120px;height:120px;">
              <i class="fa-solid fa-user fa-3x text-gray-400"></i>
            </div>
            <h5 class="font-weight-bold">{{ santri.nama }}</h5>
            <code class="small">{{ santri.no_anggota }}</code>
            <div class="mt-2">
              <span class="badge" :class="santri.status === 'aktif' ? 'badge-success' : 'badge-secondary'">
                {{ santri.status }}
              </span>
              <span class="badge badge-info ml-1">{{ santri.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Detail Data -->
      <div class="col-md-8 mb-4">
        <div class="card shadow">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Informasi Lengkap</h6>
          </div>
          <div class="card-body">
            <table class="table table-sm table-borderless">
              <tbody>
                <tr><td class="text-muted" width="35%">NIK</td><td>{{ santri.nik || '-' }}</td></tr>
                <tr><td class="text-muted">Tempat, Tgl Lahir</td>
                  <td>{{ santri.tempat_lahir || '-' }}, {{ santri.tgl_lahir ? formatDate(santri.tgl_lahir) : '-' }}</td></tr>
                <tr><td class="text-muted">No. HP</td><td>{{ santri.no_hp || '-' }}</td></tr>
                <tr><td class="text-muted">Alamat</td><td>{{ santri.alamat || '-' }}</td></tr>
                <tr><td class="text-muted">Kelompok</td>
                  <td>{{ santri.kelompok ? santri.kelompok.nama : '-' }}</td></tr>
                <tr><td class="text-muted">Desa</td>
                  <td>{{ santri.kelompok && santri.kelompok.desa ? santri.kelompok.desa.nama : '-' }}</td></tr>
                <tr><td class="text-muted">Daerah</td>
                  <td>{{ santri.kelompok && santri.kelompok.desa && santri.kelompok.desa.daerah ? santri.kelompok.desa.daerah.nama : '-' }}</td></tr>
                <tr><td class="text-muted">Tgl Bergabung</td>
                  <td>{{ santri.tgl_bergabung ? formatDate(santri.tgl_bergabung) : '-' }}</td></tr>
                <tr><td class="text-muted">Catatan</td><td>{{ santri.catatan || '-' }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Riwayat Perubahan -->
      <div class="col-12 mb-4" v-if="santri.history && santri.history.length">
        <div class="card shadow">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Riwayat Perubahan</h6>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-sm table-bordered mb-0">
                <thead><tr><th>Waktu</th><th>Field</th><th>Sebelum</th><th>Sesudah</th><th>Oleh</th></tr></thead>
                <tbody>
                  <tr v-for="h in santri.history" :key="h.id">
                    <td class="small">{{ formatDateTime(h.created_at) }}</td>
                    <td><code>{{ h.field_changed }}</code></td>
                    <td class="text-muted small">{{ h.old_value || '-' }}</td>
                    <td class="small">{{ h.new_value || '-' }}</td>
                    <td class="small">{{ h.user ? h.user.name : '-' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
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
  props: ["santri"],
  methods: {
    formatDate(d) {
      if (!d) return "-";
      var dt = new Date(d);
      return dt.toLocaleDateString("id-ID", { day: "2-digit", month: "long", year: "numeric" });
    },
    formatDateTime(d) {
      if (!d) return "-";
      var dt = new Date(d);
      return dt.toLocaleString("id-ID");
    },
  },
};
</script>
