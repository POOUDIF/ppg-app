<template>
  <div>
    <b-modal
      id="modal-form-employee-permit"
      :title="modalTitle"
      :ok-title="okTitle"
      :cancel-title="cancelTitle"
      @ok="handleOkFormPermit"
      :ok-disabled="okDisable || isModalFormBusy"
      @show="getData"
      @hidden="resetModalFormPermit"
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
        <b-form ref="form" @submit.prevent="handleSubmitPermit">
          <b-card-body>
            <b-col col lg="12" md="auto">
              <b-form-group
                :label="translations_permit.permit_type"
                label-for="input-title"
                :invalid-feedback="errors.type ? errors.type[0] : ''"
                :state="errors.type ? false : null"
              >
                <v-select
                  label="name"
                  :placeholder="translations_permit.placeholder_type"
                  :options="dataPermitTypes"
                  :reduce="type => type.id"
                  v-model="form.type"
                  v-on:input="changeType"
                >
                </v-select>
                <b-form-invalid-feedback v-if="errors.type">
                  {{ errors.type[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <div>
                <b-form-group
                  :label="translations_permit.from"
                  :invalid-feedback="errors.from ? errors.from[0] : ''"
                  :state="errors.from ? false : null"
                >
                  <b-input-group>
                    <date-picker
                      v-model="form.from"
                      :input-class="
                        !errors.from
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :disabled-date="disabledDate"
                      :placeholder="translations_permit.placeholder_date"
                      valueType="format"
                      style="width: 700px"
                    ></date-picker>
                  </b-input-group>
                  <b-form-invalid-feedback v-if="errors.from">
                    {{ errors.from[0] }}
                  </b-form-invalid-feedback>
                </b-form-group>
                <b-form-group
                  :label="translations_permit.until"
                  :invalid-feedback="errors.until ? errors.until[0] : ''"
                  :state="errors.until ? false : null"
                  v-if="!hideForm"
                >
                  <b-input-group>
                    <date-picker
                      v-model="form.until"
                      :input-class="
                        !errors.until
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :disabled-date="disabledDate"
                      :placeholder="translations_permit.placeholder_date"
                      valueType="format"
                      :default-value="form.from"
                      :disabled="form.from == null ? true : false"
                      style="width: 700px"
                    ></date-picker>
                  </b-input-group>
                  <b-form-invalid-feedback v-if="errors.until">
                    {{ errors.until[0] }}
                  </b-form-invalid-feedback>
                </b-form-group>
              </div>
              <div v-if="hideForm">
                <b-form-group
                  :label="translations_permit.time_in"
                  :invalid-feedback="errors.time_in ? errors.time_in[0] : ''"
                >
                  <b-input-group>
                    <date-picker
                      :input-class="
                        !errors.time_in
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :disabled="form.type == 1 ? false : true"
                      v-model="form.time_in"
                      :open.sync="open"
                      @change="handleChange"
                      format="HH:mm"
                      type="time"
                      :placeholder="translations_permit.placeholder_timein"
                      valueType="format"
                      style="width: 685px"
                    ></date-picker>
                  </b-input-group>
                </b-form-group>
                <b-form-group
                  :label="translations_permit.time_out"
                  label-for="time-out"
                  :invalid-feedback="errors.time_out ? errors.time_out[0] : ''"
                >
                  <b-input-group>
                    <date-picker
                      :input-class="
                        !errors.until
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :disabled="form.type == 2 ? false : true"
                      v-model="form.time_out"
                      :open.sync="open"
                      @change="handleChange"
                      format="HH:mm"
                      type="time"
                      :placeholder="translations_permit.placeholder_timeout"
                      valueType="format"
                      style="width: 685px"
                    ></date-picker>
                  </b-input-group>
                </b-form-group>
              </div>
              <b-form-group
                :label="translations_permit.reason"
                label-for="input-title"
                :invalid-feedback="errors.reason ? errors.reason[0] : ''"
                :state="errors.reason ? false : null"
              >
                <b-form-textarea
                  id="input-title"
                  type="text"
                  name="reason"
                  v-model="form.reason"
                  :placeholder="translations_permit.reason"
                  rows="3"
                  max-rows="6"
                  trim
                  :state="errors.reason ? false : null"
                ></b-form-textarea>
              </b-form-group>
              <b-form-group
                id="input-group-text"
                :label="translations_permit.attachment"
                label-for="input-text"
                invalid-feedback="attachment is required."
                :state="fileRecords.length > 0"
              >
                <div class="table-responsive" v-if="permit">
                  <table class="table">
                    <thead>
                      <tr>
                        <th>File</th>
                        <th>{{ translations_permit.action }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="(attachment, index) in permit.attachment"
                        :key="index"
                      >
                        <td>
                          <a
                            :href="
                              route('download.submission-attachment', {
                                name: attachment.name,
                                dSubmissionAttachment: attachment.id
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
                            >{{ translations_permit.remove }}</b-button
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
                  :accept="
                    '.rar,.zip,.png,.jpeg,.jpg,.xls,.xlsx,.doc,.docx,.pdf'
                  "
                  :maxSize="'25MB'"
                  :maxFiles="1"
                  :helpText="
                    'Choose images, pdf, excel, pdf, rar or word files'
                  "
                  :errorText="{
                    type:
                      'Invalid file type. Only images, excel, pdf, rar, zip and word files allowed',
                    size: 'Files should not exceed 25MB in size'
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
    permit: {
      type: Object,
      default: {}
    },
    dataLeaveDate: {
      type: Array,
      default() {
        return [];
      }
    },
    dataPermitDate: {
      type: Array,
      default() {
        return [];
      }
    }
  },
  data() {
    return {
      form: {},
      id_form: null,
      errors: {},
      isModalFormBusy: false,
      okDisable: false,
      hideForm: false,
      open: false,
      modalTitle: "",
      okTitle: this.$page.translations_permit.save,
      cancelTitle: this.$page.translations_permit.cancel,
      fileRecords: [],
      dataEmployees: [],
      dataPermitTypes: [],
      dataWorkingHours: [],
      translations_permit: this.$page.translations_permit,
      uploadUrl: "#",
      uploadHeaders: {
        "X-Test-Header": "vue-file-agent",
        "X-CSRF-TOKEN": this._token
      },
      url_get_employee: "ref.employee-select",
      url_get_permit_type: "ref.permit-type",
      url_add_data_permit: "permit.store",
      url_update_data_permit: "permit.update",
      url_delete_data_attachment: "permit.destroy-attach",
      url_get_working_hour: "ref.working-hour"
    };
  },
  mounted() {
    this.busy = true;
    Promise.all([this.getPermitTypes(), this.getWorkingHours()]).then(
      results => {
        this.busy = false;
        this.dataPermitTypes = [...results[0].data.data];
        this.dataWorkingHours = [...results[1].data.data];
      }
    );
  },

  watch: {
    "form.type": function(val) {
      if (val) {
        let permit_type = _.find(this.dataPermitTypes, function(o) {
          return o.id == val;
        });
        this.hideForm =
          permit_type.name == "Come Late" || permit_type.name == "Leave Early"
            ? true
            : false;
      }
    }
  },
  methods: {
    changeType(val) {
      if (this.id_form) {
        this.form = {
          id_employee: this.permit.id_employee,
          type: val,
          from: null,
          until: null,
          reason: this.permit.dpermit.reason,
          time_in: null,
          time_out: null
        };
      }
    },
    handleChange(value, type) {
      if (type === "minute") {
        this.open = false;
      }
    },
    disabledDate(date) {
      // const weekday = date.getDay();
      const today = moment(new Date(Date.now())).format("YYYY-MM-DD");
      let current = moment(date).format("YYYY-MM-DD");
      for (let i = 0; i < this.$page.holidays.length; i++) {
        let holiday = this.$page.holidays[i].date;
        if (current === holiday) return true;
      }

      //checking employee's working hour
      if (
        !this.findWh({
          workingHours: this.dataWorkingHours,
          day: moment(date).day(),
          id_position: this.$page.userinfo.employee.position_now.id_position,
          id_department: this.$page.userinfo.employee.position_now.position
            .id_department,
          id_branch: this.$page.userinfo.employee.position_now.id_branch
        })
      )
        return true;

      for (let i = 0; i < this.dataLeaveDate.length; i++) {
        if (
          this.dataLeaveDate[i].from == this.dataLeaveDate[i].until &&
          current == this.dataLeaveDate[i].from
        )
          return true;
        let from_date = moment(this.dataLeaveDate[i].from).subtract(1, "days");
        let until_date = moment(this.dataLeaveDate[i].until).add(1, "days");
        if (moment(current).isBetween(from_date, until_date)) return true;
      }

      for (let i = 0; i < this.dataPermitDate.length; i++) {
        if (
          this.dataPermitDate[i].from == this.dataPermitDate[i].until &&
          current == this.dataPermitDate[i].from
        )
          return true;

        let from_date = moment(this.dataPermitDate[i].from).subtract(1, "days");
        let until_date = moment(
          this.dataPermitDate[i].until != null
            ? this.dataPermitDate[i].until
            : this.dataPermitDate[i].from
        ).add(1, "days");
        if (moment(current).isBetween(from_date, until_date)) return true;
      }

      if (this.form.from && current < this.form.from) return true;
    },
    getPermitTypes() {
      return axios.get(route(this.url_get_permit_type));
    },
    getWorkingHours() {
      return axios.get(route(this.url_get_working_hour));
    },
    getData() {
      if (this.permit) {
        const permit = this.permit;
        this.id_form = permit.id;
        this.form = Object.assign({}, this.form, {
          id_employee: permit.id_employee,
          type: permit.dpermit.id_permit_type,
          from: permit.dpermit.from,
          until: permit.dpermit.until,
          reason: permit.dpermit.reason,
          time_in: permit.dpermit.time_in,
          time_out: permit.dpermit.time_out
        });
        this.modalTitle = this.permit.dpermit.code;
      } else {
        this.modalTitle = this.translations_permit.modal_permit;
      }
    },
    uploadFiles: function() {
      // Using the default uploader. You may use another uploader instead.
      var form_data = new FormData();

      _.each(this.fileRecordsForUpload, (item, index) => {
        form_data.append(`files[${index}]`, item.file);
      });
      this.isFormBusy = true;
    },
    deleteUploadedFile: function(fileRecord) {
      // Using the default uploader. You may use another uploader instead.
      this.$refs.vueFileAgent.deleteUpload(
        this.uploadUrl,
        this.uploadHeaders,
        fileRecord
      );
    },
    filesSelected: function(fileRecordsNewlySelected) {
      let invalidRecord = fileRecordsNewlySelected[0].error;
      this.okDisable = invalidRecord ? true : false;
    },
    onBeforeDelete: function(fileRecord) {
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
    fileDeleted: function(fileRecord) {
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
        .then(response => {
          this.isFormBusy = false;
          if (response.data.message) {
            this.permit.attachment = _.filter(
              this.permit.attachment,
              item => item.id != id
            );
          }
        });
    },
    handleOkFormPermit(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitPermit();
    },
    resetModalFormPermit() {
      this.form = {};
      this.errors = {};
      this.fileRecords = [];
      this.id_form = null;
    },
    handleSubmitPermit() {
      if (this.fileRecords.length == 0) return;
      if (this.id_form) {
        this.form.id_submission = this.permit.id;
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

        if (this.permit.attachment.length > 0 && formData.get("attachment")) {
          this.removeAttachment(this.permit.attachment[0].id);
        }
        axios
          .post(route(this.url_update_data_permit, this.permit.id), formData, {
            forceFormData: true
          })
          .then(response => {
            this.$bvModal.hide("modal-form-employee-permit");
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
          .catch(error => {
            if (error.response) {
              this.errors = { ...error.response.data.errors };
              this.isModalFormBusy = false;
            }
          });
      } else {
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
        axios
          .post(route(this.url_add_data_permit), formData, {
            forceFormData: true
          })
          .then(response => {
            this.$bvModal.hide("modal-form-employee-permit");
            this.isModalFormBusy = false;
            this.$emit("onSuccess", response.data.tEmployeeSubmission);
            if (response.data.status == 200) {
              this.pageFlashes.success = response.data.message;
            } else {
              this.pageFlashes.success = response.data.message;
            }
          })
          .catch(error => {
            if (error.response) {
              this.errors = { ...error.response.data.errors };
              this.isModalFormBusy = false;
            }
          });
      }
    }
  }
};
</script>
