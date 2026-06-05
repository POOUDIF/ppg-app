<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations_attendance.employee }}
      </h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card>
          <keep-alive>
            <div class="row">
              <div class="col-12">
                <div class="row">
                  <div class="col-12">
                    <h1 class="h3 mb-0 text-gray-800">
                      {{ translations_attendance.emp_attendance }}
                      {{ employee.nik }} -
                      {{ employee.fullname }}
                    </h1>
                    <b-button
                      variant="outline-primary float-right"
                      class="my-2 mr-2 btn-file"
                      @click="exportExcel"
                      ><i class="fa-solid fa-file-export"></i> Export Excel
                    </b-button>
                    <!-- <b-button
                      variant="outline-primary float-right"
                      class="my-2 mr-2 btn-file"
                      ><i class="fa-solid fa-file-export"></i> Export Excel<input
                        type="file"
                        ref="employeeFile"
                        accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel"
                        @change="onFileChange"
                    /></b-button> -->
                  </div>
                </div>
                <div>
                  <div class="pl-0 col-sm-3">
                    <b-form-select
                      v-model="form.selected"
                      :options="options"
                      v-on:change="onChange"
                    ></b-form-select>
                  </div>
                  <div class="mt-3">
                    <date-picker
                      v-if="form.selected == 'date'"
                      v-model="form.search"
                      type="date"
                      valueType="YYYY-MM-DD"
                      range
                      :disabled-date="disabledThreeMonthBefore"
                      :clearable="false"
                    ></date-picker>

                    <date-picker
                      v-if="form.selected == 'month'"
                      v-model="form.search"
                      valueType="YYYY-MM-DD"
                      type="month"
                      :disabled-date="disabledThreeMonthBefore"
                      :clearable="false"
                    ></date-picker>
                  </div>
                </div>
                <!-- table news -->
                <div class="table-responsive">
                  <table class="table mt-4">
                    <thead class="table-primary text-dark">
                      <tr>
                        <!-- <th scope="col">#</th> -->
                        <th scope="col">{{ translations_attendance.date }}</th>
                        <th scope="col">
                          {{ translations_attendance.time_in }}
                        </th>
                        <th scope="col">
                          {{ translations_attendance.time_out }}
                        </th>
                        <th scope="col">
                          {{ translations_attendance.selfie_in }}
                        </th>
                        <th scope="col">
                          {{ translations_attendance.selfie_out }}
                        </th>
                        <th scope="col">
                          {{ translations_attendance.checkin_loc }}
                        </th>
                        <th scope="col">
                          {{ translations_attendance.checkout_loc }}
                        </th>
                        <th scope="col">{{ translations_attendance.desc }}</th>
                        <th scope="col">
                          {{ translations_attendance.come_late }}
                        </th>
                        <th scope="col">
                          {{ translations_attendance.early_out }}
                        </th>
                        <th scope="col">
                          {{ translations_attendance.overtime }}
                        </th>
                        <th scope="col">
                          {{ translations_attendance.sub_leave_permit }}
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="(item, index) in dataAttendances"
                        :key="item.id"
                      >
                        <!-- <th scope="row">
                        {{
                          (filters.page !== undefined
                            ? filters.page - 1
                            : 1 - 1) *
                            perPage +
                          index +
                          1
                        }}
                      </th> -->
                        <!-- <td >
                        {{ index }}
                      </td> -->
                        <td>
                          {{ item.attendance_date | moment("DD/MM/YYYY") }}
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
                        <td>
                          <img
                            :id="'popover-file-in-' + index"
                            v-if="item.file_in"
                            :src="
                              item.file_in
                                ? item.file_in.length > 100
                                  ? item.file_in
                                  : route('download.attendance-checkInOut', {
                                      name: item.file_in,
                                      employeeAttendance: item.id,
                                      id_subordinate: item.id_employee
                                    })
                                : ''
                            "
                            alt="image check in"
                            width="50px"
                            class="img-thumbnail"
                          />
                          <b-popover
                            v-if="item.file_in"
                            :target="'popover-file-in-' + index"
                            triggers="hover"
                          >
                            <img
                              v-if="item.file_in"
                              :src="
                                item.file_in
                                  ? item.file_in.length > 100
                                    ? item.file_in
                                    : route('download.attendance-checkInOut', {
                                        name: item.file_in,
                                        employeeAttendance: item.id,
                                        id_subordinate: item.id_employee
                                      })
                                  : ''
                              "
                              alt="image check in"
                              width="300px"
                              class="img-thumbnail"
                            />
                          </b-popover>
                        </td>
                        <td>
                          <img
                            :id="'popover-file-out-' + index"
                            v-if="item.file_out"
                            :src="
                              item.file_out.length > 100
                                ? item.file_out
                                : route('download.attendance-checkInOut', {
                                    name: item.file_out,
                                    employeeAttendance: item.id,
                                    id_subordinate: item.id_employee
                                  })
                            "
                            alt="image check out"
                            width="50px"
                            class="img-thumbnail"
                          />
                          <b-popover
                            :target="'popover-file-out-' + index"
                            triggers="hover"
                          >
                            <img
                              v-if="item.file_out"
                              :src="
                                item.file_out.length > 100
                                  ? item.file_out
                                  : route('download.attendance-checkInOut', {
                                      name: item.file_out,
                                      employeeAttendance: item.id,
                                      id_subordinate: item.id_employee
                                    })
                              "
                              alt="image check out"
                              width="300px"
                              class="img-thumbnail"
                            />
                          </b-popover>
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
                              :src="
                                `https://maps.google.com/maps?q=${item.lat_in},${item.lng_in}&hl=id&z=15&amp;output=embed`
                              "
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
                              :src="
                                `https://maps.google.com/maps?q=${item.lat_out},${item.lng_out}&hl=id&z=15&amp;output=embed`
                              "
                            >
                            </iframe>
                          </b-popover>
                        </td>
                        <td :class="!item.flag ? '' : 'bg-dark text-white'">
                          <b-badge
                            variant="success"
                            v-if="
                              item.req_update_attendance &&
                                item.req_update_attendance.status ==
                                  'approve' &&
                                item.req_update_attendance.is_active == true
                            "
                          >
                            {{ translations_attendance.attendance_updated }}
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
                                item.req_update_attendance.is_active == true &&
                                item.req_update_attendance.late_in
                            "
                            class="text-danger"
                          >
                            {{
                              formatMinute(item.req_update_attendance.late_in)
                            }}
                          </span>
                          <span
                            v-else-if="
                              !item.req_update_attendance && item.late_in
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
                                item.req_update_attendance.is_active == true &&
                                item.req_update_attendance.early_out
                            "
                            class="text-danger"
                          >
                            {{
                              formatMinute(item.req_update_attendance.early_out)
                            }}
                          </span>
                          <span
                            v-else-if="
                              !item.req_update_attendance && item.early_out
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
                                item.req_update_attendance.is_active == true &&
                                item.req_update_attendance.overtime
                            "
                            class="text-success"
                          >
                            {{
                              formatMinute(item.req_update_attendance.overtime)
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
                              !item.req_update_attendance && item.overtime
                            "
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
                                route(
                                  __preview_leave,
                                  ['admin', 'super'].includes(userinfo.roles)
                                    ? [employee.id, item.submission.id]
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

                                  ['admin', 'super'].includes(userinfo.roles)
                                    ? [employee.id, item.submission.id]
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
            </div>
          </keep-alive>
        </b-card>
      </div>
    </div>
    <div class="row mt-2" v-if="dataActivities.length > 0">
      <div class="col">
        <ActivityLog :dataActivities="dataActivities" typeLog="employee" />
      </div>
    </div>
    <modal-form-req-attendance
      :indexPresence="idItemPresenceClicked"
      :dataAttendances="dataAttendances"
    />
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
// import ModalFormPresence from "@/components/ModalFormPresence";
import throttle from "lodash/throttle";
import pickBy from "lodash/pickBy";
import mapValues from "lodash/mapValues";
import VueMonthlyPicker from "vue-monthly-picker";
import { workbookOptions, toDataURL } from "@progress/kendo-vue-excel-export";
import { saveAs } from "@progress/kendo-file-saver";
import ModalFormReqAttendance from "@/components/ModalFormReqAttendance.vue";
import ActivityLog from "@/components/ActivityLog";

export default {
  props: [
    "dataAttendances",
    "dataActivities",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "employee",
    "__preview_leave",
    "__preview_permit",
    "filters",
    "translations_attendance"
    // "perPage",
    // "__create",
    // "__edit",
    // "__show",
    // "__presence",
    // "__destroy",
    // "__index",
    // "__importexcel",
  ],
  metaInfo: { title: "Employee Attendance" },
  data() {
    return {
      options: [
        { value: null, text: "Choose a Filter" },
        { value: "date", text: "Filter By Date" },
        { value: "month", text: "Filter By Month" }
      ],
      idItemPresenceClicked: null,
      form: {
        selected: null,
        search: this.filters.search
      }
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    // ModalFormPresence,
    VueMonthlyPicker,
    ModalFormReqAttendance,
    ActivityLog
  },
  computed: {},
  methods: {
    formatMinute(time) {
      return time > 2 ? time + " Minutes" : time + " Minute";
    },
    onChange() {
      if (!this.form.selected) {
        this.form.search = null;
      }
    },
    disabledThreeMonthBefore(date) {
      if (this.userinfo.roles == "admin") return false;
      const today = new Date();
      today.setMonth(today.getMonth() - 3);
      today.setHours(0, 0, 0, 0);

      return date < today;
    },
    exportExcel() {
      const dataFile = this.dataAttendances.map(element => ({
        ...element,
        employee_name: this.employee.fullname,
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
          : element.req_update_attendance.is_active
      }));
      let month = moment().format("MMMM YYYY");
      this.customSaveExcel({
        data: dataFile,
        filterable: true,
        fileName:
          "Attendance-File" +
          "-" +
          (this.form.selected
            ? this.form.selected == "month"
              ? moment(this.form.search).format("MMMM YYYY")
              : moment(this.form.search[0]).format("MMMM YYYY")
            : month) +
          "-" +
          this.employee.fullname,
        columns: [
          {
            field: "attendance_date",
            title: this.translations_attendance.date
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
            title: this.translations_attendance.sub_leave_permit
          },
          { field: "id_type", title: "Attendance Type ID" },
          { field: "is_req_update", title: "Request Update Attendance" }
        ]
      });
    },
    customSaveExcel: function(exportOptions) {
      const saveFn = dataUrl => {
        saveAs(dataUrl, exportOptions.fileName);
      };
      const options = workbookOptions(exportOptions);
      const rows = options.sheets[0].rows;
      let index = 0;
      rows.forEach(row => {
        row.cells.forEach(cell => {
          cell.textAlign = "center";
          cell.borderBottom = "#000000";
          cell.borderLeft = "#000000";
          cell.borderRight = "#000000";
          cell.borderTop = "#000000";
        });
        if (row.type === "header") {
          //set cells color for header
          row.cells.forEach(cell => {
            cell.background = "#000000";
            cell.textAlign = "center";
          });
        }
        if (row.type === "data") {
          //set cells color if type is permit or leave
          if (_.includes([4, 5], row.cells[9].value)) {
            row.cells.forEach(cell => {
              cell.background = "#ffdb99";
              cell.textAlign = "center";
            });
          }
          //set cells color if type is holiday or offday
          if (_.includes([7, 8], row.cells[9].value)) {
            row.cells.forEach(cell => {
              cell.background = "#aabbcc";
              cell.textAlign = "center";
            });
          }
          //set cells color if type is absent
          if (
            !row.cells[10].value &&
            _.includes([10, 11, 12, 13], row.cells[9].value)
          ) {
            row.cells.forEach(cell => {
              cell.background = "#ed7979";
              cell.textAlign = "center";
            });
          }
          //set cells color if type is overtime
          if (row.cells[9].value == 16) {
            row.cells.forEach(cell => {
              cell.background = "#aaccb8";
              cell.textAlign = "center";
            });
          }
        }
        index++;
      });
      toDataURL(options).then(saveFn);
    }
  },
  //   created() {
  //     this.form.search = moment().startOf("month").format("YYYY-MM-DD");
  //   },
  watch: {
    "form.search": {
      handler: throttle(function() {
        let query = pickBy(this.form);
        this.$inertia.replace(
          this.route(
            this.__index,
            Object.keys(query).length ? query : { remember: "forget" }
          )
        );
      }, 150),
      deep: true
    }
  }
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
