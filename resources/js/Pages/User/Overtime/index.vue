<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ title }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div :class="isMobileDevice() ? 'col-12' : 'col-6'">
        <b-card class="mb-3">
          <keep-alive>
            <div class="row">
              <div class="col-12">
                <div class="row">
                  <div class="col-12">
                    <b-button
                      size="sm"
                      class="float-right"
                      v-b-modal.modal-form-employee-overtime
                      variant="primary"
                      @click="overtime = null"
                    >
                      <i class="fa fa-plus"></i>
                    </b-button>
                    <h4>{{ translations_overtime.draft }}</h4>
                  </div>
                </div>
                <div class="table-responsive">
                  <table class="table mt-4 mb-4">
                    <thead>
                      <tr>
                        <th scope="col">#</th>
                        <th scope="col" class="text-primary">{{ translations_overtime.overtime }}</th>
                        <th scope="col" class="text-primary">{{ translations_overtime.type }}</th>
                        <th scope="col" class="text-primary">{{ translations_overtime.purpose }}</th>
                        <th scope="col" class="text-primary">{{ translations_overtime.member }}</th>
                        <th scope="col" class="text-primary">{{ translations_overtime.date }}</th>
                        <th scope="col" class="text-primary">{{ translations_overtime.created_at }}</th>
                        <th scope="col" class="text-primary">{{ translations_overtime.action }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="(item, index) in dataOvertimesEmp"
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
                          {{ item.code }}
                          <span
                            class="text-danger"
                            v-if="
                              checkDateRange(
                                item.date_range,
                                item.id_overtime_type
                              )
                            "
                            >({{
                              checkDateRange(
                                item.date_range,
                                item.id_overtime_type
                              ) && translations_overtime.msg_date_range
                            }})</span
                          >
                        </td>
                        <td>
                          <b-badge>
                            {{ item.ref_overtime_type.name }}
                          </b-badge>
                        </td>
                        <td>
                          {{ item.purpose }}
                        </td>
                        <td>
                          <b-badge
                            v-if="item.members.length > 0"
                            v-for="(member, index) in item.members"
                            :key="index"
                            variant="primary"
                          >
                            {{ member.fullname }}
                          </b-badge>
                        </td>
                        <td>
                          <b-badge
                            v-if="item.date_range.length > 0"
                            v-for="(date_range, index) in item.date_range"
                            :key="index"
                            variant="primary"
                          >
                            {{ date_range }}
                          </b-badge>
                        </td>
                        <td>
                          {{ item.created_at | moment("DD/MM/YYYY h:mm:ss a") }}
                        </td>
                        <td>
                          <div class="dropdown">
                            <b-button-group size="sm">
                              <b-button
                                v-b-modal.modal-form-employee-overtime
                                variant="primary"
                                @click="overtime = item"
                                :disabled="
                                  checkDateRange(
                                    item.date_range,
                                    item.id_overtime_type
                                  ) && item.id_overtime_type == 1
                                "
                                ><i class="fa fa-edit" aria-hidden="true"></i
                              ></b-button>
                              <b-button
                                :disabled="
                                  checkDateRange(
                                    item.date_range,
                                    item.id_overtime_type
                                  )
                                "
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
                                @click="showMsgBoxDelete(item.id_submission)"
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
                </div>
                <Pagination
                  v-if="dataDraftOvertimes.links != undefined"
                  :links="dataDraftOvertimes.links"
                />
              </div>
            </div>
          </keep-alive>
        </b-card>
      </div>
      <div :class="isMobileDevice() ? 'col-12' : 'col-6'">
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
                        {{ translations_overtime.on_process }}
                        <b-badge v-if="counttab.submit > 0" variant="primary">{{
                          counttab.submit
                        }}</b-badge>
                      </template>
                    </b-tab>
                    <b-tab>
                      <template #title>
                        {{ translations_overtime.approved }}
                        <b-badge
                          v-if="counttab.approve > 0"
                          variant="primary"
                          >{{ counttab.approve }}</b-badge
                        >
                      </template>
                    </b-tab>
                    <b-tab>
                      <template #title>
                        {{ translations_overtime.rejected }}
                        <b-badge v-if="counttab.reject > 0" variant="primary">{{
                          counttab.reject
                        }}</b-badge>
                      </template>
                    </b-tab>
                    <b-tab>
                      <template #title>
                        {{ translations_overtime.revised }}
                        <b-badge v-if="counttab.revisi > 0" variant="primary">{{
                          counttab.revisi
                        }}</b-badge>
                      </template>
                    </b-tab>
                  </b-tabs>
                  <div class="row"></div>
                  <div class="col-lg-3 col-xs-12 mt-3">
                    <search v-model="form.search" @reset="reset" />
                  </div>
                  <div class="table-responsive">
                    <b-overlay
                      :show="isLoadPermit"
                      opacity="0.6"
                      spinner-small
                      spinner-variant="primary"
                    >
                      <table class="table mt-4">
                        <thead>
                          <tr>
                            <th scope="col">#</th>
                            <th scope="col" class="text-primary">{{ translations_overtime.overtime }}</th>
                            <th scope="col" class="text-primary">
                              {{ translations_overtime.type }}
                            </th>
                            <th scope="col" class="text-primary">{{ translations_overtime.purpose }}</th>
                            <th scope="col">
                              <th-item-sort
                                :title="translations_overtime.created_at"
                                itemkey="created_at"
                                :sort="sort"
                                :sortdir="sortdir"
                                @sort:clicked="actionSortClicked"
                              />
                            </th>
                            <th scope="col" class="text-primary">{{ translations_overtime.action }}</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr
                            v-for="(item, index) in dataOvertimes.data"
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
                              {{ item.code }}
                              <b-badge
                                v-if="item.status == 'submit'"
                                variant="info"
                                >{{ translations_overtime.on_process }}</b-badge
                              >
                              <b-badge
                                v-if="item.status == 'approve'"
                                variant="success"
                                >{{ translations_overtime.approved }}</b-badge
                              >
                              <b-badge
                                v-if="item.status == 'reject'"
                                variant="danger"
                                >{{ translations_overtime.rejected }}</b-badge
                              >
                              <b-badge
                                v-if="item.status == 'revisi'"
                                variant="secondary"
                                >{{ translations_overtime.revised }}</b-badge
                              >
                            </td>
                            <td>
                              <b-badge>
                                {{ item.ref_overtime_type.name }}
                              </b-badge>
                            </td>
                            <td>
                              {{ item.purpose }}
                            </td>
                            <td>
                              {{
                                item.created_at | moment("DD/MM/YYYY h:mm:ss a")
                              }}
                            </td>
                            <td>
                              <div class="dropdown">
                                <button
                                  class="btn btn-link"
                                  type="button"
                                  id="dropdownMenuButton"
                                  data-toggle="dropdown"
                                  aria-haspopup="true"
                                  aria-expanded="false"
                                >
                                  <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div
                                  class="dropdown-menu"
                                  aria-labelledby="dropdownMenuButton"
                                >
                                  <inertia-link
                                    v-if="tabIndex == 3"
                                    class="dropdown-item"
                                    :href="
                                      route(__senddraft, item.id_submission)
                                    "
                                    >{{ translations_overtime.send_draft }}</inertia-link
                                  >
                                  <inertia-link
                                    :href="route(__preview, item.id_submission)"
                                    class="dropdown-item"
                                  >
                                    {{ translations_overtime.preview }}
                                  </inertia-link>
                                </div>
                              </div>
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </b-overlay>
                  </div>
                  <Pagination
                    v-if="dataOvertimes.links != undefined"
                    :links="dataOvertimes.links"
                  />
                </div>
              </div>
            </keep-alive>
          </b-card>
        </div>
      </div>
    </div>
    <modal-form-employee-overtime
      :employee="userinfo.employee"
      :overtime="overtime"
      @onSuccess="handledOnSuccess"
      @onUpdate="handledOnUpdate"
      :dataLeaveDate="dataLeaveDate"
      :dataPermitDate="dataPermitDate"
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
import ModalFormEmployeeOvertime from "@/components/ModalFormEmployeeOvertime.vue";

export default {
  props: [
    "dataDraftOvertimes",
    "dataOvertimes",
    "dataLeaveDate",
    "dataPermitDate",
    "currentSort",
    "currentSortDir",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "title",
    "filters",
    "perPage",
    "can",
    "errors",
    "holidays",
    "tab",
    "counttab",
    "translations_overtime",
    "__preview",
    "__index",
    "__senddraft"
  ],
  metaInfo: { title: "Overtime" },
  data() {
    return {
      form: {
        search: this.filters.search
      },
      tabIndex: 0,
      isLoadPermit: false,
      overtime: {},
      dataOvertimesEmp: [],
      sort: null,
      sortdir: null,
      itemClicked: null,
      submitState: false,
      url_get_overtime_type: "ref.overtime-type"
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    ModalFormEmployeeOvertime
  },
  beforeMount() {
    this.setLsTabPermit();
  },
  mounted() {
    this.sort = this.currentSort;
    this.sortdir = this.currentSortDir;
    this.dataOvertimesEmp = [...this.dataDraftOvertimes.data];
  },
  methods: {
    handledOnSuccess(submission_overtime) {
      this.dataOvertimesEmp = [...this.dataOvertimesEmp, submission_overtime];
    },
    handledOnUpdate(submission_overtime) {
      this.dataOvertimesEmp = _.map(this.dataOvertimesEmp, item => {
        if (item.id === submission_overtime.id) {
          item = { ...submission_overtime };
        }
        return item;
      });
    },
    showMsgBoxPropose: function(item) {
      this.$bvModal
        .msgBoxConfirm(
          this.translations_overtime.msg_submit,
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okTitle: this.translations_overtime.yes,
            cancelTitle: this.translations_overtime.no,
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true
          }
        )
        .then(value => {
          value && this.submitPropose(item);
        })
        .catch(err => {});
    },
    submitPropose(item) {
      item.department = this.userinfo.employee.position_now.position.department.alias;
      this.$inertia
        .put(route("overtime.propose", item.id_submission), item)
        .then(() => {
          this.$nextTick(() => {
            this.dataOvertimesEmp = [...this.dataDraftOvertimes.data];
          });
        });
    },
    submitDelete(id) {
      this.$inertia.delete(route("overtime.destroy", id));
    },
    submitDeleteAll(idx) {
      //   this.$inertia.delete(route("post.news.delete-all", idx.join()));
    },
    showMsgBoxDelete: function(id) {
      this.$bvModal
        .msgBoxConfirm(
          this.translations_overtime.msg_delete,
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: this.translations_overtime.yes,
            cancelTitle: this.translations_overtime.no,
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
    showMsgBoxDeleteAll: function() {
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
            centered: true
          }
        )
        .then(value => {
          // value && this.submitDeleteAll(this.selected);
        })
        .catch(err => {
          // An error occurred
        });
    },
    uncheckAll: function() {
      // this.selected = []
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    actionSortClicked(objsort) {
      this.sort = objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let tab = this.tab[this.tabIndex];
      let query = search ? { ...objsort, search, tab } : { ...objsort, tab };
      this.$inertia.replace(
        this.route("overtime.index", _.omitBy(query, _.isEmpty))
      );
    },
    setLsTabPermit() {
      this.isLoadPermit = true;
      if (this.$ls.get("tabIndexPermit")) {
        this.tabIndex = this.$ls.get("tabIndexPermit") - 1;
      }
      let query = this.form.search;
      let param = { search: query, tab: this.tab[this.tabIndex] };
      if (this.filters.page) {
        param.page = this.filters.page;
      }
      this.$inertia.replace(route(this.__index, param)).then(() => {
        this.isLoadPermit = false;
      });
    },
    activeTab(tabIndex) {
      this.tabIndex = tabIndex;
      this.isLoadPermit = true;
      this.$ls.set("tabIndexPermit", this.tabIndex + 1, 60 * 60 * 1000);
      let param = { tab: this.tab[tabIndex] };
      if (this.filters.page) {
        param.page = this.filters.page;
      }
      this.$inertia.replace(route(this.__index, param)).then(() => {
        this.isLoadPermit = false;
      });
    },
    checkDateRange(date_range, overtimeType) {
      const day = parseInt(overtimeType) > 1 ? 1 : 0;
      if (
        date_range.find(
          date =>
            moment(date).diff(moment(new Date().toDateString()), "days") < day
        )
      ) {
        return true;
      }
      return false;
    }
  },
  watch: {
    "form.search": {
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
