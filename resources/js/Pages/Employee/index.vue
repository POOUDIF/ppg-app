<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ title }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <b-row>
      <div
        v-if="userinfo.roles != 'user' && !$page.userinfo.id_branch"
        :class="isMobileDevice() ? 'col-12' : 'col-12 col-md-3'"
      >
        <div class="row">
          <FormFilter
            :dataFilters="dataBranches"
            type="branch"
            v-model="form.selectedBranch"
            @changeBranch="changeCheckedBranch"
          />
        </div>
      </div>
      <div :class="isMobileDevice() ? 'col-12' : 'col'">
        <div class="row">
          <div class="col-12">
            <b-card>
              <keep-alive>
                <div class="row">
                  <div class="col-12">
                    <div class="row">
                      <div class="col-12">
                        <inertia-link
                          :href="route(__create)"
                          v-if="can.create_employee"
                          class="btn btn-primary my-2 float-right"
                        >
                          <i class="fa-solid fa-plus"></i>
                          {{ translations_emp.add }}</inertia-link
                        >
                        <b-button
                          v-if="can.import_excel"
                          variant="outline-primary float-right"
                          class="my-2 mr-2 btn-file"
                          ><i class="fa-solid fa-file-import"></i> Import
                          Excel<input
                            type="file"
                            ref="employeeFile"
                            accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel"
                            @change="onFileChange"
                        /></b-button>
                        <b-button
                          v-if="can.export_excel"
                          :href="
                            route(__export, {
                              search: form.search,
                              checkedBranch: userinfo.id_branch
                                ? userinfo.id_branch
                                : form.selectedBranch,
                              tab: tab[tabIndex],
                            })
                          "
                          class="my-2 mr-2 float-right"
                          variant="outline-primary"
                        >
                          <i class="fa-solid fa-file-export"></i> Export Excel
                        </b-button>
                        <b-button
                          :href="
                            route(__exportattendance, {
                              selectedMonth: form.selectedMonth,
                              selectedBranch: form.selectedBranch,
                            })
                          "
                          v-if="form.selectedMonth"
                          variant="btn btn-primary float-right"
                          class="my-2 mr-2"
                        >
                          <i class="fa-solid fa-file-export"></i>
                          Export Attendance</b-button
                        >
                        <date-picker
                          :class="
                            isMobileDevice() ? '' : 'my-2 mr-2 float-right'
                          "
                          :placeholder="translations_emp.placeholder_export"
                          v-model="form.selectedMonth"
                          valueType="YYYY-MM-DD"
                          type="month"
                          v-if="form.selectedBranch"
                          style="width: 295px"
                        ></date-picker>
                      </div>
                    </div>
                    <div class="row">
                      <div class="col-12">
                        <b-tabs
                          content-class="mt-3"
                          align="center"
                          v-model="tabIndex"
                          @activate-tab="activeTab"
                          small
                          v-if="userinfo.roles != 'user'"
                        >
                          <b-tab>
                            <template #title>
                              Active
                              <b-badge
                                v-if="counttab.active > 0"
                                variant="primary"
                                >{{ counttab.active }}</b-badge
                              >
                            </template>
                          </b-tab>
                          <b-tab>
                            <template #title>
                              Terminated
                              <b-badge
                                v-if="counttab.terminated > 0"
                                variant="primary"
                                >{{ counttab.terminated }}</b-badge
                              >
                            </template>
                          </b-tab>
                        </b-tabs>
                        <div class="row"></div>
                        <div
                          :class="
                            isMobileDevice()
                              ? 'row mb-3 mt-2'
                              : 'row ml-2 mb-3 mt-2'
                          "
                        >
                          <div class="col-lg-3 col-xs-12">
                            <search v-model="form.search" @reset="reset" />
                          </div>

                          <b-col
                            v-if="userinfo.roles == 'user'"
                            lg="4"
                            md="auto"
                            :class="isMobileDevice() ? 'mb-2' : 'pl-md-4'"
                          >
                            <v-select
                              label="position_name"
                              placeholder="-- Select Position --"
                              multiple
                              v-model="form.selectedPosition"
                              :reduce="(position) => position.id"
                              :options="dataPosition"
                            ></v-select>
                          </b-col>

                          <b-col
                            v-if="userinfo.roles == 'user'"
                            lg="4"
                            md="auto"
                            :class="isMobileDevice() ? 'mb-2' : 'pl-md-4'"
                          >
                            <v-select
                              label="branch_name"
                              placeholder="-- Select Branch --"
                              multiple
                              v-model="form.selectedBranchSpv"
                              :reduce="(branch) => branch.id"
                              :options="dataBranches"
                            ></v-select>
                          </b-col>
                        </div>

                        <!-- <b-button
                          :href="route(__agendareport, userinfo.id_employee)"
                          variant="btn btn-primary float-left"
                          class="my-2 mr-2"
                          v-if="
                            isBranchInArray(
                              userinfo.roles == 'user'
                                ? userinfo.employee.position_now.id_branch
                                : null
                            ) ||
                            isPositionInArray(
                              userinfo.roles == 'user'
                                ? userinfo.employee.position_now.id_position
                                : null
                            )
                          "
                        > -->
                        <b-button
                          :href="route(__agendareport, userinfo.id_employee)"
                          variant="btn btn-primary float-left"
                          class="my-2 mr-2"
                          v-if="
                            isBranchInArray(
                              userinfo.roles == 'user'
                                ? userinfo.employee.position_now.id_branch
                                : null
                            ) &&  !isPositionInArray(
                              userinfo.roles == 'user'
                                ? userinfo.employee.position_now.id_position
                                : null
                            )
                          "
                        >
                          <i class="fa-solid fa-file"></i>
                          Employee Agenda List</b-button
                        >

                        <b-button
                          :href="route(__agendalist)"
                          variant="btn btn-primary float-left"
                          class="my-2 mr-2"
                          v-if="
                            isPositionInArray(
                              userinfo.roles == 'user'
                                ? userinfo.employee.position_now.id_position
                                : null
                            )
                          "
                        >
                          <i class="fa-solid fa-file"></i>
                          Employee Agenda Lists</b-button
                        >

                        <!-- table news -->
                        <div class="table-responsive" style="min-height: 200px">
                          <table class="table mt-4">
                            <thead>
                              <tr>
                                <th scope="col">#</th>
                                <th scope="col">
                                  <th-item-sort
                                    :title="translations_emp.name"
                                    itemkey="firstname"
                                    :sort="sort"
                                    :sortdir="sortdir"
                                    @sort:clicked="actionSortClicked"
                                  />
                                </th>
                                <th scope="col">
                                  <th-item-sort
                                    :title="translations_emp.branch"
                                    itemkey="id_branch"
                                    :sort="sort"
                                    :sortdir="sortdir"
                                    @sort:clicked="actionSortClicked"
                                  />
                                </th>
                                <th scope="col">
                                  <th-item-sort
                                    title="NIK"
                                    itemkey="nik"
                                    :sort="sort"
                                    :sortdir="sortdir"
                                    @sort:clicked="actionSortClicked"
                                  />
                                </th>
                                <!-- <th>{{ translations_emp.direction }}</th> -->
                                <th scope="col" v-if="can.action_employees">
                                  {{ translations_emp.action }}
                                </th>
                              </tr>
                            </thead>
                            <tbody>
                              <tr
                                v-for="(item, index) in dataEmployees.data"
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
                                  {{
                                    setFullName(item.firstname, item.lastname)
                                  }}
                                  <b-badge
                                    v-if="item.terminated_at"
                                    variant="danger"
                                    >{{ translations_emp.terminated }}</b-badge
                                  >
                                </td>
                                <td v-if="userinfo.roles == 'user'">
                                  {{
                                    item.emp_history != null
                                      ? item.emp_history.branch.branch_name
                                      : item.branch.branch_name
                                  }}
                                </td>
                                <td v-else>
                                  {{
                                    item.branch_now != null
                                      ? item.branch_now
                                      : item.branch_start
                                  }}
                                </td>
                                <td>
                                  {{ item.nik }}
                                </td>
                                <!-- <td>
                              <b-badge variant="secondary" v-if="item.emplevel">
                                {{ translations_emp.direction }}
                              </b-badge>
                            </td> -->
                                <td v-if="can.action_employees">
                                  <div class="dropdown">
                                    <button
                                      class="btn btn-link"
                                      type="button"
                                      id="dropdownMenuButton"
                                      data-toggle="dropdown"
                                      aria-haspopup="true"
                                      aria-expanded="false"
                                    >
                                      <i class="fa-solid fa-ellipsis-v"></i>
                                    </button>
                                    <div
                                      class="dropdown-menu"
                                      aria-labelledby="dropdownMenuButton"
                                    >
                                      <inertia-link
                                        :href="route(__show, item.id)"
                                        class="dropdown-item"
                                        >{{ translations_emp.emp_detail }}
                                      </inertia-link>
                                      <inertia-link
                                        v-if="userinfo.roles != 'user'"
                                        :href="route(__edit, item.id)"
                                        class="dropdown-item"
                                        >{{
                                          translations_emp.emp_edit
                                        }}</inertia-link
                                      >
                                      <inertia-link
                                        :href="route(__attendance, item.id)"
                                        class="dropdown-item"
                                        >{{
                                          translations_emp.emp_attendance
                                        }}</inertia-link
                                      >
                                      <inertia-link
                                        v-if="can.view_empdevices"
                                        :href="route(__device, item.id)"
                                        class="dropdown-item"
                                        >{{
                                          translations_emp.emp_device
                                        }}</inertia-link
                                      >
                                      <!-- <inertia-link
                                        v-if="userinfo.roles != 'user'"
                                        :href="route(__agenda, item.id)"
                                        class="dropdown-item"
                                        >Employee Agenda</inertia-link
                                      > -->
                                      <inertia-link
                                        v-if="
                                          isBranchInArray(
                                            item.emp_history
                                              ? item.emp_history.branch.id
                                              : item.id_branch_now
                                          )
                                        "
                                        :href="route(__agenda, item.id)"
                                        class="dropdown-item"
                                        >Employee Agenda</inertia-link
                                      >
                                      <inertia-link
                                        :href="route(__warning_letter, item.id)"
                                        class="dropdown-item"
                                        >Warning Letter</inertia-link
                                      >
                                      <!-- <b-button
                                    href="#"
                                    variant="danger"
                                    @click="showMsgBoxDelete(item.id)"
                                    class="dropdown-item"
                                    >Delete Employee</b-button
                                  > -->
                                    </div>
                                  </div>
                                  <!-- <b-button-group size="sm">
                                <inertia-link
                                  :href="route(__show, item.id)"
                                  class="btn btn-primary"
                                  ><i
                                    class="fa fa-search-plus"
                                    aria-hidden="true"
                                  ></i
                                ></inertia-link>
                                <inertia-link
                                  :href="route(__edit, item.id)"
                                  class="btn btn-secondary"
                                  ><i class="fa fa-edit" aria-hidden="true"></i
                                ></inertia-link>
                                <b-button
                                  href="#"
                                  variant="danger"
                                  @click="showMsgBoxDelete(item.id)"
                                  ><i
                                    class="fa fa-trash-alt"
                                    aria-hidden="true"
                                  ></i
                                ></b-button>
                              </b-button-group> -->
                                </td>
                              </tr>
                            </tbody>
                          </table>
                        </div>
                      </div>
                      <Pagination :links="dataEmployees.links" />
                    </div>
                  </div>
                </div>
              </keep-alive>
            </b-card>
          </div>
        </div>
      </div>
    </b-row>
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import FormFilter from "@/components/FormFilter";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import Search from "@/components/Search";
import throttle from "lodash/throttle";
import pickBy from "lodash/pickBy";
import mapValues from "lodash/mapValues";

export default {
  props: [
    "agendaBranchRule",
    "agendaPositionRule",
    "dataBranches",
    "dataPosition",
    "dataEmployees",
    "currentSort",
    "currentSortDir",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "tab",
    "counttab",
    "title",
    "filters",
    "perPage",
    "test",
    "translations_emp",
    "can",
    "__create",
    "__edit",
    "__exportattendance",
    "__show",
    "__attendance",
    "__device",
    "__agenda",
    "__agendareport",
    "__agendalist",
    "__warning_letter",
    "__destroy",
    "__index",
    "__importexcel",
    "__export",
  ],
  metaInfo: { title: "Admin Employee" },
  data() {
    return {
      tabIndex: 0,
      form: {
        search: this.filters.search,
        selectedBranch: this.filters.checkedBranch,
        selectedMonth: this.filters.selectedMonth,
        selectedPosition: this.filters.selectedPosition
          ? this.filters.selectedPosition.map(Number) // Convert to integers
          : [],
        selectedBranchSpv: this.filters.selectedBranchSpv
          ? this.filters.selectedBranchSpv.map(Number) // Convert to integers
          : [],
      },
      sort: null,
      sortdir: null,
      submitState: false,
      isLoadEmp: false,
    };
  },
  components: {
    Layout,
    FlashMsg,
    FormFilter,
    Breadcrumb,
    Pagination,
    Search,
  },
  beforeMount() {
    this.setLsTabEmp();
  },
  methods: {
    isBranchInArray(id_branch) {
      return this.agendaBranchRule.includes(id_branch);
    },
    isPositionInArray(id_position) {
      return this.agendaPositionRule.includes(id_position);
    },
    changeCheckedBranch(branch) {
      this.form.selectedBranch = branch;
    },
    setFullName(firstname, lastname) {
      return firstname.toUpperCase() + " " + lastname.toUpperCase();
    },
    submitDelete(id) {
      this.$inertia.delete(route(this.__destroy, id));
    },
    submitDeleteAll(idx) {
      //   this.$inertia.delete(route("post.news.delete-all", idx.join()));
    },
    showMsgBoxDelete: function (id) {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this employee.",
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
          value && this.submitDelete(id);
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
    onFileChange() {
      this.submitState = true;
      this.$page.flash.danger = null;
      let file = this.$refs.employeeFile.files[0];
      if (!file) {
        this.submitState = false;
        return;
      }
      if (
        file.type !== "application/vnd.ms-excel" &&
        file.type !==
          "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
      ) {
        this.$page.flash.danger = "Excel file support only.";
        this.$refs.employeeFile.value = null;
        this.submitState = false;
        return;
      }
      var formData = new FormData();
      formData.append("file", file);
      this.$inertia.post(this.route(this.__importexcel), formData).then(() => {
        this.submitState = false;
        this.$refs.employeeFile.value = null;
      });
    },
    actionSortClicked(objsort) {
      this.sort = objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let tab = this.tab[this.tabIndex];
      let position = this.form.selectedPosition;
      let branchSpv = this.form.selectedBranchSpv;
      let query = search
        ? {
            ...objsort,
            search,
            selectedPosition: position,
            selectedBranchSpv: branchSpv,
            tab,
          }
        : {
            ...objsort,
            selectedPosition: position,
            selectedBranchSpv: branchSpv,
            tab,
          };
      this.$inertia.replace(
        this.route(this.__index, _.omitBy(query, _.isEmpty))
      );
    },
    setLsTabEmp() {
      this.isLoadEmp = true;
      // this.Leave = { data: [], link: [] };
      if (this.$ls.get("tabIndexEmp")) {
        this.tabIndex =
          this.userinfo.roles == "user" ? 0 : this.$ls.get("tabIndexEmp") - 1;
      }
      let query = this.form.search;
      let branch = this.form.selectedBranch;
      if (!this.form.selectedBranch) {
        branch = "";
      }
      let position = this.form.selectedPosition;
      let branchSpv = this.form.selectedBranchSpv;
      let param = {
        search: query,
        checkedBranch: branch,
        selectedPosition: position,
        selectedBranchSpv: branchSpv,
        tab: this.tab[this.tabIndex],
      };
      if (this.filters.page) {
        param.page = this.filters.page;
      }

      this.$inertia.replace(route(this.__index, param)).then(() => {
        // this.Leave = { ...this.dataLeave };
        this.isLoadEmp = false;
      });
    },
    activeTab(tabIndex) {
      this.tabIndex = this.userinfo.roles == "user" ? 0 : tabIndex;
      this.isLoadEmp = true;
      this.$ls.set("tabIndexEmp", this.tabIndex + 1, 60 * 60 * 1000);
      let query = this.form.search;
      let branch = this.form.selectedBranch;
      let position = this.form.selectedPosition;
      let branchSpv = this.form.selectedBranchSpv;
      if (!this.form.selectedBranch) {
        branch = "";
      }

      let param = {
        search: query,
        checkedBranch: branch,
        selectedPosition: position,
        selectedBranchSpv: branchSpv,
        tab: this.tab[tabIndex],
      };
      if (this.filters.page) {
        param.page = this.filters.page;
      }
      this.$inertia.replace(route(this.__index, param)).then(() => {
        this.isLoadEmp = false;
      });
    },
  },
  watch: {
    form: {
      handler: throttle(function () {
        let query = this.form.search;
        let branch = this.form.selectedBranch;
        if (!this.form.selectedBranch) {
          branch = "";
        }
        let position = this.form.selectedPosition;
        let branchSpv = this.form.selectedBranchSpv;
        this.$inertia.replace(
          this.route(
            this.__index,
            query
              ? {
                  search: query,
                  checkedBranch: branch,
                  selectedPosition: position,
                  selectedBranchSpv: branchSpv,
                  tab: this.tab[this.tabIndex],
                }
              : {
                  checkedBranch: branch,
                  selectedPosition: position,
                  selectedBranchSpv: branchSpv,
                  remember: "forget",
                  tab: this.tab[this.tabIndex],
                }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
<style scoped>
.btn-file {
  position: relative;
  overflow: hidden;
}

.btn-file input[type="file"] {
  position: absolute;
  top: 0;
  right: 0;
  min-width: 100%;
  min-height: 100%;
  font-size: 100px;
  text-align: right;
  filter: alpha(opacity=0);
  opacity: 0;
  outline: none;
  cursor: inherit;
  display: block;
}
</style>
