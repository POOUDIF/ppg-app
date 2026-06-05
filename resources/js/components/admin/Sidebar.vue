<template>
  <!-- Sidebar -->
  <ul
    class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion"
    id="accordionSidebar"
  >
    <!-- Sidebar - Brand -->
    <inertia-link
      class="sidebar-brand d-flex align-items-center"
      :href="route('dashboard')"
    >
      <div class="sidebar-brand-text mx-3">WebSHF</div>
    </inertia-link>
    <!-- Divider -->
    <hr class="sidebar-divider my-0" />
    <!-- Heading -->
    <sidebar-item :items="setSidebarItem()"></sidebar-item>
    <!-- Divider -->
    <hr class="sidebar-divider d-none d-md-block" />
    <!-- Sidebar Toggler (Sidebar) -->
    <div class="text-center d-none d-md-inline">
      <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>
  </ul>
  <!-- End of Sidebar -->
</template>
<script>
import SidebarItem from "@/components/SidebarItem";
export default {
  components: {
    SidebarItem,
  },
  data() {
    return {
      itemsNav: [
        {
          id: 0,
          title: this.$page.translations.sidebar_user.dashboard,
          link: "dashboard",
          index: "dashboard",
          icon: "fa-solid fa-fw fa-tachometer-alt",
        },
        {
          id: 1,
          title: this.$page.translations.sidebar_admin.employee,
          link: "#",
          icon: "fa-solid fa-fw fa-folder",
          badge:
            this.$page.notif.validate_permit |
            this.$page.notif.approval_admin_attendance_update,
          child: [
            {
              title: this.$page.translations.sidebar_admin.emp_list,
              link: "employee.*",
              index: "employee.index",
            },
            {
              title: this.$page.translations.sidebar_admin.leave,
              link: "leave-list.*",
              index: "leave-list.index",
            },
            {
              title: this.$page.translations.sidebar_admin.permit,
              link: "permit-list.*",
              index: "permit-list.index",
              badge: this.$page.notif.validate_permit,
            },
            {
              title: this.$page.translations.sidebar_admin.overtime,
              link: "overtime-list.*",
              index: "overtime-list.index",
              //   badge: this.$page.notif.validate_permit
            },
            {
              title: this.$page.translations.sidebar_admin.attendance_update,
              link: "attendance-update-list",
              index: "attendance-update-list",
              badge: this.$page.notif.approval_admin_attendance_update,
            },
            {
              title: this.$page.translations.sidebar_admin.annual_leave,
              link: "leave-quota.*",
              index: "leave-quota.index",
            },
            {
              title: this.$page.translations.sidebar_admin.warning_letter,
              link: "warning-letter.*",
              index: "warning-letter.index",
            },
            {
              title: this.$page.translations.sidebar_admin.agenda_list,
              link: "employee.agenda.list",
              index: "employee.agenda.list",
            },
            {
              title: "Log",
              link: "log.employee",
              index: "log.employee",
            },
          ],
        },
        {
          id: 2,
          title: this.$page.translations.sidebar_admin.report,
          link: "#",
          icon: "fa-solid fa-fw fa-folder-open",
          child: [
            {
              title: this.$page.translations.sidebar_admin.leave_report,
              link: "leave.report",
              index: "leave.report",
            },
            {
              title: this.$page.translations.sidebar_admin.attendance_report,
              link: "attendance.report",
              index: "attendance.report",
            },
          ],
        },
        {
          id: 3,
          title: this.$page.translations.sidebar_admin.attendance_mng,
          link: "#",
          icon: "fa-solid fa-fw fa-cogs",
          child: [
            // {
            //   title: this.$page.translations.sidebar_admin.leave_period,
            //   link: "attendance.leave.*",
            //   index: "attendance.leave.index"
            // },
            {
              title: this.$page.translations.sidebar_admin.holiday,
              link: "attendance.refHolidays.*",
              index: "attendance.refHolidays.index",
            },
            {
              title: this.$page.translations.sidebar_admin.working_hour,
              link: "attendance.refWorkingHour.*",
              index: "attendance.refWorkingHour.index",
            },
          ],
        },
        {
          id: 4,
          title: this.$page.translations.sidebar_admin.position_hierarchy,
          link: "position-hierarchy.index",
          index: "position-hierarchy.index",
          icon: "fa-solid fa-fw fa-sitemap",
        },
        {
          id: 5,
          title: this.$page.translations.sidebar_admin.setting,
          link: "#",
          icon: "fa-solid fa-fw fa-cog",
          child: [
            {
              title: this.$page.translations.sidebar_admin.branch,
              link: "branch.*",
              index: "branch.index",
            },
            {
              title: this.$page.translations.sidebar_admin.department,
              link: "department.*",
              index: "department.index",
            },
            {
              title: this.$page.translations.sidebar_admin.position,
              link: "position.*",
              index: "position.index",
            },
          ],
        },
      ],
      itemsNavBranch: [
        {
          id: 0,
          title: this.$page.translations.sidebar_user.dashboard,
          link: "dashboard",
          index: "dashboard",
          icon: "fa-solid fa-fw fa-tachometer-alt",
        },
        {
          id: 1,
          title: this.$page.translations.sidebar_admin.employee,
          link: "#",
          icon: "fa-solid fa-fw fa-folder",
          badge: this.$page.notif.approval_admin_attendance_update,
          child: [
            {
              title: this.$page.translations.sidebar_admin.emp_list,
              link: "employee.*",
              index: "employee.index",
            },
            {
              title: this.$page.translations.sidebar_admin.attendance_update,
              link: "attendance-update-list",
              index: "attendance-update-list",
              badge: this.$page.notif.approval_admin_attendance_update,
            },
            {
              title: this.$page.translations.sidebar_admin.annual_leave,
              link: "leave-quota.*",
              index: "leave-quota.index",
            },
            {
              title: this.$page.translations.sidebar_admin.agenda_list,
              link: "employee.agenda.list",
              index: "employee.agenda.list",
            },
            {
              title: "Log",
              link: "log.employee",
              index: "log.employee",
            },
          ],
        },
        {
          id: 2,
          title: this.$page.translations.sidebar_admin.report,
          link: "#",
          icon: "fa-solid fa-fw fa-folder-open",
          child: [
            {
              title: this.$page.translations.sidebar_admin.leave_report,
              link: "leave.report",
              index: "leave.report",
            },
          ],
        },
      ],
      itemsTemp: [
        {
          id: 0,
          title: this.$page.translations.sidebar_user.dashboard,
          link: "dashboard",
          index: "dashboard",
          icon: "fa-solid fa-fw fa-tachometer-alt",
        },
        {
          id: 1,
          title: this.$page.translations.sidebar_admin.employee,
          link: "#",
          icon: "fa-solid fa-fw fa-folder",
          badge:
            this.$page.notif.validate_permit |
            this.$page.notif.approval_admin_attendance_update,
          child: [
            {
              title: this.$page.translations.sidebar_admin.emp_list,
              link: "employee.*",
              index: "employee.index",
            },
            {
              title: this.$page.translations.sidebar_admin.permit,
              link: "permit-list.*",
              index: "permit-list.index",
              badge: this.$page.notif.validate_permit,
            },
            {
              title: this.$page.translations.sidebar_admin.attendance_update,
              link: "attendance-update-list",
              index: "attendance-update-list",
              badge: this.$page.notif.approval_admin_attendance_update,
            },
             {
              title: this.$page.translations.sidebar_admin.agenda_list,
              link: "employee.agenda.list",
              index: "employee.agenda.list",
            },
          ],
        },
      ],
    };
  },
  methods: {
    sidebarMenuHandle() {
      if (window.innerWidth < 768) {
      }
      if ($(window).width() < 480 && !$(".sidebar").hasClass("toggled")) {
      }
    },
    setSidebarItem() {
      if (this.$page.userinfo.roles == "admin" && this.$page.userinfo.id_branch)
        return this.itemsNavBranch;

      // untuk keperluan audit
      if (this.$page.userinfo.email == "userAudit@admin.com")
        return this.itemsTemp;

      return this.itemsNav;
    },
  },
  mounted() {
    $("#sidebarToggle, #sidebarToggleTop").on("click", function (e) {
      $("body").toggleClass("sidebar-toggled");
      $(".sidebar").toggleClass("toggled");
      if ($(".sidebar").hasClass("toggled")) {
        $(".sidebar .collapse").collapse("hide");
      }
    });

    // Close any open menu accordions when window is resized below 768px
    $(window).resize(function () {
      if ($(window).width() < 768) {
        $(".sidebar .collapse").collapse("hide");
      }

      // Toggle the side navigation when window is resized below 480px
      if ($(window).width() < 480 && !$(".sidebar").hasClass("toggled")) {
        $("body").addClass("sidebar-toggled");
        $(".sidebar").addClass("toggled");
        $(".sidebar .collapse").collapse("hide");
      }
    });
  },
  created() {
    window.addEventListener("resize", this.sidebarMenuHandle);
  },
  destroyed() {
    window.removeEventListener("resize", this.sidebarMenuHandle);
  },
};
</script>
