<template>
  <div>
    <b-modal
      id="modal-form-req-attendance"
      :ok-title="translations_attendance.submit"
      :cancel-title="translations_attendance.cancel"
      :ok-disabled="form.is_proposed"
      @ok="handleOkReqAttendance"
      @show="getData"
      @hidden="resetModalReqAttendance"
      no-close-on-backdrop
    >
      <template #modal-title>
        {{ modalTitle }}
        <span v-if="indexPresence.req_update_attendance">
          <b-badge
            v-if="
              indexPresence.req_update_attendance.status == 'submit' &&
              indexPresence.req_update_attendance.is_active == null
            "
            variant="info"
          >
            {{ translations_attendance.wait_spv }}
          </b-badge>
          <b-badge
            v-if="
              indexPresence.req_update_attendance.status == 'approve' &&
              indexPresence.req_update_attendance.is_active == null
            "
            variant="info"
          >
            {{ translations_attendance.wait_admin }}
          </b-badge>
          <b-badge
            v-if="
              indexPresence.req_update_attendance.status == 'approve' &&
              indexPresence.req_update_attendance.is_active == true
            "
            variant="success"
          >
            {{ translations_attendance.confirmed }}
          </b-badge>
          <b-badge
            v-if="
              indexPresence.req_update_attendance.status == 'reject' ||
              indexPresence.req_update_attendance.is_active == false
            "
            variant="danger"
          >
            {{ translations_attendance.rejected }}
          </b-badge>
        </span>
      </template>
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitReqAttendance">
          <b-card-body>
            <b-col col lg="12" md="auto">
              <b-card class="mb-3" v-if="form.approver_msg || form.hrd_msg">
                <!-- <b-col xl="10" md="auto" class="order-xl-1 p-0"> -->
                <table class="table table-borderless mb-2">
                  <tbody>
                    <tr v-if="form.approver_msg != null">
                      <th class="fit">
                        <h5>
                          <b-badge
                            :variant="
                              indexPresence.req_update_attendance.status ==
                              'reject'
                                ? 'danger'
                                : 'info'
                            "
                            >Approver Message:</b-badge
                          >
                        </h5>
                      </th>
                      <td>{{ form.approver_msg }}</td>
                    </tr>
                    <tr v-if="form.hrd_msg != null">
                      <th class="fit">
                        <h5>
                          <b-badge
                            :variant="
                              indexPresence.req_update_attendance.is_active ==
                              false
                                ? 'danger'
                                : 'info'
                            "
                          >
                            HRD Message:</b-badge
                          >
                        </h5>
                      </th>
                      <td>{{ form.hrd_msg }}</td>
                    </tr>
                  </tbody>
                </table>
                <!-- </b-col> -->
              </b-card>
              <b-form-group
                id="input-group-title"
                :label="translations_attendance.time_in + ':'"
                label-for="input-title"
                :invalid-feedback="errors.check_in ? errors.check_in[0] : ''"
                :state="errors.check_in ? false : null"
              >
                <b-input-group>
                  <date-picker
                    v-model="form.check_in"
                    :disabled="form.is_proposed"
                    :disabled-date="disabledDate"
                    placeholder="Check In"
                    valueType="format"
                    format="YYYY-MM-DD HH:mm:ss"
                    type="datetime"
                    :input-class="
                      errors.check_out
                        ? 'is-invalid form-control'
                        : 'form-control'
                    "
                    :default-value="form.check_in"
                  >
                    <!-- <date-picker
                    v-model="form.check_in"
                    :disabled="form.is_proposed"
                    placeholder="Check In"
                    valueType="HH:mm"
                    format="HH:mm"
                    type="time"
                    :input-class="
                      errors.check_out
                        ? 'is-invalid form-control'
                        : 'form-control'
                    "
                    :default-value="form.check_in"
                  > -->
                    <i v-if="errors.check_in" slot="icon-calendar"></i>
                  </date-picker>
                </b-input-group>
                <b-form-invalid-feedback v-if="errors.check_in">
                  {{ errors.check_in[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group
                :label="translations_attendance.time_out + ':'"
                :invalid-feedback="errors.check_out ? errors.check_out[0] : ''"
                :state="errors.check_out ? false : null"
              >
                <b-input-group>
                  <date-picker
                    v-model="form.check_out"
                    :disabled="form.is_proposed"
                    :disabled-date="disabledDate"
                    placeholder="Check Out"
                    valueType="format"
                    format="YYYY-MM-DD HH:mm:ss"
                    type="datetime"
                    :input-class="
                      errors.check_out
                        ? 'is-invalid form-control'
                        : 'form-control'
                    "
                    :default-value="form.check_out"
                  >
                    <i v-if="errors.check_out" slot="icon-calendar"></i>
                  </date-picker>
                </b-input-group>
                <b-form-invalid-feedback v-if="errors.check_out">
                  {{ errors.check_out[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group
                :label="translations_attendance.desc + ':'"
                label-for="input-title"
                :invalid-feedback="
                  errors.description ? errors.description[0] : ''
                "
                :state="errors.description ? false : null"
              >
                <b-form-textarea
                  type="text"
                  :disabled="form.is_proposed"
                  name="description"
                  v-model="form.description"
                  :placeholder="translations_attendance.desc"
                  rows="3"
                  max-rows="6"
                  :state="errors.description ? false : null"
                  trim
                ></b-form-textarea>
              </b-form-group>
              <b-form-group
                id="input-group-text"
                :label="translations_attendance.attachment + ':'"
              >
                <div
                  class="table-responsive"
                  v-if="indexPresence.req_update_attendance"
                >
                  <table class="table">
                    <thead>
                      <tr>
                        <th>File</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <a
                            :href="
                              route('download.attendance-attachment', {
                                name: indexPresence.req_update_attendance
                                  .attachment,
                                employeeAttendance: indexPresence.id,
                              })
                            "
                            target="_blank"
                            rel="noopener noreferrer"
                          >
                            {{ indexPresence.req_update_attendance.attachment }}
                          </a>
                        </td>
                        <!-- <td>
                          <b-button
                            size="sm"
                            variant="danger"
                            @click="removeAttachment(attachment.id)"
                            >remove</b-button
                          >
                        </td> -->
                      </tr>
                    </tbody>
                  </table>
                </div>
                <VueFileAgent
                  v-if="!form.is_proposed"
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
  props: ["indexPresence", "dataAttendances"],

  data() {
    return {
      form: {},
      modalTitle: "",
      date: null,
      time_in: null,
      time_out: null,
      errors: {},
      //   modalTitle: "Edit Employee Presence",
      isModalFormBusy: false,
      fileRecords: [],
      uploadUrl: "#",
      uploadHeaders: {
        "X-Test-Header": "vue-file-agent",
        "X-CSRF-TOKEN": this._token,
      },
      fileRecordsForUpload: [], // maintain an upload queue
      url_request_submit: "profile.attendance.request-update",
      translations_attendance: this.$page.translations_attendance
    };
  },
  methods: {
    // localizeDate(date) {
    //   if (!date || !date.includes("-")) return date;
    //   const [mm, dd, yyyy] = date.split("/");
    //   return new Date(`${yyyy}-${mm}-${dd}`);
    // },
    disabledDate(date) {
      const dateForm = moment(this.form.attendance_date).format("YYYY-MM-DD");
      const dateNext = moment(this.form.attendance_date)
        .add(1, "days")
        .format("YYYY-MM-DD");
      let current = moment(date).format("YYYY-MM-DD");

      if (current < dateForm || current > dateNext) return true;
    },
    getData() {
      this.modalTitle =
        "Attendance " +
        moment(this.indexPresence.attendance_date).format("DD/MM/YYYY");
      this.id_form = this.indexPresence.id;
      if (this.indexPresence.req_update_attendance) {
        const presence = this.indexPresence;
        this.form = Object.assign({}, this.form, {
          id_employee_attendance: presence.id,
          id_ref_working_hour: this.indexPresence.id_ref_working_hour,
          attendance_date: presence.attendance_date,
          check_in: moment(
            presence.req_update_attendance.check_in_datetime
          ).format("YYYY-MM-DD HH:mm:ss"),
          check_out: moment(
            presence.req_update_attendance.check_out_datetime
          ).format("YYYY-MM-DD HH:mm:ss"),
          time_in: presence.working_hour.time_in,
          time_out: presence.working_hour.time_out,
          description: presence.req_update_attendance.description,
          is_proposed: presence.req_update_attendance.is_proposed,
          hrd_msg: presence.req_update_attendance.message
            ? JSON.parse(presence.req_update_attendance.message).hrd_msg ?? null
            : null,
          approver_msg: presence.req_update_attendance.message
            ? JSON.parse(presence.req_update_attendance.message).approver_msg ??
              null
            : null,
        });
      } else {
        this.form = Object.assign({}, this.form, {
          id_employee_attendance: this.indexPresence.id,
          id_ref_working_hour: this.indexPresence.id_ref_working_hour,
          attendance_date: this.indexPresence.attendance_date,
          check_in: moment(
            this.indexPresence.check_in_datetime
              ? this.indexPresence.check_in_datetime
              : this.indexPresence.attendance_date
          ).format("YYYY-MM-DD HH:mm:ss"),
          check_out: moment(
            this.indexPresence.check_out_datetime
              ? this.indexPresence.check_out_datetime
              : this.indexPresence.attendance_date
          ).format("YYYY-MM-DD HH:mm:ss"),
          time_in: this.indexPresence.working_hour.time_in,
          time_out: this.indexPresence.working_hour.time_out,
          description: "",
          is_proposed: false,
          hrd_msg: null,
          approver_msg: null,
        });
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
    // removeAttachment(id) {
    //   this.isFormBusy = true;
    //   axios
    //     .delete(route(this.url_delete_data_attachment, id))
    //     .then((response) => {
    //       this.isFormBusy = false;
    //       if (response.data.message) {
    //         this.indexPresence.attachment = _.filter(
    //           this.indexPresence.attachment,
    //           (item) => item.id != id
    //         );
    //       }
    //     });
    // },
    handleOkReqAttendance(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitReqAttendance();
    },
    resetModalReqAttendance() {
      this.form = {};
      this.errors = {};
      this.fileRecords = [];
      this.id_form = null;
    },
    handleSubmitReqAttendance() {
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

      if (this.indexPresence.attachment && formData.get("attachment")) {
        // this.removeAttachment(this.indexPresence.attachment);
      }
      axios
        .post(route(this.url_request_submit, this.indexPresence.id), formData, {
          forceFormData: true,
        })
        .then((response) => {
          this.$bvModal.hide("modal-form-req-attendance");
          this.isModalFormBusy = false;
          let id = response.data.id;
          // this.form.id = id;
          this.$emit("onSubmit");
          if (response.data.status == 200) {
            this.pageFlashes.success = response.data.message;
          } else {
            this.pageFlashes.success = response.data.message;
          }
        })
        .catch((error) => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            this.isModalFormBusy = false;
          }
        });
    },
  },
};
</script>
