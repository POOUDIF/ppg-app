<template>
  <Layout>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Agenda Perlu Disetujui</h1>
      <inertia-link :href="route('agenda.index')" class="btn btn-sm btn-secondary">
        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
      </inertia-link>
    </div>

    <FlashMsg />

    <div class="card shadow mb-4">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-sm table-hover">
            <thead class="thead-light">
              <tr>
                <th>#</th>
                <th>Judul</th>
                <th>Level</th>
                <th>Penyelenggara</th>
                <th>Tgl Mulai</th>
                <th>Diajukan Oleh</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(a, i) in agenda.data" :key="a.id">
                <td>{{ i + 1 }}</td>
                <td>
                  <inertia-link :href="route('agenda.show', a.id)" class="font-weight-bold text-primary">
                    {{ a.judul }}
                  </inertia-link>
                </td>
                <td><span class="badge badge-info">{{ a.penyelenggara_type }}</span></td>
                <td>ID: {{ a.penyelenggara_id }}</td>
                <td class="text-nowrap">{{ formatDate(a.tgl_mulai) }}</td>
                <td>{{ a.pembuat ? a.pembuat.name : '-' }}</td>
                <td>
                  <inertia-link :href="route('agenda.show', a.id)" class="btn btn-xs btn-outline-primary" style="font-size:0.75rem;padding:0.15rem 0.5rem">
                    Review & Setujui
                  </inertia-link>
                </td>
              </tr>
              <tr v-if="agenda.data.length === 0">
                <td colspan="7" class="text-center text-muted py-4">
                  <i class="fa-solid fa-check-circle fa-2x text-success mb-2 d-block"></i>
                  Tidak ada agenda yang perlu disetujui.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <Pagination :links="agenda.links" />
      </div>
    </div>
  </Layout>
</template>

<script>
import Layout from "@/Shared/UserLayout";
import FlashMsg from "@/components/Alert";
import Pagination from "@/components/Pagination";

export default {
  components: { Layout, FlashMsg, Pagination },
  props: ["agenda"],
  methods: {
    formatDate(d) {
      if (!d) return "-";
      return new Date(d).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" });
    },
  },
};
</script>
