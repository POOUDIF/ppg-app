<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations.sidebar_user.dashboard }}
      </h1>
    </div>
    <div v-if="dataMaintenances">
      <b-alert
        class="d-flex align-item-center"
        v-for="item in dataMaintenances"
        :key="item.id"
        :variant="item.type"
        show
      >
        <h2 class="alert-heading my-auto d-none d-md-inline">
          <i
            v-if="item.type == 'warning'"
            class="fas fa-exclamation-triangle"
          ></i>
          <i v-if="item.type == 'danger'" class="fas fa-times"></i>
          <i v-if="item.type == 'info'" class="fas fa-info-circle"></i>
          <i v-if="item.type == 'success'" class="far fa-check-circle"></i>
          <i v-if="item.type == 'primary'" class="fas fa-info-circle"></i>
          <i v-if="item.type == 'secondary'" class="fas fa-info-circle"></i>
        </h2>
        <div class="ml-md-4 my-auto" v-html="item.msg"></div>
      </b-alert>
    </div>
    <b-jumbotron bg-variant="primary" text-variant="white">
      <template v-if="isMobileDevice()" #header>
        <h3>
          {{ translations_dashboard.hello.replace(":name", userinfo.name) }}
        </h3>
        <hr />
      </template>
      <template v-else #header>{{
        translations_dashboard.hello.replace(":name", userinfo.name)
      }}</template>

      <template #lead> {{ translations_dashboard.welcome }} </template>

      <div class="card">
        <div class="card-body p-4">
          <b-row>
            <b-col lg="8" sm class="text-primary">
              <b-card class="border-0 h-100" no-body>
                <b-card-body>
                  <!-- <hr class="my-4 d-none d-sm-block" /> -->
                  <h2 class="display-2 mt-4">
                    <strong>{{ time }}</strong>
                  </h2>
                  <h4 v-if="is_offday || form.working_hour == null">
                    {{ is_offday ? is_offday.event : "-" }}
                  </h4>
                  <h4 class="text-danger" v-if="is_overtime">
                    {{ translations.sidebar_user.overtime }}
                  </h4>
                  <p class="text-muted mb-4">{{ date }}</p>
                  <!-- <hr class="my-4 d-none d-sm-block" /> -->
                </b-card-body>
              </b-card>
            </b-col>
            <b-col lg="4" sm class="text-dark">
              <b-col v-if="isEnableBtnCheckAttendance">
                <table class="table table-bordered mt-4">
                  <tbody>
                    <tr
                      v-for="(item, index) in dataWorkingHours"
                      :key="index"
                      v-if="form.working_hour === item.id"
                    >
                      <td
                        scope="col"
                        :class="
                          form.working_hour === item.id &&
                          'font-weight-bold text-primary'
                        "
                      >
                        {{ item.name }}
                      </td>
                      <td
                        scope="col"
                        :class="
                          form.working_hour === item.id &&
                          'font-weight-bold text-primary'
                        "
                      >
                        {{ item.time_in }} - {{ item.time_out }}
                      </td>
                    </tr>
                  </tbody>
                </table>
                <p
                  v-if="presentToday.check_in && !presentToday.check_out"
                  class="text-muted mb-4"
                >
                  {{ translations_dashboard.not_checkout }}
                </p>
                <b-row
                  v-if="presentToday.check_in || presentToday.check_out"
                  class="pb-4"
                >
                  <b-col cols="6">
                    <div class="rounded border border-primary p-2">
                      <h5>
                        <strong>{{ presentToday.check_in }}</strong>
                      </h5>
                      <p class="text-muted mb-0">Check In</p>
                    </div>
                  </b-col>
                  <b-col cols="6">
                    <div class="rounded border border-primary p-2">
                      <h5>
                        <strong>{{ presentToday.check_out || "-" }}</strong>
                      </h5>
                      <p class="text-muted mb-0">Check Out</p>
                    </div>
                  </b-col>
                </b-row>
                <div
                  v-if="
                    !myLocation.id_ref_branch_location &&
                    (!presentToday.check_in || !presentToday.check_out)
                  "
                >
                  <b-overlay
                    :show="submitState"
                    opacity="0.6"
                    spinner-small
                    spinner-variant="primary"
                  >
                    <b-button
                      variant="primary"
                      block
                      pill
                      v-b-modal.modal-camera-presence
                      class="mb-2"
                      >{{ !presentToday.check_in ? "CHECK IN" : "CHECK OUT" }}
                      <i class="fas fa-camera"></i
                    ></b-button>
                  </b-overlay>
                  <p class="text-danger text-center">
                    {{
                      translations_dashboard.outside_office.replace(
                        ":attendancelocationradius",
                        this.attendancelocationradius
                      )
                    }}
                  </p>
                </div>
                <div v-else>
                  <b-overlay
                    v-if="!presentToday.check_in || !presentToday.check_out"
                    :show="submitState"
                    opacity="0.6"
                    spinner-small
                    spinner-variant="primary"
                  >
                    <b-button
                      block
                      pill
                      variant="primary"
                      :disabled="presentToday.check_in && !openCheckout"
                      @click="
                        !presentToday.check_in
                          ? actionCheckIn()
                          : actionCheckOut()
                      "
                      >{{
                        !presentToday.check_in ? "CHECK IN" : "CHECK OUT"
                      }}</b-button
                    >
                  </b-overlay>
                </div>
              </b-col>
              <b-card v-else class="border-0 h-100" no-body>
                <b-card-body class="text-center d-flex align-items-center">
                  <b-col>
                    <b-alert
                      v-if="$_.isEmpty(myLocation)"
                      variant="danger"
                      show
                      >{{ translations_dashboard.permission_loc }}</b-alert
                    >
                    <div v-else>
                      <b-alert
                        show
                        variant="info"
                        v-if="labelDevice"
                        v-html="labelDevice"
                      >
                      </b-alert>
                      <span v-else>
                        <blockquote>
                          "Invest in your work life balance. Time with friends
                          and family is as important as times at work. Getting
                          that out of balance is a path toward unhappiness."
                        </blockquote>
                        <p>- Stephen Gillett -</p>
                      </span>
                    </div>
                  </b-col>
                </b-card-body>
              </b-card>
            </b-col>
          </b-row>
        </div>
      </div>
    </b-jumbotron>
    <b-row v-if="active_warning_letter">
      <b-col class="mb-4">
        <b-alert show variant="warning">
          <h4 class="alert-heading">Perhatian!</h4>
          <hr />
          <p>
            Bapak/Ibu <b>{{ userinfo.employee.fullname }}</b
            >. saat ini anda sedang berada dalam masa
            <b>{{ active_warning_letter.warning_letter_category.name }}</b> yang
            berlaku dari tanggal
            {{ active_warning_letter.active_from | moment("DD/MM/YYYY") }}
            sampai dengan
            {{ active_warning_letter.active_until | moment("DD/MM/YYYY") }} .
            Dimohon untuk dapat menjadi perhatian terkait dengan penggunaan HRIS
            untuk mengisi kehadiran masuk dan keluar, pengajuan izin, serta
            cuti. Terima kasih
          </p>
          <hr />
          <inertia-link :href="route('profile.warning-letter.index-employee')">
            Detail Surat
          </inertia-link>
        </b-alert>
      </b-col>
    </b-row>
    <div class="row">
      <b-col class="mb-4">
        <b-card>
          <template #header>
            <h6 class="m-0 font-weight-bold text-primary">
              {{ translations_dashboard.attendance_summary }}
            </h6>
          </template>
          <div class="row">
            <div class="col-12 table-responsive">
              <!-- table news -->
              <table class="table mt-4">
                <thead>
                  <tr>
                    <th scope="col">
                      {{ translations_dashboard.attendance_date }}
                    </th>
                    <th scope="col">{{ translations_dashboard.time_in }}</th>
                    <th scope="col">{{ translations_dashboard.time_out }}</th>
                    <th scope="col">{{ translations_dashboard.desc }}</th>
                    <th scope="col">{{ translations_dashboard.come_late }}</th>
                    <th scope="col">{{ translations_dashboard.early_out }}</th>
                    <th scope="col">
                      {{ translations.sidebar_user.overtime }}
                    </th>
                    <th scope="col">
                      {{ translations_dashboard.sub_leave_permit }}
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="item in dataAttendances" :key="item.id">
                    <td>
                      {{ item.attendance_date | moment("dddd, MMMM Do YYYY") }}
                    </td>
                    <td>
                      {{
                        item.req_update_attendance &&
                        item.req_update_attendance.status == "approve" &&
                        item.req_update_attendance.is_active == true
                          ? item.req_update_attendance.check_in
                          : item.check_in || "-"
                      }}
                    </td>
                    <td>
                      {{
                        item.req_update_attendance &&
                        item.req_update_attendance.status == "approve" &&
                        item.req_update_attendance.is_active == true
                          ? item.req_update_attendance.check_out
                          : item.check_out || "-"
                      }}
                    </td>
                    <td :class="!item.flag ? '' : 'bg-dark text-white'">
                      <b-badge
                        variant="success"
                        v-if="
                          item.req_update_attendance &&
                          item.req_update_attendance.status == 'approve' &&
                          item.req_update_attendance.is_active == true
                        "
                      >
                        {{ translations.sidebar_user.attendance_update }}
                      </b-badge>
                      <span v-else>
                        {{ item.description || "-" }}
                      </span>
                    </td>
                    <td>
                      <span
                        v-if="
                          item.req_update_attendance &&
                          item.req_update_attendance.status == 'approve' &&
                          item.req_update_attendance.is_active == true &&
                          item.req_update_attendance.late_in
                        "
                        class="text-danger"
                      >
                        {{ formatMinute(item.req_update_attendance.late_in) }}
                      </span>
                      <span
                        v-else-if="!item.req_update_attendance && item.late_in"
                        class="text-danger"
                      >
                        {{ formatMinute(item.late_in) }}
                      </span>
                      <span v-else>-</span>
                    </td>
                    <td>
                      <span
                        v-if="
                          item.req_update_attendance &&
                          item.req_update_attendance.status == 'approve' &&
                          item.req_update_attendance.is_active == true &&
                          item.req_update_attendance.early_out
                        "
                        class="text-danger"
                      >
                        {{ formatMinute(item.req_update_attendance.early_out) }}
                      </span>
                      <span
                        v-else-if="
                          !item.req_update_attendance && item.early_out
                        "
                        class="text-danger"
                      >
                        {{ formatMinute(item.early_out) }}
                      </span>
                      <span v-else>-</span>
                    </td>
                    <td>
                      <span
                        v-if="
                          item.req_update_attendance &&
                          item.req_update_attendance.status == 'approve' &&
                          item.req_update_attendance.is_active == true &&
                          item.req_update_attendance.overtime
                        "
                        class="text-success"
                      >
                        {{ formatMinute(item.req_update_attendance.overtime) }}
                        <!-- <span v-if="item.working_hour" class="text-success">
                              {{
                                $moment(
                                  item.req_update_attendance.check_out,
                                  "H:m"
                                ).diff(
                                  $moment(item.working_hour.time_out, "H:m"),
                                  "minutes"
                                ) + " Minutes"
                              }}
                            </span> -->
                      </span>
                      <span
                        v-else-if="!item.req_update_attendance && item.overtime"
                        class="text-success"
                      >
                        {{ formatMinute(item.overtime) }}
                      </span>
                      <span v-else>-</span>
                    </td>
                    <td>
                      <span v-if="item.submission" class="text-primary">
                        <inertia-link
                          v-if="item.submission.dleave"
                          :href="
                            route('leave.status.preview', item.submission.id)
                          "
                        >
                          {{ item.submission.dleave.code }}
                        </inertia-link>
                        <inertia-link
                          v-if="item.submission.dpermit"
                          :href="route('permit.preview', item.submission.id)"
                        >
                          {{ item.submission.dpermit.code }}
                        </inertia-link>
                        <inertia-link
                          v-if="item.submission.dovertime"
                          :href="route('overtime.preview', item.submission.id)"
                        >
                          {{ item.submission.dovertime.code }}
                        </inertia-link>
                      </span>
                      <span v-else>-</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </b-card>
      </b-col>
      <modal-web-cam @onCheckSelfie="onCheckSelfie" />
      <!-- <modal-web-cam
        :visitorId="getvisitorData"
        @onCheckSelfie="onCheckSelfie"
      /> -->
    </div>
    <b-modal
      v-if="can.view_list_random && dataRandomAttendances"
      ref="modal-random-attendance"
      title="Random Attendance"
      header-text-variant="primary"
      size="xl"
      centered
      hide-footer
      no-close-on-backdrop
    >
      <b-card-text>
        <div class="table-responsive">
          <!-- table news -->
          <table class="table mt-4">
            <thead>
              <tr>
                <th scope="col">{{ translations_dashboard.employee }}</th>
                <th scope="col">
                  {{ translations_dashboard.attendance_date }}
                </th>
                <th scope="col">{{ translations_dashboard.time_in }}</th>
                <th scope="col">{{ translations_dashboard.time_out }}</th>
                <th scope="col">{{ translations_dashboard.desc }}</th>
                <th scope="col">{{ translations_dashboard.come_late }}</th>
                <th scope="col">{{ translations_dashboard.early_out }}</th>
                <th scope="col">
                  {{ translations_dashboard.sub_leave_permit }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in dataRandomAttendances" :key="item.id">
                <td>{{ item.employee.fullname }}</td>
                <td>
                  {{ item.attendance_date | moment("dddd, MMMM Do YYYY") }}
                </td>
                <td>
                  {{ item.check_in || "-" }}
                </td>
                <td>
                  {{ item.check_out || "-" }}
                </td>
                <td :class="!item.flag ? '' : 'bg-dark text-white'">
                  {{ item.description }}
                </td>
                <td>
                  <span v-if="item.late_in" class="text-danger">
                    {{ item.late_in }}
                  </span>
                  <span v-else>-</span>
                </td>
                <td>
                  <span v-if="item.early_out" class="text-danger">
                    {{ item.early_out }}
                  </span>
                  <span v-else>-</span>
                </td>
                <td>
                  <span v-if="item.submission" class="text-primary">
                    <inertia-link
                      v-if="item.submission.dleave"
                      :href="route('leave.status.preview', item.submission.id)"
                    >
                      {{ item.submission.dleave.code }}
                    </inertia-link>
                    <inertia-link
                      v-if="item.submission.dpermit"
                      :href="route('permit.preview', item.submission.id)"
                    >
                      {{ item.submission.dpermit.code }}
                    </inertia-link>
                  </span>
                  <span v-else>-</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </b-card-text>
    </b-modal>
  </layout>
</template>

<script>
import ModalWebCam from "@/components/ModalWebCam";
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import { Timeline, TimelineItem, TimelineTitle } from "vue-cute-timeline";
import FingerprintJS from "@fingerprintjs/fingerprintjs";
import { ClientJS } from "clientjs";
import moment from "moment";
import { browserFingerprint } from "@/Helpers/BrowserFingerprint";

export default {
  metaInfo: { title: "Dashboard" },
  data() {
    return {
      time: moment().format("LT"),
      interval: null,
      date: moment().format("LL"),
      submitState: false,
      form: {
        attendance_date: this.presentToday.attendance_date,
        working_hour: null,
      },
      userfingerprint: null,
      myLocation: {},
      attendancelocationradius: 0, //distance in meter
      openCheckout: false,
      isEnableBtnCheckAttendance: false,
      labelDevice: "",
    };
  },
  methods: {
    formatMinute(time) {
      return time > 2 ? time + " Minutes" : time + " Minute";
    },
    onCheckSelfie(img) {
      !this.presentToday.check_in
        ? this.actionCheckIn(img)
        : this.actionCheckOut(img);
    },
    async actionCheckIn(img = "") {
      this.submitState = true;
      const visitorId = this.userfingerprint;
      const form = {
        ...this.form,
        ...{ visitorId, ...this.myLocation, img },
      };
      await axios
        .post(this.route("profile.attendance.check-in"), form)
        .then((response) => {
          this.$inertia.replace(route("dashboard")).then(() => {
            this.$page.flash.success = response.data.success;
            if (response.data.error) {
              this.modalError(response.data.error);
            }
            // this.$page.flash.danger = response.data.error;
            this.submitState = false;
          });
        })
        .catch((error) => {
          console.error("There was an error!", error);
          this.submitState = false;
        });
      // this.$inertia
      //   .post(this.route("profile.attendance.check-in"), this.form)
      //   .then(() => (this.submitState = false));
    },
    async actionCheckOut(img = "") {
      console.log(img);
      this.submitState = true;
      const visitorId = this.userfingerprint;
      const form = {
        ...this.form,
        ...{ visitorId, ...this.myLocation, img },
      };
      await axios
        .post(this.route("profile.attendance.check-out"), form)
        .then((response) => {
          this.$inertia.replace(route("dashboard")).then(() => {
            this.$page.flash.success = response.data.success;
            if (response.data.error) {
              this.modalError(response.data.error);
            }
            // this.$page.flash.danger = response.data.error;
          });
        })
        .catch((error) => {
          console.error("There was an error!", error);
        })
        .then(() => (this.submitState = false));
    },
    getvisitorData() {
      let cookiesName = "fingerprintId-" + this.userinfo.id_employee;
      let visitorId = this.$cookies.get(cookiesName);
      const windowBrowser = window;
      const gl = document.createElement("canvas").getContext("webgl");
      if (!visitorId) {
        try {
          let fingerprintDb = null;
          let fingerprintId = null;
          let checkedDevice = false;

          for (const deviceFp of this.devices) {
            if (deviceFp.is_used) {
              fingerprintDb = deviceFp.fingerprint_id;
              fingerprintId = browserFingerprint(
                windowBrowser,
                deviceFp,
                gl,
                this.userinfo.email
              );

              if (fingerprintDb === fingerprintId) {
                checkedDevice = true;
                visitorId = fingerprintDb;
                this.$cookies.set(cookiesName, visitorId);
                return visitorId;
              }
            }
          }

          if (!checkedDevice) {
            const deviceAvail = this.devices.find((device) => {
              if (!device.is_used) {
                return device;
              }
            });

            if (deviceAvail) {
              visitorId = browserFingerprint(
                windowBrowser,
                deviceAvail,
                gl,
                this.userinfo.email
              );
              let userAgent = window.navigator.userAgent;
              axios
                .put(route("device-update", deviceAvail.token), {
                  visitorId,
                  userAgent,
                })
                .then((response) => {
                  //   console.log("res = ", response);
                })
                .catch((error) => {
                  console.log(error);
                });
            } else {
              return null;
            }
          }
          this.$cookies.set(cookiesName, visitorId);
        } catch (error) {
          console.error(error);
        }
        // const visitor = await this.$fpjs.getVisitorData({
        //   extendedResult: false
        // });
        // save to ls & cookies
      }
      return visitorId;
    },
    async getLocation() {
      return await this.$getLocation({
        enableHighAccuracy: true,
      });
    },
    async getIpAddress() {
      let response = await fetch("https://ipapi.co/json/");
      return await response.json();
    },
    modalError(message) {
      this.$bvModal
        .msgBoxOk(message, {
          title: "Error Check",
          size: "sm",
          buttonSize: "sm",
          okVariant: "danger",
          centered: true,
        })
        .then((value) => {
          this.boxTwo = value;
        })
        .catch((err) => {
          // An error occurred
        });
    },

    randomAttendance() {
      if (this.$cookies.isKey("opened_popup_attendace")) return;

      if (
        moment().diff(
          moment().set({
            hour: _.random(9),
            minute: _.random(10),
            second: _.random(10),
          })
        ) > 0
      ) {
        this.$refs["modal-random-attendance"].show();
        this.$cookies.set(
          "opened_popup_attendace",
          true,
          moment().set({ hour: 23, minute: 59, second: 59 }).toDate()
        );
      }
    },
    async doCheckActionAttendance() {
      if (this.devices) {
        try {
          const fingerprintId = this.userfingerprint;
          if (fingerprintId) {
            // this.isEnableBtnCheckAttendance =
            //   !this.is_offday && this.form.working_hour;
            this.isEnableBtnCheckAttendance = true;
            // this.isEnableBtnCheckAttendance = this.form.working_hour;

            if (this.is_overtime)
              this.isEnableBtnCheckAttendance = this.is_overtime;
            this.labelDevice = "";
          } else {
            this.isEnableBtnCheckAttendance = false;
            this.labelDevice = `Device has reached its limit, please contact the admin to remove the unused device.`;
          }
        } catch (error) {}
      } else {
        this.isEnableBtnCheckAttendance = false;
        this.labelDevice = `Device has reached its limit, please contact the admin to remove the unused device.`;
      }
    },
  },
  beforeDestroy() {
    // prevent memory leak
    clearInterval(this.interval);
  },
  mounted() {
    this.attendancelocationradius =
      this.$page.appconfig.attendance_location_radius;
    Promise.all([this.getLocation(), this.getIpAddress()]).then((results) => {
      const { lat, lng } = results[0];
      const { ip } = results[1];
      // cek radius
      const findLocation = this.locations.find((location) => {
        return (
          location.ip == ip &&
          this.calcCrow(lat, lng, location.lat, location.lng) <
            this.attendancelocationradius
        );
      });
      this.myLocation = {
        id_ref_branch_location: findLocation ? findLocation.id : null,
        lat,
        lng,
      };

      this.form.working_hour = this.findWh({
        workingHours: this.dataWorkingHours,
        day: moment().day(),
        id_position: this.$page.userinfo.employee.position_now.id_position,
        id_department:
          this.$page.userinfo.employee.position_now.position.id_department,
        id_branch: this.$page.userinfo.employee.position_now.id_branch,
      });

      this.form.type_attendance = this.presentToday.id_type;
      this.userfingerprint = this.getvisitorData();
      this.doCheckActionAttendance();
    });

    const limitOpenCheckout = 5;
    const checkInToday = this.presentToday.check_in
      ? moment(
          `${this.presentToday.attendance_date} ${this.presentToday.check_in}`
        ).add(limitOpenCheckout, "m")
      : this.presentToday.check_in;

    this.interval = setInterval(() => {
      this.time = moment().format("LT");

      this.openCheckout =
        moment().diff(checkInToday, "minutes") > limitOpenCheckout ?? false;
      // console.log(moment().diff(checkInToday, "minutes"), 1);
    }, 1000);
    // ch

    // if (this.presentToday) {
    //   this.form.working_hour = this.presentToday.id_ref_working_hour;

    //   if (this.presentToday.id_ref_working_hour) {
    //     // const workinghour = this.dataWorkingHours.find(
    //     //   (item) => item.id == this.presentToday.id_ref_working_hour
    //     // );
    //   }
    // }

    if (this.can.view_list_random) {
      this.randomAttendance();
    }
    // Set the locale to Indonesian
    moment.locale(this.userinfo.config.locale);
  },
  components: {
    Layout,
    Timeline,
    TimelineItem,
    TimelineTitle,
    FlashMsg,
    ModalWebCam,
  },
  props: [
    "meta",
    "dataMaintenances",
    "dataAttendances",
    "dataRandomAttendances",
    "userinfo",
    "dataWorkingHours",
    "errors",
    "presentToday",
    "is_offday",
    "locations",
    "is_overtime",
    "can",
    "devices",
    "translations",
    "translations_dashboard",
    "active_warning_letter",
  ],
};
</script>
