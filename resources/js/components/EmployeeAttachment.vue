<template>
  <b-card class="mb-2">
    <b-row>
      <b-col col lg="12" class="mb-4">
        <h5>{{ translations_emp.attachment }}:</h5>
        <hr />
        <b-overlay
          :show="isFormBusy"
          opacity="0.6"
          spinner-small
          spinner-variant="primary"
        >
          <b-form-group id="input-group-text" label-for="input-text">
            <div class="table-responsive">
              <table class="table">
                <thead>
                  <tr>
                    <th>File</th>
                    <th v-if="canAction">{{ translations_emp.action }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="(attachment, index) in dataAttachments"
                    :key="index"
                  >
                    <td>
                      <a
                        :href="
                          route('download.employee-attachment', {
                            name: attachment.name,
                            employeeAttachment: attachment.id,
                            id_subordinate,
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
                        v-if="canAction"
                        size="sm"
                        variant="danger"
                        @click="removeAttachment(attachment.id)"
                        >{{ translations_emp.delete }}</b-button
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
              :multiple="true"
              :deletable="true"
              :meta="true"
              :accept="'.rar,.zip,.png,.jpeg,.jpg,.xls,.xlsx,.doc,.docx,.pdf'"
              :maxSize="'25MB'"
              :maxFiles="10"
              :helpText="'Choose images, pdf, excel, pdf, rar or word files'"
              :errorText="{
                type: 'Invalid file type. Only images, excel, pdf, rar, zip and word files allowed',
                size: 'Files should not exceed 25MB in size',
              }"
              @select="filesSelected($event)"
              @beforedelete="onBeforeDelete($event)"
              @delete="fileDeleted($event)"
              v-model="fileRecords"
              v-if="canAction"
            ></VueFileAgent>
            <button
              v-if="canAction"
              class="btn btn-primary btn-sm"
              :disabled="!fileRecordsForUpload.length"
              @click.prevent="uploadFiles()"
            >
              {{ translations_emp.upload }}
              {{ fileRecordsForUpload.length }} files
            </button>
          </b-form-group>
        </b-overlay>
      </b-col>
    </b-row>
  </b-card>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";

export default {
  metaInfo: { title: "Form Attachment File" },
  props: {
    id_employee: {
      type: Number,
      required: true,
    },
    isAdmin: {
      type: Boolean,
      default: true,
    },
    canAction: {
      type: Boolean,
      default: false,
    },
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
  },
  data() {
    return {
      isFormBusy: false,
      errors: {},
      dataAttachments: {},
      fileRecords: [],
      uploadUrl: "#",
      id_subordinate: null,
      uploadHeaders: {
        "X-Test-Header": "vue-file-agent",
        "X-CSRF-TOKEN": this._token,
      },
      translations_emp: this.$page.translations_emp,
      fileRecordsForUpload: [], // maintain an upload queue
      url_data_attachment: "employee.attachment.index",
    };
  },
  mounted() {
    this.getData();
  },
  created() {
    this.url_data_attachment = !this.isAdmin
      ? "profile.attachment.index"
      : "employee.attachment.index";
    this.url_delete_data_attachment = !this.isAdmin
      ? "profile.attachment.destroy"
      : "employee.attachment.destroy";
    this.url_add_data_attachment = !this.isAdmin
      ? "profile.attachment.store"
      : "employee.attachment.store";
  },
  methods: {
    getData() {
      Promise.all([this.getDataAttachments()]).then((results) => {
        this.dataAttachments = results[0].data;
        this.id_subordinate =
          this.id_employee !== this.$page.userinfo.id_employee
            ? this.id_employee
            : null;
      });
    },
    getDataAttachments: async function () {
      return axios.get(route(this.url_data_attachment, this.id_employee));
    },
    uploadFiles: function () {
      // Using the default uploader. You may use another uploader instead.
      var form_data = new FormData();

      _.each(this.fileRecordsForUpload, (item, index) => {
        form_data.append(`files[${index}]`, item.file);
      });
      this.isFormBusy = true;
      axios
        .post(
          route(this.url_add_data_attachment, this.id_employee),
          form_data,
          {
            forceFormData: true,
          }
        )
        .then((response) => {
          this.isFormBusy = false;
          let attachment = response.data.attachment;

          this.dataAttachments.push(...attachment);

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
    deleteUploadedFile: function (fileRecord) {
      // Using the default uploader. You may use another uploader instead.
      this.$refs.vueFileAgent.deleteUpload(
        this.uploadUrl,
        this.uploadHeaders,
        fileRecord
      );
    },
    filesSelected: function (fileRecordsNewlySelected) {
      var validFileRecords = fileRecordsNewlySelected.filter(
        (fileRecord) => !fileRecord.error
      );
      this.fileRecordsForUpload =
        this.fileRecordsForUpload.concat(validFileRecords);
      //   console.log("file selected = ", this.fileRecordsForUpload);
    },
    onBeforeDelete: function (fileRecord) {
      var i = this.fileRecordsForUpload.indexOf(fileRecord);
      if (i !== -1) {
        // queued file, not yet uploaded. Just remove from the arrays
        this.fileRecordsForUpload.splice(i, 1);
        var k = this.fileRecords.indexOf(fileRecord);
        if (k !== -1) this.fileRecords.splice(k, 1);
      } else {
        if (confirm(this.translations_emp.msg_delete)) {
          this.$refs.vueFileAgent.deleteFileRecord(fileRecord); // will trigger 'delete' event
        }
      }
    },
    fileDeleted: function (fileRecord) {
      var i = this.fileRecordsForUpload.indexOf(fileRecord);
      if (i !== -1) {
        this.fileRecordsForUpload.splice(i, 1);
      } else {
        this.deleteUploadedFile(fileRecord);
      }
    },
    removeAttachment(id) {
      this.isFormBusy = true;
      axios
        .delete(route(this.url_delete_data_attachment, id))
        .then((response) => {
          this.isFormBusy = false;
          if (response.data.message) {
            this.pageFlashes.danger = response.data.message;
            this.dataAttachments = _.filter(
              this.dataAttachments,
              (item) => item.id != id
            );
          }
        });
    },
    onHidden() {
      // Return focus to the button once hidden
      this.$refs.button.focus();
    },
  },
};
</script>
