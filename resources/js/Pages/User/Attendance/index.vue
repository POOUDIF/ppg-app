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
                      {{ userinfo.employee.nik }} -
                      {{ userinfo.employee.fullname }}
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
                  <date-picker
                    v-model="selectedMonth"
                    valueType="format"
                    disabled
                    type="month"
                    :default-value="selectedMonth"
                  ></date-picker>
                </div>
                <!-- table news -->
                <div class="table-responsive">
                  <table class="table mt-4">
                    <thead class="table-primary text-dark">
                      <tr>
                        <!-- <th scope="col">#</th> -->
                        <th scope="col">
                          {{ translations_attendance.attendance_date }}
                        </th>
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
                        <th scope="col"></th>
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
                                      id_subordinate: item.id_employee,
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
                                        id_subordinate: item.id_employee,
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
                                    id_subordinate: item.id_employee,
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
                                      id_subordinate: item.id_employee,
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
                        <td :class="!item.flag ? '' : 'bg-dark text-white'">
                          <div
                            class="d-flex flex-column"
                            v-if="
                              item.req_update_attendance &&
                              item.req_update_attendance.status == 'approve' &&
                              item.req_update_attendance.is_active == true
                            "
                          >
                            <b-badge variant="success">
                              {{ translations_attendance.attendance_updated }}
                            </b-badge>
                            <small
                              >at
                              <span class="font-weight-light">{{
                                item.req_update_attendance.updated_at
                                  | moment("D/M/Y hh:mm:ss")
                              }}</span></small
                            >
                          </div>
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
                              item.req_update_attendance.status == 'approve' &&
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
                                  'leave.status.preview',
                                  item.submission.id
                                )
                              "
                            >
                              {{ item.submission.dleave.code }}
                            </inertia-link>
                            <inertia-link
                              v-if="item.submission.dpermit"
                              :href="
                                route('permit.preview', item.submission.id)
                              "
                            >
                              {{ item.submission.dpermit.code }}
                            </inertia-link>
                          </span>
                          <span v-else>-</span>
                        </td>
                        <td>
                          <b-button-group size="sm">
                            <b-button
                              v-if="
                                !item.id_submission &&
                                canRequestUpdate(item.attendance_date)
                              "
                              :variant="
                                item.req_update_attendance &&
                                item.req_update_attendance.status ==
                                  'approve' &&
                                item.req_update_attendance.is_active == true
                                  ? 'outline-success'
                                  : 'outline-primary'
                              "
                              v-b-modal.modal-form-req-attendance
                              v-b-tooltip.hover
                              title="Request Update Data Attendance"
                              @click="attendance = item"
                              ><i
                                class="fa fa-calendar-check"
                                aria-hidden="true"
                              ></i
                            ></b-button>
                          </b-button-group>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <!-- <Pagination :links="dataEmployees.links" /> -->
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
      :indexPresence="attendance"
      :dataAttendances="dataAttendances"
      @onSubmit="$inertia.reload()"
    />
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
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
    "translations_attendance",
    // "filters",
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
      selectedMonth: moment().format("Y-MM"),
      //   ],
      attendance: {},
      //   form: {
      //     search: this.filters.search,
      //   },
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    VueMonthlyPicker,
    ModalFormReqAttendance,
    ActivityLog,
  },
  computed: {},
  methods: {
    formatMinute(time) {
      return time > 2 ? time + " Minutes" : time + " Minute";
    },
    exportExcel() {
      const dataFile = this.dataAttendances.map((element) => ({
        ...element,
        employee_name: this.userinfo.employee.fullname,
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
      //   const d = new Date();
      let month = moment().format("MMMM YYYY");
      //   let year = d.getFullYear();
      this.customSaveExcel({
        data: dataFile,
        filterable: true,
        fileName:
          "Attendance-File" +
          "-" +
          month +
          "-" +
          this.userinfo.employee.fullname,
        columns: [
          { field: "attendance_date", title: "Presence Date" },
          { field: "employee_name", title: "Employee Name" },
          { field: "check_in", title: "Time In" },
          { field: "check_out", title: "Time Out" },
          { field: "description", title: "Description" },
          { field: "late_in", title: "Come In Late" },
          { field: "early_out", title: "Early Out" },
          { field: "overtime", title: "Overtime" },
          { field: "code", title: "Submission Leave/Permit" },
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
          });
        }
        if (row.type === "data") {
          //set cells color if type is permit or leave
          if (_.includes([4, 5], row.cells[9].value)) {
            row.cells.forEach((cell) => {
              cell.background = "#ffdb99";
            });
          }
          //set cells color if type is holiday or offday
          if (_.includes([7, 8], row.cells[9].value)) {
            row.cells.forEach((cell) => {
              cell.background = "#aabbcc";
            });
          }
          //set cells color if type is absent
          if (
            !row.cells[10].value &&
            _.includes([10, 11, 12, 13], row.cells[9].value)
          ) {
            row.cells.forEach((cell) => {
              cell.background = "#ed7979";
            });
          }
          //set cells color if type is overtime
          if (row.cells[9].value == 16) {
            row.cells.forEach((cell) => {
              cell.background = "#aaccb8";
            });
          }
        }
        index++;
      });
      toDataURL(options).then(saveFn);
    },
    formatDate(date) {
      return new Date(date).toLocaleDateString("en-us", {
        weekday: "long",
        year: "numeric",
        month: "short",
        day: "numeric",
      });
      //   return new Intl.DateTimeFormat("en-Us", { dateStyle: `long` }).format(
      //     new Date(date)
      //   );
    },
    // onFileChange() {
    //   this.submitState = true;
    //   this.$page.flash.danger = null;
    //   let file = this.$refs.employeeFile.files[0];
    //   if (!file) {
    //     this.submitState = false;
    //     return;
    //   }
    //   if (
    //     file.type !== "application/vnd.ms-excel" &&
    //     file.type !==
    //       "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
    //   ) {
    //     this.$page.flash.danger = "Excel file support only.";
    //     this.$refs.employeeFile.value = null;
    //     this.submitState = false;
    //     return;
    //   }
    //   var formData = new FormData();
    //   formData.append("file", file);
    //   this.$inertia.post(this.route(this.__importexcel), formData).then(() => {
    //     this.submitState = false;
    //     this.$refs.employeeFile.value = null;
    //   });
    // },
    canRequestUpdate(date) {
      const attendanceDate = moment(date);
      const now = moment();
      if (now.diff(attendanceDate, "days") <= 7) {
        return true;
      }
      return false;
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
