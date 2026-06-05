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
      </div>
      <div :class="isMobileDevice() ? 'col-12' : 'col-md-9'">
        <div class="row">
          <div class="col-12">
            <b-card>
              <keep-alive>
                <div class="row">
                  <div class="col-12">
                    <div class="row">
                      <div
                        :class="
                          isMobileDevice()
                            ? 'col-lg-4 col-xs-12 mt-3'
                            : 'col-lg-4 col-xs-12 mt-5'
                        "
                      >
                        <div class="pl-0">
                          <b-form-select
                            v-model="form.selected"
                            :options="options"
                            @change="onChange"
                          ></b-form-select>
                        </div>
                        <div class="mt-3">
                          <date-picker
                            v-if="form.selected"
                            v-model="form.search"
                            :type="form.selected.type"
                            valueType="YYYY-MM-DD"
                            :range="form.selected.is_ranged"
                            :disabled-date="disabledDate"
                            :clearable="false"
                          ></date-picker>
                        </div>
                        <b-button
                          variant="outline-primary float-right"
                          class="mb-2 btn-file mt-2"
                          @click="downloadMonthlyAttendance"
                          v-if="form.selected && form.selected.type == 'month'"
                        >
                          <b-spinner
                            small
                            label="Exporting..."
                            v-if="isExporting"
                            class="mr-2"
                          ></b-spinner>
                          <i class="fa-solid fa-file-export"></i> Export Monthly
                          Attendance
                        </b-button>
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
                        ></div>
                      </div>
                    </div>

                    <b-tabs
                      id="tab-attendance"
                      end
                      nav-class="border-top border-bottom-0 bg-light text-muted"
                      @activate-tab="onActiveTab"
                      v-model="activeTab"
                    >
                      <!-- Render Tabs, supply a unique `key` to each tab -->
                      <b-tab
                        lazy
                        title-link-class="text-muted"
                        v-for="(tab, i) in tabs"
                        :key="'dyn-tab-' + tab.title"
                      >
                        <template #title>
                          <div class="d-flex align-items-center p-1">
                            <b-spinner
                              v-if="i === activeTab && !tab.isLoad"
                              type="border"
                              small
                            ></b-spinner>
                            <div class="ml-1">
                              {{ tab.title }}
                            </div>
                          </div>
                        </template>
                        <b-overlay
                          :show="i === activeTab && !tab.isLoad"
                          opacity="0.6"
                          spinner-small
                          spinner-variant="primary"
                        >
                          <div class="border p-4 rounded-top mt-4">
                            <b-row>
                              <b-col>
                                <h3>Report Date {{ tab.title }}</h3>
                              </b-col>
                              <b-col>
                                <b-button
                                  variant="outline-primary float-right"
                                  class="mb-2 btn-file"
                                  @click="exportExcel"
                                  ><i class="fa-solid fa-file-export"></i>
                                  Export Excel
                                </b-button>
                              </b-col>
                            </b-row>
                            <div
                              id="table-report-attendance"
                              class="table-responsive"
                            >
                              <table class="table">
                                <thead class="table-primary text-dark">
                                  <tr>
                                    <th>#</th>
                                    <th>{{ translations_attendance.nik }}</th>
                                    <th>
                                      {{ translations_attendance.employee }}
                                    </th>
                                    <th>
                                      {{ translations_attendance.time_in }}
                                    </th>
                                    <th>
                                      {{ translations_attendance.time_out }}
                                    </th>
                                    <th>
                                      {{ translations_attendance.checkin_loc }}
                                    </th>
                                    <th>
                                      {{ translations_attendance.checkout_loc }}
                                    </th>
                                    <th>
                                      {{ translations_attendance.desc }}
                                    </th>
                                    <th>
                                      {{ translations_attendance.come_late }}
                                    </th>
                                    <th>
                                      {{ translations_attendance.early_out }}
                                    </th>
                                    <th>
                                      {{ translations_attendance.overtime }}
                                    </th>
                                    <th>
                                      {{
                                        translations_attendance.sub_leave_permit
                                      }}
                                    </th>
                                  </tr>
                                </thead>
                                <tbody>
                                  <tr
                                    v-for="(item, index) in tab.data"
                                    :key="item.id"
                                  >
                                    <td scope="row">
                                      {{ index + 1 }}
                                    </td>
                                    <td>
                                      {{ item.employee.nik }}
                                    </td>
                                    <td>
                                      {{ item.employee.fullname }}
                                    </td>
                                    <td>
                                      {{
                                        item.req_update_attendance &&
                                        item.req_update_attendance.status ==
                                          "approve" &&
                                        item.req_update_attendance.is_active ==
                                          true
                                          ? item.req_update_attendance.check_in
                                          : item.check_in || "-"
                                      }}
                                    </td>
                                    <td>
                                      {{
                                        item.req_update_attendance &&
                                        item.req_update_attendance.status ==
                                          "approve" &&
                                        item.req_update_attendance.is_active ==
                                          true
                                          ? item.req_update_attendance.check_out
                                          : item.check_out || "-"
                                      }}
                                    </td>
                                    <td>
                                      <a
                                        v-if="item.lat_in && item.lng_in"
                                        href="#"
                                        :id="'loc-in-' + index"
                                      >
                                        {{ item.lat_in + ", " + item.lng_in }}
                                      </a>
                                      <b-popover
                                        :target="'loc-in-' + index"
                                        triggers="focus"
                                      >
                                        <iframe
                                          width="250px"
                                          height="250px"
                                          frameborder="0"
                                          scrolling="no"
                                          :src="`https://maps.google.com/maps?q=${item.lat_in},${item.lng_in}&hl=id&z=15&amp;output=embed`"
                                        >
                                        </iframe>
                                      </b-popover>
                                    </td>
                                    <td>
                                      <a
                                        v-if="item.lat_out && item.lng_out"
                                        href="#"
                                        :id="'loc-out-' + index"
                                      >
                                        {{ item.lat_out + ", " + item.lng_out }}
                                      </a>
                                      <b-popover
                                        :target="'loc-out-' + index"
                                        triggers="focus"
                                      >
                                        <iframe
                                          width="250px"
                                          height="250px"
                                          frameborder="0"
                                          scrolling="no"
                                          :src="`https://maps.google.com/maps?q=${item.lat_out},${item.lng_out}&hl=id&z=15&amp;output=embed`"
                                        >
                                        </iframe>
                                      </b-popover>
                                    </td>
                                    <td
                                      :class="
                                        !item.flag ? '' : 'bg-dark text-white'
                                      "
                                    >
                                      <b-badge
                                        variant="success"
                                        v-if="
                                          item.req_update_attendance &&
                                          item.req_update_attendance.status ==
                                            'approve' &&
                                          item.req_update_attendance
                                            .is_active == true
                                        "
                                      >
                                        {{
                                          translations_attendance.attendance_updated
                                        }}
                                      </b-badge>
                                      <span v-else>
                                        {{ item.description || "-" }}
                                      </span>
                                    </td>
                                    <td>
                                      <span
                                        v-if="
                                          item.req_update_attendance &&
                                          item.req_update_attendance.status ==
                                            'approve' &&
                                          item.req_update_attendance
                                            .is_active == true &&
                                          item.req_update_attendance.late_in
                                        "
                                        class="text-danger"
                                      >
                                        {{
                                          formatMinute(
                                            item.req_update_attendance.late_in
                                          )
                                        }}
                                      </span>
                                      <span
                                        v-else-if="
                                          !item.req_update_attendance &&
                                          item.late_in
                                        "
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
                                          item.req_update_attendance.status ==
                                            'approve' &&
                                          item.req_update_attendance
                                            .is_active == true &&
                                          item.req_update_attendance.early_out
                                        "
                                        class="text-danger"
                                      >
                                        {{
                                          formatMinute(
                                            item.req_update_attendance.early_out
                                          )
                                        }}
                                      </span>
                                      <span
                                        v-else-if="
                                          !item.req_update_attendance &&
                                          item.early_out
                                        "
                                      >
                                        {{ formatMinute(item.early_out) }}
                                      </span>
                                      <span v-else>-</span>
                                    </td>
                                    <td>
                                      <span
                                        v-if="
                                          item.req_update_attendance &&
                                          item.req_update_attendance.status ==
                                            'approve' &&
                                          item.req_update_attendance
                                            .is_active == true &&
                                          item.req_update_attendance.overtime
                                        "
                                        class="text-success"
                                      >
                                        {{
                                          formatMinute(
                                            item.req_update_attendance.overtime
                                          )
                                        }}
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
                                        v-else-if="
                                          !item.req_update_attendance &&
                                          item.overtime
                                        "
                                        class="text-success"
                                      >
                                        {{ formatMinute(item.overtime) }}
                                      </span>
                                      <span v-else>-</span>
                                    </td>
                                    <td>
                                      <span
                                        v-if="item.submission"
                                        class="text-primary"
                                      >
                                        <inertia-link
                                          v-if="item.submission.dleave"
                                          :href="
                                            route(
                                              __preview_leave,
                                              ['admin', 'super'].includes(
                                                userinfo.roles
                                              )
                                                ? [
                                                    item.employee.id,
                                                    item.submission.id,
                                                  ]
                                                : item.submission.id
                                            )
                                          "
                                        >
                                          {{ item.submission.dleave.code }}
                                        </inertia-link>
                                        <inertia-link
                                          v-if="item.submission.dpermit"
                                          :href="
                                            route(
                                              __preview_permit,

                                              ['admin', 'super'].includes(
                                                userinfo.roles
                                              )
                                                ? [
                                                    item.employee.id,
                                                    item.submission.id,
                                                  ]
                                                : item.submission.id
                                            )
                                          "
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
                          </div>
                        </b-overlay>
                      </b-tab>

                      <!-- Render this if no tabs -->
                      <template #empty>
                        <div class="text-center text-muted">
                          There are no open tabs. Chose filter<br />
                        </div>
                      </template>
                    </b-tabs>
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
    // "dataLeaveReports",
    // "dataExport",
    "dataBranches",
    "errors",
    "flash",
    "userinfo",
    "can",
    "translations_ref",
    "translations_attendance",
    "__api_report",
    // "used_mass_leave",
    // "yearPeriod",
  ],
  metaInfo: { title: "Attendance Report" },
  data() {
    return {
      form: {
        selected: null,
        search: null,
        selectedBranch: null,
      },
      options: [
        { value: null, text: "Choose a Filter" },
        { value: { type: "date", is_ranged: true }, text: "Filter By Date" },
        { value: { type: "month", is_ranged: false }, text: "Filter By Month" },
      ],
      title: this.translations_ref.attendance_report,
      tabs: [],
      activeTab: 0,
      tabCounter: 0,
      request: null,
      isExporting: false,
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
    cancel() {
      if (this.request) this.request.cancel();
    },
    async downloadMonthlyAttendance() {
      this.isExporting = true;
      try {
        console.log("Exporting monthly attendance...");
        const startDate = this.form.search
          ? moment(this.form.search).startOf("month").format("YYYY-MM-DD")
          : moment().startOf("month").format("YYYY-MM-DD");
        const endDate = this.form.search
          ? moment(this.form.search).endOf("month").format("YYYY-MM-DD")
          : moment().endOf("month").format("YYYY-MM-DD");

        const response = await axios.get(
          route("attendance.export-monthly-attendance"),
          {
            params: {
              start_date: startDate,
              end_date: endDate,
              id_user: this.userinfo.id,
            },
          }
        );

        alert(response.data.message); // Notifikasi bahwa export telah dimulai
        const cacheKey = response.data.cache_key;

        // Polling untuk memeriksa status
        const checkStatus = async () => {
          const statusResponse = await axios.get(
            route("attendance.export-status"),
            {
              params: { cache_key: cacheKey },
            }
          );
          if (statusResponse.data.status === "completed") {
            this.isExporting = false;
            alert("Export completed! File is ready to download.");
            window.location.href = statusResponse.data.file_url; // Download file
            clearInterval(interval);
          }
        };

        const interval = setInterval(checkStatus, 30000); // Periksa setiap 5 detik
      } catch (error) {
        console.error("Error starting export:", error);
        this.isExporting = true;
      }
    },
    async changeCheckedBranch(branch) {
      this.form.selectedBranch = branch ? branch : null;
      // try {
      //   console.log(branch);
      //   const tabActive = this.tabs[this.activeTab];
      //   if (!tabActive) {
      //     return;
      //   }
      //   await this.fetchData(tabActive);
      // } catch (error) {}
    },
    formatMinute(time) {
      return time > 2 ? time + " Minutes" : time + " Minute";
    },
    changeSelectedYear(year) {
      this.form.selectedYear = year;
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
    disabledDate(date) {
      const today = moment();
      return date > today;
    },
    onChange() {
      if (!this.form.selected) {
        this.form.search = null;
      }
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    async onActiveTab(newTabIndex, prevTabIndex) {
      console.log(newTabIndex, prevTabIndex);
      this.activeTab = newTabIndex;
      const tabActive = this.tabs[this.activeTab];
      if (!tabActive || tabActive.isLoad) {
        return;
      }
      try {
        await this.fetchData(tabActive);
      } catch (error) {}
    },
    async fetchData(tabActive) {
      try {
        this.cancel();
        let axiosSource = axios.CancelToken.source();
        this.request = { cancel: axiosSource.cancel };

        const { data } = await axios.get(
          route(this.__api_report, {
            date: tabActive.title,
            branch: this.form.selectedBranch ?? null,
          }),
          {
            cancelToken: axiosSource.token,
          }
        );
        this.tabs = [
          ...this.tabs.map((tab) => {
            if (tab.title === tabActive.title) {
              tab.data = data;
              tab.isLoad = true;
            }
            return tab;
          }),
        ];
      } catch (error) {}
    },
    exportExcel() {
      const tabActive = this.tabs[this.activeTab];
      const branchActive = _.find(
        this.dataBranches,
        (branch) => branch.id == this.form.selectedBranch
      );
      const branchTitle = branchActive ? "-" + branchActive.branch_name : "";
      const dataFile = tabActive.data.map((element) => ({
        ...element,
        employee_name: element.employee.fullname,
        nik: element.employee.nik,
        code:
          element.submission == null
            ? "-"
            : element.submission.dpermit
            ? element.submission.dpermit.code
            : element.submission.dleave
            ? element.submission.dleave.code
            : "-",
        check_in:
          element.req_update_attendance &&
          element.req_update_attendance.status == "approve" &&
          element.req_update_attendance.is_active == true
            ? element.req_update_attendance.check_in
            : element.check_in || "-",
        check_out:
          element.req_update_attendance &&
          element.req_update_attendance.status == "approve" &&
          element.req_update_attendance.is_active == true
            ? element.req_update_attendance.check_out
            : element.check_out || "-",
        description:
          element.req_update_attendance &&
          element.req_update_attendance.status == "approve" &&
          element.req_update_attendance.is_active == true
            ? "attendance updated"
            : element.description || "-",
        late_in:
          element.req_update_attendance &&
          element.req_update_attendance.status == "approve" &&
          element.req_update_attendance.is_active == true &&
          element.req_update_attendance.late_in
            ? this.formatMinute(element.req_update_attendance.late_in)
            : element.late_in
            ? this.formatMinute(element.late_in)
            : "-",
        early_out:
          element.req_update_attendance &&
          element.req_update_attendance.status == "approve" &&
          element.req_update_attendance.is_active == true &&
          element.req_update_attendance.early_out
            ? this.formatMinute(element.req_update_attendance.early_out)
            : element.early_out
            ? this.formatMinute(element.early_out)
            : "-",
        overtime:
          element.req_update_attendance &&
          element.req_update_attendance.status == "approve" &&
          element.req_update_attendance.is_active == true &&
          element.req_update_attendance.overtime
            ? this.formatMinute(element.req_update_attendance.overtime)
            : // ? element.working_hour
            //   ? this.$moment(
            //       element.req_update_attendance.check_out,
            //       "H:m"
            //     ).diff(
            //       this.$moment(element.working_hour.time_out, "H:m"),
            //       "minutes"
            //     ) + " Minutes"
            //   : "-"
            element.overtime
            ? this.formatMinute(element.overtime)
            : "-",
        id_type: element.id_type,
        is_req_update: _.isNull(element.req_update_attendance)
          ? false
          : element.req_update_attendance.is_active,
      }));
      let month = moment().format("MMMM YYYY");
      this.customSaveExcel({
        data: dataFile,
        filterable: true,
        fileName: "Attendance-File" + branchTitle + "-" + tabActive.title,
        columns: [
          {
            field: "nik",
            title: this.translations_attendance.nik,
          },
          { field: "employee_name", title: this.translations_attendance.name },
          { field: "check_in", title: this.translations_attendance.time_in },
          { field: "check_out", title: this.translations_attendance.time_out },
          { field: "description", title: this.translations_attendance.desc },
          { field: "late_in", title: this.translations_attendance.come_late },
          { field: "early_out", title: this.translations_attendance.early_out },
          { field: "overtime", title: this.translations_attendance.overtime },
          {
            field: "code",
            title: this.translations_attendance.sub_leave_permit,
          },
          { field: "id_type", title: "Attendance Type ID" },
          { field: "is_req_update", title: "Request Update Attendance" },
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
          //set cells color if type is permit or leave
          if (_.includes([4, 5], row.cells[9].value)) {
            row.cells.forEach((cell) => {
              cell.background = "#ffdb99";
              cell.textAlign = "center";
            });
          }
          //set cells color if type is holiday or offday
          if (_.includes([7, 8], row.cells[9].value)) {
            row.cells.forEach((cell) => {
              cell.background = "#aabbcc";
              cell.textAlign = "center";
            });
          }
          //set cells color if type is absent
          if (
            !row.cells[10].value &&
            _.includes([10, 11, 12, 13], row.cells[9].value)
          ) {
            row.cells.forEach((cell) => {
              cell.background = "#ed7979";
              cell.textAlign = "center";
            });
          }
          //set cells color if type is overtime
          if (row.cells[9].value == 16) {
            row.cells.forEach((cell) => {
              cell.background = "#aaccb8";
              cell.textAlign = "center";
            });
          }
        }
        index++;
      });
      toDataURL(options).then(saveFn);
    },
  },
  watch: {
    form: {
      handler: throttle(function () {
        let range;

        if (this.form.search == null || typeof this.form.search === "undefined")
          return;

        if (typeof this.form.search === "object") {
          range = moment.range(
            this.form.search.map((strDate) => moment(strDate))
          );
        } else if (typeof this.form.search === "string") {
          range = moment.range([
            moment(this.form.search),
            moment(this.form.search).endOf("month"),
          ]);
        }

        const dates = Array.from(range.by("days"));
        this.tabs = [
          ...dates.map((m) => {
            return {
              title: m.format("YYYY-MM-DD"),
              isLoad: false,
              data: [],
            };
          }),
        ];
        this.activeTab = 0;
        const tabActive = this.tabs[0];
        this.fetchData(tabActive);
      }, 150),
      deep: true,
    },
  },
};
</script>

<style lang="scss">
#table-report-attendance.table-responsive {
  max-height: 400px;
}

#table-report-attendance thead {
  position: sticky;
  top: -1px;
}

#tab-attendance .nav-tabs {
  overflow-x: auto;
  overflow-y: hidden;
  flex-wrap: nowrap;
}

#tab-attendance .nav-tabs .nav-link {
  white-space: nowrap;
  border: 1px solid transparent;
  border-top-left-radius: 0;
  border-top-right-radius: 0;
  border-bottom-left-radius: 0.35rem;
  border-bottom-right-radius: 0.35rem;
}

#tab-attendance .nav-tabs .nav-link.active,
.nav-tabs .nav-item.show .nav-link {
  color: #4e73df !important;
  background-color: #fff;
  border-color: #fff #dddfeb #dddfeb #dddfeb;
}

#tab-attendance .nav-item {
  margin-bottom: 0px !important;
  margin-top: -1px !important;
}
</style>
