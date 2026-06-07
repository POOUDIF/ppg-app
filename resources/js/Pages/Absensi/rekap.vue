<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Rekap Kehadiran</h1>
      <div>
        <a :href="exportUrl" class="btn btn-sm btn-outline-success mr-1">
          <i class="fa-solid fa-file-excel mr-1"></i> Export Excel
        </a>
        <inertia-link :href="route('absensi.index')" class="btn btn-sm btn-secondary">
          <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
        </inertia-link>
      </div>
    </div>

    <FlashMsg />

    <!-- Filter -->
    <div class="card shadow mb-3">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap align-items-center">
          <select class="form-control form-control-sm mr-2 mb-1" style="width:180px" v-model="filterForm.kelompok_id">
            <option value="">- Semua Kelompok -</option>
            <option v-for="k in kelompokList" :key="k.id" :value="k.id">{{ k.nama }}</option>
          </select>
          <select class="form-control form-control-sm mr-2 mb-1" style="width:120px" v-model="filterForm.bulan">
            <option v-for="(b, i) in bulanList" :key="i+1" :value="i+1">{{ b }}</option>
          </select>
          <select class="form-control form-control-sm mr-2 mb-1" style="width:100px" v-model="filterForm.tahun">
            <option v-for="t in tahunList" :key="t" :value="t">{{ t }}</option>
          </select>
          <b-button variant="primary" size="sm" class="mb-1" @click="applyFilter">Tampilkan</b-button>
        </div>
      </div>
    </div>

    <!-- Tabel Rekap -->
    <div class="card shadow mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
          Rekap {{ bulanList[filters.bulan - 1] }} {{ filters.tahun }}
          <span class="text-muted font-weight-normal ml-2">{{ totalSesi }} sesi</span>
        </h6>
      </div>
      <div class="card-body p-0">
        <div v-if="absensiList.length === 0" class="text-center text-muted py-5">
          Tidak ada data absensi pada periode ini.
        </div>
        <div v-else class="table-responsive">
          <table class="table table-sm table-bordered mb-0" style="font-size:0.8rem">
            <thead class="thead-light">
              <tr>
                <th rowspan="2" style="min-width:30px">#</th>
                <th rowspan="2" style="min-width:160px">Nama Santri</th>
                <th v-for="a in absensiList" :key="a.id" class="text-center" style="min-width:45px">
                  {{ formatTanggal(a.tanggal) }}
                </th>
                <th rowspan="2" class="text-center" style="min-width:50px">Hadir</th>
                <th rowspan="2" class="text-center" style="min-width:50px">%</th>
              </tr>
              <tr>
                <th v-for="a in absensiList" :key="a.id" class="text-center text-truncate" style="max-width:60px;font-weight:normal;font-style:italic">
                  {{ a.judul.substring(0, 8) }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(s, i) in santriRekap" :key="s.id">
                <td>{{ i + 1 }}</td>
                <td class="font-weight-bold">{{ s.nama }}</td>
                <td v-for="(status, j) in s.detail" :key="j" class="text-center p-0">
                  <span class="badge d-block py-1" :class="statusBadge(status)" style="border-radius:0;font-size:0.7rem">
                    {{ statusChar(status) }}
                  </span>
                </td>
                <td class="text-center font-weight-bold">{{ s.hadir }}/{{ totalSesi }}</td>
                <td class="text-center">
                  <span :class="s.persen >= 75 ? 'text-success' : s.persen >= 50 ? 'text-warning' : 'text-danger'"
                    class="font-weight-bold">{{ s.persen }}%</span>
                </td>
              </tr>
              <tr v-if="santriRekap.length === 0">
                <td :colspan="3 + absensiList.length" class="text-center text-muted py-3">
                  Tidak ada data santri.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Legenda -->
    <div class="d-flex align-items-center small text-muted" v-if="absensiList.length > 0">
      <span class="mr-3"><span class="badge badge-success">H</span> Hadir</span>
      <span class="mr-3"><span class="badge badge-warning">I</span> Izin</span>
      <span class="mr-3"><span class="badge badge-info">S</span> Sakit</span>
      <span class="mr-3"><span class="badge badge-danger">A</span> Alpha</span>
      <span class="text-success ml-3">≥75% Baik</span>
      <span class="text-warning ml-2">≥50% Cukup</span>
      <span class="text-danger ml-2">&lt;50% Kurang</span>
    </div>
  </Layout>
</template>

<script>
import Layout from "@/Shared/UserLayout";
import FlashMsg from "@/components/Alert";

export default {
  components: { Layout, FlashMsg },
  props: ["absensiList", "santriRekap", "kelompokList", "filters", "tahunList", "totalSesi"],
  data() {
    return {
      filterForm: {
        kelompok_id: (this.filters && this.filters.kelompok_id) || "",
        bulan:       (this.filters && this.filters.bulan)       || new Date().getMonth() + 1,
        tahun:       (this.filters && this.filters.tahun)       || new Date().getFullYear(),
      },
      bulanList: ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"],
    };
  },
  computed: {
    exportUrl() {
      var p = new URLSearchParams(this.filterForm).toString();
      return route("absensi.export") + (p ? "?" + p : "");
    },
  },
  methods: {
    applyFilter() {
      this.$inertia.get(route("absensi.rekap"), this.filterForm, { preserveState: false });
    },
    formatTanggal(d) {
      if (!d) return "";
      return new Date(d).toLocaleDateString("id-ID", { day: "2-digit", month: "2-digit" });
    },
    statusChar(s) {
      return { hadir: "H", izin: "I", sakit: "S", alpha: "A" }[s] || "A";
    },
    statusBadge(s) {
      return { hadir: "badge-success", izin: "badge-warning", sakit: "badge-info", alpha: "badge-danger" }[s] || "badge-secondary";
    },
  },
};
</script>
