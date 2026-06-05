<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ title }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <b-row>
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
        <div class="row">
          <div class="col-12">
            <b-card>
              <keep-alive>
                <div class="row">
                  <div class="col-12">
                    <div :class="isMobileDevice() ? '' : 'row'">
                      <div
                        :class="
                          isMobileDevice()
                            ? 'col-lg-3 col-xs-12 mt-3'
                            : 'col-lg-3 col-xs-12 mt-3 ml-2'
                        "
                      >
                        <search v-model="form.search" @reset="reset" />
                      </div>
                      <div
                        :class="
                          isMobileDevice() ? '' : 'col-lg-3 col-xs-12 mt-3 ml-2'
                        "
                      >
                        <date-picker
                          v-model="form.selectedMonth"
                          valueType="YYYY-MM-DD"
                          type="month"
                          placeholder="Select Month"
                        >
                        </date-picker>
                      </div>
                    </div>
                    <div class="table-responsive">
                      <table class="table mt-4">
                        <thead>
                          <tr>
                            <th scope="col">#</th>
                            <th scope="col">
                              <th-item-sort
                                title="Permit"
                                itemkey="code"
                                :sort="sort"
                                :sortdir="sortdir"
                                @sort:clicked="actionSortClicked"
                              />
                            </th>
                            <th scope="col" class="text-primary">{{ translations_permit.employee }}</th>
                            <th scope="col" class="text-primary">
                              {{ translations_permit.permit_type }}
                            </th>
                            <th scope="col" class="text-primary">{{ translations_permit.date }}</th>
                            <th scope="col">
                              <th-item-sort
                                :title="translations_permit.created_at"
                                itemkey="created_at"
                                :sort="sort"
                                :sortdir="sortdir"
                                @sort:clicked="actionSortClicked"
                              />
                            </th>
                            <th scope="col" class="text-primary">{{ translations_permit.action }}</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr
                            v-for="(item, index) in dataPermits.data"
                            :key="item.id"
                          >
                            <th scope="row">
                              {{
                                (filters.page !== undefined
                                  ? filters.page - 1
                                  : 1 - 1) *
                                  perPage +
                                  index +
                                  1
                              }}
                            </th>
                            <td class="text-primary">
                              <a href="#" @click="actionShow(item)">
                                {{ item.code }}
                                <b-badge
                                  v-if="item.status == 'approve'"
                                  variant="success"
                                  >{{ translations_permit.approved }}</b-badge
                                >
                                <b-badge
                                  v-if="item.status == 'revisi'"
                                  variant="secondary"
                                  >{{ translations_permit.revised }}</b-badge
                                >
                              </a>
                            </td>
                            <td>
                              <inertia-link
                                :href="
                                  route(__employeedetail, item.id_employee)
                                "
                              >
                                {{ item.firstname + " " + item.lastname }}
                              </inertia-link>
                            </td>
                            <td>
                              {{ item.permit_type }}
                            </td>
                            <td v-if="item.until != null">
                              {{ item.from | moment("dddd, MMMM Do YYYY") }}
                              -
                              {{ item.until | moment("dddd, MMMM Do YYYY") }}
                            </td>
                            <td v-else>
                              {{ item.from | moment("dddd, MMMM Do YYYY") }}
                            </td>
                            <td>
                              {{
                                item.created_at | moment("DD/MM/YYYY h:mm:ss a")
                              }}
                            </td>
                            <td>
                              <b-button-group
                                v-if="
                                  item.hrd_status == 'submit' &&
                                    can.action_validating
                                "
                              >
                                <b-button
                                  @click="actionApprove(item)"
                                  variant="info"
                                  >{{ translations_permit.approve }}</b-button
                                >
                                <b-button
                                  @click="actionRevisi(item)"
                                  variant="secondary"
                                  >{{ translations_permit.revision }}</b-button
                                >
                              </b-button-group>
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                    <Pagination :links="dataPermits.links" />
                  </div>
                </div>
              </keep-alive>
            </b-card>
          </div>
        </div>
      </b-col>
    </b-row>
    <modal-form-approval-permit
      :title="modalTitle"
      :caption="modalCaption"
      :variant="buttonClicked"
      :itemClicked="itemClicked"
      :userInfo="userinfo"
      @handleOk="handleOk"
      @handleHidden="handleHidden"
    />
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import Search from "@/components/Search";
import throttle from "lodash/throttle";
import pickBy from "lodash/pickBy";
import mapValues from "lodash/mapValues";
import FormFilter from "@/components/FormFilter";
import ModalFormApprovalPermit from "@/components/ModalFormApprovalPermit";

export default {
  props: [
    "dataPermits",
    "dataBranch",
    "can",
    "currentSort",
    "currentSortDir",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "appconfig",
    "holidays",
    "filters",
    "perPage",
    "translations_permit",
    "__preview",
    "__employeedetail",
    "__validating"
  ],
  metaInfo: { title: "Permit List" },
  data() {
    return {
      form: {
        search: this.filters.search,
        selectedBranch: this.filters.checkedBranch,
        selectedMonth: this.filters.selectedMonth
      },
      buttonClicked: "",
      itemClicked: null,
      modalTitle: "",
      modalCaption: "",
      sort: null,
      sortdir: null,
      title: "Permittance List"
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    FormFilter,
    ModalFormApprovalPermit
  },
  mounted() {
    this.sort = this.currentSort;
    this.sortdir = this.currentSortDir;
    moment.locale(this.userinfo.config.locale);
  },
  methods: {
    changeChecked(branch) {
      this.form.selectedBranch = branch;
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    actionSortClicked(objsort) {
      this.sort = objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let query = search ? { ...objsort, search } : { ...objsort };
      this.$inertia.replace(
        this.route("permit-list.index", _.omitBy(query, _.isEmpty))
      );
    },
    actionApprove(item) {
      this.buttonClicked = "approve";
      this.itemClicked = item;
      this.modalTitle = this.translations_permit.approval_form + " " + item.code;
      this.modalCaption = this.translations_permit.approve_caption;

      this.$root.$emit(
        "bv::show::modal",
        "modal-form-approval-permit",
        "#btnShow"
      );
    },
    actionRevisi(item) {
      this.buttonClicked = "revisi";
      this.itemClicked = item;
      this.modalTitle = this.translations_permit.revision_form;
      this.modalCaption = this.translations_permit.revision_caption;

      this.$root.$emit(
        "bv::show::modal",
        "modal-form-approval-permit",
        "#btnShow"
      );
    },
    actionShow(item) {
      this.buttonClicked = "preview";
      this.itemClicked = item;
      this.modalTitle = this.translations_permit.preview;
      this.modalCaption = "";

      this.$root.$emit(
        "bv::show::modal",
        "modal-form-approval-permit",
        "#btnShow"
      );
    },
    handleHidden() {
      this.buttonClicked = "";
      this.itemClicked = null;
      this.modalTitle = "";
      this.modalCaption = "";
    },
    handleOk(item) {
      this.$inertia.put(route(this.__validating, item.id), item).then(() => {
        this.buttonClicked = "";
        this.itemClicked = null;
        this.modalTitle = "";
        this.modalCaption = "";
      });
    }
  },
  watch: {
    form: {
      handler: throttle(function() {
        let query = this.form.search;
        let branch = this.form.selectedBranch;
        let month = this.form.selectedMonth;
        if (!this.form.selectedBranch) {
          branch = "";
        }
        this.$inertia.replace(
          this.route(
            "permit-list.index",
            query
              ? {
                  search: query,
                  checkedBranch: branch,
                  selectedMonth: month
                }
              : {
                  checkedBranch: branch,
                  selectedMonth: month,
                  remember: "forget"
                }
          )
        );
      }, 150),
      deep: true
    }
  }
};
</script>
