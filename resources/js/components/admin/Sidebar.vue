<template>
  <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
    <!-- Brand -->
    <inertia-link class="sidebar-brand d-flex align-items-center justify-content-center" :href="route('dashboard')">
      <div class="sidebar-brand-text mx-3 text-center">
        <div style="font-size:0.85rem;line-height:1.2">PPG<br><strong>Bekasi Barat</strong></div>
      </div>
    </inertia-link>

    <hr class="sidebar-divider my-0" />

    <sidebar-item :items="menuItems" />

    <hr class="sidebar-divider d-none d-md-block" />
    <div class="text-center d-none d-md-inline">
      <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>
  </ul>
</template>

<script>
import SidebarItem from "@/components/SidebarItem";

export default {
  components: { SidebarItem },
  computed: {
    userinfo() {
      return this.$page.userinfo || {};
    },
    isAdmin() {
      return this.userinfo.is_admin;
    },
    isSuperAdmin() {
      return this.userinfo.is_super_admin;
    },
    menuItems() {
      const items = [
        {
          id: 0,
          title: "Dashboard",
          link: "dashboard",
          index: "dashboard",
          icon: "fa-solid fa-fw fa-tachometer-alt",
        },
      ];

      // Menu Santri — semua level kecuali anggota
      if (this.isAdmin || this.userinfo.role?.level !== 'kelompok' || this.userinfo.role?.slug !== 'anggota') {
        items.push({
          id: 1,
          title: "Data Santri",
          link: "#",
          icon: "fa-solid fa-fw fa-users",
          child: [
            { title: "Daftar Santri", link: "santri.index", index: "santri.index" },
          ],
        });
      }

      // Menu Absensi
      items.push({
        id: 2,
        title: "Absensi",
        link: "#",
        icon: "fa-solid fa-fw fa-clipboard-list",
        child: [
          { title: "Input Absensi", link: "absensi.index", index: "absensi.index" },
          { title: "Rekap Absensi", link: "absensi.rekap", index: "absensi.rekap" },
        ],
      });

      // Menu Agenda
      items.push({
        id: 3,
        title: "Agenda Kegiatan",
        link: "#",
        icon: "fa-solid fa-fw fa-calendar-alt",
        child: [
          { title: "Daftar Agenda", link: "agenda.index", index: "agenda.index" },
          ...(this.isAdmin ? [{ title: "Perlu Disetujui", link: "agenda.approval", index: "agenda.approval" }] : []),
        ],
      });

      // Menu Admin
      if (this.isAdmin) {
        items.push({
          id: 4,
          title: "Wilayah",
          link: "#",
          icon: "fa-solid fa-fw fa-map-marker-alt",
          child: [
            { title: "Daerah", link: "wilayah.daerah.index", index: "wilayah.daerah.index" },
            { title: "Desa",   link: "wilayah.desa.index",   index: "wilayah.desa.index" },
            { title: "Kelompok", link: "wilayah.kelompok.index", index: "wilayah.kelompok.index" },
          ],
        });

        items.push({
          id: 5,
          title: "Pengaturan",
          link: "#",
          icon: "fa-solid fa-fw fa-cog",
          child: [
            { title: "User",       link: "admin.users.index",      index: "admin.users.index" },
            { title: "Role",       link: "admin.roles.index",      index: "admin.roles.index" },
            { title: "Konfigurasi",link: "admin.app-config.index", index: "admin.app-config.index" },
            { title: "Log Aktivitas", link: "admin.log.activity",  index: "admin.log.activity" },
          ],
        });
      }

      return items;
    },
  },
  mounted() {
    $("#sidebarToggle, #sidebarToggleTop").on("click", function () {
      $("body").toggleClass("sidebar-toggled");
      $(".sidebar").toggleClass("toggled");
      if ($(".sidebar").hasClass("toggled")) {
        $(".sidebar .collapse").collapse("hide");
      }
    });

    $(window).resize(function () {
      if ($(window).width() < 768) {
        $(".sidebar .collapse").collapse("hide");
      }
      if ($(window).width() < 480 && !$(".sidebar").hasClass("toggled")) {
        $("body").addClass("sidebar-toggled");
        $(".sidebar").addClass("toggled");
        $(".sidebar .collapse").collapse("hide");
      }
    });
  },
};
</script>
