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
      <div :class="isMobileDevice() ? 'col-12' : 'col-12 col-md-3'">
        <div class="row">
          <FormFilter
            :dataFilters="dataBranch"
            type="branch"
            v-model="form.selectedBranch"
            @changeBranch="changeChecked"
          />
        </div>
      </div>
      <b-col :class="isMobileDevice() ? 'col-12' : 'col'">
        <div>
          <b-card>
            <keep-alive>
              <div class="row">
                <div class="col-12">
                  <div class="row">
                    <div class="col-12 col-lg-6">
                      <h1 class="h3 mb-0 text-gray-800">
                        {{ translations_wl.title_module }}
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
                        v-model="selectedFilter"
                        :options="options"
                        v-on:change="onChange"
                      ></b-form-select>
                    </div>
                    <div class="mt-3">
                      <date-picker
                        v-if="selectedFilter == 'date'"
                        v-model="form.search"
                        type="date"
                        valueType="YYYY-MM-DD"
                        range
                        :clearable="false"
                      ></date-picker>

                      <date-picker
                        v-if="selectedFilter == 'month'"
                        v-model="form.search"
                        valueType="YYYY-MM-DD"
                        type="month"
                        :clearable="false"
                      ></date-picker>
                    </div>
                  </div>
                  <b-tabs
                    content-class="mt-3"
                    align="center"
                    v-model="tabIndex"
                    @activate-tab="activeTab"
                    small
                  >
                    <b-tab>
                      <template #title>
                        {{ translations_wl.tab_unpublish }}
                        <b-badge v-if="counttab.active > 0" variant="primary">{{
                          counttab.active
                        }}</b-badge>
                      </template>
                    </b-tab>
                    <b-tab>
                      <template #title>
                        {{ translations_wl.tab_publish }}
                        <b-badge
                          v-if="counttab.terminated > 0"
                          variant="primary"
                          >{{ counttab.terminated }}</b-badge
                        >
                      </template>
                    </b-tab>
                  </b-tabs>
                  <b-button-group size="sm" v-show="checkedItems.length > 0">
                    <b-button
                      @click="
                        () => {
                          checkedItems = [];
                          checkAll = false;
                        }
                      "
                      v-b-tooltip.hover
                      title="Cancel"
                      >Cancel</b-button
                    >
                    <b-button
                      variant="secondary"
                      v-b-tooltip.hover
                      @click="showMsgBoxPublishChecked"
                      title="Publish Checked"
                      ><i class="fa fa-paper-plane" aria-hidden="true"></i>
                      Publish
                    </b-button>

                    <b-button
                      href="#"
                      variant="danger"
                      v-b-tooltip.hover
                      @click="showMsgBoxDeleteChecked"
                      title="Delete Checked"
                      ><i class="fa fa-trash-alt" aria-hidden="true"></i>
                      Delete</b-button
                    >
                  </b-button-group>
                  <div class="table-responsive">
                    <table class="table mt-4">
                      <thead>
                        <tr>
                          <th scope="col">
                            <b-form-checkbox
                              :checked="checkAll"
                              :value="true"
                              :unchecked-value="false"
                              name="check-all"
                              @change="onCheckAllChecked"
                            >
                            </b-form-checkbox>
                          </th>
                          <th scope="col">
                            {{ translations_wl.tbl_header_employee_name }}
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
                            <!-- {{ index + 1 }} -->
                            <b-form-checkbox
                              :checked="checkedItems.find((i) => i === item.id)"
                              :name="'checkbox-' + index"
                              :value="item.id"
                              :unchecked-value="null"
                              @change="
                                (value) => {
                                  appendCheckedItem(item.id, value);
                                }
                              "
                            ></b-form-checkbox>
                          </th>
                          <td>
                            <inertia-link
                              :href="
                                route(__indexEmployeeShow, item.id_employee)
                              "
                            >
                              {{ item.employee.fullname }}
                            </inertia-link>
                          </td>
                          <td>
                            <!-- <a
                              :href="route(__previewEmailPunishment, item.id)"
                              target="_blank"
                            >
                              {{ item.doc_no }}
                            </a> -->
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
                                v-b-modal.modal-publish-warning-letter
                                variant="secondary"
                                @click="itemClicked = index"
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
      </b-col>
    </div>
    <modal-form-employee-warning-letter
      :indexWarningLetter="itemClicked"
      :employee="null"
      :errors="errors"
    />
    <modal-publish-warning-letter :indexWarningLetter="itemClicked" />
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
import ModalPublishWarningLetter from "@/components/ModalPublishWarningLetter.vue";
import ModalDetailWarningLetter from "@/components/ModalDetailWarningLetter.vue";
import Pagination from "@/components/Pagination.vue";
import throttle from "lodash/throttle";
import pickBy from "lodash/pickBy";
import { workbookOptions, toDataURL } from "@progress/kendo-vue-excel-export";
import { saveAs } from "@progress/kendo-file-saver";
import FormFilter from "@/components/FormFilter";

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
    "__indexEmployeeShow",
    "__index",
    "counttab",
    "tab",
    "dataBranch",
  ],
  metaInfo: { title: "Employee Device" },
  data() {
    return {
      tabIndex: this.tab.indexOf(this.filters.tab) ?? 0,
      options: [
        { value: null, text: "Choose a Filter" },
        { value: "date", text: "Filter Active in Date Range" },
        { value: "month", text: "Filter Active in Month" },
      ],
      itemClicked: null,
      selectedFilter: this.filters.selected ?? null,
      form: {
        search: this.filters.search,
        selectedBranch: this.filters.checkedBranch ?? "",
      },
      disabledBtn: false,
      activeIndexWarningLetter: null,
      checkedItems: [],
      checkAll: false,
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormEmployeeWarningLetter,
    ModalPublishWarningLetter,
    Pagination,
    FormFilter,
    ModalDetailWarningLetter,
  },
  methods: {
    onDocNoClicked(item) {
      this.activeIndexWarningLetter = item;
    },
    onCheckAllChecked(value) {
      if (value) {
        this.checkedItems = [
          ...this.checkedItems,
          ...this.warningLetter.data.map(({ id }) => id),
        ];
      } else {
        this.checkedItems = [];
      }
      this.checkAll = value;
    },
    appendCheckedItem(item, value) {
      if (value) {
        if (!this.checkedItems.includes(item)) {
          this.checkedItems.push(item);
        }
      } else {
        this.checkedItems = this.checkedItems.filter(
          (checkedItem) => checkedItem !== item
        );

        if (this.checkedItems.length <= 0) {
          this.checkAll = false;
        }
      }
    },
    changeChecked(branch) {
      this.form.selectedBranch = branch;
    },
    onChange() {
      if (!this.selectedFilter) {
        this.form.search = null;
      }
    },
    submitDelete(id, id_employee) {
      this.$inertia.delete(
        route("employee.warning-letter.destroy", [id, id_employee])
      );
    },
    submitDeleteChecked() {
      this.$inertia
        .delete(route("employee.warning-letter.destroy-checked"), {
          data: { id_wls: this.checkedItems },
        })
        .then(() => {
          this.checkAll = false;
          this.checkedItems = [];
        });
    },
    submitPublish(id, id_employee) {
      this.$inertia.put(
        route("employee.warning-letter.publish", [id, id_employee])
      );
    },
    submitPublishChecked() {
      this.$inertia
        .put(route("employee.warning-letter.publish-checked"), {
          id_wls: this.checkedItems,
        })
        .then(() => {
          this.checkAll = false;
          this.checkedItems = [];
        });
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
    showMsgBoxDeleteChecked: function () {
      this.$bvModal
        .msgBoxConfirm(
          this.translations_wl.msg_delete +
            `Total ${this.checkedItems.length} item.`,
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: this.translations_wl.yes,
            cancelTitle: this.translations_wl.no,
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true,
          }
        )
        .then((value) => {
          value && this.submitDeleteChecked();
        })
        .catch((err) => {
          // An error occurred
        });
    },
    showMsgBoxPublishChecked: function () {
      this.$bvModal
        .msgBoxConfirm(
          this.translations_wl.msg_publish +
            `Total ${this.checkedItems.length} item.`,
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: this.translations_wl.yes,
            cancelTitle: this.translations_wl.no,
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true,
          }
        )
        .then((value) => {
          value && this.submitPublishChecked();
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
        employee_name: element.employee.fullname,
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
          (this.selectedFilter
            ? this.selectedFilter == "month"
              ? moment(this.form.search).format("MMMM YYYY")
              : moment(this.form.search[0]).format("MMMM YYYY")
            : month),
        columns: [
          {
            field: "doc_no",
            title: "Document Number",
          },
          { field: "employee_name", title: "Employee Name" },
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
    activeTab(tabIndex) {
      this.tabIndex = tabIndex;
      this.isLoadEmp = true;
      this.$ls.set("tabIndexWL", this.tabIndex + 1, 60 * 60 * 1000);
      this.checkedItems = [];
      this.checkAll = false;
      let query = this.form.search;
      let branch = this.form.selectedBranch;
      if (!this.form.selectedBranch) {
        branch = "";
      }

      let param = {
        search: query,
        checkedBranch: branch,
        tab: this.tab[tabIndex],
      };
      if (this.filters.page) {
        param.page = null;
      }
      this.$inertia.replace(route(this.__index, param)).then(() => {
        this.isLoadEmp = false;
      });
    },
  },
  watch: {
    form: {
      handler: throttle(function () {
        let query = this.form.search;
        let branch = this.form.selectedBranch;
        let selected = this.selectedFilter;
        if (!this.form.selectedBranch) {
          branch = "";
        }
        this.$inertia.replace(
          this.route(
            this.__index,
            query
              ? {
                  search: query,
                  checkedBranch: branch,
                  tab: this.tab[this.tabIndex],
                  selected,
                }
              : {
                  checkedBranch: branch,
                  remember: "forget",
                  tab: this.tab[this.tabIndex],
                  selected,
                }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
