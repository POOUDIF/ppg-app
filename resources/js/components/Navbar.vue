<template>
  <!-- Topbar -->
  <nav
    class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow"
    :class="isMobileDevice() ? 'fixed-top' : 'static-top'"
  >
    <!-- Sidebar Toggle (Topbar) -->
    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle">
      <i class="fa fa-bars"></i>
    </button>

    <inertia-link :href="'#'">
      <img
        src="/images/brand.png"
        alt=""
        height="24px"
        :width="isMobileDevice() ? '180px' : ''"
      />
    </inertia-link>
    <!-- Topbar Navbar -->
    <ul class="navbar-nav ml-auto">
      <!-- Nav Item - Search Dropdown (Visible Only XS) -->
      <!-- <li class="nav-item dropdown no-arrow d-sm-none">
        <a
          class="nav-link dropdown-toggle"
          href="#"
          id="searchDropdown"
          role="button"
          data-toggle="dropdown"
          aria-haspopup="true"
          aria-expanded="false"
        >
          <i class="fa-solid fa-search fa-fw"></i>
        </a>
        <div
          class="dropdown-menu dropdown-menu-right p-3 shadow animated--grow-in"
          aria-labelledby="searchDropdown"
        >
          <form class="form-inline mr-auto w-100 navbar-search">
            <div class="input-group">
              <input
                type="text"
                class="form-control bg-light border-0 small"
                placeholder="Search for..."
                aria-label="Search"
                aria-describedby="basic-addon2"
              />
              <div class="input-group-append">
                <button class="btn btn-primary" type="button">
                  <i class="fa-solid fa-search fa-sm"></i>
                </button>
              </div>
            </div>
          </form>
        </div>
      </li> -->
      <li class="nav-item dropdown no-arrow">
        <a
          class="nav-link dropdown-toggle"
          href="#"
          id="notifDropdown"
          role="button"
          data-toggle="dropdown"
          aria-haspopup="true"
          aria-expanded="true"
        >
          <i class="fa-solid fa-bell fa-fw"></i>
          <!-- Counter - Alerts -->
          <span
            v-if="notif.unreadNotification > 0"
            class="badge badge-danger badge-counter"
            >{{
              notif.unreadNotification > 10 ? "10+" : notif.unreadNotification
            }}</span
          >
        </a>
        <!-- Dropdown - User Information -->
        <div
          class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in"
          aria-labelledby="notifDropdown"
        >
          <h6 class="dropdown-header">Notifications</h6>
          <div v-if="notif.notification.length > 0">
            <a
              class="dropdown-item d-flex"
              v-for="notification in notif.notification"
              :key="notification.id"
              href="#"
              @click="onClickNotification(notification)"
            >
              <div class="col px-0">
                <div class="row">
                  <div class="col">
                    <div
                      class="small"
                      :class="
                        !notification.read_at
                          ? [
                              `text-${notification.data.content.type}`,
                              ' font-weight-bold',
                            ]
                          : ['text-gray-500']
                      "
                    >
                      {{ notification.data.content.doc_no }}
                    </div>
                  </div>
                  <div class="col">
                    <div
                      class="small float-right"
                      :class="
                        !notification.read_at
                          ? 'text-gray-700'
                          : 'text-gray-400'
                      "
                    >
                      {{ notification.created_at | moment("D/M/YY,h:mm a") }}
                    </div>
                  </div>
                </div>
                <div class="row mb-1">
                  <div
                    class="col-12 font-weight-bold text-truncate"
                    :class="!notification.read_at ? '' : 'text-gray-500'"
                  >
                    {{ notification.data.content.caption }}
                  </div>
                </div>
                <span
                  :class="
                    !notification.read_at ? 'font-italic' : 'text-gray-500'
                  "
                  >{{ notification.data.content.subject }}</span
                >
              </div>
            </a>
            <!-- <inertia-link
              class="dropdown-item text-center small text-gray-500"
              href="#"
              >Show All Notifications</inertia-link
            > -->
          </div>
          <div v-else>
            <span class="dropdown-item text-gray-500 font-italic"
              >No notification found.</span
            >
            <!-- <inertia-link
              class="dropdown-item text-center small text-gray-500"
              href="#"
              >Show All Notifications</inertia-link
            > -->
          </div>
        </div>
      </li>

      <li class="nav-item dropdown no-arrow d-block d-sm-none">
        <a
          class="nav-link dropdown-toggle"
          href="https://apps.shf.co.id/dashboard"
          role="button"
          v-b-tooltip.hover
          title="OPIS Menu"
        >
          <b-icon-grid3x3-gap-fill></b-icon-grid3x3-gap-fill>
        </a>
      </li>
      <!-- Nav Item - User Information -->
      <li class="nav-item dropdown no-arrow">
        <a
          class="nav-link dropdown-toggle"
          href="#"
          id="userDropdown"
          role="button"
          data-toggle="dropdown"
          aria-haspopup="true"
          aria-expanded="false"
        >
          <span class="mr-2 d-none d-lg-inline text-gray-600 small">{{
            userdata.name
          }}</span>
          <b-avatar
            variant="primary"
            icon="person-badge"
            :src="
              userdata.roles == 'user' && userdata.config
                ? userdata.config.photo_url
                : ''
            "
            size="2rem"
          ></b-avatar>
        </a>
        <!-- Dropdown - User Information -->
        <div
          class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
          aria-labelledby="userDropdown"
        >
          <inertia-link
            v-if="userdata.roles == 'user'"
            class="dropdown-item"
            :href="route('profile.user_profile')"
          >
            <i class="fa-solid fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
            {{ translations.navbar_user.emp_info }}
          </inertia-link>
          <inertia-link
            class="dropdown-item"
            :href="route('setting.changepassword.index')"
          >
            <i class="fa-solid fa-key fa-sm fa-fw mr-2 text-gray-400"></i>
            {{ translations.navbar_user.change_pw }}
          </inertia-link>
          <div class="px-3" style="text-color: #2e2f37 !important">
            <b-form-checkbox
              v-model="selectedLocale"
              value="Indonesian"
              unchecked-value="English"
              name="check-button"
              switch
              @click.native="preventDropdownClose"
              @change="changeLocale"
            >
              {{ selectedLocale }}
            </b-form-checkbox>
          </div>
          <div class="dropdown-divider"></div>
          <button class="dropdown-item" @click="show = true">
            <i
              class="fa-solid fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"
            ></i>
            {{ translations.navbar_user.logout }}
          </button>
        </div>
      </li>

      <div class="topbar-divider d-none d-sm-block"></div>
      <li class="nav-item dropdown no-arrow d-none d-sm-block">
        <a
          class="nav-link dropdown-toggle"
          href="#"
          role="button"
          v-b-tooltip.hover
          title="OPIS Menu"
          v-b-toggle.sidebar-1
        >
          <b-icon-grid3x3-gap-fill></b-icon-grid3x3-gap-fill>
        </a>
      </li>
      <!-- <b-nav-item-dropdown no-caret block dropup class="d-block d-sm-none">
        <template #button-content>
          <b-icon-grid3x3-gap-fill></b-icon-grid3x3-gap-fill>
        </template>
        <b-dropdown-text text-class="px-2">
          <div class="d-flex flex-wrap justify-content-around">
            <a href="http://memo.shf.co.id">
              <b-avatar
                variant="info"
                text="EM"
                rounded
                class="my-1"
                v-b-tooltip.hover
                title="E-memo"
              ></b-avatar>
            </a>
            <a href="#">
              <b-avatar
                variant="primary"
                text="HR"
                rounded
                class="my-1"
                v-b-tooltip.hover
                title="HRIS"
              ></b-avatar>
            </a>
            <a href="http://lelang.shf.co.id">
              <b-avatar
                variant="danger"
                text="EL"
                rounded
                class="my-1"
                v-b-tooltip.hover
                title="Auction"
              ></b-avatar>
            </a>
          </div>
        </b-dropdown-text>
      </b-nav-item-dropdown> -->
    </ul>

    <b-modal
      v-model="show"
      title="Logout"
      centered
      header-bg-variant="primary"
      header-text-variant="light"
    >
      {{ translations.navbar_user.msg_logout }}
      <template v-slot:modal-footer>
        <b-button variant="secondary" @click="show = false">
          {{ translations.navbar_user.cancel }}
        </b-button>
        <b-link class="btn btn-primary" size="sm" :href="route('logout')">
          {{ translations.navbar_user.logout }}
        </b-link>
      </template>
    </b-modal>
    <!-- sidebar -->
    <b-sidebar
      id="sidebar-1"
      no-header-close
      no-header
      bg-variant="light"
      backdrop-variant="transparent"
      right
      shadow
      width="76px"
      backdrop
    >
      <div class="d-flex flex-column align-items-center py-2">
        <div class="m-2">
          <a href="https://apps.shf.co.id/dashboard">
            <b-avatar variant="light" text="APPS" rounded title="APPS">
              <img
                src="/images/icon.png"
                alt=""
                height="24px"
                :width="isMobileDevice() ? '180px' : ''"
              />
            </b-avatar>
          </a>
        </div>
        <div class="m-2">
          <a href="https://memo.shf.co.id">
            <b-avatar
              style="background-color: #009688"
              text="EM"
              rounded
              title="MEMO"
            >
              <i class="bx bx-envelope-open bx-sm"></i>
            </b-avatar>
          </a>
        </div>
        <div class="m-2">
          <a href="#">
            <b-avatar variant="primary" text="HR" rounded title="HRIS"
              ><i class="bx bx-unite bx-sm"></i
            ></b-avatar>
          </a>
        </div>
        <div class="m-2">
          <a href="https://lelang.shf.co.id" target="_blank">
            <b-avatar
              style="background-color: #418ebe"
              text="EL"
              rounded
              title="AUCTION"
              ><i class="fas fa-gavel"></i
            ></b-avatar>
          </a>
        </div>
        <div class="m-2">
          <a href="https://ereg.shf.co.id" target="_blank">
            <b-avatar
              style="background-color: #d03b3b"
              text="ER"
              rounded
              title="E-REG"
              ><i class="fas fa-book-open"></i
            ></b-avatar>
          </a>
        </div>
        <div class="m-2">
          <a href="#" style="cursor: default">
            <b-avatar variant="secondary" text="IP" rounded title="IT-REQ"
              ><i class="bx bxs-message-square-check"></i
            ></b-avatar>
          </a>
        </div>
      </div>
    </b-sidebar>
  </nav>
  <!-- End of Topbar -->
</template>
<script>
import { BIconGrid3x3GapFill } from "bootstrap-vue";

export default {
  props: ["userdata"],
  components: { BIconGrid3x3GapFill },
  data() {
    return {
      show: false,
      alertstatus: null,
      messagestatus: null,
      selectedLocale:
        this.userdata.config.locale == "id" ? "Indonesian" : "English",
      form: {},
      url_mark_read_notif: "notification.read",
      translations: this.$page.translations,
    };
  },
  mounted() {
    // this.notifications = [...this.notif.notification];
    // window.Echo.private(`App.User.${this.userinfo.id}`).notification(
    //   (notification) => {
    //     if (notification.message) {
    //       this.notif.unreadNotification++;
    //       this.notif.notification.unshift(notification);
    //     }
    //   }
    // );
  },
  methods: {
    changeLocale() {
      this.form.locale = this.selectedLocale == "Indonesian" ? "id" : "en";
      axios
        .put(route("update-locale", this.userdata.config.id_user), this.form)
        .then((response) => {
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
          }
          window.location.reload();
        });
    },
    preventDropdownClose(event) {
      event.stopPropagation();
    },
    onClickNotification(notification) {
      if (notification.data.file_url) {
            // Jika notifikasi adalah file download
            this.downloadFile(notification.data.file_url);
        } else {
            // Notifikasi lainnya
            this.getMarkReadNotif(notification.id).then(result => {
                if (!result.data.is_read) {
                    this.notif.unreadNotification--;
                    this.notif.notification = this.notif.notification.map(notif => {
                        if (notif.id === notification.id) {
                            notif.read_at = moment().format();
                        }
                        return notif;
                    });
                }
            });
            this.$inertia.replace(notification.data.url);
        }
    },

    getMarkReadNotif: async function (id) {
      return axios.get(route(this.url_mark_read_notif, id)); //TODO: mark read notification
    },

    downloadFile(fileUrl) {
        const link = document.createElement('a');
        link.href = fileUrl;
        link.setAttribute('download', 'Exported_File.xlsx');
        document.body.appendChild(link);
        link.click();
    },
  },
};
</script>
