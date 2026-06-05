<template>
  <b-modal
    id="modal-form-approval-permit"
    ref="modal"
    :title="title"
    @shown="getData"
    @hidden="actionHideModal"
    @ok="handleOk"
    size="lg"
    scrollable
  >
    <b-col v-if="userInfo.roles == 'user'">
      <table class="table table-bordered mb-4">
        <tbody>
          <tr>
            <td>Approver</td>
            <td>
              {{ dataPermit.approver }}
              <b-badge
                v-if="dataPermit.status_approver == 'approve'"
                variant="success"
                >{{ translations_permit.approved }}</b-badge
              >
              <b-badge
                v-if="dataPermit.status_approver == 'reject'"
                variant="danger"
                >{{ translations_permit.rejected }}</b-badge
              >
              <b-badge
                v-if="dataPermit.status_approver == 'revisi'"
                variant="secondary"
                >{{ translations_permit.revised }}</b-badge
              >
            </td>
          </tr>
          <tr>
            <td colspan="2">
              <span class="font-weight-bold">{{ translations_permit.message }} : </span>
              {{ dataPermit.msg }}
            </td>
          </tr>
        </tbody>
      </table>
    </b-col>

    <b-col>
      <table class="table table-bordered mb-4">
        <tbody>
          <tr>
            <td>{{ translations_permit.proposer }}</td>
            <td>{{ dataPermit.propose }}</td>
          </tr>
          <tr>
            <td>{{ translations_permit.permit_type }}</td>
            <td>{{ dataPermit.type }}</td>
          </tr>
          <tr>
            <td>{{ translations_permit.date }}</td>
            <td v-if="dataPermit.until != null">
              {{ dataPermit.from | moment("dddd, MMMM Do YYYY") }}
              -
              {{ dataPermit.until | moment("dddd, MMMM Do YYYY") }}
            </td>
            <td v-else>
              {{ dataPermit.from | moment("dddd, MMMM Do YYYY") }}
            </td>
          </tr>
          <tr>
            <td>{{ translations_permit.reason }}</td>
            <td>{{ dataPermit.reason }}</td>
          </tr>
          <tr>
            <td>{{ translations_permit.time_in }}</td>
            <td>{{ dataPermit.time_in }}</td>
          </tr>
          <tr>
            <td>{{ translations_permit.time_out }}</td>
            <td>{{ dataPermit.time_out }}</td>
          </tr>
          <tr v-if="itemClicked">
            <td>{{ translations_permit.attachment }}</td>
            <td v-if="itemClicked.attach_name">
              <a
                :href="
                  route('download.submission-attachment', {
                    name: itemClicked.attach_name,
                    dSubmissionAttachment: itemClicked.id_attachment
                  })
                "
                target="_blank"
                rel="noopener noreferrer"
              >
                {{ itemClicked.real_name }}
              </a>
            </td>
            <td>-</td>
          </tr>
          <tr v-if="dataPermit.is_cut_leave">
            <td>{{ translations_permit.cut_leave }}</td>
            <td>{{ dataPermit.use_cut_leave }}</td>
          </tr>
          <tr v-if="dataPermit.is_cut_leave">
            <td>{{ translations_permit.unpaid_leave }}</td>
            <td>{{ dataPermit.use_unpaid_leave }}</td>
          </tr>
        </tbody>
      </table>
    </b-col>
    <b-col v-if="variant != 'preview'">
      <form ref="form" @submit.stop.prevent="handleSubmit">
        <p>{{ caption }}</p>
        <b-form-group label-for="name-input" v-if="fieldMessage">
          <b-form-textarea
            v-if="useMessage"
            id="textarea"
            v-model="message"
            placeholder="Enter message..."
            rows="3"
            max-rows="6"
            class="mb-2"
          ></b-form-textarea>
          <b-form-checkbox
            id="checkbox-1"
            v-model="useMessage"
            name="checkbox-1"
            :value="true"
            @change="onChangeCheckMessage"
            :unchecked-value="false"
          >
            {{ translations_permit.with_msg }}
          </b-form-checkbox>
          <b-form-checkbox
            id="checkbox-2"
            v-model="isCutLeave"
            name="checkbox-2"
            :value="true"
            :unchecked-value="false"
            v-on:change="onChange"
            v-if="
              ['admin', 'super'].includes(userInfo.roles) &&
                variant == 'approve' &&
                (itemClicked.id_permit_type == 4 ||
                  itemClicked.id_permit_type == 3)
            "
          >
            {{ translations_permit.cut_leave }}
          </b-form-checkbox>
          <b-badge class="mb-2" variant="success"
            >{{ translations_permit.remain_quota }}:
            {{ this.remainAnnualQuotas }}</b-badge
          >
          <b-form inline>
            <b-input-group
              :prepend="translations_permit.total + ' ' + translations_permit.cut_leave"
              class="mt-2 mb-2 mr-sm-2 mb-sm-0"
              v-if="isCutLeave"
            >
              <b-form-input
                type="number"
                name="cutLeave"
                v-model="cutLeave"
                :placeholder="translations_permit.total + ' ' + translations_permit.cut_leave"
                :min="0"
                disabled
                trim
              ></b-form-input>
            </b-input-group>
            <b-input-group
              :prepend="translations_permit.total + ' ' +translations_permit.unpaid_leave"
              class="mt-2 mb-2 mr-sm-2 mb-sm-0"
              v-if="isCutLeave"
            >
              <b-form-input
                type="number"
                name="unpaidLeave"
                v-model="unpaidLeave"
                :placeholder="translations_permit.total + ' ' +translations_permit.unpaid_leave"
                :min="0"
                disabled
                trim
              ></b-form-input>
            </b-input-group>
          </b-form>
        </b-form-group>
      </form>
    </b-col>
  </b-modal>
</template>
<script>
export default {
  props: {
    title: String,
    caption: String,
    variant: String,
    itemClicked: {
      type: Object,
      default: {}
    },
    userInfo: {
      type: Object,
      default: {}
    },
    fieldMessage: {
      type: Boolean,
      default: true
    }
  },
  data() {
    return {
      empLeaveQuota: {},
      dataPermit: {},
      //   dataAttachment: {},
      dataWorkingHours: null,
      isCutLeave: false,
      idEmpLeaveQuota: null,
      message: "",
      remainAnnualQuotas: 0,
      cutLeave: 0,
      unpaidLeave: 0,
      useMessage: false,
      translations_permit: this.$page.translations_permit,
      url_get_working_hour: "ref.working-hour",
      url_get_used_leave: "leave.used-all-leave",
      url_get_attachment: "submission.attachment"
    };
  },
  methods: {
    actionHideModal() {
      this.$emit("handleHidden", true);
      this.resetModal();
    },
    onChange() {
      if (this.isCutLeave) {
        this.idEmpLeaveQuota = this.empLeaveQuota.id;
        const fromDate = moment(this.itemClicked.from);
        const untilDate = moment(this.itemClicked.until);
        const sunday = 0;
        const saturday = 6;
        const limit_leave = Math.abs(this.$page.appconfig.limit_leave);

        let diffDate = untilDate.diff(fromDate, "days") + 1;
        let total_used_quota = 0;
        let total_remaining_annual = 0;
        let total_workingdays = 0;

        const check_wh = this.findWh({
          workingHours: this.dataWorkingHours,
          day: fromDate.day(),
          id_department: this.itemClicked.id_department,
          id_position: this.itemClicked.id_position,
          id_branch: this.itemClicked.id_branch
        });
        //get working days between permit dates
        for (let i = 0; i < diffDate; i++) {
          let holiday = _.find(this.$page.holidays, function(holiday) {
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

        //if remaining annual leave quota less than max limit annual leave
        if (this.remainAnnualQuotas <= this.$page.appconfig.limit_leave) {
          return (this.unpaidLeave = total_workingdays);
        }

        total_remaining_annual = this.remainAnnualQuotas + limit_leave;

        //if total working days (total permit day) more than remaining annual leave quota
        if (total_workingdays > total_remaining_annual) {
          //   total_remaining_annual = this.remainAnnualQuotas + limit_leave;
          total_used_quota = Math.abs(
            total_remaining_annual - total_workingdays
          );

          if (total_used_quota < this.$page.appconfig.limit_leave) {
            this.unpaidLeave = total_workingdays - total_used_quota;
            this.cutLeave = total_workingdays - this.unpaidLeave;
          } else {
            this.cutLeave = total_workingdays - total_used_quota;
            this.unpaidLeave = total_used_quota;
          }
        } else {
          this.cutLeave = total_workingdays;
        }
      } else {
        this.cutLeave = 0;
        this.unpaidLeave = 0;
        this.idEmpLeaveQuota = null;
      }
    },
    getData() {
      if (this.itemClicked) {
        const permit = this.itemClicked;
        this.dataPermit = Object.assign({}, this.dataPermit, {
          approver: permit.fname_approver + " " + permit.lname_approver,
          msg: permit.msg,
          propose:
            permit.firstname +
            " " +
            permit.lastname +
            " (" +
            permit.department_name +
            " - " +
            permit.branch_name +
            ")",
          type: permit.permit_type,
          code: permit.code,
          from: permit.from,
          until: permit.until,
          reason: permit.reason,
          time_in: permit.time_in,
          time_out: permit.time_out,
          status_approver: permit.status_approver,
          hrd_status: permit.hrd_status,
          status: permit.status,
          is_cut_leave: permit.is_cut_leave,
          id_d_emp_leave_quota: permit.id_d_emp_leave_quota,
          use_cut_leave: permit.use_cut_leave,
          use_unpaid_leave: permit.use_unpaid_leave
        });
      }
      Promise.all([
        this.getWorkingHours(),
        this.getUsedLeave(this.itemClicked.id_employee)
        // this.getAttachment(this.itemClicked.id_submission),
      ]).then(results => {
        this.dataWorkingHours = [...results[0].data.data];
        this.empLeaveQuota = { ...results[1].data.empLeaveQuota };
        // this.dataAttachment = { ...results[2].data };
        this.remainAnnualQuotas = results[1].data.remainAnnualQuotas;
      });
    },
    getWorkingHours() {
      return axios.get(route(this.url_get_working_hour));
    },
    getUsedLeave(id_employee) {
      return axios.get(route(this.url_get_used_leave, id_employee));
    },
    getAttachment(id_submission) {
      return axios.get(route(this.url_get_attachment, id_submission));
    },
    resetModal() {
      this.message = "";
      this.useMessage = false;
      this.isCutLeave = false;
      this.dataWorkingHours = [];
      //   this.annualPeriod = {};
      this.cutLeave = 0;
      this.unpaidLeave = 0;
      this.remainAnnualQuotas = 0;
    },
    onChangeCheckMessage(checked) {
      if (!checked) this.message = "";
    },
    handleOk(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmit();
    },
    handleSubmit() {
      if (this.variant != "preview") {
        this.$emit("handleOk", {
          message: this.message,
          id: this.itemClicked.id,
          variant: this.variant,
          isCutLeave: this.isCutLeave,
          idEmpLeaveQuota: this.idEmpLeaveQuota,
          cutLeave: this.cutLeave,
          unpaidLeave: this.unpaidLeave
        });
      }
      // Hide the modal manually
      this.$nextTick(() => {
        this.$bvModal.hide("modal-form-approval-permit");
      });
    }
  }
};
</script>
