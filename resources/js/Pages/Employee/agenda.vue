<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations_agenda.agenda + " " + translations_agenda.employee }}
      </h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card>
          <!-- <keep-alive> -->
          <!-- <b-button
            pill
            variant="info"
            class="mb-4"
            v-b-modal.modal-form-employee-agenda
            @click="itemClicked = {}"
            v-if="type === 'owner'"
            :disabled="isAvail"
          > -->
          <b-button
            pill
            variant="info"
            class="mb-4"
            @click="onCreateTodayAgenda(userinfo.id_employee)"
            v-if="type === 'owner' && isAvail"
          >
            <i class="fa-solid fa-plus"></i>
            Create Today's Agenda {{ todayDate | moment("dddd, MMMM Do YYYY") }}
          </b-button>

          <div
            :class="isMobileDevice() ? 'row mb-3 mt-2' : 'row ml-2 mb-3 mt-2'"
          >
            <div class="col-lg-3 col-xs-12 mx-2">
              <search v-model="form.search" @reset="reset" />
            </div>

            <div class="col-lg-3 col-xs-12">
              <date-picker
                v-model="form.searchDate"
                type="date"
                valueType="YYYY-MM-DD"
                range
                :placeholder="translations_agenda.filter_date"
                :clearable="true"
                style="width: 100%"
              ></date-picker>
            </div>
          </div>

          <b-overlay
            :show="submitState"
            opacity="0.6"
            spinner-small
            spinner-variant="primary"
          >
            <div>
              <b-table
                :items="employeeAgendas.data"
                :fields="fields"
                striped
                responsive="sm"
                head-variant="dark"
              >
                <template #cell(agenda_date)="row">
                  {{ row.item.agenda_date | moment("dddd, MMMM Do YYYY") }}
                  <b-badge v-if="row.item.time_out" variant="success">{{
                    translations_agenda.done
                  }}</b-badge>
                </template>

                <template #cell(show_details)="row">
                  <b-button
                    size="sm"
                    @click="row.toggleDetails"
                    variant="success"
                    class="position-relative"
                  >
                    {{
                      row.detailsShowing
                        ? translations_agenda.hide_details
                        : translations_agenda.show_details
                    }}
                    <!-- Red dot indicator if any sub-agenda has a latest comment not from the current user -->
                    <span
                      v-if="hasUnseenComments(row.item.sub_agenda)"
                      class="badge badge-danger badge-dot position-absolute"
                      style="top: 0; right: 0"
                    ></span>
                  </b-button>
                </template>

                <template #row-details="row">
                  <b-card>
                    <b-button
                      pill
                      variant="info"
                      class="mb-4"
                      @click="createSubAgenda(row.item.id)"
                      v-if="
                        type === 'owner' &&
                        row.item.agenda_date == todayDate &&
                        (row.item.sub_agenda == 0 || isAvailCreateSub)
                      "
                      >Create New Task</b-button
                    >
                    <b-table
                      :items="row.item.sub_agenda"
                      :fields="sub_fields"
                      responsive="sm"
                      head-variant="dark"
                    >
                      <template
                        #cell(actions)="row"
                        v-if="
                          type === 'owner' &&
                          checkAgendaDate(row.item.created_at)
                        "
                      >
                        <b-button-group size="sm">
                          <b-button
                            v-b-modal.modal-form-employee-agenda
                            @click="
                              (itemClicked = row.item),
                                (idAgenda = row.item.id_emp_agenda)
                            "
                            variant="primary"
                            ><i class="fa fa-edit" aria-hidden="true"></i
                          ></b-button>
                          <b-button
                            href="#"
                            variant="danger"
                            @click="showMsgBoxDelete(row.item.id)"
                            v-if="row.item.time_in == null"
                            ><i class="fa fa-trash-alt" aria-hidden="true"></i
                          ></b-button>
                        </b-button-group>
                      </template>
                      <template #cell(show_details_task)="row">
                        <!-- <b-button-group size="sm" vertical> -->
                        <b-button
                          @click="row.toggleDetails()"
                          size="sm"
                          variant="success"
                        >
                          {{
                            row.detailsShowing
                              ? translations_agenda.hide_details
                              : translations_agenda.show_details
                          }}
                        </b-button>
                        <br />
                        <b-button
                          :href="route(__detail, row.item.id)"
                          size="sm"
                          variant="info"
                          class="mt-2 position-relative"
                        >
                          View Comments
                       
                          <span
                            v-if="
                              row.item.latest_comment &&
                              row.item.latest_comment.id_employee !==
                                userinfo.id_employee
                            "
                            class="badge badge-danger badge-dot position-absolute"
                            style="top: 0; right: 0"
                          ></span
                        ></b-button>
                        <!-- </b-button-group> -->
                      </template>
                      <template #cell(title)="row">
                        <h4>
                          <b-badge variant="primary">{{
                            row.item.title
                          }}</b-badge>
                          <b-badge v-if="row.item.time_out" variant="success">{{
                            translations_agenda.done
                          }}</b-badge>
                        </h4>
                      </template>
                      <template #row-details="row">
                        <b-card>
                          <b-list-group flush>
                            <b-list-group-item class="px-1">
                              <!-- <i class="fa fa-list-alt" aria-hidden="true"></i> -->
                              <p class="font-weight-bold">
                                {{ translations_agenda.desc }} :
                                {{ row.item.description }}
                              </p>
                            </b-list-group-item>

                            <b-list-group-item>
                              <b-row>
                                <!-- <b-col cols="6" md="auto"> -->
                                <!-- <i
                                    class="fa fa-clock-o mb-3"
                                    aria-hidden="true"
                                  ></i> -->
                                {{ translations_agenda.check_in }} :
                                {{
                                  row.item.time_in
                                    | moment("DD/MM/YYYY, hh:mm a")
                                }}
                                <br />
                                <b-row
                                  v-if="row.item.lat_in && row.item.lng_in"
                                >
                                  <b-col class="d-flex justify-content-end">
                                    <iframe
                                      width="150px"
                                      height="150px"
                                      frameborder="0"
                                      scrolling="yes"
                                      :src="`https://maps.google.com/maps?q=${row.item.lat_in},${row.item.lng_in}&hl=id&z=15&amp;output=embed`"
                                    >
                                    </iframe>
                                  </b-col>

                                  <b-col>
                                    <b-card-body v-if="row.item.file_in">
                                      <img
                                        :id="'popover-file-in-' + row.item.id"
                                        v-if="row.item.file_in"
                                        :src="
                                          row.item.file_in
                                            ? row.item.file_in.length > 100
                                              ? row.item.file_in
                                              : route(
                                                  'download.agenda-checkInOut',
                                                  {
                                                    name: row.item.file_in,
                                                    employeeAgenda:
                                                      row.item.id_emp_agenda,
                                                  }
                                                )
                                            : ''
                                        "
                                        alt="image check in"
                                        width="200px"
                                        class="img-thumbnail"
                                      />
                                      <b-popover
                                        v-if="row.item.file_in"
                                        :target="
                                          'popover-file-in-' + row.item.id
                                        "
                                        triggers="hover"
                                      >
                                        <img
                                          v-if="row.item.file_in"
                                          :src="
                                            row.item.file_in
                                              ? row.item.file_in.length > 100
                                                ? row.item.file_in
                                                : route(
                                                    'download.agenda-checkInOut',
                                                    {
                                                      name: row.item.file_in,
                                                      employeeAgenda:
                                                        row.item.id_emp_agenda,
                                                    }
                                                  )
                                              : ''
                                          "
                                          alt="image check in"
                                          width="300px"
                                          class="img-thumbnail"
                                        />
                                      </b-popover>
                                    </b-card-body>
                                  </b-col>
                                </b-row>
                                <b-card-body class="text-center" v-else>
                                  <b-button
                                    v-if="
                                      type === 'owner' &&
                                      userinfo.roles == 'user' &&
                                      checkAgendaDate(row.item.created_at)
                                    "
                                    variant="primary"
                                    block
                                    pill
                                    v-b-modal.modal-camera-presence
                                    @click="itemAgenda = row.item"
                                    class="mb-2"
                                    >CHECK IN <i class="fas fa-camera"></i
                                  ></b-button>
                                  <b-button
                                    v-else
                                    variant="primary"
                                    block
                                    pill
                                    disabled
                                    class="mb-2"
                                    >{{ translations_agenda.empty }}
                                  </b-button>
                                </b-card-body>
                                <!-- </b-col> -->

                                <!-- <b-col cols="6" md="auto"> -->
                                <!-- <i
                                    class="fa fa-clock-o mb-3"
                                    aria-hidden="true"
                                  ></i> -->
                                {{ translations_agenda.check_out }} :
                                {{
                                  row.item.time_out
                                    | moment("DD/MM/YYYY, hh:mm a")
                                }}
                                <br />
                                <b-row
                                  v-if="row.item.lat_out && row.item.lng_out"
                                >
                                  <b-col class="d-flex justify-content-end">
                                    <iframe
                                      width="150px"
                                      height="150px"
                                      frameborder="0"
                                      scrolling="no"
                                      :src="`https://maps.google.com/maps?q=${row.item.lat_out},${row.item.lng_out}&hl=id&z=15&amp;output=embed`"
                                    >
                                    </iframe>
                                  </b-col>
                                  <b-col>
                                    <b-card-body v-if="row.item.file_out">
                                      <img
                                        :id="'popover-file-out-' + row.item.id"
                                        v-if="row.item.file_out"
                                        :src="
                                          row.item.file_out.length > 100
                                            ? row.item.file_out
                                            : route(
                                                'download.agenda-checkInOut',
                                                {
                                                  name: row.item.file_out,
                                                  employeeAgenda:
                                                    row.item.id_emp_agenda,
                                                }
                                              )
                                        "
                                        alt="image check out"
                                        width="200px"
                                        class="img-thumbnail"
                                      />
                                      <b-popover
                                        :target="
                                          'popover-file-out-' + row.item.id
                                        "
                                        triggers="hover"
                                      >
                                        <img
                                          v-if="row.item.file_out"
                                          :src="
                                            row.item.file_out.length > 100
                                              ? row.item.file_out
                                              : route(
                                                  'download.agenda-checkInOut',
                                                  {
                                                    name: row.item.file_out,
                                                    employeeAgenda:
                                                      row.item.id_emp_agenda,
                                                  }
                                                )
                                          "
                                          alt="image check out"
                                          width="300px"
                                          class="img-thumbnail"
                                        />
                                      </b-popover>
                                    </b-card-body>
                                  </b-col>
                                </b-row>
                                <b-card-body
                                  v-if="row.item.time_in && !row.item.time_out"
                                >
                                  <b-button
                                    v-if="
                                      type === 'owner' &&
                                      userinfo.roles == 'user' &&
                                      checkAgendaDate(row.item.created_at)
                                    "
                                    variant="primary"
                                    block
                                    pill
                                    v-b-modal.modal-camera-presence
                                    @click="itemAgenda = row.item"
                                    class="mb-2"
                                    >CHECK OUT <i class="fas fa-camera"></i
                                  ></b-button>
                                  <b-button
                                    v-else
                                    variant="primary"
                                    block
                                    pill
                                    disabled
                                    class="mb-2"
                                    >{{ translations_agenda.empty }}
                                  </b-button>
                                </b-card-body>
                                <!-- </b-col> -->
                              </b-row>
                            </b-list-group-item>
                          </b-list-group>
                        </b-card>
                      </template>
                    </b-table>

                    <b-button
                      size="sm"
                      @click="row.toggleDetails"
                      class="mt-2"
                      >{{ translations_agenda.hide_details }}</b-button
                    >
                  </b-card>
                </template>
              </b-table>
            </div>
          </b-overlay>
          <Pagination :links="employeeAgendas.links" />
        </b-card>
      </div>
    </div>

    <modal-form-agenda
      :indexSubAgenda="itemClicked"
      :errors="errors"
      :idAgenda="idAgenda"
      @handleHidden="handleHidden"
    />
    <modal-web-cam
      @onCheckSelfie="onCheckSelfie"
      type="agenda"
      :itemAgendaEmp="itemAgenda"
      :errorsModalCheckoutAgenda="errorsModalCheckout"
    />
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import Search from "@/components/Search";
import throttle from "lodash/throttle";
import pickBy from "lodash/pickBy";
import mapValues from "lodash/mapValues";
import ModalFormAgenda from "@/components/ModalFormAgenda";
import ModalWebCam from "@/components/ModalWebCam";

export default {
  props: [
    "breadcrumbItems",
    "userinfo",
    "employeeAgendas",
    "perPage",
    "filters",
    "errors",
    "type",
    "translations_agenda",
    "__detail",
  ],
  metaInfo: { title: "Agenda" },
  data() {
    return {
      isAvail: true,
      isAvailCreateSub: true,
      todayDate: moment().format("YYYY-MM-DD"),
      errorsModalCheckout: {},
      idAgenda: null,
      itemClicked: {},
      itemAgenda: {},
      myLocation: {},
      submitState: false,
      _showDetails: {},
      fields: ["agenda_date", "show_details"],
      sub_fields: ["title", "show_details_task", "actions"],
      form: {
        search: this.filters.search,
        searchDate: this.filters.searchDate,
      },
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    ModalFormAgenda,
    ModalWebCam,
  },
  beforeMount() {
    // this.setLsTabPermit();
    this.checkTodayAgenda();
  },
  mounted() {
    // this.sort = this.currentSort;
    // this.sortdir = this.currentSortDir;

    moment.locale(this.userinfo.config.locale);
    Promise.all([this.getLocation()])
      .then((results) => {
        const { lat, lng } = results[0];
        this.myLocation = { lat, lng };
      })
      .catch((err) => {
        console.warn("Geolocation gagal saat mount:", err);
      });
  },
  methods: {
    hasUnseenComments(subAgendas) {
      return subAgendas.some(
        (subAgenda) =>
          subAgenda.latest_comment &&
          subAgenda.latest_comment.id_employee !==
            this.userinfo.id_employee
      );
    },
    checkAgendaDate(date) {
      const agenda_date = moment(date).format("YYYY-MM-DD");
      return agenda_date === this.todayDate;
    },
    handleHidden() {
      this.idAgenda = null;
      this.itemClicked = {};
    },

    reset() {
      this.form = mapValues(this.form, () => null);
    },
    onCheckSelfie(img, itemAgendaEmp, formData) {
      !itemAgendaEmp.time_in
        ? this.actionCheckIn(img, itemAgendaEmp)
        : this.actionCheckOut(img, itemAgendaEmp, formData);
    },

    onCreateTodayAgenda(id_employee) {
      this.submitState = true;
      this.$inertia
        .post(route("agenda.store", id_employee), {
          agenda_date: moment().format("YYYY-MM-DD"),
        })
        .then(() => {
          this.submitState = false;
        });
    },

    createSubAgenda(id_agenda, subAgenda = {}) {
      this.idAgenda = id_agenda;
      this.itemClicked = subAgenda;
      this.$root.$emit(
        "bv::show::modal",
        "modal-form-employee-agenda",
        "#btnShow"
      );
    },

    updateSubAgenda(id_agenda, subAgenda) {
      this.idAgenda = id_agenda;
      this.itemClicked = subAgenda;
      this.$root.$emit(
        "bv::show::modal",
        "modal-form-employee-agenda",
        "#btnShow"
      );
    },

    checkTodayAgenda() {
      this.employeeAgendas.data.forEach((row) => {
        if (row.agenda_date === moment().format("YYYY-MM-DD")) {
          this.isAvail = false;
          row.sub_agenda.forEach((item) => {
            if (item.time_out == null) {
              this.isAvailCreateSub = false;
              return;
            }
          });
          return;
        }
      });
    },

    async getLocation() {
      return await this.$getLocation({
        enableHighAccuracy: true,
      });
    },
    async actionCheckIn(img = "", itemAgendaEmp) {
      this.submitState = true;

      // Jika lokasi belum tersedia, coba ambil ulang
      if (!this.myLocation.lat || !this.myLocation.lng) {
        try {
          const location = await this.getLocation();
          this.myLocation = { lat: location.lat, lng: location.lng };
        } catch (err) {
          this.submitState = false;
          alert(
            "Gagal mendapatkan lokasi. Pastikan izin lokasi (GPS) diaktifkan di browser Anda, lalu coba lagi."
          );
          return;
        }
      }

      const form = {
        lat: this.myLocation.lat,
        lng: this.myLocation.lng,
        img,
      };

      await axios
        .put(this.route("profile.agenda.check-in", itemAgendaEmp.id), form)
        .then((response) => {
          this.$inertia.replace(route("agenda.index")).then(() => {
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
    },
    async actionCheckOut(img = "", itemAgendaEmp, formData) {
      const description = formData.description;
      this.submitState = true;
      const form = {
        ...this.form,
        ...{ ...this.myLocation, img, description },
      };

      await axios
        .put(this.route("profile.agenda.check-out", itemAgendaEmp.id), form)
        .then((response) => {
          this.$inertia.replace(route("agenda.index")).then(() => {
            this.errorsModalCheckout = {};
            this.$page.flash.success = response.data.success;
            this.isAvailCreateSub = true;
            if (response.data.error) {
              this.modalError(response.data.error);
            }
            // this.$page.flash.danger = response.data.error;
          });
        })
        .catch((error) => {
          if (error.response) {
            this.errorsModalCheckout = { ...error.response.data.errors };
            // this.isModalFormBusy = false;
          }
        })
        .then(() => {
          this.submitState = false;
          this.checkTodayAgenda();
        });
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
    submitDelete(id) {
      this.$inertia.delete(route("agenda.sub-agenda.destroy", id));
    },
    showMsgBoxDelete: function (id) {
      this.$bvModal
        .msgBoxConfirm(this.translations_agenda.msg_delete_agenda, {
          title: "Please Confirm",
          size: "sm",
          buttonSize: "sm",
          okVariant: "danger",
          okTitle: this.translations_agenda.yes,
          cancelTitle: this.translations_agenda.no,
          footerClass: "p-2",
          hideHeaderClose: false,
          centered: true,
        })
        .then((value) => {
          value && this.submitDelete(id);
        })
        .catch((err) => {
          // An error occurred
        });
    },
  },
  watch: {
    form: {
      handler: throttle(function () {
        let query = this.form.search;
        let date = this.form.searchDate;
        this.$inertia.replace(
          this.route(
            this.__index,
            query
              ? { search: query, searchDate: date }
              : {
                  searchDate: date,
                  remember: "forget",
                }
          )
        );
      }, 150),
      deep: true,
    },
    "employeeAgendas.data": function () {
      this.checkTodayAgenda();
    },
  },
};
</script>
<style scoped>
.badge-dot {
  width: 10px;
  height: 10px;
  background-color: red;
  border-radius: 50%;
  display: inline-block;
}
</style>