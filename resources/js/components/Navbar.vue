<template>
  <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
      <i class="fa fa-bars"></i>
    </button>

    <ul class="navbar-nav ml-auto">
      <!-- Notifikasi -->
      <li class="nav-item dropdown no-arrow">
        <a class="nav-link dropdown-toggle" href="#" id="notifDropdown" role="button"
           data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
          <i class="fa-solid fa-bell fa-fw"></i>
        </a>
        <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="notifDropdown">
          <h6 class="dropdown-header">Notifikasi</h6>
          <span class="dropdown-item text-gray-500 font-italic small">Tidak ada notifikasi.</span>
        </div>
      </li>

      <div class="topbar-divider d-none d-sm-block"></div>

      <!-- User dropdown -->
      <li class="nav-item dropdown no-arrow">
        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
           data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
          <span class="mr-2 d-none d-lg-inline text-gray-600 small">{{ userinfo ? userinfo.name : '' }}</span>
          <b-avatar variant="primary" icon="person-badge" size="2rem" />
        </a>
        <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
          <div class="dropdown-item-text px-4 py-2">
            <div class="small text-muted">{{ userinfo && userinfo.role ? userinfo.role.name : '' }}</div>
          </div>
          <div class="dropdown-divider"></div>
          <inertia-link class="dropdown-item" :href="route('setting.changepassword.index')">
            <i class="fa-solid fa-key fa-sm fa-fw mr-2 text-gray-400"></i>Ganti Password
          </inertia-link>
          <div class="dropdown-divider"></div>
          <button class="dropdown-item" @click="showLogout = true">
            <i class="fa-solid fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>Keluar
          </button>
        </div>
      </li>
    </ul>

    <!-- Modal Logout -->
    <b-modal v-model="showLogout" title="Konfirmasi Keluar" centered header-bg-variant="primary" header-text-variant="light">
      <p>Apakah Anda yakin ingin keluar?</p>
      <template #modal-footer>
        <b-button variant="secondary" @click="showLogout = false">Batal</b-button>
        <b-link class="btn btn-primary" :href="route('logout')">Keluar</b-link>
      </template>
    </b-modal>
  </nav>
</template>

<script>
export default {
  data() {
    return {
      showLogout: false,
    };
  },
  computed: {
    userinfo() {
      return this.$page.userinfo;
    },
  },
};
</script>
