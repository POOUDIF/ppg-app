<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations_wl.employee }}
      </h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <div>
          <b-card>
            <keep-alive>
              <div class="row">
                <div class="col-12">
                  <div class="row">
                    <div class="col-12 col-lg-6">
                      <h1 class="h3 mb-0 text-gray-800">
                        {{ translations_wl.title_module }}
                        {{ employee.nik }} -
                        {{ employee.fullname }}
                      </h1>
                    </div>
                    <div class="col-12 col-lg-6">
                      <div class="float-left float-lg-right">
                        <b-button
                          variant="outline-primary"
                          class="my-2 mr-2"
                          @click="exportExcel"
                          ><i class="fa-solid fa-file-export"></i> Export Excel
                        </b-button>
                        <b-button
                          v-if="show_action"
                          class="my-2 mr-2"
                          v-b-modal.modal-form-employee-warning-letter
                          :disabled="disabledBtn"
                          variant="primary"
                          @click="itemClicked = null"
                          v-b-tooltip.hover
                          :title="translations_wl.btn_create"
                          ><i class="fa fa-plus"></i
                        ></b-button>
                      </div>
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
                        :clearable="false"
                      ></date-picker>

                      <date-picker
                        v-if="form.selected == 'month'"
                        v-model="form.search"
                        valueType="YYYY-MM-DD"
                        type="month"
                        :clearable="false"
                      ></date-picker>
                    </div>
                  </div>
                  <div class="table-responsive">
                    <table class="table mt-4">
                      <thead>
                        <tr>
                          <th scope="col">#</th>
                          <th scope="col">
                            {{ translations_wl.tbl_header_nik }}
                          </th>
                          <th scope="col">
                            {{ translations_wl.tbl_header_doc_no }}
                          </th>
                          <th scope="col">
                            {{ translations_wl.tbl_header_category }}
                          </th>
                          <th scope="col">
                            {{ translations_wl.tbl_header_active_from }}
                          </th>
                          <th scope="col">
                            {{ translations_wl.tbl_header_active_until }}
                          </th>
                          <th scope="col">
                            {{ translations_wl.tbl_header_published_at }}
                          </th>
                          <th scope="col">
                            {{ translations_wl.tbl_header_status }}
                          </th>
                          <th v-if="show_action" scope="col">
                            {{ translations_wl.tbl_header_action }}
                          </th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr
                          v-for="(item, index) in warningLetter.data"
                          :key="item.id"
                        >
                          <th scope="row">
                            {{ index + 1 }}
                          </th>
                          <td>
                            {{ item.employee.nik }}
                          </td>
                          <td>
                            <a
                              href="#"
                              @click="onDocNoClicked(index)"
                              v-b-modal.modal-detail-warning-letter
                              >{{ item.doc_no }}</a
                            >
                          </td>
                          <td>
                            {{ item.warning_letter_category.name }}
                          </td>
                          <td>
                            {{ item.active_from | moment("DD/MM/YYYY") }}
                          </td>
                          <td>
                            {{ item.active_until | moment("DD/MM/YYYY") }}
                          </td>
                          <td>
                            {{ item.published_at | moment("DD/MM/YYYY H:m:s") }}
                          </td>
                          <td>
                            <span
                              class="badge"
                              :class="{
                                'badge-danger': item.is_active,
                                'badge-secondary': !item.is_active,
                              }"
                              >{{
                                item.is_active ? "Active" : "Inactive"
                              }}</span
                            >
                          </td>
                          <td v-if="show_action">
                            <b-button-group size="sm">
                              <b-button
                                v-if="!item.published_at"
                                variant="secondary"
                                @click="
                                  showMsgBoxPublish(item.id, item.employee.id)
                                "
                                v-b-tooltip.hover
                                :title="translations_wl.btn_publish"
                                ><i
                                  class="fa fa-paper-plane"
                                  aria-hidden="true"
                                ></i
                              ></b-button>
                              <b-button
                                v-b-modal.modal-form-employee-warning-letter
                                variant="primary"
                                @click="itemClicked = index"
                                v-b-tooltip.hover
                                :title="translations_wl.btn_edit"
                                ><i class="fa fa-edit" aria-hidden="true"></i
                              ></b-button>

                              <b-button
                                href="#"
                                variant="danger"
                                @click="
                                  showMsgBoxDelete(item.id, item.employee.id)
                                "
                                v-b-tooltip.hover
                                :title="translations_wl.btn_delete"
                                ><i
                                  class="fa fa-trash-alt"
                                  aria-hidden="true"
                                ></i
                              ></b-button>
                            </b-button-group>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  <Pagination :links="warningLetter.links" />
                </div>
              </div>
            </keep-alive>
          </b-card>
        </div>
      </div>
    </div>
    <modal-form-employee-warning-letter
      :indexWarningLetter="itemClicked"
      :employee="employee"
      :errors="errors"
      :disableSelectEmployee="true"
    />
    <modal-detail-warning-letter
      :indexWarningLetter="activeIndexWarningLetter"
      :__previewEmailPunishment="__previewEmailPunishment"
    />
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import mapValues from "lodash/mapValues";
import ModalFormEmployeeWarningLetter from "@/components/ModalFormEmployeeWarningLetter.vue";
import Pagination from "@/components/Pagination.vue";
import throttle from "lodash/throttle";
import pickBy from "lodash/pickBy";
import { workbookOptions, toDataURL } from "@progress/kendo-vue-excel-export";
import { saveAs } from "@progress/kendo-file-saver";
import ModalDetailWarningLetter from "@/components/ModalDetailWarningLetter.vue";

export default {
  props: [
    "meta",
    "flash",
    "breadcrumbItems",
    "warningLetter",
    "employee",
    "show_action",
    "userinfo",
    "errors",
    "translations_wl",
    "__previewEmailPunishment",
    "filters",
  ],
  metaInfo: { title: "Employee Device" },
  data() {
    return {
      options: [
        { value: null, text: "Choose a Filter" },
        { value: "date", text: "Filter Active in Date Range" },
        { value: "month", text: "Filter Active in Month" },
      ],
      itemClicked: null,
      form: {
        selected: null,
        search: this.filters.search,
      },
      disabledBtn: false,
      activeIndexWarningLetter: null,
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormEmployeeWarningLetter,
    Pagination,
    ModalDetailWarningLetter,
  },
  methods: {
    onDocNoClicked(item) {
      this.activeIndexWarningLetter = item;
    },
    onChange() {
      if (!this.form.selected) {
        this.form.search = null;
      }
    },
    submitDelete(id, id_employee) {
      this.$inertia.delete(
        route("employee.warning-letter.destroy", [id, id_employee])
      );
    },
    submitPublish(id, id_employee) {
      this.$inertia.put(
        route("employee.warning-letter.publish", [id, id_employee])
      );
    },
    showMsgBoxDelete: function (id, id_employee) {
      this.$bvModal
        .msgBoxConfirm(this.translations_wl.msg_delete, {
          title: "Please Confirm",
          size: "sm",
          buttonSize: "sm",
          okVariant: "danger",
          okTitle: this.translations_wl.yes,
          cancelTitle: this.translations_wl.no,
          footerClass: "p-2",
          hideHeaderClose: false,
          centered: true,
        })
        .then((value) => {
          value && this.submitDelete(id, id_employee);
        })
        .catch((err) => {
          // An error occurred
        });
    },
    showMsgBoxPublish: function (id, id_employee) {
      this.$bvModal
        .msgBoxConfirm(this.translations_wl.msg_publish, {
          title: "Please Confirm",
          size: "sm",
          buttonSize: "sm",
          okVariant: "danger",
          okTitle: this.translations_wl.yes,
          cancelTitle: this.translations_wl.no,
          footerClass: "p-2",
          hideHeaderClose: false,
          centered: true,
        })
        .then((value) => {
          value && this.submitPublish(id, id_employee);
        })
        .catch((err) => {
          // An error occurred
        });
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    exportExcel() {
      const dataFile = this.warningLetter.data.map((element) => ({
        ...element,
        nik: this.employee.nik,
        employee_name: this.employee.fullname,
        doc_no: element.doc_no,
        category: element.warning_letter_category.name,
        active_from: element.active_from,
        active_until: element.active_until,
        published_at: element.published_at,
      }));
      let month = moment().format("MMMM YYYY");
      this.customSaveExcel({
        data: dataFile,
        filterable: true,
        fileName:
          "Warning-Letter-File" +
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
            field: "nik",
            title: "NIK",
          },
          { field: "employee_name", title: "Employee Name" },
          {
            field: "doc_no",
            title: "Document Number",
          },
          { field: "category", title: "Category" },
          { field: "active_from", title: "Active From" },
          { field: "active_until", title: "Active Until" },
          { field: "published_at", title: "Published At" },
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
        index++;
      });
      toDataURL(options).then(saveFn);
    },
  },
  watch: {
    "form.search": {
      handler: throttle(function () {
        let query = pickBy(this.form);
        this.$inertia.replace(
          this.route(
            this.__index,
            Object.keys(query).length ? query : { remember: "forget" }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
