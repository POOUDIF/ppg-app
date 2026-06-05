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
      <div class="sidebar-brand-text mx-3">User HRIS</div>
    </inertia-link>
    <!-- Divider -->
    <hr class="sidebar-divider my-0" />
    <!-- Heading -->
    <sidebar-item
      :items="
        $page.userinfo.employee.position_now.branch.is_head
          ? itemsNav
          : itemsNavBranch
      "
    ></sidebar-item>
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
    const overtimeEmployeePosition =
      this.$page.appconfig.overtime_employee_position ?? [];
    const userIdPosition = this.$page.userinfo.employee.position_now
      ? this.$page.userinfo.employee.position_now.id_position
      : null;
    let disableOvertime = false;
    if (
      overtimeEmployeePosition.length > 0 &&
      !overtimeEmployeePosition.includes(userIdPosition)
    ) {
      disableOvertime = true;
    }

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
          title: this.$page.translations.sidebar_user.attendances.attendance,
          link: "#",
          badge: false,
          icon: "fa-solid fa-fw fa-list-alt",
          child: [
            {
              title:
                this.$page.translations.sidebar_user.attendances.my_attendance,
              link: "profile.attendance.index",
              index: "profile.attendance.index",
            },
            {
              title:
                this.$page.translations.sidebar_user.attendances.permittance,
              link: "permit.*",
              index: "permit.index",
              badge: false,
            },
            // {
            //   title: "Agenda",
            //   link: "agenda.*",
            //   index: "agenda.index",
            // },
          ],
        },
        // {
        //   id: 2,
        //   title: "Medical Reimbursement",
        //   link: "#",
        //   badge: false,
        //   icon: "fa-solid fa-hospital-user",
        //   child: [
        //     {
        //       title: "Draft",
        //       link: "profile.medical-reimbursement.draft.*",
        //       index: "profile.medical-reimbursement.draft.index",
        //     },
        //     {
        //       title: "Status",
        //       link: "profile.medical-reimbursement.status.*",
        //       index: "profile.medical-reimbursement.status.index",
        //       badge: false,
        //     },
        //   ],
        // },
        // {
        //   id: 3,
        //   title: this.$page.translations.sidebar_user.leaves.leave,
        //   icon: "fa-solid fa-fw fa-calendar-times",
        //   badge: this.$page.notif.leave_handover,
        //   child: [
        //     {
        //       title: this.$page.translations.sidebar_user.leaves.draft,
        //       link: "leave.draft.*",
        //       index: "leave.draft.index"
        //     },
        //     {
        //       title: this.$page.translations.sidebar_user.leaves.status,
        //       link: "leave.status.*",
        //       index: "leave.status.index"
        //     },
        //     {
        //       title: this.$page.translations.sidebar_user.leaves.handover,
        //       link: "leave.handover.*",
        //       index: "leave.handover.index",
        //       badge: this.$page.notif.leave_handover
        //     }
        //   ]
        // },
        {
          id: 4,
          title: this.$page.translations.sidebar_user.overtime,
          link: "overtime.*",
          index: "overtime.index",
          icon: "fa-solid fa-fw fa-business-time",
          disabled: disableOvertime,
        },
        {
          id: 5,
          title: this.$page.translations.sidebar_user.subordinate,
          link: "employee.*",
          index: "employee.index",
          icon: "fa-solid fa-fw fa-user-friends",
        },
        {
          title: this.$page.translations.sidebar_user.warning_letter,
          link: "profile.warning-letter.*",
          index: "profile.warning-letter.index-employee",
          icon: "fa-solid fa-fw fa-clipboard",
          new: true,
        },
        {
          id: 6,
          title: this.$page.translations.sidebar_user.approval,
          icon: "fa-solid fa-fw fa-clipboard-check",
          badge:
            this.$page.notif.approval_leave |
            this.$page.notif.approval_permit |
            this.$page.notif.approval_block_leave |
            this.$page.notif.approval_attendance_update |
            this.$page.notif.approval_overtime,
          child: [
            // {
            //   title: this.$page.translations.sidebar_user.leaves.leave,
            //   link: "approval.leave.*",
            //   index: "approval.leave.index",
            //   badge: this.$page.notif.approval_leave
            // },
            {
              title:
                this.$page.translations.sidebar_user.attendances.permittance,
              link: "approval.permit.*",
              index: "approval.permit.index",
              badge: this.$page.notif.approval_permit,
            },
            {
              title: this.$page.translations.sidebar_user.attendance_update,
              title: this.$page.translations.sidebar_user.attendance_update,
              link: "approval.attendance-update.*",
              index: "approval.attendance-update.index",
              badge: this.$page.notif.approval_attendance_update,
            },
            {
              title: this.$page.translations.sidebar_user.unlock_bl,
              title: this.$page.translations.sidebar_user.unlock_bl,
              link: "approval.block-leave.*",
              index: "approval.block-leave.index",
              badge: this.$page.notif.approval_block_leave,
            },
            {
              title: this.$page.translations.sidebar_user.overtime,
              title: this.$page.translations.sidebar_user.overtime,
              link: "approval.overtime.*",
              index: "approval.overtime.index",
              badge: this.$page.notif.approval_overtime,
              new: true,
            },
          ],
        },
      ],
      itemsNavBranch: [
        {
          id: 0,
          title: "Dashboard",
          link: "dashboard",
          index: "dashboard",
          icon: "fa-solid fa-fw fa-tachometer-alt",
        },
        {
          id: 1,
          title: "Agenda",
          link: "agenda.*",
          icon: "fa-solid fa-fw fa-list-alt",
          index: "agenda.index",
        },
        {
          id: 2,
          title: "Attendance",
          link: "#",
          badge: false,
          icon: "fa-solid fa-fw fa-list-alt",
          child: [
            {
              title: "My Attendance",
              link: "profile.attendance.index",
              index: "profile.attendance.index",
            },
            {
              title: "Permittance",
              link: "permit.*",
              index: "permit.index",
              badge: false,
            },
          ],
        },
        // {
        //   id: 2,
        //   title: "Medical Reimbursement",
        //   link: "#",
        //   badge: false,
        //   icon: "fa-solid fa-hospital-user",
        //   child: [
        //     {
        //       title: "Draft",
        //       link: "profile.medical-reimbursement.draft.*",
        //       index: "profile.medical-reimbursement.draft.index",
        //     },
        //     {
        //       title: "Status",
        //       link: "profile.medical-reimbursement.status.*",
        //       index: "profile.medical-reimbursement.status.index",
        //       badge: false,
        //     },
        //   ],
        // },
        // {
        //   id: 3,
        //   title: "Leave",
        //   icon: "fa-solid fa-fw fa-calendar-times",
        //   badge: this.$page.notif.leave_handover,
        //   child: [
        //     {
        //       title: "Draft",
        //       link: "leave.draft.*",
        //       index: "leave.draft.index"
        //     },
        //     {
        //       title: "Leave Status",
        //       link: "leave.status.*",
        //       index: "leave.status.index"
        //     },
        //     {
        //       title: "Handover",
        //       link: "leave.handover.*",
        //       index: "leave.handover.index",
        //       badge: this.$page.notif.leave_handover
        //     }
        //   ]
        // },
        {
          id: 4,
          title: this.$page.translations.sidebar_user.overtime,
          link: "overtime.*",
          index: "overtime.index",
          icon: "fa-solid fa-fw fa-business-time",
          disabled: disableOvertime,
        },
        {
          id: 5,
          title: "Subordinate",
          link: "employee.*",
          index: "employee.index",
          icon: "fa-solid fa-fw fa-user-friends",
        },
        {
          id: 6,
          title: this.$page.translations.sidebar_user.warning_letter,
          link: "profile.warning-letter.*",
          index: "profile.warning-letter.index-employee",
          icon: "fa-solid fa-fw fa-clipboard",
          new: true,
        },
        {
          id: 7,
          title: "Approval",
          icon: "fa-solid fa-fw fa-clipboard-check",
          badge:
            this.$page.notif.approval_leave |
            this.$page.notif.approval_permit |
            this.$page.notif.approval_block_leave |
            this.$page.notif.approval_attendance_update |
            this.$page.notif.approval_overtime,
          child: [
            // {
            //   title: "Leave",
            //   link: "approval.leave.*",
            //   index: "approval.leave.index",
            //   badge: this.$page.notif.approval_leave
            // },
            {
              title: "Permit",
              link: "approval.permit.*",
              index: "approval.permit.index",
              badge: this.$page.notif.approval_permit,
            },
            {
              title: "Attendance Update",
              link: "approval.attendance-update.*",
              index: "approval.attendance-update.index",
              badge: this.$page.notif.approval_attendance_update,
            },
            {
              title: "Unlock Block Leave",
              link: "approval.block-leave.*",
              index: "approval.block-leave.index",
              badge: this.$page.notif.approval_block_leave,
            },
            {
              title: "Overtime",
              link: "approval.overtime.*",
              index: "approval.overtime.index",
              badge: this.$page.notif.approval_overtime,
              new: true,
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
  },
  mounted() {
    // hide sidebar if mobile view
    if (this.isMobileDevice()) {
      $("body").addClass("sidebar-toggled");
      $(".sidebar").addClass("toggled");
      $(".sidebar .collapse").collapse("hide");
    }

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
