<template>
  <Layout>
    <h1 class="h3 mb-4 text-gray-800">Profil Saya</h1>
    <div class="card shadow">
      <div class="card-body">
        <p><strong>Nama:</strong> {{ $page.userinfo ? $page.userinfo.name : '' }}</p>
        <p><strong>Email:</strong> {{ $page.userinfo ? $page.userinfo.email : '' }}</p>
        <p><strong>Role:</strong> {{ $page.userinfo && $page.userinfo.role ? $page.userinfo.role.name : '' }}</p>
        <inertia-link :href="route('setting.changepassword.index')" class="btn btn-primary btn-sm">Ganti Password</inertia-link>
      </div>
    </div>
  </Layout>
</template>
<script>
import Layout from "@/Shared/UserLayout";
export default { components: { Layout } };
</script>
