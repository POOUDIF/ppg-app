<template>
  <div>
    <b-modal
      id="modal-form-employee-leave"
      :title="modalTitle"
      :ok-title="okTitle"
      :cancel-title="cancelTitle"
      @ok="handleOkFormLeave"
      :ok-disabled="okDisable || isModalFormBusy"
      @show="getData"
      @hidden="resetModalFormLeave"
      size="lg"
      scrollable
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitLeave">
          <b-card-body>
            <b-col col lg="12" md="auto">
              <!-- <b-form-group label="Year Period:" v-slot="{ ariaDescribedby }">
                <v-select
                  placeholder="-- Select Year --"
                  label="year"
                  :options="dataYears"
                  v-model="selectedYear"
                  @option:selected="changeSelected"
                  @input="changeSelected"
                  :aria-describedby="ariaDescribedby"
                >
                </v-select>
              </b-form-group> -->
              <b-form-group
                :label="translations_leave.employee"
                label-for="input-title"
                v-if="['admin', 'super'].includes(this.$page.userinfo.roles)"
              >
                <v-select
                  :get-option-label="getOptionLabel"
                  :placeholder="translations_leave.placeholder_emp"
                  :options="dataEmployeesBOD"
                  :reduce="(employee) => employee.id"
                  v-model="form.employee"
                ></v-select>
                <!-- <b-form-invalid-feedback v-if="errors.title">
                    {{ errors.title[0] }}
                  </b-form-invalid-feedback> -->
              </b-form-group>
              <b-form-group
                :label="translations_leave.leave_type"
                label-for="input-title"
                :invalid-feedback="errorsField.type ? errorsField.type[0] : ''"
                :state="errorsField.type ? false : null"
              >
                <v-select
                  label="name"
                  :placeholder="translations_leave.placeholder_type"
                  :options="dataLeaveTypesEmp"
                  :reduce="(type) => type.id"
                  v-model="form.type"
                >
                </v-select>
                <b-form-invalid-feedback v-if="errorsField.type">
                  {{ errorsField.type[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group>
                <b-form-checkbox
                  id="checkbox-1"
                  v-model="form.status_bl"
                  name="checkbox-1"
                  :value="true"
                  :unchecked-value="false"
                  v-if="showBlockLeave"
                >
                  {{ translations_leave.block_leave }}
                </b-form-checkbox>
              </b-form-group>
              <b-form-group
                :label="translations_leave.handover"
                label-for="input-title"
                :invalid-feedback="
                  errorsField.handover ? errorsField.handover[0] : ''
                "
                :state="errorsField.handover ? false : null"
                v-if="!createLeaveBOD"
              >
                <v-select
                  label="name"
                  :placeholder="translations_leave.placeholder_emp"
                  :options="dataEmployees"
                  :reduce="(employee) => employee.id"
                  v-model="form.handover"
                >
                </v-select>
                <b-form-invalid-feedback v-if="errorsField.handover">
                  {{ errorsField.handover[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group
                :label="translations_leave.from"
                :invalid-feedback="errorsField.from ? errorsField.from[0] : ''"
                :state="errorsField.from ? false : null"
              >
                <b-input-group>
                  <date-picker
                    v-model="form.from"
                    :input-class="
                      !errorsField.from
                        ? 'form-control'
                        : 'form-control is-invalid'
                    "
                    :disabled-date="disabledDate"
                    :placeholder="translations_leave.placeholder_date"
                    valueType="format"
                    style="width: 700px"
                  ></date-picker>
                </b-input-group>
                <b-form-invalid-feedback v-if="errorsField.from">
                  {{ errorsField.from[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group
                :label="translations_leave.until"
                :invalid-feedback="
                  errorsField.until ? errorsField.until[0] : ''
                "
                :state="errorsField.until ? false : null"
              >
                <b-input-group>
                  <date-picker
                    v-model="form.until"
                    :input-class="
                      !errorsField.until
                        ? 'form-control'
                        : 'form-control is-invalid'
                    "
                    :disabled-date="disabledDate"
                    :placeholder="translations_leave.date"
                    valueType="format"
                    :default-value="form.from"
                    :disabled="form.from == null ? true : useDisable"
                    style="width: 700px"
                  ></date-picker>
                </b-input-group>
                <b-form-invalid-feedback v-if="errorsField.until">
                  {{ errorsField.until[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group
                :label="translations_leave.reason"
                label-for="input-title"
                :invalid-feedback="
                  errorsField.reason ? errorsField.reason[0] : ''
                "
                :state="errorsField.reason ? false : null"
              >
                <b-form-textarea
                  id="input-title"
                  type="text"
                  name="reason"
                  v-model="form.reason"
                  :placeholder="translations_leave.reason"
                  rows="3"
                  max-rows="6"
                  trim
                  :state="errorsField.reason ? false : null"
                ></b-form-textarea>
              </b-form-group>
              <b-form-group
                :label="translations_leave.used_leave"
                label-for="input-title"
                :invalid-feedback="errorsField.use ? errorsField.use[0] : ''"
                :state="errorsField.use ? false : null"
              >
                <b-badge class="mb-2" variant="success" v-if="form.type != 3"
                  >{{ translations_leave.remaining }}:
                  {{ remains_quota }}</b-badge
                >
                <b-form-input
                  id="input-title"
                  type="number"
                  name="use"
                  v-model="form.use"
                  :placeholder="translations_leave.placeholder_used"
                  readonly
                  trim
                  :state="errorsField.use ? false : null"
                ></b-form-input>
              </b-form-group>
              <b-form-group
                :label="translations_leave.others"
                label-for="input-title"
              >
                <b-form-textarea
                  id="input-title"
                  type="text"
                  name="others"
                  v-model="form.others"
                  :placeholder="translations_leave.others"
                  rows="3"
                  max-rows="6"
                  trim
                ></b-form-textarea>
              </b-form-group>
              <b-form-group
                id="input-group-text"
                :label="translations_leave.attachment"
                label-for="input-text"
              >
                <div class="table-responsive" v-if="leave">
                  <table class="table">
                    <thead>
                      <tr>
                        <th>File</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="(attachment, index) in leave.attachment"
                        :key="index"
                      >
                        <td>
                          <a
                            :href="
                              route('download.submission-attachment', {
                                name: attachment.name,
                                dSubmissionAttachment: attachment.id,
                              })
                            "
                            target="_blank"
                            rel="noopener noreferrer"
                          >
                            {{ attachment.real_name }}
                          </a>
                        </td>
                        <td>
                          <b-button
                            size="sm"
                            variant="danger"
                            @click="removeAttachment(attachment.id)"
                            >{{ translations_leave.remove }}</b-button
                          >
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <VueFileAgent
                  class="mb-2"
                  ref="vueFileAgent"
                  :theme="'list'"
                  :multiple="false"
                  :deletable="true"
                  :meta="true"
                  :accept="'.rar,.zip,.png,.jpeg,.jpg,.xls,.xlsx,.doc,.docx,.pdf'"
                  :maxSize="'25MB'"
                  :maxFiles="1"
                  :helpText="'Choose images, pdf, excel, pdf, rar or word files'"
                  :errorText="{
                    type: 'Invalid file type. Only images, excel, pdf, rar, zip and word files allowed',
                    size: 'Files should not exceed 25MB in size',
                  }"
                  @select="filesSelected($event)"
                  @beforedelete="onBeforeDelete($event)"
                  @delete="fileDeleted($event)"
                  v-model="fileRecords"
                ></VueFileAgent>
              </b-form-group>
            </b-col>
          </b-card-body>
        </b-form>
      </b-overlay>
    </b-modal>
  </div>
</template>

<script>
export default {
  props: {
    leave: {
      type: Object,
      default: {},
    },
    createLeaveBOD: {
      type: Boolean,
      default: false,
    },
    dataLeaveTypes: {
      type: Array,
      default: [],
    },
    dataLeaveDate: {
      type: Array,
      default() {
        return [];
      },
    },
    dataPermitDate: {
      type: Array,
      default() {
        return [];
      },
    },
    remainAnnualQuotas: {
      type: Number,
      default: 0,
    },
    errorsData: {
      type: Object,
      default: {},
    },
  },
  data() {
    return {
      dataEmployees: [],
      dataEmployeesBOD: [],
      dataLeaveQuotaBOD: null,
      dataLeaveTypesEmp: [],
      dataLeaveDateBOD: [],
      dataPermitDateBOD: [],
      errorsField: {},
      fileRecords: [],
      form: {
        emp_leave_quota: null,
        type: null,
        handover: null,
        from: null,
        until: null,
        reason: null,
        use: 0,
        others: null,
        status_bl: false,
      },
      id_form: null,
      isModalFormBusy: false,
      modalTitle: "",
      okDisable: false,
      useDisable: true,
      okTitle: this.$page.translations_leave.save,
      cancelTitle: this.$page.translations_leave.cancel,
      showBlockLeave: false,
      remains_quota: 0,
      remain_annual_leave_bod: null,
      used_maternity_leave_bod: null,
      uploadUrl: "#",
      uploadHeaders: {
        "X-Test-Header": "vue-file-agent",
        "X-CSRF-TOKEN": this._token,
      },
      url_add_data_leave: "leave.store",
      url_delete_data_attachment: "leave.draft.destroy-attach",
      url_get_employee: "ref.employee-select",
      url_get_employee_bod: "ref.employee-bod",
      url_get_leave_type_bod: "ref.annual-period",
      url_get_working_hour: "ref.working-hour",
      url_get_used_leave: "leave.used-all-leave",
      url_get_leave_type: "ref.leave-type",
      url_get_submission_date: "submission.date",
      url_update_data_leave: "leave.update",
      //   working_hour: null,
      dataWorkingHours: [],
      translations_leave: this.$page.translations_leave,
    };
  },
  beforeMount() {
    this.busy = true;
    Promise.all([
      this.getEmployees(),
      this.getEmployeesBOD(),
      this.getWorkingHours(),
    ]).then((results) => {
      this.busy = false;
      this.dataEmployees = [...results[0].data.data];
      this.dataEmployeesBOD = [...results[1].data];
      this.dataWorkingHours = [...results[2].data.data];
    });
    // this.selectedYear = new Date(Date.now()).getFullYear();
    // this.changeSelected();
  },

  watch: {
    "form.employee": function (val) {
      if (val) {
        // this.getDataLeaveTypes(val);
        this.remains_quota = 0;
        this.form.type = null;
        this.getDataLeaveQuotaBOD(val);
      } else {
        this.remains_quota = 0;
        this.form.type = null;
      }
    },
    "form.status_bl": function (val) {
      if (val && this.$page.userinfo.roles != "admin") {
        this.form.use = this.$parent.$parent.remainsBlockLeave;
        this.remains_quota = this.$parent.$parent.remainsBlockLeave;
        this.useDisable = true;
        this.form.until = null;
      } else {
        this.form.use = 0;
        this.useDisable = false;
        if (this.form.type == 1)
          this.remains_quota = this.$parent.$parent.remainAnnualQuotas;
      }
    },
    "form.type": function (val) {
      if (val) {
        let leave_type = _.find(this.dataLeaveTypesEmp, function (o) {
          return o.id == val;
        });

        // reset field
        if (!this.id_form && this.$page.userinfo.roles == "user") {
          this.form = {
            emp_leave_quota: null,
            type: val,
            handover: null,
            from: null,
            until: null,
            reason: null,
            use: 0,
            others: null,
            status_bl: false,
          };
        }

        if (this.$page.userinfo.roles == "user") {
          switch (leave_type.alias) {
            case "AL":
              this.remains_quota = this.form.status_bl
                ? this.$parent.$parent.remainsBlockLeave
                : this.remainAnnualQuotas;
              this.form.emp_leave_quota = this.$page.empLeaveQuota.id;
              this.showBlockLeave = this.$page.used_block_leave
                ? this.$page.used_block_leave.total > 0
                  ? false
                  : true
                : !this.$page.empLeaveQuota.is_special;
              this.useDisable = this.form.status_bl ? true : false;
              break;
            case "ML":
              this.form.emp_leave_quota = null;
              this.remains_quota =
                parseInt(this.$page.appconfig.limit_leave_maternity) -
                parseInt(this.$page.used_maternity_leave_now);
              this.showBlockLeave = false;
              this.useDisable = true;
              break;
            case "LOD":
              this.form.emp_leave_quota = null;
              this.showBlockLeave = false;
              this.useDisable = true;
              break;
            default:
              this.form.emp_leave_quota = null;
              this.showBlockLeave = false;
              break;
          }
        } else {
          //in form admin
          if (leave_type.alias == "AL") {
            this.remains_quota = parseInt(this.remain_annual_leave_bod);
            this.useDisable = false;
            this.form.emp_leave_quota = this.dataLeaveQuotaBOD.id;
          } else if (leave_type.alias == "ML") {
            this.remains_quota =
              parseInt(this.$page.appconfig.limit_leave_maternity) -
              parseInt(this.used_maternity_leave_bod);
          } else {
            this.form.emp_leave_quota = null;
          }
        }
      } else {
        this.form.emp_leave_quota = null;
        this.form.status_bl = false;
        this.showBlockLeave = false;
      }
    },
    "form.use": function (val) {
      if (val) {
        let type_id = this.form.type;
        let remains_annual_quota = this.remains_quota - val;
        let used_maternity =
          parseInt(this.$page.used_maternity_leave_now) + parseInt(val);
        let leave_type = _.find(this.dataLeaveTypesEmp, function (o) {
          return o.id == type_id;
        });

        //in form user
        if (this.$page.userinfo.roles != "admin" && !this.createLeaveBOD) {
          switch (leave_type.alias) {
            case "AL":
              if (remains_annual_quota < this.$page.appconfig.limit_leave) {
                this.errorsField.use = [
                  this.translations_leave.msg_error_quota_al,
                ];
                this.okDisable = true;
              } else {
                this.errorsField.use = null;
                this.okDisable = false;
              }
              break;
            case "ML":
              if (used_maternity > this.$page.appconfig.limit_leave_maternity) {
                this.errorsField.use = [
                  this.translations_leave.msg_error_quota_ml,
                ];
                this.okDisable = true;
              } else {
                this.errorsField.use = null;
                this.okDisable = false;
              }
              break;
            case "LOD":
              let startDate = moment(this.form.from);
              let untilDate = moment(this.form.until);
              let diffMonths = untilDate.diff(startDate, "months", true);
              if (diffMonths < 1 || diffMonths > 3) {
                this.errorsField.use = [this.translations_leave.msg_error_lod];
                this.okDisable = true;
              } else {
                this.errorsField.use = null;
                this.okDisable = false;
              }
              break;
            default:
              this.errorsField.use = null;
              this.okDisable = false;
              break;
          }
        }
      } else {
        this.errorsField.use = null;
        this.okDisable = false;
      }
    },
    "form.from": function (val) {
      if (val) {
        let type_id = this.form.type;
        let leave_type = _.find(this.dataLeaveTypesEmp, function (o) {
          return o.id == type_id;
        });

        if (leave_type.alias == "ML") {
          this.form.until = moment(val).add(3, "months").format("YYYY-MM-DD");
          this.form.use = 1;
          this.useDisable = true;
        }

        if (this.form.status_bl) {
          this.form.use = this.$parent.$parent.remainsBlockLeave;
          this.form.until = moment(
            this.getBlockDate(val, this.form.use)
          ).format("YYYY-MM-DD");
        }
        if (!this.form.status_bl && leave_type.alias != "ML")
          this.useDisable = false;
      } else {
        this.form.until = null;
      }
    },
    "form.until": function (val) {
      let type_id = this.form.type;
      let leave_type = _.find(this.dataLeaveTypesEmp, function (o) {
        return o.id == type_id;
      });

      if (val && leave_type.alias != "ML") {
        const fromDate = moment(this.form.from);
        const untilDate = moment(val);
        const sunday = 0;
        const saturday = 6;
        let check_wh = null;

        let diffDate = untilDate.diff(fromDate, "days") + 1;
        let total_workingdays = 0;

        if (this.$page.userinfo.roles != "user") {
          let id_employee = this.form.employee;
          let emp_bod = _.find(this.dataEmployeesBOD, function (o) {
            return o.id == id_employee;
          });

          check_wh = this.findWh({
            workingHours: this.dataWorkingHours,
            day: untilDate.day(),
            id_position: emp_bod.id_position,
            id_department: emp_bod.id_department,
            id_branch: emp_bod.id_branch,
          });
        } else {
          check_wh = this.findWh({
            workingHours: this.dataWorkingHours,
            day: untilDate.day(),
            id_position: this.$page.userinfo.employee.position_now.id_position,
            id_department:
              this.$page.userinfo.employee.position_now.position.id_department,
            id_branch: this.$page.userinfo.employee.position_now.id_branch,
          });
        }

        //get working days between permit dates
        for (let i = 0; i < diffDate; i++) {
          let holiday = _.find(this.$page.holidays, function (holiday) {
            return holiday.date == fromDate.format("YYYY-MM-DD");
          });
          if (
            fromDate.day() !== sunday &&
            (check_wh != 1 ? true : fromDate.day() !== saturday) &&
            !holiday
          ) {
            total_workingdays++;
          }
          fromDate.add(1, "days");
        }
        return (this.form.use = total_workingdays);
      }
      if (!val) return (this.form.use = 0);
      if (leave_type.alias == "ML") return (this.form.use = 1);
    },
  },
  methods: {
    // changeSelected: function () {
    //     if(this.selectedYear) {
    //         Promise.all([this.getRefAnnualPeriod(this.selectedYear)]).then((results) => {
    //         //   console.log(results);
    //           this.optionsType = [...results[0].data];
    //         });
    //     } else {
    //         this.optionsType = [];
    //         this.form.type = null;
    //     }
    // },

    //get value for until date in block leave
    getBlockDate(fromDate, numDaysToAdd) {
      const sunday = 0;
      const saturday = 6;
      let daysRemaining = numDaysToAdd - 1;
      const untilDate = moment(fromDate);
      const check_wh = this.findWh({
        workingHours: this.dataWorkingHours,
        day: untilDate.day(),
        id_position: this.$page.userinfo.employee.position_now.id_position,
        id_department:
          this.$page.userinfo.employee.position_now.position.id_department,
        id_branch: this.$page.userinfo.employee.position_now.id_branch,
      });

      const holidaysDate = _.map(
        _.filter(this.$page.holidays, function (o) {
          return untilDate < moment(o.date);
        }),
        "date"
      );

      while (daysRemaining > 0) {
        untilDate.add(1, "days");
        let isHoliday = _.includes(
          holidaysDate,
          moment(untilDate).format("YYYY-MM-DD")
        );
        if (
          untilDate.day() !== sunday &&
          (check_wh != 1 ? true : untilDate.day() !== saturday) &&
          !isHoliday
        ) {
          daysRemaining--;
        }
      }

      return untilDate;
    },
    getUsedLeave(id_employee) {
      return axios.get(route(this.url_get_used_leave, id_employee));
    },
    getOptionLabel(option) {
      let firstname = option.firstname ? option.firstname : "";
      let lastname = option.lastname ? option.lastname : "";
      return option.nik + " - " + firstname + " " + lastname;
    },
    disabledDate(date) {
      let id_employee = this.form.employee;
      const weekday = date.getDay();
      const today = moment(new Date(Date.now())).format("YYYY-MM-DD");
      let current = moment(date).format("YYYY-MM-DD");
      for (let i = 0; i < this.$page.holidays.length; i++) {
        let holiday = this.$page.holidays[i].date;
        if (weekday === 0 || current === holiday) return true;
      }

      if (this.form.from && this.form.type == 3) {
        let untilDate = moment(this.form.from)
          .add(3, "months")
          .format("YYYY-MM-DD");
        if (current > untilDate) return true;
      }
      if (this.$page.userinfo.roles == "user") {
        //disabled date after expired date leave quota
        if (
          current > this.$page.empLeaveQuota.expired_date &&
          this.form.type != 2
        )
          return true;

        for (let i = 0; i < this.dataLeaveDate.length; i++) {
          if (
            this.dataLeaveDate[i].from == this.dataLeaveDate[i].until &&
            current == this.dataLeaveDate[i].from
          )
            return true;
          let from_date = moment(this.dataLeaveDate[i].from).subtract(
            1,
            "days"
          );
          let until_date = moment(this.dataLeaveDate[i].until).add(1, "days");
          if (moment(current).isBetween(from_date, until_date)) return true;
        }

        for (let i = 0; i < this.dataPermitDate.length; i++) {
          if (
            this.dataPermitDate[i].from == this.dataPermitDate[i].until &&
            current == this.dataPermitDate[i].from
          )
            return true;
          let from_date = moment(this.dataPermitDate[i].from).subtract(
            1,
            "days"
          );
          let until_date = moment(
            this.dataPermitDate[i].until != null
              ? this.dataPermitDate[i].until
              : this.dataPermitDate[i].from
          ).add(1, "days");
          if (moment(current).isBetween(from_date, until_date)) return true;
        }
        if (
          !this.findWh({
            workingHours: this.dataWorkingHours,
            day: moment(date).day(),
            id_position: this.$page.userinfo.employee.position_now.id_position,
            id_department:
              this.$page.userinfo.employee.position_now.position.id_department,
            id_branch: this.$page.userinfo.employee.position_now.id_branch,
          })
        )
          return true;
      } else {
        let emp_bod = _.find(this.dataEmployeesBOD, function (o) {
          return o.id == id_employee;
        });

        for (let i = 0; i < this.dataLeaveDateBOD.length; i++) {
          if (
            this.dataLeaveDateBOD[i].from == this.dataLeaveDateBOD[i].until &&
            current == this.dataLeaveDateBOD[i].from
          )
            return true;

          let from_date = moment(this.dataLeaveDateBOD[i].from).subtract(
            1,
            "days"
          );
          let until_date = moment(this.dataLeaveDateBOD[i].until).add(
            1,
            "days"
          );
          if (moment(current).isBetween(from_date, until_date)) return true;
        }

        for (let i = 0; i < this.dataPermitDateBOD.length; i++) {
          if (
            this.dataPermitDateBOD[i].from == this.dataPermitDateBOD[i].until &&
            current == this.dataPermitDateBOD[i].from
          )
            return true;

          let from_date = moment(this.dataPermitDateBOD[i].from).subtract(
            1,
            "days"
          );
          let until_date = moment(
            this.dataPermitDateBOD[i].until != null
              ? this.dataPermitDateBOD[i].until
              : this.dataPermitDateBOD[i].from
          ).add(1, "days");
          if (moment(current).isBetween(from_date, until_date)) return true;
        }

        if (
          !this.findWh({
            workingHours: this.dataWorkingHours,
            day: moment(date).day(),
            id_position: emp_bod.id_position,
            id_department: emp_bod.id_department,
            id_branch: emp_bod.id_branch,
          })
        )
          return true;
      }

      if (
        (!this.form.from && current < today) ||
        (this.form.from && current < this.form.from)
      )
        return true;

      if (
        this.$page.userinfo.roles == "user" &&
        this.$page.currentLeaveOutsideDependent
      ) {
        //can take annual leave after a month of ongoing outside dependent leave.
        let start_annual_leave = moment(
          this.$page.currentLeaveOutsideDependent.dleave.until
        )
          .add(
            this.$page.appconfig.outside_dependent_leave_interlude_months,
            "months"
          )
          .format("YYYY-MM-DD");

        if (
          current <= start_annual_leave &&
          current >= this.$page.currentLeaveOutsideDependent.dleave.from
        )
          return true;
      }
    },
    getEmployees() {
      return axios.get(route(this.url_get_employee));
    },
    getEmployeesBOD() {
      return axios.get(route(this.url_get_employee_bod));
    },
    // getAnnualPeriodsBOD(id_employee) {
    //   return axios.get(route(this.url_get_leave_type_bod, id_employee));
    // },
    getWorkingHours() {
      return axios.get(route(this.url_get_working_hour));
    },
    getLeaveType(condition) {
      return axios.get(route(this.url_get_leave_type, condition));
    },
    getSubmissionDateBOD(id_employee) {
      return axios.get(route(this.url_get_submission_date, id_employee));
    },
    getDataLeaveQuotaBOD(id_employee) {
      if (id_employee) {
        let employee_bod = _.find(this.dataEmployeesBOD, function (o) {
          return o.id == id_employee;
        });
        //condition for maternity leave
        let condition = {};
        condition.gender = employee_bod.gender;
        condition.monthOfWork = 12;
        Promise.all([
          this.getLeaveType(condition),
          //   this.getAnnualPeriodsBOD(id_employee),
          this.getUsedLeave(id_employee),
          this.getSubmissionDateBOD(id_employee),
        ]).then((results) => {
          this.dataLeaveTypesEmp = [...results[0].data];
          this.dataLeaveQuotaBOD = results[1].data.empLeaveQuota;
          this.remain_annual_leave_bod = results[1].data.remainAnnualQuotas;
          this.used_maternity_leave_bod =
            results[1].data.used_maternity_leave_now;
          this.dataLeaveDateBOD = [...results[2].data.dataLeaveDate];
          this.dataPermitDateBOD = [...results[2].data.dataPermitDate];
        });
      } else {
        // this.dataLeaveTypesEmp = [];
        this.form.type = null;
      }
    },
    getData() {
      this.dataLeaveTypesEmp = [...this.dataLeaveTypes];
      if (this.leave) {
        const leave = this.leave;
        this.id_form = leave.id;
        this.form = Object.assign({}, this.form, {
          id_employee: leave.id_employee,
          type: leave.dleave.id_ref_leave_type,
          emp_leave_quota: leave.dleave.id_d_emp_leave_quota,
          handover: leave.dleave.handover,
          from: leave.dleave.from,
          until: leave.dleave.until,
          reason: leave.dleave.reason,
          use: leave.dleave.use,
          others: leave.dleave.others,
          status_bl: leave.dleave.status_bl,
        });
        this.modalTitle = this.leave.dleave.code;
      } else {
        this.modalTitle = this.translations_leave.modal_title;
      }
    },
    uploadFiles: function () {
      // Using the default uploader. You may use another uploader instead.
      var form_data = new FormData();

      _.each(this.fileRecordsForUpload, (item, index) => {
        form_data.append(`files[${index}]`, item.file);
      });
      this.isFormBusy = true;
    },
    deleteUploadedFile: function (fileRecord) {
      // Using the default uploader. You may use another uploader instead.
      this.$refs.vueFileAgent.deleteUpload(
        this.uploadUrl,
        this.uploadHeaders,
        fileRecord
      );
    },
    filesSelected: function (fileRecordsNewlySelected) {
      let invalidRecord = fileRecordsNewlySelected[0].error;
      this.okDisable = invalidRecord ? true : false;
    },
    onBeforeDelete: function (fileRecord) {
      var i = this.fileRecords.indexOf(fileRecord);
      this.okDisable = false;
      if (i <= -1) {
        if (confirm("Are you sure you want to delete?")) {
          this.$refs.vueFileAgent.deleteFileRecord(fileRecord);
          return;
        }
      }
      this.fileRecords.splice(i, 1);
    },
    fileDeleted: function (fileRecord) {
      var i = this.fileRecords.indexOf(fileRecord);
      if (i <= -1) {
        this.deleteUploadedFile(fileRecord);
        return;
      }
      this.fileRecords.splice(i, 1);
    },
    removeAttachment(id) {
      this.isFormBusy = true;
      axios
        .delete(route(this.url_delete_data_attachment, id))
        .then((response) => {
          this.isFormBusy = false;
          if (response.data.message) {
            this.leave.attachment = _.filter(
              this.leave.attachment,
              (item) => item.id != id
            );
          }
        });
    },
    handleOkFormLeave(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitLeave();
    },
    resetModalFormLeave() {
      (this.form = {
        emp_leave_quota: null,
        type: null,
        handover: null,
        from: null,
        until: null,
        reason: null,
        use: 0,
        others: null,
        status_bl: false,
      }),
        (this.errorsField = {});
      this.fileRecords = [];
      this.id_form = null;
      this.remains_quota = 0;
    },
    handleSubmitLeave() {
      this.form.department =
        this.$page.userinfo.roles != "user"
          ? null
          : this.$page.userinfo.employee.position_now.position.department
              .alias != "BOD"
          ? null
          : "BOD";
      if (this.id_form) {
        //update leave form
        this.form.id_submission = this.leave.id;
        this.form.remains_quota = this.remains_quota;
        var formData = new FormData();
        for (var key in this.form) {
          if (this.form[key]) {
            formData.append(key, this.form[key]);
          }
        }
        if (this.fileRecords.length > 0) {
          formData.append("attachment", this.fileRecords[0].file);
        }
        this.isModalFormBusy = true;

        if (this.leave.attachment.length > 0 && formData.get("attachment")) {
          this.removeAttachment(this.leave.attachment[0].id);
        }
        axios
          .post(route(this.url_update_data_leave, this.leave.id), formData, {
            forceFormData: true,
          })
          .then((response) => {
            this.$bvModal.hide("modal-form-employee-leave");
            this.isModalFormBusy = false;
            let id = response.data.id;
            this.form.id = id;
            this.$emit("onUpdate", response.data.tEmployeeSubmission);

            if (response.data.status == 200) {
              this.pageFlashes.success = response.data.message;
            } else {
              this.pageFlashes.success = response.data.message;
            }
          })
          .catch((error) => {
            if (error.response) {
              this.errorsField = { ...error.response.data.errors };
              this.isModalFormBusy = false;
            }
          });
      } else {
        //submit new leave form
        this.form.remains_quota = this.remains_quota;
        var formData = new FormData();
        for (var key in this.form) {
          if (this.form[key]) {
            formData.append(key, this.form[key]);
          }
        }
        if (this.fileRecords.length > 0) {
          formData.append("attachment", this.fileRecords[0].file);
        }
        this.isModalFormBusy = true;
        if (this.createLeaveBOD && this.$page.userinfo.roles == "admin") {
          //submit leave form by admin
          this.$inertia
            .post(route(this.url_add_data_leave), formData, {
              forceFormData: true,
            })
            .then(() => {
              this.isModalFormBusy = false;
              if (Object.entries(this.errorsData).length === 0) {
                this.$nextTick(() => {
                  this.$bvModal.hide("modal-form-employee-leave");
                  this.resetModalFormLeave();
                });
              } else {
                this.errorsField = { ...this.errorsData };
              }
            });
        } else {
          //submit leave form by user
          axios
            .post(route(this.url_add_data_leave), formData, {
              forceFormData: true,
            })
            .then((response) => {
              this.$bvModal.hide("modal-form-employee-leave");
              this.isModalFormBusy = false;
              this.$emit("onSuccess", response.data.tEmployeeSubmission);
              if (response.data.status == 200) {
                this.pageFlashes.success = response.data.message;
              } else {
                this.pageFlashes.success = response.data.message;
              }
            })
            .catch((error) => {
              if (error.response) {
                this.errorsField = { ...error.response.data.errors };
                this.isModalFormBusy = false;
              }
            });
        }
      }
    },
  },
};
</script>
