<template>
  <Layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations_attendance.update_approval }}
      </h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <div>
          <b-card>
            <keep-alive>
              <div class="row">
                <div class="col-12">
                  <b-tabs
                    content-class="mt-3"
                    align="center"
                    v-model="tabIndex"
                    @activate-tab="activeTab"
                    small
                  >
                    <b-tab>
                      <template #title>
                        {{ translations_attendance.on_process }}
                        <b-badge v-if="counttab.submit > 0" variant="primary">{{
                          counttab.submit
                        }}</b-badge>
                      </template>
                    </b-tab>
                    <b-tab>
                      <template #title>
                        {{ translations_attendance.approved }}
                        <b-badge
                          v-if="counttab.approve > 0"
                          variant="primary"
                          >{{ counttab.approve }}</b-badge
                        >
                      </template>
                    </b-tab>
                    <b-tab>
                      <template #title>
                        {{ translations_attendance.rejected }}
                        <b-badge v-if="counttab.reject > 0" variant="primary">{{
                          counttab.reject
                        }}</b-badge>
                      </template>
                    </b-tab>
                  </b-tabs>
                  <div class="row"></div>
                  <div class="col-lg-3 col-xs-12 mt-3">
                    <search v-model="form.search" @reset="reset" />
                  </div>
                  <div>
                    <b-overlay
                      :show="isLoadApproval"
                      opacity="0.6"
                      spinner-small
                      spinner-variant="primary"
                    >
                      <b-button
                        variant="info"
                        @click="actionApproveAll(userinfo.id_branch)"
                        >{{ translations_attendance.approve_all }}
                        <i class="fa fa-check" aria-hidden="true"></i
                      ></b-button>
                    </b-overlay>
                  </div>
                  <div class="table-responsive">
                    <b-overlay
                      :show="isLoadApproval"
                      opacity="0.6"
                      spinner-small
                      spinner-variant="primary"
                    >
                      <table class="table mt-4">
                        <thead>
                          <tr>
                            <th scope="col">#</th>
                            <th scope="col" class="text-primary">
                              {{ translations_attendance.employee }}
                            </th>
                            <th scope="col" class="text-primary">
                              {{ translations_attendance.date }}
                            </th>
                            <th scope="col" class="text-primary">
                              {{ translations_attendance.time_in }}
                            </th>
                            <th scope="col" class="text-primary">
                              {{ translations_attendance.time_out }}
                            </th>
                            <th scope="col" class="text-primary">
                              {{ translations_attendance.desc }}
                            </th>
                            <th scope="col" class="text-primary">
                              {{ translations_attendance.attachment }}
                            </th>
                            <th v-if="tabIndex == 0">
                              {{ translations_attendance.action }}
                            </th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr
                            v-for="(item, index) in dataAttendances.data"
                            :key="item.id"
                          >
                            <th scope="row">
                              {{
                                (filters.page !== undefined
                                  ? filters.page - 1
                                  : 1 - 1) *
                                  perPage +
                                  index +
                                  1
                              }}
                            </th>
                            <td>
                              <inertia-link
                                :href="
                                  route(
                                    'employee.attendance.index',
                                    item.id_employee
                                  )
                                "
                              >
                                {{ item.employee.fullname }}
                              </inertia-link>
                            </td>
                            <td>
                              {{ item.attendance_date | moment("YYYY-MM-DD") }}
                            </td>
                            <td>
                              <b-badge variant="secondary">
                                <del>
                                  {{ item.check_in || "-" }}
                                </del>
                              </b-badge>
                              <i class="fa fa-arrow-right"></i>
                              <b-badge variant="success">
                                {{
                                  item.req_update_attendance.check_in
                                    | moment("HH:mm")
                                }}
                              </b-badge>
                            </td>
                            <td>
                              <b-badge variant="secondary">
                                <del>
                                  {{ item.check_out || "-" }}
                                </del>
                              </b-badge>
                              <i class="fa fa-arrow-right"></i>
                              <b-badge variant="success">
                                {{
                                  item.req_update_attendance.check_out
                                    | moment("HH:mm")
                                }}
                              </b-badge>
                            </td>
                            <td>
                              {{ item.req_update_attendance.description }}
                            </td>
                            <td>
                              <a
                                v-if="item.req_update_attendance.attachment"
                                :href="
                                  route('download.attendance-attachment', {
                                    name: item.req_update_attendance.attachment,
                                    employeeAttendance: item.id,
                                    id_subordinate: item.id_employee
                                  })
                                "
                                target="_blank"
                                rel="noopener noreferrer"
                              >
                                {{ item.req_update_attendance.attachment }}
                              </a>
                              <span v-else>-</span>
                            </td>
                            <td v-if="tabIndex == 0">
                              <b-button-group
                                v-if="
                                  item.req_update_attendance.is_active == null
                                "
                              >
                                <b-button
                                  @click="actionApprove(item.id)"
                                  variant="info"
                                  >{{
                                    translations_attendance.approve
                                  }}</b-button
                                >
                                <b-button
                                  @click="actionReject(item.id)"
                                  variant="warning"
                                  >{{
                                    translations_attendance.reject
                                  }}</b-button
                                >
                              </b-button-group>
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </b-overlay>
                  </div>
                  <Pagination
                    v-if="dataAttendances.links != undefined"
                    :links="dataAttendances.links"
                  />
                </div>
              </div>
            </keep-alive>
          </b-card>
        </div>
      </div>
    </div>
    <modal-form-approval
      :title="modalTitle"
      :caption="modalCaption"
      :variant="buttonClicked"
      :idItemClicked="idItemClicked"
      @handleOk="handleOk"
      @handleHidden="handleHidden"
    />
  </Layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import Search from "@/components/Search";
import { Timeline, TimelineItem, TimelineTitle } from "vue-cute-timeline";
import throttle from "lodash/throttle";
import mapValues from "lodash/mapValues";
import ModalFormApproval from "@/components/ModalFormApproval";

export default {
  props: [
    "meta",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "dataAttendances",
    "translations_attendance",
    "__approving",
    "__approvingall",
    "__detail",
    "__index",
    "perPage",
    "filters",
    "tab",
    "counttab"
  ],
  metaInfo: { title: "Attendance Update Approval" },
  data() {
    return {
      buttonClicked: "",
      isLoadApproval: false,
      idItemClicked: null,
      sort: null,
      sortdir: null,
      modalTitle: "",
      modalCaption: "",
      tabIndex: 0,
      form: {
        search: this.filters.search
      }
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    Timeline,
    TimelineItem,
    TimelineTitle,
    ModalFormApproval
  },
  beforeMount() {
    this.setLsTabLeave();
  },
  mounted() {},
  methods: {
    actionApprove(id) {
      this.buttonClicked = "approve";
      this.idItemClicked = id;
      this.modalTitle = this.translations_attendance.approval_form;
      this.modalCaption = this.translations_attendance.approve_caption;

      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    actionApproveAll(id_branch) {
      this.buttonClicked = "approve all";
      this.idItemClicked = id_branch;
      this.modalTitle = this.translations_attendance.approval_form;
      this.modalCaption = this.translations_attendance.app_all_capt;
      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    actionReject(id) {
      this.buttonClicked = "reject";
      this.idItemClicked = id;
      this.modalTitle = this.translations_attendance.reject_form;
      this.modalCaption = this.translations_attendance.reject_caption;

      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    handleHidden() {
      this.buttonClicked = "";
      this.idItemClicked = null;
      this.modalTitle = "";
      this.modalCaption = "";
    },
    handleOk(item) {
      if (item.variant == "approve all") {
        this.isLoadApproval = true;
        this.$inertia.post(route(this.__approvingall), item).then(() => {
          this.isLoadApproval = false;
          this.buttonClicked = "";
          this.idItemClicked = null;
          this.modalTitle = "";
          this.modalCaption = "";
        });
      } else {
        this.$inertia.put(route(this.__approving, item.id), item).then(() => {
          this.buttonClicked = "";
          this.idItemClicked = null;
          this.modalTitle = "";
          this.modalCaption = "";
        });
      }
    },
    actionSortClicked(objsort) {
      this.sort = "a." + objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let tab = this.tab[this.tabIndex];
      let query = search ? { ...objsort, search, tab } : { ...objsort, tab };
      this.$inertia.replace(
        this.route(this.__index, _.omitBy(query, _.isEmpty))
      );
    },
    submitDelete(id) {
      // this.$inertia.delete(route(this.__destroy, id));
    },
    showMsgBoxDelete: function(id) {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this reference approver.",
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: "YES",
            cancelTitle: "NO",
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true
          }
        )
        .then(value => {
          value && this.submitDelete(id);
        })
        .catch(err => {
          // An error occurred
        });
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    setLsTabLeave() {
      this.isLoadApproval = true;
      // this.Leave = { data: [], link: [] };
      if (this.$ls.get("tabIndexApprovalAttendanceUpdate")) {
        this.tabIndex = this.$ls.get("tabIndexApprovalAttendanceUpdate") - 1;
      }
      let query = this.form.search;
      let param = {
        search: query,
        tab: this.tab[this.tabIndex]
      };
      if (this.filters.page) {
        param.page = this.filters.page;
      }

      this.$inertia.replace(route(this.__index, param)).then(() => {
        // this.Leave = { ...this.dataLeave };
        this.isLoadApproval = false;
      });
    },
    activeTab(tabIndex) {
      this.tabIndex = tabIndex;
      this.isLoadApproval = true;
      this.$ls.set(
        "tabIndexApprovalAttendanceUpdate",
        this.tabIndex + 1,
        60 * 60 * 1000
      );
      let query = this.form.search;

      let param = {
        search: query,
        tab: this.tab[tabIndex]
      };
      if (this.filters.page) {
        param.page = this.filters.page;
      }
      this.$inertia.replace(route(this.__index, param)).then(() => {
        this.isLoadApproval = false;
      });
    }
  },
  watch: {
    form: {
      handler: throttle(function() {
        let query = this.form.search;
        this.$inertia.replace(
          this.route(
            this.__index,
            Object.keys(query).length
              ? { search: query, tab: this.tab[this.tabIndex] }
              : {
                  remember: "forget",
                  tab: this.tab[this.tabIndex]
                }
          )
        );
      }, 150),
      deep: true
    }
  }
};
</script>
