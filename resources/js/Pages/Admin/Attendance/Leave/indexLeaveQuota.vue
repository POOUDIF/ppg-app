<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Employee Leave Quota</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <b-row>
      <div
        v-if="can.filterByBranch && can.filterByBranch"
        :class="isMobileDevice() ? 'col-12' : 'col-12 col-md-3'"
      >
        <div class="row">
          <FormFilter
            v-if="can.filterByBranch"
            :dataFilters="dataBranches"
            type="branch"
            v-model="form.selectedBranch"
            @changeBranch="changeCheckedBranch"
          />
        </div>
        <div class="row">
          <FormFilter
            v-if="can.filterByDepartment"
            :dataFilters="dataDepartments"
            type="department"
            v-model="form.selectedDepartment"
            @changeDepartment="changeCheckedDepartment"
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
                    <div :class="isMobileDevice() ? '' : 'row'">
                      <div
                        :class="
                          isMobileDevice()
                            ? 'col-lg-3 col-xs-12 mt-3'
                            : 'col-lg-3 col-xs-12 mt-5 ml-2'
                        "
                      >
                        <search v-model="form.search" @reset="reset" />
                      </div>
                      <div
                        :class="
                          isMobileDevice()
                            ? 'mt-3 align-left'
                            : 'ml-2 mt-3 align-left'
                        "
                      >
                        <div
                          :class="isMobileDevice() ? '' : 'col-sm-12 col-xs-12'"
                        >
                          <label class="mb-0 mt-0"
                            >Filter By Annual Leave Year Period:</label
                          >
                          <FilterYear
                            :dataYears="dataYears"
                            v-model="form.selectedYear"
                            @change="changeSelectedYear"
                          />
                        </div>
                      </div>
                    </div>
                    <div class="table-responsive">
                      <table class="table mt-4">
                        <thead>
                          <tr>
                            <th scope="col">#</th>
                            <th scope="col">
                              <th-item-sort
                                :title="translations_leave.employee"
                                itemkey="employee.firstname"
                                :sort="sort"
                                :sortdir="sortdir"
                                @sort:clicked="actionSortClicked"
                              />
                            </th>
                            <!-- <th scope="col">Annual Period</th> -->
                            <th scope="col">{{ translations_leave.annual_leave }}</th>
                            <th scope="col">{{ translations_leave.block_leave }}</th>
                            <th scope="col">
                              <th-item-sort
                                :title="translations_leave.start_date"
                                itemkey="leave_quota.start_date"
                                :sort="sort"
                                :sortdir="sortdir"
                                @sort:clicked="actionSortClicked"
                              />
                            </th>
                            <th scope="col">
                              <th-item-sort
                                :title="translations_leave.exp_date"
                                itemkey="leave_quota.expired_date"
                                :sort="sort"
                                :sortdir="sortdir"
                                @sort:clicked="actionSortClicked"
                              />
                            </th>
                            <th scope="col">{{ translations_leave.special_leave }}</th>
                            <th scope="col">
                              <th-item-sort
                                :title="translations_leave.claim_date"
                                itemkey="leave_quota.claim_at"
                                :sort="sort"
                                :sortdir="sortdir"
                                @sort:clicked="actionSortClicked"
                              />
                            </th>
                            <th scope="col">{{ translations_leave.action }}</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr
                            v-for="(item, index) in dataEmpLeaveQuotas.data"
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
                              {{ setFullName(item.firstname, item.lastname) }}
                            </td>
                            <!-- <td>{{ item.name + " " + item.year }}</td> -->
                            <td
                              v-if="
                                isFormLeaveQuotaEdited && activeIndex == index
                              "
                            >
                              <b-form-input
                                type="number"
                                name="quota"
                                v-model="activeItem.quota"
                                :state="errorForm.quota ? false : null"
                              />
                              <b-form-invalid-feedback v-if="errorForm.quota">
                                {{ errorForm.quota[0] }}
                              </b-form-invalid-feedback>
                            </td>
                            <td v-else>{{ item.quota }}</td>
                            <td
                              v-if="
                                isFormLeaveQuotaEdited && activeIndex == index
                              "
                            >
                              <b-form-input
                                type="number"
                                name="bl_quota"
                                v-model="activeItem.bl_quota"
                                :state="errorForm.bl_quota ? false : null"
                              />
                              <b-form-invalid-feedback
                                v-if="errorForm.bl_quota"
                              >
                                {{ errorForm.bl_quota[0] }}
                              </b-form-invalid-feedback>
                            </td>
                            <td v-else>{{ item.bl_quota }}</td>
                            <td
                              v-if="
                                isFormLeaveQuotaEdited && activeIndex == index
                              "
                            >
                              <b-form-input
                                type="date"
                                name="start_date"
                                v-model="activeItem.start_date"
                                :state="errorForm.start_date ? false : null"
                              />
                              <b-form-invalid-feedback
                                v-if="errorForm.start_date"
                              >
                                {{ errorForm.start_date[0] }}
                              </b-form-invalid-feedback>
                            </td>
                            <td v-else>{{ item.start_date }}</td>
                            <td
                              v-if="
                                isFormLeaveQuotaEdited && activeIndex == index
                              "
                            >
                              <b-form-input
                                type="date"
                                name="expired_date"
                                v-model="activeItem.expired_date"
                                :state="errorForm.expired_date ? false : null"
                              />
                              <b-form-invalid-feedback
                                v-if="errorForm.expired_date"
                              >
                                {{ errorForm.expired_date[0] }}
                              </b-form-invalid-feedback>
                            </td>
                            <td v-else>{{ item.expired_date }}</td>
                            <td
                              v-if="
                                isFormLeaveQuotaEdited && activeIndex == index
                              "
                            >
                              <b-form-checkbox
                                id="checkbox-1"
                                v-model="activeItem.is_special"
                                name="checkbox-1"
                                :value="1"
                                :unchecked-value="0"
                              >
                                {{ translations_leave.special_leave }}
                              </b-form-checkbox>
                            </td>
                            <td v-else>
                              <b-badge v-if="item.is_special" variant="primary"
                                >{{ translations_leave.yes }}</b-badge
                              >
                              <b-badge v-else variant="secondary">{{ translations_leave.no }}</b-badge>
                            </td>
                            <td
                              v-if="
                                isFormLeaveQuotaEdited && activeIndex == index
                              "
                            >
                              <b-input-group>
                                <date-picker
                                  v-model="activeItem.claim_at"
                                  :disabled="!activeItem.is_special"
                                  :placeholder="translations_leave.claim_date"
                                  valueType="format"
                                  format="YYYY-MM-DD HH:mm:ss"
                                  type="datetime"
                                  :open.sync="open"
                                  @change="handleChange"
                                  :default-value="dateNow"
                                  :state="errorForm.claim_at ? false : null"
                                >
                                </date-picker>
                              </b-input-group>
                              <b-form-invalid-feedback
                                v-if="errorForm.claim_at"
                              >
                                {{ errorForm.claim_at[0] }}
                              </b-form-invalid-feedback>
                            </td>
                            <td v-else>
                              {{
                                item.claim_at | moment("DD/MM/YYYY h:mm:ss a")
                              }}
                            </td>
                            <td
                              v-if="
                                isFormLeaveQuotaEdited && activeIndex == index
                              "
                            >
                              <b-overlay
                                :show="isBusy"
                                opacity="0.6"
                                spinner-small
                                spinner-variant="primary"
                              >
                                <b-button-group size="sm">
                                  <b-button
                                    variant="primary"
                                    @click="submitUpdate(item.id)"
                                    >{{ translations_leave.save }}</b-button
                                  >
                                  <b-button
                                    variant="secondary"
                                    @click="actionCancel"
                                    >{{ translations_leave.cancel }}</b-button
                                  >
                                </b-button-group>
                              </b-overlay>
                            </td>
                            <td v-else>
                              <b-button-group size="sm">
                                <b-button
                                  variant="primary"
                                  @click="actionEdit(index)"
                                >
                                  <i class="fa fa-edit"></i>
                                </b-button>
                                <!-- <b-button
                                variant="secondary"
                                @click="actionDelete(item.id)"
                              >
                                <i class="fa fa-trash"></i>
                              </b-button> -->
                              </b-button-group>
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                    <Pagination :links="dataEmpLeaveQuotas.links" />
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
import Layout from "@/Shared/UserLayout";
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import Search from "@/components/Search";
import throttle from "lodash/throttle";
import mapValues from "lodash/mapValues";
import FormFilter from "@/components/FormFilter";
import FilterYear from "@/components/FilterYear.vue";

export default {
  props: [
    "currentSort",
    "currentSortDir",
    "meta",
    "flash",
    "breadcrumbItems",
    "dataEmpLeaveQuotas",
    "dataBranches",
    "dataDepartments",
    "dataYears",
    "translations_leave",
    "userinfo",
    "filters",
    "perPage",
    "errors",
    "can",
  ],
  metaInfo: { title: "Employee Leave Quota" },
  data() {
    return {
      form: {
        search: this.filters.search,
        selectedBranch: this.filters.checkedBranch,
        selectedDepartment: this.filters.checkedDepartment,
        selectedYear: this.filters.selectedYear,
      },
      isFormLeaveQuotaEdited: false,
      dateNow: moment(),
      isBusy: false,
      activeItem: {},
      activeIndex: null,
      open: false,
      sort: null,
      sortdir: null,
      errorForm: {},
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    FormFilter,
    FilterYear,
  },
  methods: {
    handleChange(value, type) {
      if (type === "second") {
        this.open = false;
      }
    },
    changeCheckedBranch(branch) {
      this.form.selectedBranch = branch;
    },
    changeCheckedDepartment(department) {
      this.form.selectedDepartment = department;
    },
    changeSelectedYear(year) {
      this.form.selectedYear = year;
    },
    setFullName(firstname, lastname) {
      return firstname.toUpperCase() + " " + lastname.toUpperCase();
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    actionEdit(index) {
      this.activeIndex = index;
      this.isFormLeaveQuotaEdited = true;
      this.activeItem = { ...this.dataEmpLeaveQuotas.data[index] };
      this.errorForm = {};
    },
    actionCancel() {
      this.isFormLeaveQuotaEdited = false;
      this.activeItem = {};
      this.errorForm = {};
    },
    submitUpdate(id) {
      this.isBusy = true;
      this.$inertia
        .put(route("leave-quota.update", id), this.activeItem)
        .then(() => {
          this.isBusy = false;
          if (Object.entries(this.errors).length === 0) {
            this.$nextTick(() => {
              this.isFormLeaveQuotaEdited = false;
              this.activeItem = {};
            });
          }
          this.errorForm = { ...this.errors };
        });
    },
    actionSortClicked(objsort) {
      this.sort = objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let branch = this.form.selectedBranch;
      let department = this.form.selectedDepartment;
      let month = this.form.selectedMonth;
      let year = this.form.selectedYear;
      if (!this.form.selectedDepartment) {
        department = "";
      }
      if (!this.form.selectedBranch) {
        branch = "";
      }
      if (!this.form.selectedYear) {
        year = null;
      }
      let query = search
        ? {
            ...objsort,
            search,
            checkedBranch: branch,
            checkedDepartment: department,
            selectedYear: year,
            selectedMonth: month,
          }
        : {
            ...objsort,
            checkedBranch: branch,
            checkedDepartment: department,
            selectedYear: year,
            selectedMonth: month,
            remember: "forget",
          };
      this.$inertia.replace(this.route("leave-quota.index", query));
    },
  },
  watch: {
    form: {
      handler: throttle(function () {
        let query = this.form.search;
        let branch = this.form.selectedBranch;
        let department = this.form.selectedDepartment;
        let month = this.form.selectedMonth;
        let year = this.form.selectedYear;
        if (!this.form.selectedDepartment) {
          department = "";
        }
        if (!this.form.selectedBranch) {
          branch = "";
        }
        if (!this.form.selectedYear) {
          year = null;
        }
        this.$inertia.replace(
          this.route(
            "leave-quota.index",
            query
              ? {
                  search: query,
                  checkedBranch: branch,
                  checkedDepartment: department,
                  selectedYear: year,
                  selectedMonth: month,
                }
              : {
                  checkedBranch: branch,
                  checkedDepartment: department,
                  selectedYear: year,
                  selectedMonth: month,
                  remember: "forget",
                }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
