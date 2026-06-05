<template>
  <div id="wrapper">
    <!-- Content Wrapper -->
    <!-- <template v-if="!isMobileDevice()"> -->
    <Sidebar v-if="userinfo.roles == 'user'" />
    <AdminSidebar :userdata="userinfo" v-if="userinfo.roles == 'admin'" />
    <SuperSidebar :userdata="userinfo" v-if="userinfo.roles == 'super'" />
    <!-- </template> -->
    <div id="content-wrapper" class="d-flex flex-column">
      <!-- Main Content -->
      <div
        id="content"
        :style="isMobileDevice() && { 'margin-bottom': '5rem' }"
      >
        <Navbar :userdata="userinfo" />
        <!-- <BottomNavbar v-if="isMobileDevice()" /> -->
        <main>
          <div
            class="container-fluid"
            :style="isMobileDevice() && { 'margin-top': '6rem' }"
          >
            <slot />
          </div>
        </main>
      </div>
      <Footer v-if="!isMobileDevice()" />
    </div>
  </div>
</template>
<script>
import Sidebar from "@/components/user/Sidebar";
import AdminSidebar from "@/components/admin/Sidebar";
import SuperSidebar from "@/components/super/Sidebar";
import Navbar from "@/components/Navbar";
import BottomNavbar from "@/components/user/BottomNavbar";
import Footer from "@/components/Footer";

export default {
  components: {
    Sidebar,
    AdminSidebar,
    Navbar,
    BottomNavbar,
    Footer,
    SuperSidebar,
  },
  props: ["userinfo"],
  data() {
    return {
      sound: new Audio("/sound/notification.mp3"),
    };
  },
  methods: {
    handleLogout() {
      alert("Ini Sudah Logout");
    },
  },
  created() {
    this.$notification.requestPermission().then(console.log);

    window.Echo.private(`App.User.${this.userinfo.id}`).notification(
      (notification) => {
        switch (notification.type) {
          case "App\\Notifications\\ApprovalNotification":
            this.notif.unreadNotification++;
            this.sound.play();
            this.$notification.show(
              notification.content.doc_no,
              {
                body: notification.content.subject,
              },
              {
                onerror: function (error) {
                  // console.log("Custom error event was called " + error);
                },
              }
            );
            let notif = {
              created_at: moment().format(),
              data: {
                content: notification.content,
                url: notification.url,
              },
              id: notification.id,
              notifiable_id: this.userinfo.id,
              notifiable_type: "AppUser",
              read_at: null,
              type: "AppNotificationsApprovalNotification",
              updated_at: moment().format(),
            };
            // this.notif.notification = [...this.notif.notification, notif];
            this.notif.notification.unshift(notif);
            break;
        }
      }
    );
  },
};
</script>
<style>
body.modal-open {
  overflow: scroll !important;
}
</style>
