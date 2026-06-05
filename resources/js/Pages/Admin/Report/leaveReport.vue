<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ title }}</h1>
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
                      <!-- <div
                        :class="
                          isMobileDevice() ? '' : 'col-lg-3 col-xs-12 ml-2 mt-3'
                        "
                      >
                        <label class="mb-2"
                          >Filter Unpaid Leave By Month:</label
                        >
                        <date-picker
                          v-model="form.selectedMonth"
                          placeholder="Select Month"
                          valueType="YYYY-MM-DD"
                          type="month"
                        ></date-picker>
                      </div> -->
                    </div>
                    <b-button
                      :variant="
                        isMobileDevice()
                          ? 'outline-primary float-left'
                          : 'outline-primary float-right'
                      "
                      class="my-2 mr-2 btn-file"
                      @click="exportExcel"
                      ><i class="fa-solid fa-file-export"></i> Export Excel
                    </b-button>
                    <!-- table news -->
                    <div class="table-responsive">
                      <table class="table mt-4">
                        <thead>
                          <tr>
                            <th scope="col">#</th>
                            <th scope="col" class="text-primary">{{ translations_ref.employee }}</th>
                            <th scope="col" class="text-primary">{{ translations_ref.position }}</th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.qal"
                              class="text-primary"
                            >
                              QAL
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.ual"
                              class="text-primary"
                            >
                              UAL
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.cl"
                              class="text-primary"
                            >
                              CL
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.bl"
                              class="text-primary"
                            >
                              BL
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.ubl"
                              class="text-primary"
                            >
                              UBL
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.uml"
                              class="text-primary"
                            >
                              UML
                            </th>
                            <!-- <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="'Unpaid Leave ' + monthNow"
                              class="text-primary"
                            >
                              {{ "UL " + monthNow }}
                            </th> -->
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.rqal"
                              class="text-primary"
                            >
                              RQAL
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.qml"
                              class="text-primary"
                            >
                              QML
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.umtl"
                              class="text-primary"
                            >
                              UMTL
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.rqml"
                              class="text-primary"
                            >
                              RQML
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              :title="translations_ref.uodl"
                              class="text-primary"
                            >
                              UODL
                            </th>
                            <!-- <th
                              scope="col"
                              v-b-tooltip.hover
                              title="Quota Major Leave"
                              class="text-primary"
                            >
                              QMJL
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              title="Used Major Leave"
                              class="text-primary"
                            >
                              UMJL
                            </th>
                            <th
                              scope="col"
                              v-b-tooltip.hover
                              title="Remain Quota Major Leave"
                              class="text-primary"
                            >
                              RQMJL
                            </th> -->
                          </tr>
                        </thead>
                        <tbody>
                          <tr
                            v-for="(item, index) in dataLeaveReports.data"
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
                                setFullName(
                                  item.firstname,
                                  item.lastname,
                                  item.start_date,
                                  item.expired_date
                                )
                              }}
                              <b-badge
                                v-if="item.is_special == 1"
                                variant="primary"
                                >{{ translations_ref.special_leave }}</b-badge
                              >
                            </td>
                            <td>
                              {{
                                item.position_name +
                                " (" +
                                item.branch_name +
                                ")"
                              }}
                            </td>
                            <td>
                              {{ item.quota_leave }}
                            </td>
                            <td>
                              {{
                                item.used_annual_leave == null
                                  ? 0
                                  : item.used_annual_leave
                              }}
                            </td>
                            <td>
                              {{
                                item.used_cut_leave_permit == null
                                  ? 0
                                  : item.used_cut_leave_permit
                              }}
                            </td>
                            <td>
                              {{
                                item.bl_quota -
                                item.unlocked_bl -
                                item.used_block_leave
                              }}
                            </td>
                            <td>
                              {{
                                item.used_block_leave == null
                                  ? "0"
                                  : item.used_block_leave
                              }}
                            </td>
                            <td>
                              {{
                                item.used_mass_leave == null
                                  ? "0"
                                  : item.used_mass_leave
                              }}
                            </td>
                            <!-- <td>
                              {{
                                getUnpaidLeave(
                                  item.unpaid_absent,
                                  item.unpaid_absent_in_row,
                                  item.unpaid_leave_permit
                                )
                              }}
                            </td> -->
                            <td>
                              {{
                                remainAnnualQuotas(
                                  item.quota_leave,
                                  item.unlocked_bl,
                                  item.bl_quota,
                                  item.used_annual_leave,
                                  item.used_mass_leave,
                                  item.used_cut_leave_permit
                                )
                              }}
                            </td>
                            <td>
                              {{
                                item.gender == "P"
                                  ? $page.appconfig.limit_leave_maternity
                                  : "0"
                              }}
                            </td>
                            <td>
                              {{
                                item.used_maternity_leave == null
                                  ? "0"
                                  : item.used_maternity_leave
                              }}
                            </td>
                            <td>
                              {{
                                item.gender == "P"
                                  ? $page.appconfig.limit_leave_maternity -
                                    item.used_maternity_leave
                                  : "0"
                              }}
                            </td>
                            <td>
                              {{
                                item.used_outside_dependent_leave == null
                                  ? "0"
                                  : item.used_outside_dependent_leave
                              }}
                            </td>
                            <!-- <td>12</td>
                            <td>0</td>
                            <td>12</td> -->
                          </tr>
                        </tbody>
                      </table>
                    </div>
                    <Pagination :links="dataLeaveReports.links" />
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
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import Search from "@/components/Search";
import throttle from "lodash/throttle";
import mapValues from "lodash/mapValues";
import FormFilter from "@/components/FormFilter";
import FilterYear from "@/components/FilterYear.vue";
import { workbookOptions, toDataURL } from "@progress/kendo-vue-excel-export";
import { saveAs } from "@progress/kendo-file-saver";

export default {
  props: [
    "breadcrumbItems",
    "perPage",
    "filters",
    "dataLeaveReports",
    "dataExport",
    "dataBranches",
    "dataDepartments",
    "dataYears",
    "errors",
    "flash",
    "userinfo",
    "can",
    "translations_ref",
    // "used_mass_leave",
    // "yearPeriod",
  ],
  metaInfo: { title: "Leave Report" },
  data() {
    return {
      form: {
        search: this.filters.search,
        selectedBranch: this.filters.checkedBranch,
        selectedDepartment: this.filters.checkedDepartment,
        selectedYear: this.filters.selectedYear,
        selectedMonth: this.filters.selectedMonth,
      },
      title: this.translations_ref.lv_report,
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
  computed: {
    // monthNow: function () {
    //   return this.form.selectedMonth
    //     ? moment(this.form.selectedMonth).format("MMMM YYYY")
    //     : moment().format("YYYY");
    // },
  },
  methods: {
    changeCheckedBranch(branch) {
      this.form.selectedBranch = branch;
    },
    changeCheckedDepartment(department) {
      this.form.selectedDepartment = department;
    },
    changeSelectedYear(year) {
      this.form.selectedYear = year;
    },
    getCutLeave(
      used_cut_leave_permit,
      used_cut_leave_attendance,
      used_cut_leave_in_row_attendance
    ) {
      return (
        parseInt(used_cut_leave_permit == null ? 0 : used_cut_leave_permit) +
        parseInt(
          used_cut_leave_attendance == null ? 0 : used_cut_leave_attendance
        ) +
        parseInt(
          used_cut_leave_in_row_attendance == null
            ? 0
            : used_cut_leave_in_row_attendance
        )
      );
    },
    getUnpaidLeave(unpaid_absent, unpaid_absent_in_row, unpaid_leave_permit) {
      return (
        parseInt(unpaid_absent == null ? 0 : unpaid_absent) +
        parseInt(unpaid_leave_permit == null ? 0 : unpaid_leave_permit) +
        parseInt(unpaid_absent_in_row == null ? 0 : unpaid_absent_in_row)
      );
    },
    remainAnnualQuotas(
      annual_quota,
      unlocked_bl,
      bl_quota,
      used_annual,
      used_mass_leave,
      used_cut_leave_permit
    ) {
      return (
        parseInt(annual_quota) +
        parseInt(unlocked_bl == null ? 0 : unlocked_bl) -
        (parseInt(bl_quota) +
          parseInt(used_annual == null ? 0 : used_annual) +
          parseInt(used_mass_leave == null ? 0 : used_mass_leave) +
          parseInt(used_cut_leave_permit == null ? 0 : used_cut_leave_permit))
      );
    },
    setFullName(firstname, lastname, start_date, expired_date) {
      return (
        firstname.toUpperCase() +
        " " +
        lastname.toUpperCase() +
        " (" +
        moment(start_date).format("DD-MM-YYYY") +
        "/" +
        moment(expired_date).format("DD-MM-YYYY") +
        " PERIOD)"
      );
    },
    exportExcel() {
      const dataFile = this.dataExport.map((element) => ({
        ...element,
        employee_name:
          element.firstname.toUpperCase() +
          " " +
          element.lastname.toUpperCase(),
        position: element.position_name + " (" + element.branch_name + ")",
        is_special: (element.is_special == 1) ? "YES" : "NO",
        used_annual_leave:
          element.used_annual_leave == null
            ? 0
            : parseInt(element.used_annual_leave),
        cut_leave:
          element.used_cut_leave_permit == null
            ? 0
            : element.used_cut_leave_permit,
        //   element.used_cut_leave_attendance,
        //   element.used_cut_leave_in_row_attendance
        block_leave:
          parseInt(element.bl_quota) -
          parseInt(element.unlocked_bl == null ? 0 : element.unlocked_bl) -
          parseInt(
            element.used_block_leave == null ? 0 : element.used_block_leave
          ),
        used_block_leave:
          element.used_block_leave == null ? 0 : element.used_block_leave,
        used_mass_leave:
          element.used_mass_leave == null ? 0 : element.used_mass_leave,
        // unpaid_leave: this.getUnpaidLeave(
        //   element.unpaid_absent,
        //   element.unpaid_absent_in_row,
        //   element.unpaid_leave_permit
        // ),
        remain_quota_annual_leave: this.remainAnnualQuotas(
          element.quota_leave,
          element.unlocked_bl,
          element.bl_quota,
          element.used_annual_leave,
          element.used_mass_leave,
          element.used_cut_leave_permit
          //   element.used_cut_leave_attendance,
          //   element.used_cut_leave_in_row_attendance
        ),
        quota_maternity:
          element.gender == "P"
            ? this.$page.appconfig.limit_leave_maternity
            : 0,
        used_maternity_leave:
          element.used_maternity_leave == null
            ? 0
            : parseInt(element.used_maternity_leave),
        remain_quota_maternity_leave:
          parseInt(
            element.gender == "P"
              ? this.$page.appconfig.limit_leave_maternity
              : 0
          ) -
          parseInt(
            element.used_maternity_leave == null
              ? 0
              : element.used_maternity_leave
          ),
        used_outside_dependent_leave:
          element.used_outside_dependent_leave == null
            ? 0
            : parseInt(element.used_outside_dependent_leave),
        // quota_major_leave: 12,
        // used_major_leave: 0,
        // remain_quota_major_leave: 12,
      }));
      this.customSaveExcel({
        data: dataFile,
        fileName: this.setFileName(
          //   this.monthNow,
          this.form.selectedDepartment,
          this.form.selectedBranch
        ),
        filterable: true,
        columns: [
          {
            field: "employee_name",
            title: this.translations_ref.employee,
          },
          {
            field: "position",
            title: this.translations_ref.position,
          },
          {
            field: "is_special",
            title: this.translations_ref.special_leave,
          },
          {
            field: "quota_leave",
            title: this.translations_ref.qal,
          },
          {
            field: "used_annual_leave",
            title: this.translations_ref.ual,
          },
          {
            field: "cut_leave",
            title: this.translations_ref.cl,
          },
          {
            field: "block_leave",
            title: this.translations_ref.bl,
          },
          {
            field: "used_block_leave",
            title: this.translations_ref.ubl,
          },
          {
            field: "used_mass_leave",
            title: this.translations_ref.uml,
          },
          //   {
          //     field: "unpaid_leave",
          //     title: "Unpaid Leave " + this.monthNow,
          //     headerCellOptions: this.headerCellOptionsConfig,
          //     cellOptions: this.cellOptions,
          //   },
          {
            field: "remain_quota_annual_leave",
            title: this.translations_ref.rqal,
          },
          {
            field: "quota_maternity",
            title: this.translations_ref.qml,
          },
          {
            field: "used_maternity_leave",
            title: this.translations_ref.umtl,
          },
          {
            field: "remain_quota_maternity_leave",
            title: this.translations_ref.rqml,
          },
          {
            field: "used_outside_dependent_leave",
            title: this.translations_ref.uodl,
          },
          //   { field: "used_major_leave", title: "Used Major Leave" },
          //   {
          //     field: "remain_quota_major_leave",
          //     title: "Remain Quota Major Leave",
          //   },
        ],
      });
    },
    customSaveExcel: function (exportOptions) {
      const saveFn = (dataUrl) => {
        saveAs(dataUrl, exportOptions.fileName);
      };
      const options = workbookOptions(exportOptions);
      const rows = options.sheets[0].rows;
      let index = 0;
      rows.forEach((row) => {
        row.cells.forEach((cell) => {
          cell.textAlign = "center";
          cell.borderBottom = "#000000";
          cell.borderLeft = "#000000";
          cell.borderRight = "#000000";
          cell.borderTop = "#000000";
        });
        if (row.type === "header") {
          //set cells color for header
          row.cells.forEach((cell) => {
            cell.background = "#000000";
            cell.textAlign = "center";
          });
        }
        if (row.type === "data") {
          //set cells color if special leave is true
          if (row.cells[2].value == "YES") {
            row.cells.forEach((cell) => {
              cell.background = "#6a8aeb";
              cell.textAlign = "center";
            });
          }
        }
        index++;
      });
      toDataURL(options).then(saveFn);
    },
    setFileName(department_id, branch_id) {
      let department = "";
      let branch = "";
      if (department_id) {
        let filter_department = _.find(this.dataDepartments, function (o) {
          return o.id == department_id;
        });
        department = filter_department.department_name + " ";
      }
      if (branch_id) {
        let filter_branch = _.find(this.dataBranches, function (o) {
          return o.id == branch_id;
        });
        branch = filter_branch.branch_name + " ";
      }

      return (
        "Leave Report" +
        " " +
        department +
        branch +
        (this.form.selectedYear ? this.form.selectedYear.year : " Active") +
        " Period"
      );
    },
    reset() {
      this.form = mapValues(this.form, () => null);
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
            "leave.report",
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
