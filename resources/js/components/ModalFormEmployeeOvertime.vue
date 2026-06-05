<template>
  <div>
    <b-modal
      id="modal-form-employee-overtime"
      :title="modalTitle"
      :ok-title="okTitle"
      :cancel-title="cancelTitle"
      @ok="handleOkFormOvertime"
      :ok-disabled="okDisable || isModalFormBusy || !form.type"
      @show="getData"
      @hidden="resetModalFormOvertime"
      size="lg"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitOvertime">
          <b-card-body>
            <b-col col lg="12" md="auto">
              <b-form-group
                :label="translations_overtime.purpose"
                label-for="input-purpose"
                :invalid-feedback="errors.purpose ? errors.purpose[0] : ''"
                :state="errors.purpose ? false : null"
              >
                <b-form-input
                  type="text"
                  name="purpose"
                  v-model="form.purpose"
                  :placeholder="translations_overtime.purpose"
                  :state="errors.purpose ? false : null"
                  trim
                ></b-form-input>
              </b-form-group>
              <b-form-group
                :label="translations_overtime.type"
                label-for="input-title"
                :invalid-feedback="errors.type ? errors.type[0] : ''"
                :state="errors.type ? false : null"
              >
                <v-select
                  label="name"
                  :placeholder="translations_overtime.placeholder_ovt"
                  :options="dataOvertimeTypes"
                  :reduce="type => type.id"
                  v-model="form.type"
                  v-on:input="changeType"
                >
                </v-select>
              </b-form-group>
              <div v-if="form.type">
                <b-form-group
                  class="mb-2"
                  label=""
                  label-for="checkbox-with-member"
                >
                  <b-form-checkbox
                    id="checkbox-with-member"
                    v-model="isWithMember"
                  >
                    {{ translations_overtime.with_team }}
                  </b-form-checkbox>
                </b-form-group>
                <b-form-group
                  class="mb-2"
                  v-if="isWithMember"
                  label-for="input-member"
                  :invalid-feedback="errors.members ? errors.members[0] : ''"
                  :state="errors.members ? false : null"
                >
                  <v-select
                    ref="selectMember"
                    label="name"
                    :placeholder="translations_overtime.placeholder_member"
                    :options="dataMembers"
                    :reduce="member => member.id"
                    v-model="selectMember"
                    @option:selected="addMember"
                  >
                  </v-select>
                </b-form-group>
                <div class="mb-2">
                  <label for="" class="label mb-1 d-block">{{ translations_overtime.member }}</label>
                  <div>
                    <b-badge class="mr-1" variant="primary"
                      >{{ employee.nik }} |
                      {{
                        employee.firstname + " " + employee.lastname
                      }}</b-badge
                    ><b-badge
                      class="mr-1"
                      v-for="member_id in form.members"
                      :key="member_id"
                      v-if="member_id != employee.id"
                      variant="secondary"
                    >
                      <span class="mr-2">
                        {{
                          dataMembers.length > 0 &&
                            find(dataMembers, member => member.id == member_id)
                              .name
                        }}</span
                      >
                      <b-link
                        squared
                        class="text-light"
                        @click="removeMember(member_id)"
                        ><i class="fa fa-times" aria-hidden="true"></i
                      ></b-link>
                    </b-badge>
                  </div>
                </div>
                <b-form-group
                  :label="translations_overtime.date"
                  :invalid-feedback="
                    errors.date_range ? errors.date_range[0] : ''
                  "
                  :state="errors.date_range ? false : null"
                >
                  <b-input-group>
                    <b-badge
                      v-if="form.type == 1"
                      class="mr-1"
                      variant="primary"
                      >{{ currentDate }}</b-badge
                    >
                    <date-picker
                      v-if="form.type == 2"
                      multiple
                      v-model="form.date_range"
                      @change="
                        () => (form.date_range = sortBy(form.date_range))
                      "
                      :input-class="
                        !errors.date_range
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :disabled-date="disabledDate"
                      :placeholder="translations_overtime.placeholder_date"
                      valueType="format"
                      style="width: 700px"
                    ></date-picker>
                  </b-input-group>
                </b-form-group>
                <b-form-group
                  :label="translations_overtime.detail"
                  label-for="input-title"
                  :invalid-feedback="errors.detail ? errors.detail[0] : ''"
                  :state="errors.detail ? false : null"
                >
                  <b-form-textarea
                    id="input-title"
                    type="text"
                    name="detail"
                    v-model="form.detail"
                    :placeholder="translations_overtime.detail"
                    rows="3"
                    max-rows="6"
                    trim
                    :state="errors.detail ? false : null"
                  ></b-form-textarea>
                </b-form-group>
                <b-form-group
                  id="input-group-text"
                  :label="translations_overtime.attachment"
                  label-for="input-text"
                >
                  <div
                    class="table-responsive"
                    v-if="overtime && overtime.submission.attachment"
                  >
                    <table class="table">
                      <thead>
                        <tr>
                          <th>File</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr
                          v-for="(attachment, index) in overtime.submission
                            .attachment"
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
                              >remove</b-button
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
              </div>
            </b-col>
          </b-card-body>
        </b-form>
      </b-overlay>
    </b-modal>
  </div>
</template>

<script>
import { find, each, filter, includes, sortBy, map, pick } from "lodash";

export default {
  props: {
    employee: Object,
    overtime: {
      type: Object,
      default: {}
    },
    dataLeaveDate: {
      type: Array,
      default() {
        return [];
      }
    },
    dataOvertimeDate: {
      type: Array,
      default() {
        return [];
      }
    }
  },
  data() {
    return {
      form: {},
      defaultForm: {
        id_employee: this.employee.id,
        type: null,
        purpose: null,
        members: [],
        date_range: [],
        detail: null
      },
      currentDate: moment().format("YYYY-MM-DD"),
      selectMember: null,
      id_form: null,
      errors: {},
      isModalFormBusy: false,
      okDisable: false,
      open: false,
      modalTitle: "",
      okTitle: this.$page.translations_overtime.save,
      cancelTitle: this.$page.translations_overtime.cancel,
      fileRecords: [],
      dataMembers: [],
      dataOvertimeTypes: [],
      dataWorkingHours: [],
      isWithMember: false,
      translations_overtime: this.$page.translations_overtime,
      uploadUrl: "#",
      uploadHeaders: {
        "X-Test-Header": "vue-file-agent",
        "X-CSRF-TOKEN": this._token
      },
      url_get_employee: "ref.employee-select-supervisor",
      url_get_overtime_type: "ref.overtime-type",
      url_add_data_overtime: "overtime.store",
      url_update_data_overtime: "overtime.update",
      url_delete_data_attachment: "overtime.destroy-attach",
      url_get_working_hour: "ref.working-hour"
    };
  },
  mounted() {
    this.form = { ...this.defaultForm };
    this.isModalFormBusy = true;
    Promise.all([
      this.getOvertimeTypes(),
      this.getWorkingHours(),
      this.getEmployees()
    ]).then(results => {
      this.dataOvertimeTypes = [...results[0].data.data];
      this.dataWorkingHours = [...results[1].data.data];
      this.dataMembers = [...results[2].data.data];
      this.isModalFormBusy = false;
    });
  },

  watch: {
    "form.type": function(val) {
      if (val === null) {
        const exceptKeys = ["purpose", "type"];
        this.form = { ...this.defaultForm };
        return;
      }
    },
    isWithMember: function(val) {
      !val && this.resetMembers();
    }
  },
  methods: {
    sortBy,
    find,
    resetMembers() {
      this.form.members = [];
    },
    removeMember(val) {
      this.form.members = this.form.members.filter(member => member != val);
    },
    addMember(val) {
      const foundMember = this.form.members.find(member => member == val.id);
      if (!foundMember) this.form.members.push(val.id);
      this.selectMember = null;
    },
    changeType(val) {
      // const type = ['currently','planned'];
      // if(type[val] == 'currently')?
    },
    disabledDate(date) {
      // const weekday = date.getDay();
      const limitDate = moment(new Date(Date.now()))
        .add(1, "day")
        .format("YYYY-MM-DD");
      let current = moment(date).format("YYYY-MM-DD");

      if (current < limitDate) return true;
    },
    getOvertimeTypes() {
      return axios.get(route(this.url_get_overtime_type));
    },
    getWorkingHours() {
      return axios.get(route(this.url_get_working_hour));
    },
    getEmployees() {
      return axios.get(route(this.url_get_employee));
    },
    getData() {
      if (this.overtime) {
        const overtime = this.overtime;
        this.id_form = overtime.id;
        this.form = Object.assign({}, this.form, {
          id_employee: overtime.id_employee,
          type: overtime.id_overtime_type,
          purpose: overtime.purpose,
          members: map(overtime.members, "id"),
          date_range: overtime.date_range,
          detail: overtime.detail
        });
        this.modalTitle = this.overtime.code;
        if (overtime.members.length > 0) this.isWithMember = true;

        const day = overtime.type > 1 ? 1 : 0;
        // cek date range > current date
        if (
          overtime.date_range.find(
            date => moment(date).diff(moment(), "day") < day
          )
        ) {
          this.errors.date_range = [this.translations_overtime.msg_date_range];
        }
      } else {
        this.modalTitle = this.translations_overtime.modal_title;
      }
    },
    uploadFiles: function() {
      // Using the default uploader. You may use another uploader instead.
      var form_data = new FormData();

      each(this.fileRecordsForUpload, (item, index) => {
        form_data.append(`files[${index}]`, item.file);
      });
      this.isModalFormBusy = true;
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
        if (confirm(this.translations_overtime.confirm_delete)) {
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
      this.isModalFormBusy = true;
      axios
        .delete(route(this.url_delete_data_attachment, id))
        .then(response => {
          this.isModalFormBusy = false;
          if (response.data.message) {
            this.overtime.submission.attachment = filter(
              this.overtime.submission.attachment,
              item => item.id != id
            );
          }
        });
    },
    handleOkFormOvertime(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitOvertime();
    },
    resetModalFormOvertime() {
      this.form = { ...this.defaultForm };
      this.errors = {};
      this.fileRecords = [];
      this.id_form = null;
    },
    handleSubmitOvertime() {
      let routeParam = {};
      let eventEmit = "onSuccess";
      let url = this.url_add_data_overtime;
      const formData = new FormData();
      const arrayItems = ["date_range", "members"];
      const form = { ...this.form };
      // push currentDate
      if (!this.overtime) {
        if (!includes(form.date_range, this.currentDate) && form.type == 1)
          form.date_range = [...form.date_range, this.currentDate];
      }
      // push id employee
      if (!includes(form.members, this.employee.id))
        form.members = [...form.members, this.employee.id];
      // add to formData
      for (const key in form) {
        if (form[key]) {
          if (arrayItems.includes(key)) {
            for (let i = 0; i < form[key].length; i++) {
              formData.append(`${key}[]`, form[key][i]);
            }
          } else {
            formData.append(key, form[key]);
          }
        }
      }

      if (this.fileRecords.length > 0) {
        formData.append("attachment", this.fileRecords[0].file);
      }
      this.isModalFormBusy = true;

      // do form is for update
      if (this.id_form) {
        routeParam = this.overtime.id_submission;
        eventEmit = "onUpdate";
        url = this.url_update_data_overtime;
        if (
          this.overtime.submission.attachment.length > 0 &&
          formData.get("attachment")
        ) {
          this.removeAttachment(this.overtime.submission.attachment[0].id);
        }
      }

      axios
        .post(route(url, routeParam), formData, {
          forceFormData: true
        })
        .then(response => {
          this.$bvModal.hide("modal-form-employee-overtime");
          this.isModalFormBusy = false;
          this.$emit(eventEmit, response.data.tEmployeeSubmission);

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
};
</script>
