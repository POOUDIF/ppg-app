<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ title }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div :class="isMobileDevice() ? 'row ml-3 mr-3' : 'col-4'">
        <b-card
          :class="'mb-3 col-12 p-0'"
          :header="
            periodLeave(empLeaveQuota.start_date, empLeaveQuota.expired_date)
          "
          header-bg-variant="info"
          header-text-variant="white"
        >
          <keep-alive>
            <b-card-body class="p-0">
              <div class="row">
                <div :class="isMobileDevice() ? 'col-sm-6' : 'col-sm-12'">
                  <table class="table table-borderless">
                    <tbody>
                      <tr>
                        <th class="fit">
                          {{ translations_leave.annual_leave }}:
                          <b-badge
                            v-if="empLeaveQuota.is_special"
                            variant="primary"
                            >{{ translations_leave.special_leave }}</b-badge
                          >
                        </th>
                        <td class="text-center">
                          {{ remainAnnualQuotas }}
                        </td>
                      </tr>
                      <tr>
                        <th>{{ translations_leave.used_annual }}:</th>
                        <td class="text-center">
                          {{ used_annual_leave_now }}
                        </td>
                      </tr>
                      <tr>
                        <th>{{ translations_leave.cut_leave }}:</th>
                        <td class="text-center">
                          {{ used_cut_leave_annual_permit }}
                        </td>
                        <!-- <td class="text-center">
                          {{
                            used_cut_leave_annual_permit +
                            used_cut_leave_annual_attendance +
                            used_cut_leave_annual_in_row_attendance
                          }}
                        </td> -->
                      </tr>
                      <tr v-if="userinfo.employee.gender == 'P'">
                        <th>{{ translations_leave.used_maternity }}:</th>
                        <td class="text-center">
                          {{ used_maternity_leave_now }}
                        </td>
                      </tr>
                      <tr>
                        <th>{{ translations_leave.used_mass }}</th>
                        <td class="text-center">
                          {{ used_mass_leave }}
                        </td>
                      </tr>
                      <tr>
                        <th>{{ translations_leave.limit_leave }}</th>
                        <td class="text-center">
                          {{ appconfig.limit_leave }}
                        </td>
                      </tr>
                      <!-- <tr>
                        <th>Unpaid Leave {{ monthNow }}</th>
                        <td class="text-center">
                          {{
                            unpaid_leave_permit +
                            unpaid_leave_attendance +
                            unpaid_leave_in_row_attendance
                          }}
                        </td>
                      </tr> -->
                    </tbody>
                  </table>
                </div>

                <div :class="isMobileDevice() ? 'col-sm-6' : 'col-sm-12'">
                  <table class="table table-borderless">
                    <tbody>
                      <hr />
                      <tr>
                        <th>
                          {{ translations_leave.block_leave }}
                          <b-badge
                            v-if="
                              used_block_leave
                                ? used_block_leave.total > 0
                                : false
                            "
                            variant="success"
                            >{{ translations_leave.used }}</b-badge
                          >
                          <b-badge v-else variant="danger">{{
                            translations_leave.not_used
                          }}</b-badge>
                          <a
                            v-if="
                              empLeaveQuota.bl_quota -
                                used_unlock_block_leave_progress >
                                0 && used_block_leave
                                ? used_block_leave.total == 0
                                  ? true
                                  : false
                                : true
                            "
                            class="font-weight-light font-italic"
                            href="#"
                            v-b-modal.modal-form-unlock-block-leave
                            @click="blockLeave = null"
                            >{{ translations_leave.unlock }}
                            <i class="fa-solid fa-unlock-keyhole fa-xs"></i
                          ></a>
                        </th>
                        <td class="text-center">
                          {{ remainsBlockLeave }}
                        </td>
                      </tr>
                      <tr>
                        <td colspan="2">
                          <table class="table table-bordered">
                            <tbody>
                              <tr
                                v-for="(item, index) in dataUnlockBlockLeaves"
                                :key="index"
                              >
                                <td>
                                  <small>{{ item.title }}</small>
                                </td>
                                <td class="float-right">
                                  <small>
                                    <b-badge
                                      v-if="item.status == 'submit'"
                                      variant="info"
                                      >{{
                                        translations_leave.on_process
                                      }}</b-badge
                                    >
                                    <b-badge
                                      v-if="item.status == 'approve'"
                                      variant="success"
                                      >{{
                                        translations_leave.approved
                                      }}</b-badge
                                    >
                                    <b-badge
                                      v-if="item.status == 'reject'"
                                      variant="danger"
                                      >{{
                                        translations_leave.rejected
                                      }}</b-badge
                                    >
                                  </small>
                                </td>
                                <td>
                                  <b-dropdown variant="none" size="sm" no-caret>
                                    <template #button-content>
                                      <span class="fa-solid fa-ellipsis-v">
                                      </span>
                                    </template>
                                    <b-dropdown-item
                                      v-b-modal.modal-form-unlock-block-leave
                                      @click="blockLeave = item"
                                      >info</b-dropdown-item
                                    >
                                    <b-dropdown-item
                                      v-if="item.status == 'reject'"
                                      @click="
                                        showMsgBoxDelete(
                                          item.id_submission,
                                          'block_leave'
                                        )
                                      "
                                      >{{
                                        translations_leave.remove
                                      }}</b-dropdown-item
                                    >
                                  </b-dropdown>
                                </td>
                              </tr>
                            </tbody>
                          </table>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </b-card-body>
          </keep-alive>
        </b-card>
      </div>
      <div :class="isMobileDevice() ? 'col-12' : 'col-8'">
        <b-card>
          <keep-alive>
            <div class="row">
              <div class="col-12">
                <div class="row">
                  <div class="col-12" v-if="!disabledAdd">
                    <b-button
                      size="sm"
                      class="float-right"
                      v-b-modal.modal-form-employee-leave
                      variant="primary"
                      @click="leave = null"
                    >
                      <i class="fa fa-plus"></i>
                    </b-button>
                  </div>
                </div>
                <div class="col-lg-3 col-xs-12 mt-3">
                  <search v-model="form.search" @reset="reset" />
                </div>
                <!-- table news -->
                <div class="table-responsive">
                  <table class="table mt-4" v-if="!disabledAdd">
                    <thead>
                      <tr>
                        <th scope="col">#</th>
                        <th scope="col" class="text-primary">
                          {{ translations_leave.leave }}
                        </th>
                        <th scope="col" class="text-primary">
                          {{ translations_leave.leave_type }}
                        </th>
                        <th scope="col" class="text-primary">
                          {{ translations_leave.date }}
                        </th>
                        <th scope="col" class="text-primary">
                          {{ translations_leave.used_leave }}
                        </th>
                        <th scope="col">
                          <th-item-sort
                            :title="translations_leave.created_at"
                            itemkey="created_at"
                            :sort="sort"
                            :sortdir="sortdir"
                            @sort:clicked="actionSortClicked"
                          />
                        </th>
                        <th scope="col" class="text-primary">
                          {{ translations_leave.action }}
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(item, index) in dataLeavesEmp" :key="item.id">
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
                          {{ item.dleave.code }}
                        </td>
                        <td>
                          {{ item.dleave.ref_leave_type.name }}
                        </td>
                        <td>
                          {{ item.dleave.from | moment("dddd, MMMM Do YYYY") }}
                          -
                          {{ item.dleave.until | moment("dddd, MMMM Do YYYY") }}
                        </td>
                        <td>
                          {{ item.dleave.use }}
                        </td>
                        <td>
                          {{ item.created_at | moment("DD/MM/YYYY h:mm:ss a") }}
                        </td>
                        <td>
                          <div class="dropdown">
                            <b-button-group size="sm">
                              <b-button
                                v-b-modal.modal-form-employee-leave
                                variant="primary"
                                @click="leave = item"
                                ><i class="fa fa-edit" aria-hidden="true"></i
                              ></b-button>
                              <b-button
                                href="#"
                                variant="secondary"
                                @click="showMsgBoxPropose(item)"
                                ><i
                                  class="fa fa-paper-plane"
                                  aria-hidden="true"
                                ></i
                              ></b-button>
                              <b-button
                                href="#"
                                variant="danger"
                                @click="showMsgBoxDelete(item.id, 'leave')"
                                ><i
                                  class="fa fa-trash-alt"
                                  aria-hidden="true"
                                ></i
                              ></b-button>
                            </b-button-group>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                  <b-card-body v-else>
                    <strong>{{ translations_leave.msg_error }}</strong>
                  </b-card-body>
                </div>
                <Pagination :links="dataLeaves.links" />
              </div>
            </div>
          </keep-alive>
        </b-card>
      </div>
    </div>
    <modal-form-employee-leave
      :leave="leave"
      :createLeaveBOD="create_leave_bod"
      :dataLeaveTypes="dataLeaveTypes"
      :dataLeaveDate="dataLeaveDate"
      :dataPermitDate="dataPermitDate"
      :remainAnnualQuotas="remainAnnualQuotas"
      @onSuccess="handledOnSuccess"
      @onUpdate="handledOnUpdate"
      :errorsData="errors"
    />
    <modal-form-unlock-block-leave
      :remainsBlockLeave="remainsBlockLeave"
      :blockLeave="blockLeave"
      :errorsData="errors"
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
import ModalFormHoliday from "@/components/ModalFormHoliday.vue";
import ModalFormEmployeeLeave from "@/components/ModalFormEmployeeLeave.vue";
import ModalFormUnlockBlockLeave from "@/components/ModalFormUnlockBlockLeave.vue";

export default {
  props: [
    "appconfig",
    "breadcrumbItems",
    "create_leave_bod",
    "currentSort",
    "currentSortDir",
    "dataLeaves",
    "dataLeaveDate",
    "dataPermitDate",
    "dataUnlockBlockLeaves",
    "currentLeaveOutsideDependent",
    // "used_cut_leave_annual_attendance",
    // "used_cut_leave_annual_in_row_attendance",
    "used_cut_leave_annual_permit",
    "unpaid_leave_permit",
    "unpaid_leave_attendance",
    "unpaid_leave_in_row_attendance",
    "empLeaveQuota",
    "errors",
    "filters",
    "flash",
    "holidays",
    "perPage",
    "title",
    "userinfo",
    "used_annual_leave_now",
    "used_block_leave",
    "used_unlock_block_leave_approved",
    "used_unlock_block_leave_progress",
    "used_maternity_leave_now",
    "used_mass_leave",
    "remainsBlockLeave",
    "remainAnnualQuotas",
    "translations_leave",
  ],
  metaInfo: { title: "Leave Draft" },
  data() {
    return {
      dataLeavesEmp: [],
      dataLeaveTypes: [],
      disabledAdd: false,
      form: {
        search: this.filters.search,
      },
      total_used_quota: 0,
      total_unpaid_leave: 0,
      itemClicked: null,
      leave: {},
      blockLeave: {},
      sort: null,
      sortdir: null,
      submitState: false,
      monthOfWork: 0,
      url_get_leave_type: "ref.leave-type",
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    ModalFormHoliday,
    ModalFormEmployeeLeave,
    ModalFormUnlockBlockLeave,
  },
  beforeMount() {
    this.sort = this.currentSort;
    this.sortdir = this.currentSortDir;
    this.dataLeavesEmp = [...this.dataLeaves.data];
    let hired = moment(this.userinfo.employee.hired_at);
    this.monthOfWork = moment().diff(hired, "months");
    if (this.monthOfWork < 6) {
      this.disabledAdd = true;
    }
    this.getData();
    moment.locale(this.userinfo.config.locale);
  },
  computed: {
    monthNow: function () {
      return moment().format("MMMM YYYY");
    },
  },
  methods: {
    periodLeave(start_date, expired_date) {
      return this.translations_leave.quota_info.replace(
        ":period",
        moment(start_date).format("DD-MM-YYYY") +
          "/" +
          moment(expired_date).format("DD-MM-YYYY")
      );
    },
    getData() {
      let condition = {};
      condition.gender = this.userinfo.employee.gender;
      condition.monthOfWork = this.monthOfWork;

      Promise.all([this.getLeaveType(condition)]).then((results) => {
        this.dataLeaveTypes = [...results[0].data];
      });
    },
    getLeaveType(condition) {
      return axios.get(route(this.url_get_leave_type, condition));
    },
    handledOnSuccess(submission_leave) {
      this.dataLeavesEmp = [...this.dataLeavesEmp, submission_leave];
    },
    handledOnUpdate(submission_leave) {
      this.dataLeavesEmp = _.map(this.dataLeavesEmp, (item) => {
        if (item.id === submission_leave.id) {
          item = { ...submission_leave };
        }
        return item;
      });
    },
    showMsgBoxPropose: function (item) {
      item.used_annual_leave_now = this.used_annual_leave_now;
      item.used_mass_leave = this.used_mass_leave;
      item.used_maternity_leave_now = this.used_maternity_leave_now;
      item.department =
        this.userinfo.employee.position_now.position.department.alias;
      let condition_leave = null;
      let type_id = item.dleave.ref_leave_type.id;
      let leave_type = _.find(this.dataLeaveTypes, function (o) {
        return o.id == type_id;
      });

      if (item.dleave.status_bl) condition_leave = true;
      if (leave_type.alias == "AL" && !item.dleave.status_bl) {
        item.total_used_quota =
          parseInt(this.remainAnnualQuotas) - parseInt(item.dleave.use);
        condition_leave = item.total_used_quota >= this.appconfig.limit_leave;
      }

      if (leave_type.alias == "ML") {
        this.total_used_quota =
          parseInt(item.used_maternity_leave_now) + parseInt(item.dleave.use);
        item.total_used_quota = this.total_used_quota;
        condition_leave =
          this.total_used_quota <= this.$page.appconfig.limit_leave_maternity;
      }

      if (leave_type.alias == "LOD") {
        let startDate = moment(item.dleave.from);
        let untilDate = moment(item.dleave.until);
        let diffMonths = untilDate.diff(startDate, "months", true);
        condition_leave = diffMonths >= 1 && diffMonths <= 3;
      }

      if (condition_leave || item.department == "BOD") {
        this.$bvModal
          .msgBoxConfirm(this.translations_leave.msg_submit, {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okTitle: this.translations_leave.yes,
            cancelTitle: this.translations_leave.no,
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true,
          })
          .then((value) => {
            value && this.submitPropose(item);
          })
          .catch((err) => {});
      } else {
        this.$bvModal
          .msgBoxOk(this.translations_leave.msg_error_submit, {
            title: "Warning",
            headerBgVariant: "danger",
            headerTextVariant: "light",
            size: "sm",
            buttonSize: "sm",
            okTitle: "OK",
            okVariant: "danger",
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true,
          })
          .then((value) => {})
          .catch((err) => {});
      }
    },
    submitPropose(submission) {
      this.$inertia.put(route("leave.draft.propose"), submission);
    },
    submitDelete(id, type) {
      this.$inertia.delete(
        route(
          type == "leave" ? "leave.draft.delete" : "leave.block-leave.destroy",
          id
        )
      );
    },
    showMsgBoxDelete: function (id, type) {
      this.$bvModal
        .msgBoxConfirm(this.translations_leave.msg_delete, {
          title: "Please Confirm",
          size: "sm",
          buttonSize: "sm",
          okVariant: "danger",
          okTitle: this.translations_leave.yes,
          cancelTitle: this.translations_leave.no,
          footerClass: "p-2",
          hideHeaderClose: false,
          centered: true,
        })
        .then((value) => {
          value && this.submitDelete(id, type);
        })
        .catch((err) => {
          // An error occurred
        });
    },
    showMsgBoxDeleteAll: function () {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this checked post.",
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: "YES",
            cancelTitle: "NO",
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true,
          }
        )
        .then((value) => {
          // value && this.submitDeleteAll(this.selected);
        })
        .catch((err) => {
          // An error occurred
        });
    },
    uncheckAll: function () {
      // this.selected = []
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    actionSortClicked(objsort) {
      this.sort = objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let query = search ? { ...objsort, search } : { ...objsort };
      this.$inertia
        .replace(this.route("leave.draft.index", _.omitBy(query, _.isEmpty)))
        .then(() => {
          this.dataLeavesEmp = [...this.dataLeaves.data];
        });
    },
  },
  watch: {
    "form.search": {
      handler: throttle(function () {
        let query = pickBy(this.form);
        this.$inertia
          .replace(
            this.route(
              "leave.draft.index",
              Object.keys(query).length ? query : { remember: "forget" }
            )
          )
          .then(() => {
            this.dataLeavesEmp = [...this.dataLeaves.data];
          });
      }, 150),
      deep: true,
    },
  },
};
</script>
